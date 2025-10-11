<?php
require_once './config/cheksession.php';

checkUserType('eleve');

// Gérer les requêtes AJAX
if (isset($_GET['action']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // ACTION: Charger les devoirs de l'élève
    if (isset($_GET['action']) && $_GET['action'] === 'charger_devoirs') {
        try {
            $id_eleve = $_SESSION['user_id'];
            
            // Récupérer le niveau de l'élève
            $query_niveau = "SELECT niveau_etude FROM eleve WHERE id_eleve = ?";
            $stmt_niveau = $pdo->prepare($query_niveau);
            $stmt_niveau->execute([$id_eleve]);
            $eleve = $stmt_niveau->fetch(PDO::FETCH_ASSOC);
            
            if (!$eleve) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Élève introuvable'
                ]);
                exit;
            }
            
            $niveau_etude = $eleve['niveau_etude'];
            
            // Récupérer les devoirs avec leur statut de rendu
            $query = "SELECT 
                        d.id_devoir,
                        d.titre_devoir,
                        d.description_devoir,
                        d.enonce_devoir,
                        d.fichier_enonce,
                        d.date_creation,
                        d.date_limite,
                        d.note_max,
                        d.type_devoir,
                        m.nom_matiere,
                        m.id_matiere,
                        CONCAT(p.prenom, ' ', p.nom) as professeur,
                        dr.id_devoir_rendre,
                        dr.date_rendu,
                        dr.note_obtenue,
                        dr.statut as statut_rendu,
                        dr.commentaire_professeur,
                        CASE 
                            WHEN dr.id_devoir_rendre IS NULL THEN 'en_cours'
                            WHEN dr.statut = 'noté' THEN 'corrige'
                            WHEN dr.statut IN ('rendu', 'en_attente', 'en_retard') THEN 'rendu'
                            ELSE 'en_cours'
                        END as statut_global
                      FROM devoir d
                      INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                      INNER JOIN professeur p ON d.id_professeur = p.id_professeur
                      INNER JOIN inscription i ON i.id_matiere = m.id_matiere 
                          AND i.id_eleve = ? 
                          AND i.statut_inscription != 'annulée'
                      LEFT JOIN devoirs_rendre dr ON dr.id_devoir = d.id_devoir 
                          AND dr.id_eleve = ?
                      WHERE d.niveau_etude = ?
                        AND d.statut = 'publié'
                      ORDER BY 
                        CASE 
                            WHEN dr.id_devoir_rendre IS NULL THEN 1
                            WHEN dr.statut IN ('rendu', 'en_attente', 'en_retard') THEN 2
                            WHEN dr.statut = 'noté' THEN 3
                            ELSE 4
                        END,
                        d.date_limite ASC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$id_eleve, $id_eleve, $niveau_etude]);
            $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $devoirs_formates = [];
            foreach ($devoirs as $devoir) {
                // Calculer les jours restants
                $date_limite = new DateTime($devoir['date_limite']);
                $date_actuelle = new DateTime();
                $jours_restants = $date_actuelle->diff($date_limite)->days;
                $est_en_retard = $date_actuelle > $date_limite;
                
                $devoirs_formates[] = [
                    'id_devoir' => $devoir['id_devoir'],
                    'titre_devoir' => $devoir['titre_devoir'],
                    'description_devoir' => $devoir['description_devoir'],
                    'enonce_devoir' => $devoir['enonce_devoir'],
                    'fichier_enonce' => $devoir['fichier_enonce'],
                    'date_limite' => date('d/m/Y', strtotime($devoir['date_limite'])),
                    'date_limite_raw' => $devoir['date_limite'],
                    'jours_restants' => $est_en_retard ? 0 : $jours_restants,
                    'est_en_retard' => $est_en_retard,
                    'note_max' => $devoir['note_max'],
                    'type_devoir' => $devoir['type_devoir'],
                    'nom_matiere' => $devoir['nom_matiere'],
                    'id_matiere' => $devoir['id_matiere'],
                    'professeur' => $devoir['professeur'],
                    'statut_global' => $devoir['statut_global'],
                    'id_devoir_rendre' => $devoir['id_devoir_rendre'],
                    'date_rendu' => $devoir['date_rendu'] ? date('d/m/Y', strtotime($devoir['date_rendu'])) : null,
                    'date_rendu_raw' => $devoir['date_rendu'],
                    'note_obtenue' => $devoir['note_obtenue'],
                    'statut_rendu' => $devoir['statut_rendu'],
                    'commentaire_professeur' => $devoir['commentaire_professeur'],
                    'type_devoir_text' => match($devoir['type_devoir']) {
                        'contrôle' => 'Contrôle',
                        'devoir_maison' => 'Devoir maison',
                        'exercice' => 'Exercice',
                        'projet' => 'Projet',
                        default => 'Devoir'
                    }
                ];
            }
            
            // Compter les devoirs par statut
            $stats = [
                'en_cours' => 0,
                'rendus' => 0,
                'corriges' => 0,
                'moyenne' => 0
            ];
            
            $total_notes = 0;
            $nb_notes = 0;
            
            foreach ($devoirs_formates as $devoir) {
                if ($devoir['statut_global'] === 'en_cours') {
                    $stats['en_cours']++;
                } elseif ($devoir['statut_global'] === 'rendu') {
                    $stats['rendus']++;
                } elseif ($devoir['statut_global'] === 'corrige') {
                    $stats['corriges']++;
                    if ($devoir['note_obtenue']) {
                        $total_notes += $devoir['note_obtenue'];
                        $nb_notes++;
                    }
                }
            }
            
            if ($nb_notes > 0) {
                $stats['moyenne'] = round($total_notes / $nb_notes, 2);
            }
            
            echo json_encode([
                'success' => true,
                'devoirs' => $devoirs_formates,
                'stats' => $stats
            ]);
            exit;
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la récupération des devoirs',
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    // ACTION: Télécharger un fichier de devoir
    if (isset($_GET['action']) && $_GET['action'] === 'telecharger_fichier') {
        try {
            // Récupérer les données JSON envoyées
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            
            $cheminFichier = $data['fichier'] ?? '';
            $nomFichier = $data['nom_fichier'] ?? 'fichier';
            $idDevoir = $data['id_devoir'] ?? 0;
            
            // Log pour debug
            error_log("Tentative de téléchargement: " . $cheminFichier);
            
            // Sécuriser le chemin (empêcher les attaques path traversal)
            $cheminFichier = str_replace(['../', '..\\', '\\'], '', $cheminFichier);
            
            // Nettoyer le chemin
            $cheminFichier = ltrim($cheminFichier, './');
            
            // Chemin complet du fichier
            $cheminComplet = __DIR__ . '/' . $cheminFichier;
            
            error_log("Chemin complet: " . $cheminComplet);
            
            // Vérifier que le fichier existe
            if (!file_exists($cheminComplet)) {
                error_log("Fichier non trouvé: " . $cheminComplet);
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => 'Fichier non trouvé',
                    'path' => $cheminFichier
                ]);
                exit;
            }
            
            // Vérifier que c'est bien un fichier (pas un dossier)
            if (!is_file($cheminComplet)) {
                error_log("Ce n'est pas un fichier: " . $cheminComplet);
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Chemin invalide'
                ]);
                exit;
            }
            
            // Vérifier que le fichier est lisible
            if (!is_readable($cheminComplet)) {
                error_log("Fichier non lisible: " . $cheminComplet);
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'error' => 'Fichier non accessible'
                ]);
                exit;
            }
            
            // Déterminer le type MIME
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $cheminComplet);
            finfo_close($finfo);
            
            // Si le type MIME n'est pas détecté, utiliser un type générique
            if (!$mimeType) {
                $mimeType = 'application/octet-stream';
            }
            
            // Log succès
            error_log("Téléchargement réussi: " . $nomFichier);
            
            // Nettoyer tout buffer de sortie précédent
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            // Définir les en-têtes pour forcer le téléchargement
            header('Content-Type: ' . $mimeType);
            header('Content-Disposition: attachment; filename="' . basename($nomFichier) . '"');
            header('Content-Length: ' . filesize($cheminComplet));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Lire et envoyer le fichier
            readfile($cheminComplet);
            exit;
            
        } catch (Exception $e) {
            error_log("Erreur téléchargement: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Erreur serveur lors du téléchargement',
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    // ACTION: Soumettre un devoir
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'soumettre_devoir') {
        try {
            $id_eleve = $_SESSION['user_id'];
            $id_devoir = $_POST['id_devoir'] ?? null;
            $commentaire = $_POST['commentaire'] ?? '';
            $est_modification = isset($_POST['est_modification']) && $_POST['est_modification'] === '1';
            $id_devoir_rendre = $_POST['id_devoir_rendre'] ?? null;
            
            if (!$id_devoir) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID du devoir manquant'
                ]);
                exit;
            }
            
            // Récupérer les informations du devoir
            $query_devoir = "SELECT d.*, e.niveau_etude 
                            FROM devoir d, eleve e
                            WHERE d.id_devoir = ? AND e.id_eleve = ?";
            $stmt_devoir = $pdo->prepare($query_devoir);
            $stmt_devoir->execute([$id_devoir, $id_eleve]);
            $devoir = $stmt_devoir->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Devoir introuvable'
                ]);
                exit;
            }
            
            // Gérer l'upload du fichier
            $fichier_rendu = null;
            if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/devoirs_rendus/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
                $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                
                if (!in_array(strtolower($file_extension), $allowed_extensions)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Type de fichier non autorisé. Formats acceptés : PDF, DOC, DOCX, JPG, PNG, JPEG'
                    ]);
                    exit;
                }
                
                // Vérifier la taille (max 10MB)
                if ($_FILES['fichier']['size'] > 10 * 1024 * 1024) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Fichier trop volumineux. Taille maximale : 10MB'
                    ]);
                    exit;
                }
                
                $file_name = $id_eleve . '_' . $id_devoir . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['fichier']['tmp_name'], $file_path)) {
                    $fichier_rendu = $file_path;
                }
            }
            
            if (!$fichier_rendu && !$est_modification) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Erreur lors de l\'upload du fichier'
                ]);
                exit;
            }
            
            $date_actuelle = date('Y-m-d H:i:s');
            $date_limite = new DateTime($devoir['date_limite']);
            $date_rendu = new DateTime($date_actuelle);
            $est_en_retard = $date_rendu > $date_limite;
            $statut = $est_en_retard ? 'en_retard' : 'rendu';
            
            // Si c'est une modification
            if ($est_modification && $id_devoir_rendre) {
                // Vérifier que le devoir rendu appartient bien à cet élève
                $query_check = "SELECT fichier_rendu, date_rendu FROM devoirs_rendre 
                               WHERE id_devoir_rendre = ? AND id_eleve = ?";
                $stmt_check = $pdo->prepare($query_check);
                $stmt_check->execute([$id_devoir_rendre, $id_eleve]);
                $devoir_existant = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$devoir_existant) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Devoir rendu introuvable'
                    ]);
                    exit;
                }
                
                // Vérifier le délai de 24h
                $date_rendu_existant = new DateTime($devoir_existant['date_rendu']);
                $maintenant = new DateTime();
                $diff_heures = ($maintenant->getTimestamp() - $date_rendu_existant->getTimestamp()) / 3600;
                
                if ($diff_heures > 24) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Délai de modification dépassé. Vous ne pouvez modifier un devoir que dans les 24 heures suivant sa soumission.'
                    ]);
                    exit;
                }
                
                // Supprimer l'ancien fichier
                if ($devoir_existant['fichier_rendu'] && file_exists($devoir_existant['fichier_rendu'])) {
                    unlink($devoir_existant['fichier_rendu']);
                }
                
                // Mise à jour du devoir existant
                $query_update = "UPDATE devoirs_rendre 
                                SET fichier_rendu = ?,
                                    date_rendu = ?,
                                    statut = ?
                                WHERE id_devoir_rendre = ? AND id_eleve = ?";
                
                $stmt_update = $pdo->prepare($query_update);
                $result = $stmt_update->execute([
                    $fichier_rendu,
                    $date_actuelle,
                    $statut,
                    $id_devoir_rendre,
                    $id_eleve
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Votre devoir a été modifié avec succès !'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erreur lors de la modification'
                    ]);
                }
            } else {
                // Vérifier si l'élève n'a pas déjà rendu ce devoir
                $query_check = "SELECT id_devoir_rendre FROM devoirs_rendre 
                               WHERE id_devoir = ? AND id_eleve = ?";
                $stmt_check = $pdo->prepare($query_check);
                $stmt_check->execute([$id_devoir, $id_eleve]);
                
                if ($stmt_check->fetch()) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Vous avez déjà rendu ce devoir. Utilisez le bouton "Modifier" pour le mettre à jour.'
                    ]);
                    exit;
                }
                
                // Insertion d'un nouveau devoir rendu
                $query_insert = "INSERT INTO devoirs_rendre (
                                    id_devoir, 
                                    id_eleve, 
                                    titre_devoir,
                                    description_devoir,
                                    enonce_devoir,
                                    fichier_enonce,
                                    fichier_rendu,
                                    date_limite,
                                    date_rendu,
                                    note_max,
                                    id_matiere,
                                    id_professeur,
                                    niveau_etude,
                                    type_devoir,
                                    statut
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $pdo->prepare($query_insert);
                $result = $stmt_insert->execute([
                    $id_devoir,
                    $id_eleve,
                    $devoir['titre_devoir'],
                    $devoir['description_devoir'],
                    $devoir['enonce_devoir'],
                    $devoir['fichier_enonce'],
                    $fichier_rendu,
                    $devoir['date_limite'],
                    $date_actuelle,
                    $devoir['note_max'],
                    $devoir['id_matiere'],
                    $devoir['id_professeur'],
                    $devoir['niveau_etude'],
                    $devoir['type_devoir'],
                    $statut
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Votre devoir a été soumis avec succès !'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erreur lors de la soumission'
                    ]);
                }
            }
            exit;
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la soumission du devoir',
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Devoirs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="overlay" id="overlay"></div>
    <aside class="sidebar" id="sidebar">
        <div class="logo-container">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="logo-text">
                <h2>EduPlatform</h2>
                <p>Cours de Soutien</p>
            </div>
        </div>
       <nav>
            <a href="tableau-de-bord-prof.php" class="menu-item">
                   <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
              <a href="cours-prof.php" class="menu-item">
                 <i class="fas fa-book-open"></i>
                <span>Mes matières</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-pencil"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="emploi-du-temps-prof.php" class="menu-item">
                <i class="fas fa-credit-card"></i>
                <span>Emploi du temps</span>
            </a>
          
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
        <a href="#" class="menu-item logout-btn" id="logoutBtn" style="margin-top: 40px;">
    <i class="fas fa-sign-out-alt"></i>
    <span>Déconnexion</span>
</a>
    </aside>
   <?php require_once './comon/header.php'; ?>
    <div class="notification-popup" id="notificationPopup">
        <div class="notification-header">
            <h3>Notifications</h3>
            <span class="mark-read-btn">Tout marquer lu</span>
        </div>
        <div class="notification-list">
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(79, 124, 255, 0.1); color: #4F7CFF;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="notification-content">
                    <h4>Nouveau devoir disponible</h4>
                    <p>Mathématiques - Exercices sur les dérivées</p>
                    <span class="notification-time">Il y a 2 jours</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir à rendre</h4>
                    <p>Votre devoir de Français est à rendre demain</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Rappel de devoir</h4>
                    <p>Vous avez un devoir de Physique à rendre dans 3 jours</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir corrigé</h4>
                    <p>Votre devoir d'Histoire a été corrigé</p>
                    <span class="notification-time">Il y a 5 jours</span>
                </div>
            </div>
        </div>
    </div>
 
 
  <!-- Popup pour rendre un devoir -->
<div class="rendre-devoir-popup" id="rendreDevoirPopup">
    <div class="rendre-devoir-header">
        <h3>Rendre le devoir</h3>
        <i class="fas fa-times rendre-devoir-close" id="rendreDevoirClose"></i>
    </div>
    <div class="rendre-devoir-content">
        <div class="rendre-devoir-section">
            <h4 id="devoirPopupTitle">Titre du devoir</h4>
            <p class="text-gray-600 mb-4" id="devoirPopupMatiere">Matière - Type</p>
        </div>
       
        <div class="rendre-devoir-section">
            <h4>Fichier à rendre</h4>
            <div class="upload-zone" id="uploadZone">
                <div class="upload-icon">
                    <i class="fas fa-cloud-upload-alt"></i>
                </div>
                <div class="upload-text">Glissez votre fichier ici</div>
                <div class="upload-subtext">ou cliquez pour parcourir (Max: 10MB)</div>
                <input type="file" id="fileInput" class="d-none" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            </div>
            <div class="file-list" id="fileList" style="display: none;"></div>
        </div>
    </div>
    <div class="rendre-devoir-footer">
        <button class="rendre-devoir-btn rendre-devoir-btn-cancel" id="rendreDevoirCancel">Annuler</button>
        <button class="rendre-devoir-btn rendre-devoir-btn-submit" id="rendreDevoirSubmit">
            <i class="fas fa-check"></i> Soumettre
        </button>
    </div>
</div>

<main class="main-content" id="mainContent">
    <div class="page-header">
        <h1>📚 Mes Devoirs</h1>
        <p>Gérez vos devoirs et travaux à rendre</p>
    </div>
    
    <!-- Statistiques des devoirs -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card card-blue">
                <div class="stat-header">
                    <div class="stat-title">Devoirs en cours</div>
                    <div class="stat-icon" style="background: rgba(79, 124, 255, 0.1); color: #4F7CFF;">
                        <i class="fas fa-pencil-alt"></i>
                    </div>
                </div>
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card card-green">
                <div class="stat-header">
                    <div class="stat-title">Devoirs rendus</div>
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card card-purple">
                <div class="stat-header">
                    <div class="stat-title">Devoirs corrigés</div>
                    <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card card-yellow">
                <div class="stat-header">
                    <div class="stat-title">Moyenne générale</div>
                    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value">0.0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtres des devoirs -->
    <div class="filter-tabs">
        <div class="filter-tab active" data-filter="en-cours">En cours (0)</div>
        <div class="filter-tab" data-filter="rendus">Rendus (0)</div>
        <div class="filter-tab" data-filter="corriges">Corrigés (0)</div>
    </div>
    
    <!-- Section Devoirs en cours -->
    <div class="filter-content active" id="devoirs-en-cours">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
    
    <!-- Section Devoirs rendus -->
    <div class="filter-content" id="devoirs-rendus">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
    
    <!-- Section Devoirs corrigés -->
    <div class="filter-content" id="devoirs-corriges">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
</main>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>   
   <script src="assets/javascript/logout.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
    // Variables globales
    let devoirsData = {
        en_cours: [],
        rendus: [],
        corriges: []
    };
    let devoirActuel = null;
    let selectedFiles = [];
    
    // Éléments DOM
    const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
    const rendreDevoirClose = document.getElementById('rendreDevoirClose');
    const rendreDevoirCancel = document.getElementById('rendreDevoirCancel');
    const rendreDevoirSubmit = document.getElementById('rendreDevoirSubmit');
    const devoirPopupTitle = document.getElementById('devoirPopupTitle');
    const uploadZone = document.getElementById('uploadZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const overlay = document.getElementById('overlay');
    
    // Vérifier que les éléments essentiels existent
    if (!rendreDevoirPopup || !rendreDevoirSubmit || !uploadZone || !fileInput || !fileList || !overlay) {
        console.error('Certains éléments DOM requis sont manquants');
        return;
    }
    
    // Charger les devoirs au démarrage
    chargerDevoirs();
    
    // Fonction pour charger les devoirs
    function chargerDevoirs() {
        fetch('?action=charger_devoirs')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    classifierDevoirs(data.devoirs);
                    afficherStatistiques(data.stats);
                    afficherDevoirs();
                } else {
                    console.error('Erreur:', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
            });
    }
    
    // Classifier les devoirs par statut
    function classifierDevoirs(devoirs) {
        devoirsData.en_cours = [];
        devoirsData.rendus = [];
        devoirsData.corriges = [];
        
        devoirs.forEach(devoir => {
            if (devoir.statut_global === 'en_cours') {
                devoirsData.en_cours.push(devoir);
            } else if (devoir.statut_global === 'rendu') {
                devoirsData.rendus.push(devoir);
            } else if (devoir.statut_global === 'corrige') {
                devoirsData.corriges.push(devoir);
            }
        });
    }
    
    // Afficher les statistiques
    function afficherStatistiques(stats) {
        document.querySelector('.stat-card.card-blue .stat-value').textContent = stats.en_cours;
        document.querySelector('.stat-card.card-green .stat-value').textContent = stats.rendus;
        document.querySelector('.stat-card.card-purple .stat-value').textContent = stats.corriges;
        document.querySelector('.stat-card.card-yellow .stat-value').textContent = stats.moyenne.toFixed(1);
        
        // Mettre à jour les compteurs dans les onglets
        document.querySelector('[data-filter="en-cours"]').textContent = `En cours (${stats.en_cours})`;
        document.querySelector('[data-filter="rendus"]').textContent = `Rendus (${stats.rendus})`;
        document.querySelector('[data-filter="corriges"]').textContent = `Corrigés (${stats.corriges})`;
    }
    
    // Afficher les devoirs dans les containers
    function afficherDevoirs() {
        afficherDevoirsEnCours();
        afficherDevoirsRendus();
        afficherDevoirsCorriges();
    }
    
    // Calculer si modification possible (moins de 24h après rendu)
    function peutModifier(dateRendu) {
        if (!dateRendu) return false;
        
        // Convertir la date de rendu (format: dd/mm/yyyy)
        const parts = dateRendu.split('/');
        const dateRenduObj = new Date(parts[2], parts[1] - 1, parts[0]);
        const maintenant = new Date();
        const diffHeures = (maintenant - dateRenduObj) / (1000 * 60 * 60);
        
        return diffHeures <= 24;
    }
    
    // Afficher les devoirs en cours
    function afficherDevoirsEnCours() {
        const container = document.getElementById('devoirs-en-cours');
        container.innerHTML = '';
        
        if (devoirsData.en_cours.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir en cours</p>';
            return;
        }
        
        devoirsData.en_cours.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'en_cours');
            container.appendChild(card);
        });
    }
    
    // Afficher les devoirs rendus
    function afficherDevoirsRendus() {
        const container = document.getElementById('devoirs-rendus');
        container.innerHTML = '';
        
        if (devoirsData.rendus.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir rendu</p>';
            return;
        }
        
        devoirsData.rendus.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'rendu');
            container.appendChild(card);
        });
    }
    
    // Afficher les devoirs corrigés
    function afficherDevoirsCorriges() {
        const container = document.getElementById('devoirs-corriges');
        container.innerHTML = '';
        
        if (devoirsData.corriges.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir corrigé</p>';
            return;
        }
        
        devoirsData.corriges.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'corrige');
            container.appendChild(card);
        });
    }
    
    // Créer une card de devoir
    function creerCardDevoir(devoir, type) {
        const card = document.createElement('div');
        card.className = 'devoir-card';
        
        let statutBadge = '';
        let actions = '';
        let infoSupp = '';
        
        if (type === 'en_cours') {
            statutBadge = '<div class="devoir-status status-en-cours">À rendre</div>';
            
            const jourTexte = devoir.jours_restants > 1 ? 'jours' : 'jour';
            const jourCouleur = devoir.jours_restants <= 2 ? '#ef4444' : '#06b6d4';
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-day" style="color: #f59e0b;"></i>
                        <span>À rendre le ${devoir.date_limite}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-clock" style="color: ${jourCouleur};"></i>
                        <span>${devoir.est_en_retard ? 'En retard' : `Il reste ${devoir.jours_restants} ${jourTexte}`}</span>
                    </div>
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-rendre" data-devoir-id="${devoir.id_devoir}">
                        <i class="fas fa-upload"></i> Rendre le devoir
                    </button>
                </div>
            `;
        } else if (type === 'rendu') {
            statutBadge = '<div class="devoir-status status-rendu">Rendu</div>';
            
            const modificationPossible = peutModifier(devoir.date_rendu);
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Rendu le ${devoir.date_rendu}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-hourglass-half" style="color: #f59e0b;"></i>
                        <span>En attente de correction</span>
                    </div>
                    ${!modificationPossible ? `
                    <div class="devoir-info-item">
                        <i class="fas fa-lock" style="color: #ef4444;"></i>
                        <span style="color: #ef4444;">Modification impossible (délai de 24h dépassé)</span>
                    </div>
                    ` : ''}
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    ${modificationPossible ? `
                    <button class="devoir-action-btn action-modifier" data-devoir-id="${devoir.id_devoir}" data-id-rendre="${devoir.id_devoir_rendre}">
                        <i class="fas fa-edit"></i> Modifier
                    </button>
                    ` : `
                    <button class="devoir-action-btn" disabled style="opacity: 0.5; cursor: not-allowed;">
                        <i class="fas fa-lock"></i> Modification impossible
                    </button>
                    `}
                </div>
            `;
        } else if (type === 'corrige') {
            statutBadge = '<div class="devoir-status status-corrige">Corrigé</div>';
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Corrigé le ${devoir.date_rendu}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-star" style="color: #f59e0b;"></i>
                        <span>Note: ${devoir.note_obtenue}/${devoir.note_max}</span>
                    </div>
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir la correction
                    </button>
                </div>
            `;
        }
        
        // Section fichiers joints
        let fichierSection = '';
        if (devoir.fichier_enonce) {
            const fichiers = devoir.fichier_enonce.split(',');
            fichierSection = `
                <div class="devoir-attachments">
                    <div class="attachment-title">
                        <i class="fas fa-paperclip"></i>
                        Fichiers joints
                    </div>
                    <div class="attachment-list">
                        ${fichiers.map(fichier => creerFichierJoint(fichier.trim(), devoir.id_devoir)).join('')}
                    </div>
                </div>
            `;
        }
        
        card.innerHTML = `
            <div class="devoir-header-main">
                <div>
                    <div class="devoir-title">${htmlEscape(devoir.titre_devoir)}</div>
                    <div class="devoir-matiere">${htmlEscape(devoir.nom_matiere)} - ${devoir.type_devoir_text}</div>
                </div>
                ${statutBadge}
            </div>
            <div class="devoir-description">
                <p>${htmlEscape(devoir.description_devoir || 'Aucune description')}</p>
            </div>
            ${fichierSection}
            ${infoSupp}
            ${actions}
        `;
        
        // Attacher les événements
        const btnRendre = card.querySelector('.action-rendre');
        const btnModifier = card.querySelector('.action-modifier');
        
        if (btnRendre) {
            btnRendre.addEventListener('click', () => ouvrirPopupRendre(devoir));
        }
        
        if (btnModifier) {
            btnModifier.addEventListener('click', () => {
                const idDevoirRendre = btnModifier.dataset.idRendre;
                ouvrirPopupRendre(devoir, true, idDevoirRendre);
            });
        }
        
        return card;
    }
    
    // Créer un élément fichier joint
    function creerFichierJoint(fichier, idDevoir) {
        const extension = fichier.split('.').pop().toLowerCase();
        let iconClass = 'fas fa-file-alt';
        let iconType = 'pdf';
        
        if (['pdf'].includes(extension)) {
            iconClass = 'fas fa-file-pdf';
            iconType = 'pdf';
        } else if (['doc', 'docx'].includes(extension)) {
            iconClass = 'fas fa-file-word';
            iconType = 'doc';
        } else if (['jpg', 'jpeg', 'png', 'gif'].includes(extension)) {
            iconClass = 'fas fa-file-image';
            iconType = 'image';
        }
        
        const fileName = fichier.split('/').pop();
        
        return `
            <div class="attachment-item">
                <div class="attachment-info">
                    <div class="attachment-icon ${iconType}">
                        <i class="${iconClass}"></i>
                    </div>
                    <div class="attachment-details">
                        <div class="attachment-name">${htmlEscape(fileName)}</div>
                    </div>
                </div>
                <button class="attachment-download" data-fichier="${htmlEscape(fichier)}" data-nom-fichier="${htmlEscape(fileName)}" data-id-devoir="${idDevoir}">
                    <i class="fas fa-download"></i>
                    Télécharger
                </button>
            </div>
        `;
    }
    
    // Fonction pour télécharger un fichier via AJAX
    window.telechargerFichier = function(fichier, nomFichier, idDevoir) {
        console.log('Tentative de téléchargement:', fichier);
        
        // Créer un élément de chargement
        const loader = document.createElement('div');
        loader.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 20px 40px;
            border-radius: 10px;
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 15px;
        `;
        loader.innerHTML = `
            <i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i>
            <span style="font-size: 16px;">Téléchargement en cours...</span>
        `;
        document.body.appendChild(loader);
        
        // Envoyer la requête pour télécharger
        fetch('?action=telecharger_fichier', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                fichier: fichier,
                nom_fichier: nomFichier,
                id_devoir: idDevoir
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur lors du téléchargement');
            }
            return response.blob();
        })
        .then(blob => {
            // Créer un lien de téléchargement
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            a.download = nomFichier;
            document.body.appendChild(a);
            a.click();
            
            // Nettoyer
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            document.body.removeChild(loader);
            
            // Afficher un message de succès
            const successMsg = document.createElement('div');
            successMsg.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #10b981;
                color: white;
                padding: 15px 25px;
                border-radius: 8px;
                z-index: 10000;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                display: flex;
                align-items: center;
                gap: 10px;
                animation: slideIn 0.3s ease;
            `;
            successMsg.innerHTML = `
                <i class="fas fa-check-circle" style="font-size: 20px;"></i>
                <span>Fichier téléchargé avec succès !</span>
            `;
            document.body.appendChild(successMsg);
            
            setTimeout(() => {
                successMsg.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    if (document.body.contains(successMsg)) {
                        document.body.removeChild(successMsg);
                    }
                }, 300);
            }, 3000);
        })
        .catch(error => {
            console.error('Erreur téléchargement:', error);
            document.body.removeChild(loader);
            
            // Afficher un message d'erreur
            const errorMsg = document.createElement('div');
            errorMsg.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #ef4444;
                color: white;
                padding: 15px 25px;
                border-radius: 8px;
                z-index: 10000;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                display: flex;
                align-items: center;
                gap: 10px;
            `;
            errorMsg.innerHTML = `
                <i class="fas fa-exclamation-circle" style="font-size: 20px;"></i>
                <span>Erreur lors du téléchargement</span>
            `;
            document.body.appendChild(errorMsg);
            
            setTimeout(() => {
                if (document.body.contains(errorMsg)) {
                    document.body.removeChild(errorMsg);
                }
            }, 3000);
        });
    };
    
    // Délégation d'événements pour les boutons de téléchargement
    document.addEventListener('click', function(e) {
        const downloadBtn = e.target.closest('.attachment-download');
        if (downloadBtn) {
            e.preventDefault();
            const fichier = downloadBtn.dataset.fichier;
            const nomFichier = downloadBtn.dataset.nomFichier;
            const idDevoir = downloadBtn.dataset.idDevoir;
            
            window.telechargerFichier(fichier, nomFichier, idDevoir);
        }
    });
    
    // Ouvrir le popup pour rendre un devoir
    function ouvrirPopupRendre(devoir, estModification = false, idDevoirRendre = null) {
        devoirActuel = devoir;
        
        if (devoirPopupTitle) {
            devoirPopupTitle.textContent = devoir.titre_devoir;
        }
        
        const devoirPopupMatiere = document.getElementById('devoirPopupMatiere');
        if (devoirPopupMatiere) {
            devoirPopupMatiere.textContent = `${devoir.nom_matiere} - ${devoir.type_devoir_text}`;
        }
        
        // Réinitialiser le formulaire
        resetFileUpload();
        
        // Si c'est une modification, charger les données existantes
        if (estModification && idDevoirRendre) {
            if (rendreDevoirSubmit) {
                rendreDevoirSubmit.innerHTML = '<i class="fas fa-edit"></i> Modifier';
                rendreDevoirSubmit.dataset.modification = 'true';
                rendreDevoirSubmit.dataset.idDevoirRendre = idDevoirRendre;
            }
            
            // Afficher un message indiquant qu'il s'agit d'une modification
            const modifMessage = document.createElement('div');
            modifMessage.id = 'modificationInfo';
            modifMessage.style.cssText = `
                background: #fef3c7;
                border-left: 4px solid #f59e0b;
                padding: 12px 16px;
                border-radius: 8px;
                margin-bottom: 16px;
                font-size: 14px;
                color: #92400e;
                display: flex;
                align-items: center;
                gap: 10px;
            `;
            modifMessage.innerHTML = `
                <i class="fas fa-info-circle" style="color: #f59e0b;"></i>
                <span>Vous modifiez un devoir déjà rendu. Le nouveau fichier remplacera l'ancien.</span>
            `;
            
            // Insérer le message au début du contenu
            const firstSection = document.querySelector('.rendre-devoir-section');
            if (firstSection && !document.getElementById('modificationInfo')) {
                firstSection.parentNode.insertBefore(modifMessage, firstSection);
            }
        } else {
            if (rendreDevoirSubmit) {
                rendreDevoirSubmit.innerHTML = '<i class="fas fa-check"></i> Soumettre';
                rendreDevoirSubmit.dataset.modification = 'false';
                delete rendreDevoirSubmit.dataset.idDevoirRendre;
            }
            
            // Supprimer le message de modification s'il existe
            const modifMessage = document.getElementById('modificationInfo');
            if (modifMessage) {
                modifMessage.remove();
            }
        }
        
        if (rendreDevoirPopup) {
            rendreDevoirPopup.classList.add('active');
        }
        if (overlay) {
            overlay.classList.add('active');
        }
    }
    
    // Fermer le popup
    function fermerPopupRendre() {
        if (rendreDevoirPopup) {
            rendreDevoirPopup.classList.remove('active');
        }
        if (overlay) {
            overlay.classList.remove('active');
        }
        resetFileUpload();
        devoirActuel = null;
        
        // Supprimer le message de modification
        const modifMessage = document.getElementById('modificationInfo');
        if (modifMessage) {
            modifMessage.remove();
        }
    }
    
    if (rendreDevoirClose) {
        rendreDevoirClose.addEventListener('click', fermerPopupRendre);
    }
    if (rendreDevoirCancel) {
        rendreDevoirCancel.addEventListener('click', fermerPopupRendre);
    }
    
    // Gestion de l'upload
    if (uploadZone && fileInput) {
        uploadZone.addEventListener('click', () => fileInput.click());
        
        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });
        
        uploadZone.addEventListener('dragleave', () => {
            uploadZone.classList.remove('dragover');
        });
        
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelection(files);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelection(e.target.files);
            }
        });
    }
    
    // Gérer la sélection de fichiers
    function handleFileSelection(files) {
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            // Vérifier la taille (max 10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert(`Le fichier "${file.name}" est trop volumineux. Taille maximale : 10MB`);
                continue;
            }
            
            // Vérifier le type
            const allowedTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'image/jpeg',
                'image/jpg',
                'image/png'
            ];
            
            if (!allowedTypes.includes(file.type)) {
                alert(`Type de fichier non autorisé pour "${file.name}". Formats acceptés : PDF, DOC, DOCX, JPG, PNG, JPEG, GIF, BMP, TIFF`);
                continue;
            }
            
            selectedFiles.push(file);
            updateFileList();
        }
    }
    
    // Mettre à jour la liste des fichiers
    function updateFileList() {
        if (!fileList) return;
        
        fileList.innerHTML = '';
        
        selectedFiles.forEach((file, index) => {
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            
            const fileInfo = document.createElement('div');
            fileInfo.className = 'file-info';
            
            const fileIcon = document.createElement('div');
            fileIcon.className = 'file-icon';
            
            let iconClass = 'fas fa-file-alt';
            if (file.type.includes('pdf')) iconClass = 'fas fa-file-pdf';
            else if (file.type.includes('word') || file.type.includes('document')) iconClass = 'fas fa-file-word';
            else if (file.type.includes('image')) iconClass = 'fas fa-file-image';
            
            fileIcon.innerHTML = `<i class="${iconClass}"></i>`;
            
            const fileName = document.createElement('div');
            fileName.className = 'file-name';
            fileName.textContent = file.name;
            
            const fileRemove = document.createElement('div');
            fileRemove.className = 'file-remove';
            fileRemove.innerHTML = '<i class="fas fa-times"></i>';
            fileRemove.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                updateFileList();
            });
            
            fileInfo.appendChild(fileIcon);
            fileInfo.appendChild(fileName);
            fileItem.appendChild(fileInfo);
            fileItem.appendChild(fileRemove);
            fileList.appendChild(fileItem);
        });
        
        if (selectedFiles.length > 0) {
            fileList.style.display = 'block';
        } else {
            fileList.style.display = 'none';
        }
    }
    
    // Réinitialiser l'upload
    function resetFileUpload() {
        selectedFiles = [];
        if (fileInput) {
            fileInput.value = '';
        }
        updateFileList();
    }
    
    // Soumettre le devoir
    if (rendreDevoirSubmit) {
        rendreDevoirSubmit.addEventListener('click', function() {
            console.log('Bouton de soumission cliqué');
            
            if (!devoirActuel) {
                console.error('Aucun devoir actuel');
                return;
            }
            
            if (selectedFiles.length === 0) {
                alert('Veuillez sélectionner au moins un fichier à soumettre.');
                return;
            }
            
            const estModification = rendreDevoirSubmit.dataset.modification === 'true';
            const idDevoirRendre = rendreDevoirSubmit.dataset.idDevoirRendre;
            
            console.log('Est modification:', estModification);
            console.log('ID devoir:', devoirActuel.id_devoir);
            
            // Désactiver le bouton
            rendreDevoirSubmit.disabled = true;
            rendreDevoirSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
            
            // Créer le FormData
            const formData = new FormData();
            formData.append('action', 'soumettre_devoir');
            formData.append('id_devoir', devoirActuel.id_devoir);
            
            if (estModification && idDevoirRendre) {
                formData.append('est_modification', '1');
                formData.append('id_devoir_rendre', idDevoirRendre);
            }
            
            // Ajouter le fichier (on prend le premier)
            if (selectedFiles.length > 0) {
                formData.append('fichier', selectedFiles[0]);
            }
            
            console.log('Envoi de la requête...');
            
            // Envoyer via AJAX
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Réponse reçue:', response);
                return response.json();
            })
            .then(data => {
                console.log('Données reçues:', data);
                
                if (data.success) {
                    console.log('Succès! Message:', data.message);
                    
                    // Afficher le message de succès
                    afficherSuccesDevoir(data.message, estModification);
                    
                    // Fermer le popup
                    fermerPopupRendre();
                    
                    // Recharger les devoirs après 2 secondes
                    setTimeout(() => {
                        chargerDevoirs();
                    }, 2000);
                } else {
                    console.error('Erreur dans la réponse:', data.message);
                    alert(data.message || 'Erreur lors de la soumission');
                    rendreDevoirSubmit.disabled = false;
                    rendreDevoirSubmit.innerHTML = estModification ? '<i class="fas fa-edit"></i> Modifier' : '<i class="fas fa-check"></i> Soumettre';
                }
            })
            .catch(error => {
                console.error('Erreur catch:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
                rendreDevoirSubmit.disabled = false;
                rendreDevoirSubmit.innerHTML = estModification ? '<i class="fas fa-edit"></i> Modifier' : '<i class="fas fa-check"></i> Soumettre';
            });
        });
    } else {
        console.error('Bouton rendreDevoirSubmit introuvable!');
    }
    
    // Afficher le popup de succès
    function afficherSuccesDevoir(message, estModification = false) {
        // Créer le popup s'il n'existe pas
        let popup = document.getElementById('successDevoirPopup');
        
        if (!popup) {
            const popupHTML = `
                <div id="successDevoirPopup" class="response-popup">
                    <div class="response-popup-content success">
                        <div class="response-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="response-title" id="successDevoirTitle">Devoir soumis !</h3>
                        <p id="successDevoirMessage" class="response-message"></p>
                        <div id="successDevoirWarning" class="response-warning" style="display: none; background: #fef3c7; border-left: 4px solid #f59e0b; padding: 12px; border-radius: 8px; margin: 16px 0; color: #92400e; align-items: center; gap: 10px;">
                            <i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i>
                            <span>Attention : Vous avez 24 heures pour modifier votre devoir après sa soumission.</span>
                        </div>
                        <div class="response-countdown">
                            <i class="fas fa-sync-alt"></i>
                            Actualisation dans <span id="devoirCountdown">2</span>s...
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', popupHTML);
            popup = document.getElementById('successDevoirPopup');
        }
        
        const titleElement = document.getElementById('successDevoirTitle');
        const messageElement = document.getElementById('successDevoirMessage');
        const warningElement = document.getElementById('successDevoirWarning');
        const countdownElement = document.getElementById('devoirCountdown');
        
        // Changer le titre selon le type d'action
        titleElement.textContent = estModification ? 'Devoir modifié !' : 'Devoir soumis !';
        messageElement.textContent = message;
        
        // Afficher l'avertissement seulement si ce n'est PAS une modification
        if (!estModification) {
            warningElement.style.display = 'flex';
        } else {
            warningElement.style.display = 'none';
        }
        
        popup.classList.add('active');
        
        let secondes = 2;
        countdownElement.textContent = secondes;
        
        const interval = setInterval(() => {
            secondes--;
            countdownElement.textContent = secondes;
            
            if (secondes <= 0) {
                clearInterval(interval);
                popup.classList.remove('active');
            }
        }, 1000);
    }
    
    // Fonction helper pour échapper HTML
    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
    
    // Gestion des filtres
    const filterTabs = document.querySelectorAll('.filter-tab');
    const filterContents = document.querySelectorAll('.filter-content');
    
    filterTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            filterTabs.forEach(t => t.classList.remove('active'));
            filterContents.forEach(c => c.classList.remove('active'));
            tab.classList.add('active');
            const filterId = tab.getAttribute('data-filter');
            document.getElementById(`devoirs-${filterId}`).classList.add('active');
        });
    });
});

// Theme Toggle
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const body = document.body;

// Vérifier si localStorage est disponible
let currentTheme = 'light';
try {
    currentTheme = localStorage.getItem('theme') || 'light';
} catch (e) {
    console.warn('localStorage non disponible');
}

if (currentTheme === 'dark') {
    body.classList.add('dark-mode');
    if (themeIcon) themeIcon.className = 'fas fa-sun';
}

if (themeToggle) {
    themeToggle.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        if (body.classList.contains('dark-mode')) {
            if (themeIcon) themeIcon.className = 'fas fa-sun';
            try {
                localStorage.setItem('theme', 'dark');
            } catch (e) {
                console.warn('Impossible de sauvegarder le thème');
            }
        } else {
            if (themeIcon) themeIcon.className = 'fas fa-moon';
            try {
                localStorage.setItem('theme', 'light');
            } catch (e) {
                console.warn('Impossible de sauvegarder le thème');
            }
        }
    });
}

// Hamburger Menu
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

if (hamburger && sidebar && overlay) {
    hamburger.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });

    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        const notificationPopup = document.getElementById('notificationPopup');
        const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
        if (notificationPopup) notificationPopup.classList.remove('active');
        if (rendreDevoirPopup) rendreDevoirPopup.classList.remove('active');
    });
}

// Notification Popup
const notificationBtn = document.getElementById('notificationBtn');
const notificationPopup = document.getElementById('notificationPopup');

if (notificationBtn && notificationPopup) {
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationPopup.classList.toggle('active');
    });
    
    document.addEventListener('click', (e) => {
        if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
            notificationPopup.classList.remove('active');
        }
    });
}

// Mark notifications as read
const markReadBtn = document.querySelector('.mark-read-btn');
if (markReadBtn) {
    markReadBtn.addEventListener('click', () => {
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.classList.remove('unread');
        });
        const notificationBadge = document.querySelector('.notification-badge');
        if (notificationBadge) {
            notificationBadge.textContent = '0';
        }
    });
}

// Ajouter les animations CSS pour les messages
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>
</body>
</html>