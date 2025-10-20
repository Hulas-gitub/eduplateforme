<?php
// get_notification.php - Fichier pour récupérer les notifications via AJAX
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');

// Fonction pour calculer le temps écoulé
function getTimeAgo($datetime) {
    if (empty($datetime)) {
        return "Date inconnue";
    }
    
    $time = strtotime($datetime);
    if ($time === false) {
        return "Date invalide";
    }
    
    $diff = time() - $time;
    
    if ($diff < 60) {
        return "À l'instant";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "Il y a " . $minutes . " minute" . ($minutes > 1 ? "s" : "");
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Il y a " . $hours . " heure" . ($hours > 1 ? "s" : "");
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "Il y a " . $days . " jour" . ($days > 1 ? "s" : "");
    } else {
        return date("d/m/Y", $time);
    }
}

try {
    // Inclure cheksession.php qui charge aussi database.php avec $pdo
    require_once './cheksession.php';
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Non authentifié - Veuillez vous connecter',
            'count' => 0,
            'notifications' => []
        ]);
        exit;
    }
    
    // Vérifier que $pdo existe
    if (!isset($pdo)) {
        throw new Exception('Connexion PDO non disponible');
    }
    
    $userId = intval($_SESSION['user_id']);
    $userType = $_SESSION['user_type'];
    
    $notifications = [];
    
    if ($userType === 'eleve') {
        // ===== NOTIFICATIONS POUR L'ÉLÈVE =====
        
        // 1. Nouveaux cours dans les matières auxquelles l'élève est inscrit
        $sqlCours = "SELECT DISTINCT 
                        c.id_cours,
                        c.titre_cours,
                        c.date_creation,
                        m.nom_matiere,
                        CONCAT(p.prenom, ' ', p.nom) as prof_nom
                     FROM cours c
                     INNER JOIN inscription i ON c.id_matiere = i.id_matiere
                     INNER JOIN matiere m ON c.id_matiere = m.id_matiere
                     INNER JOIN professeur p ON c.id_professeur = p.id_professeur
                     INNER JOIN eleve e ON i.id_eleve = e.id_eleve
                     WHERE i.id_eleve = :userId 
                     AND c.statut = 'publié'
                     AND c.niveau_etude = e.niveau_etude
                     AND DATEDIFF(NOW(), c.date_creation) <= 7
                     ORDER BY c.date_creation DESC
                     LIMIT 10";
        
        $stmtCours = $pdo->prepare($sqlCours);
        $stmtCours->execute(['userId' => $userId]);
        $resultCours = $stmtCours->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultCours as $row) {
            $timeAgo = getTimeAgo($row['date_creation']);
            $notifications[] = [
                'id' => 'cours_' . $row['id_cours'],
                'type' => 'cours',
                'icon' => 'fa-book',
                'iconBg' => 'rgba(79, 124, 255, 0.1)',
                'iconColor' => '#4F7CFF',
                'title' => 'Nouveau cours disponible',
                'message' => $row['nom_matiere'] . ' - ' . $row['titre_cours'],
                'time' => $timeAgo,
                'link' => '/application de prépas/application/cours-eleve.php?id=' . $row['id_cours'],
                'date' => $row['date_creation'],
                'unread' => true
            ];
        }
        
        // 2. Nouveaux devoirs à faire
        $sqlDevoirs = "SELECT DISTINCT 
                          d.id_devoir,
                          d.titre_devoir,
                          d.date_creation,
                          d.date_limite,
                          m.nom_matiere,
                          d.type_devoir
                       FROM devoir d
                       INNER JOIN inscription i ON d.id_matiere = i.id_matiere
                       INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                       INNER JOIN eleve e ON i.id_eleve = e.id_eleve
                       WHERE i.id_eleve = :userId 
                       AND d.statut = 'publié'
                       AND d.niveau_etude = e.niveau_etude
                       AND d.id_devoir NOT IN (
                           SELECT id_devoir FROM devoirs_rendre WHERE id_eleve = :userId2
                       )
                       AND d.date_limite > NOW()
                       AND DATEDIFF(NOW(), d.date_creation) <= 7
                       ORDER BY d.date_creation DESC
                       LIMIT 10";
        
        $stmtDevoirs = $pdo->prepare($sqlDevoirs);
        $stmtDevoirs->execute(['userId' => $userId, 'userId2' => $userId]);
        $resultDevoirs = $stmtDevoirs->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultDevoirs as $row) {
            $timeAgo = getTimeAgo($row['date_creation']);
            
            $notifications[] = [
                'id' => 'devoir_' . $row['id_devoir'],
                'type' => 'devoir',
                'icon' => 'fa-clipboard-list',
                'iconBg' => 'rgba(16, 185, 129, 0.1)',
                'iconColor' => '#10b981',
                'title' => 'Nouveau devoir disponible',
                'message' => $row['nom_matiere'] . ' - ' . $row['titre_devoir'],
                'time' => $timeAgo,
                'link' => '/application de prépas/application/devoirs-eleve.php?id=' . $row['id_devoir'],
                'date' => $row['date_creation'],
                'unread' => true
            ];
        }
        
        // 3. Devoirs à rendre bientôt (dans les 3 jours)
        $sqlDevoirsUrgents = "SELECT DISTINCT 
                                 d.id_devoir,
                                 d.titre_devoir,
                                 d.date_limite,
                                 m.nom_matiere
                              FROM devoir d
                              INNER JOIN inscription i ON d.id_matiere = i.id_matiere
                              INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                              INNER JOIN eleve e ON i.id_eleve = e.id_eleve
                              WHERE i.id_eleve = :userId 
                              AND d.statut = 'publié'
                              AND d.niveau_etude = e.niveau_etude
                              AND d.id_devoir NOT IN (
                                  SELECT id_devoir FROM devoirs_rendre 
                                  WHERE id_eleve = :userId2 AND statut IN ('rendu', 'noté')
                              )
                              AND d.date_limite > NOW()
                              AND DATEDIFF(d.date_limite, NOW()) <= 3
                              ORDER BY d.date_limite ASC
                              LIMIT 5";
        
        $stmtUrgents = $pdo->prepare($sqlDevoirsUrgents);
        $stmtUrgents->execute(['userId' => $userId, 'userId2' => $userId]);
        $resultUrgents = $stmtUrgents->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultUrgents as $row) {
            $daysLeft = ceil((strtotime($row['date_limite']) - time()) / (60 * 60 * 24));
            $message = ($daysLeft == 0) ? "À rendre aujourd'hui !" : "À rendre dans " . $daysLeft . " jour" . (($daysLeft > 1) ? "s" : "");
            
            $notifications[] = [
                'id' => 'urgent_' . $row['id_devoir'],
                'type' => 'urgent',
                'icon' => 'fa-exclamation-triangle',
                'iconBg' => 'rgba(245, 158, 11, 0.1)',
                'iconColor' => '#f59e0b',
                'title' => 'Rappel de devoir',
                'message' => $row['nom_matiere'] . ' - ' . $row['titre_devoir'] . ' - ' . $message,
                'time' => $message,
                'link' => '/application de prépas/application/devoir-eleve.php?id=' . $row['id_devoir'],
                'date' => $row['date_limite'],
                'unread' => true
            ];
        }
        
        // 4. Devoirs corrigés
        $sqlCorriges = "SELECT 
                           dr.id_devoir,
                           dr.titre_devoir,
                           dr.note_obtenue,
                           dr.note_max,
                           m.nom_matiere,
                           dr.date_rendu
                        FROM devoirs_rendre dr
                        INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
                        WHERE dr.id_eleve = :userId 
                        AND dr.statut = 'noté'
                        AND DATEDIFF(NOW(), dr.date_rendu) <= 7
                        ORDER BY dr.date_rendu DESC
                        LIMIT 5";
        
        $stmtCorriges = $pdo->prepare($sqlCorriges);
        $stmtCorriges->execute(['userId' => $userId]);
        $resultCorriges = $stmtCorriges->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultCorriges as $row) {
            $timeAgo = getTimeAgo($row['date_rendu']);
            
            $notifications[] = [
                'id' => 'corrige_' . $row['id_devoir'],
                'type' => 'corrige',
                'icon' => 'fa-chart-line',
                'iconBg' => 'rgba(139, 92, 246, 0.1)',
                'iconColor' => '#8b5cf6',
                'title' => 'Devoir corrigé',
                'message' => $row['nom_matiere'] . ' - Note: ' . $row['note_obtenue'] . '/' . $row['note_max'],
                'time' => $timeAgo,
                'link' => '/application de prépas/application/devoir-eleve.php?id=' . $row['id_devoir'],
                'date' => $row['date_rendu'],
                'unread' => true
            ];
        }
        
    } elseif ($userType === 'professeur') {
        // ===== NOTIFICATIONS POUR LE PROFESSEUR =====
        
        // 1. Devoirs rendus par les élèves de ses niveaux
        $sqlDevoirsRendus = "SELECT 
                                dr.id_devoir_rendre,
                                dr.id_devoir,
                                dr.titre_devoir,
                                dr.date_rendu,
                                CONCAT(e.prenom_eleve, ' ', e.nom_eleve) as eleve_nom,
                                m.nom_matiere,
                                dr.niveau_etude,
                                dr.statut
                             FROM devoirs_rendre dr
                             INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
                             INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
                             INNER JOIN niveau_etude ne ON dr.niveau_etude = ne.niveau_etude
                             WHERE dr.id_professeur = :userId
                             AND ne.id_professeur = :userId2
                             AND dr.statut = 'rendu'
                             AND DATEDIFF(NOW(), dr.date_rendu) <= 7
                             ORDER BY dr.date_rendu DESC
                             LIMIT 20";
        
        $stmtRendus = $pdo->prepare($sqlDevoirsRendus);
        $stmtRendus->execute(['userId' => $userId, 'userId2' => $userId]);
        $resultRendus = $stmtRendus->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultRendus as $row) {
            $timeAgo = getTimeAgo($row['date_rendu']);
            
            $notifications[] = [
                'id' => 'rendu_' . $row['id_devoir_rendre'],
                'type' => 'devoir_rendu',
                'icon' => 'fa-file-upload',
                'iconBg' => 'rgba(16, 185, 129, 0.1)',
                'iconColor' => '#10b981',
                'title' => 'Nouveau devoir rendu',
                'message' => $row['eleve_nom'] . ' - ' . $row['nom_matiere'] . ' (' . $row['niveau_etude'] . ')',
                'time' => $timeAgo,
                'link' => '/application de prépas/application/devoir_rendre.php?id=' . $row['id_devoir_rendre'],
                'date' => $row['date_rendu'],
                'unread' => true
            ];
        }
        
        // 2. Devoirs en attente de correction
        $sqlEnAttente = "SELECT 
                            COUNT(DISTINCT dr.id_devoir_rendre) as total,
                            m.nom_matiere,
                            dr.niveau_etude,
                            MAX(dr.date_rendu) as derniere_date
                         FROM devoirs_rendre dr
                         INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
                         INNER JOIN niveau_etude ne ON dr.niveau_etude = ne.niveau_etude
                         WHERE dr.id_professeur = :userId
                         AND ne.id_professeur = :userId2
                         AND dr.statut = 'rendu'
                         GROUP BY dr.id_matiere, dr.niveau_etude
                         HAVING total > 0
                         ORDER BY derniere_date DESC";
        
        $stmtAttente = $pdo->prepare($sqlEnAttente);
        $stmtAttente->execute(['userId' => $userId, 'userId2' => $userId]);
        $resultAttente = $stmtAttente->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($resultAttente as $row) {
            $notifications[] = [
                'id' => 'attente_' . md5($row['nom_matiere'] . '_' . $row['niveau_etude']),
                'type' => 'attente_correction',
                'icon' => 'fa-hourglass-half',
                'iconBg' => 'rgba(245, 158, 11, 0.1)',
                'iconColor' => '#f59e0b',
                'title' => 'Devoirs à corriger',
                'message' => $row['total'] . ' devoir(s) en attente - ' . $row['nom_matiere'] . ' (' . $row['niveau_etude'] . ')',
                'time' => 'En attente',
                'link' => '/application de prépas/application/devoir_rendre.php?statut=rendu',
                'date' => $row['derniere_date'],
                'unread' => true
            ];
        }
    }
    
    // Trier les notifications par date
    if (count($notifications) > 0) {
        usort($notifications, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
    }
    
    $unreadCount = count($notifications);
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'count' => $unreadCount
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    error_log("Erreur PDO notifications: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur base de données: ' . $e->getMessage(),
        'count' => 0,
        'notifications' => []
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log("Erreur notifications: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'count' => 0,
        'notifications' => []
    ], JSON_UNESCAPED_UNICODE);
}
?>