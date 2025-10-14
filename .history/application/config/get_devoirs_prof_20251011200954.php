<?php

require_once './config/checksession.php';

header('Content-Type: application/json');
// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour accéder à cette ressource'
    ]);
    exit;
}

// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=eduplateforme;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
    exit;
}

$id_professeur = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        // Récupérer tous les devoirs du professeur
        $filter_status = $_GET['filter_status'] ?? '';
        $filter_type = $_GET['filter_type'] ?? '';
        $filter_niveau = $_GET['filter_niveau'] ?? '';
        
        $sql = "SELECT d.*, m.nom_matiere 
                FROM devoir d
                INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                WHERE d.id_professeur = :id_prof";
        
        $params = [':id_prof' => $id_professeur];
        
        if ($filter_status) {
            $sql .= " AND d.statut = :statut";
            $params[':statut'] = $filter_status;
        }
        
        if ($filter_type) {
            $sql .= " AND d.type_devoir = :type";
            $params[':type'] = $filter_type;
        }
        
        if ($filter_niveau) {
            $sql .= " AND d.niveau_etude = :niveau";
            $params[':niveau'] = $filter_niveau;
        }
        
        $sql .= " ORDER BY d.date_creation DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Pour chaque devoir, calculer les statistiques
        foreach ($devoirs as &$devoir) {
            // Compter les élèves qui ont rendu le devoir
            $stmt_rendus = $pdo->prepare("
                SELECT COUNT(DISTINCT id_eleve) as count_rendus
                FROM devoirs_rendre
                WHERE id_devoir = :id_devoir
            ");
            $stmt_rendus->execute([':id_devoir' => $devoir['id_devoir']]);
            $rendus = $stmt_rendus->fetch(PDO::FETCH_ASSOC);
            $devoir['submittedCount'] = (int)$rendus['count_rendus'];
            
            // Compter le nombre total d'élèves du même niveau d'étude
            $stmt_total = $pdo->prepare("
                SELECT COUNT(*) as total_eleves
                FROM eleve
                WHERE niveau_etude = :niveau_etude
                AND statut = 'actif'
            ");
            $stmt_total->execute([':niveau_etude' => $devoir['niveau_etude']]);
            $total = $stmt_total->fetch(PDO::FETCH_ASSOC);
            $devoir['totalStudents'] = (int)$total['total_eleves'];
            
            // Calculer le pourcentage
            if ($devoir['totalStudents'] > 0) {
                $devoir['progressPercent'] = round(($devoir['submittedCount'] / $devoir['totalStudents']) * 100);
            } else {
                $devoir['progressPercent'] = 0;
            }
        }
        
        echo json_encode([
            'success' => true,
            'devoirs' => $devoirs
        ]);
        break;
        
    case 'create':
        // Créer un nouveau devoir
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            INSERT INTO devoir (
                titre_devoir, description_devoir, enonce_devoir, 
                fichier_enonce, date_limite, note_max, 
                id_matiere, id_professeur, niveau_etude, 
                type_devoir, statut
            ) VALUES (
                :titre, :description, :enonce,
                :fichier, :date_limite, :note_max,
                :id_matiere, :id_professeur, :niveau_etude,
                :type_devoir, :statut
            )
        ");
        
        $result = $stmt->execute([
            ':titre' => $data['titre_devoir'],
            ':description' => $data['description_devoir'],
            ':enonce' => $data['enonce_devoir'] ?? $data['description_devoir'],
            ':fichier' => $data['fichier_enonce'] ?? null,
            ':date_limite' => $data['date_limite'],
            ':note_max' => $data['note_max'] ?? 20,
            ':id_matiere' => $data['id_matiere'],
            ':id_professeur' => $id_professeur,
            ':niveau_etude' => $data['niveau_etude'],
            ':type_devoir' => $data['type_devoir'],
            ':statut' => $data['statut']
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir créé avec succès',
                'id_devoir' => $pdo->lastInsertId()
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la création du devoir'
            ]);
        }
        break;
        
    case 'update':
        // Modifier un devoir existant
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Vérifier que le devoir appartient au professeur
        $stmt_check = $pdo->prepare("SELECT id_professeur FROM devoir WHERE id_devoir = :id");
        $stmt_check->execute([':id' => $data['id_devoir']]);
        $devoir_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if (!$devoir_check || $devoir_check['id_professeur'] != $id_professeur) {
            echo json_encode([
                'success' => false,
                'message' => 'Vous n\'avez pas l\'autorisation de modifier ce devoir'
            ]);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE devoir SET
                titre_devoir = :titre,
                description_devoir = :description,
                enonce_devoir = :enonce,
                date_limite = :date_limite,
                note_max = :note_max,
                id_matiere = :id_matiere,
                niveau_etude = :niveau_etude,
                type_devoir = :type_devoir,
                statut = :statut
            WHERE id_devoir = :id_devoir
        ");
        
        $result = $stmt->execute([
            ':titre' => $data['titre_devoir'],
            ':description' => $data['description_devoir'],
            ':enonce' => $data['enonce_devoir'] ?? $data['description_devoir'],
            ':date_limite' => $data['date_limite'],
            ':note_max' => $data['note_max'] ?? 20,
            ':id_matiere' => $data['id_matiere'],
            ':niveau_etude' => $data['niveau_etude'],
            ':type_devoir' => $data['type_devoir'],
            ':statut' => $data['statut'],
            ':id_devoir' => $data['id_devoir']
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir modifié avec succès'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la modification du devoir'
            ]);
        }
        break;
        
    case 'delete':
        // Supprimer un devoir
        $id_devoir = $_POST['id_devoir'] ?? null;
        
        if (!$id_devoir) {
            echo json_encode([
                'success' => false,
                'message' => 'ID du devoir manquant'
            ]);
            exit;
        }
        
        // Vérifier que le devoir appartient au professeur
        $stmt_check = $pdo->prepare("SELECT id_professeur FROM devoir WHERE id_devoir = :id");
        $stmt_check->execute([':id' => $id_devoir]);
        $devoir_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if (!$devoir_check || $devoir_check['id_professeur'] != $id_professeur) {
            echo json_encode([
                'success' => false,
                'message' => 'Vous n\'avez pas l\'autorisation de supprimer ce devoir'
            ]);
            exit;
        }
        
        // Supprimer le devoir (les devoirs_rendre seront supprimés en cascade)
        $stmt = $pdo->prepare("DELETE FROM devoir WHERE id_devoir = :id");
        $result = $stmt->execute([':id' => $id_devoir]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir supprimé avec succès'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la suppression du devoir'
            ]);
        }
        break;
        
    case 'get_matieres':
        // Récupérer les matières du professeur
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id_matiere, m.nom_matiere
            FROM matiere m
            INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
            WHERE pm.id_professeur = :id_prof
            AND pm.statut = 'actif'
            ORDER BY m.nom_matiere
        ");
        $stmt->execute([':id_prof' => $id_professeur]);
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'matieres' => $matieres
        ]);
        break;
        
    case 'get_niveaux':
        // Récupérer les niveaux d'étude disponibles
        $stmt = $pdo->query("
            SELECT DISTINCT niveau_etude
            FROM eleve
            WHERE statut = 'actif'
            ORDER BY niveau_etude
        ");
        $niveaux = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode([
            'success' => true,
            'niveaux' => $niveaux
        ]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Action non reconnue'
        ]);
        break;
}
?>