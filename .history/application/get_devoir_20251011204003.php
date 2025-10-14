<?php
require_once './config/cheksession.php';
checkUserType('professeur');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Liste des devoirs publiés
    if ($action === 'list') {
        $filter_type = $_GET['type'] ?? '';
        $filter_class = $_GET['class'] ?? '';
        $filter_status = $_GET['status'] ?? '';

        $sql = "SELECT 
                    d.id_devoir,
                    d.titre_devoir,
                    d.description_devoir,
                    d.date_creation,
                    d.date_limite,
                    d.note_max,
                    d.niveau_etude,
                    d.type_devoir,
                    d.statut,
                    d.fichier_enonce,
                    m.nom_matiere,
                    m.id_matiere,
                    COUNT(DISTINCT CASE WHEN dr.statut IN ('rendu', 'noté') THEN dr.id_devoir_rendre END) as rendus_count
                FROM devoir d
                INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir
                WHERE d.id_professeur = :id_professeur";

        $params = ['id_professeur' => $id_professeur];

        if ($filter_type) {
            $sql .= " AND d.type_devoir = :type";
            $params['type'] = $filter_type;
        }
        if ($filter_class) {
            $sql .= " AND d.niveau_etude LIKE :class";
            $params['class'] = "%$filter_class%";
        }
        if ($filter_status) {
            $sql .= " AND d.statut = :status";
            $params['status'] = $filter_status;
        }

        $sql .= " GROUP BY d.id_devoir ORDER BY d.date_creation DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculer le total d'élèves par niveau
        foreach ($devoirs as &$devoir) {
            $stmt_eleves = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id_eleve) as total_eleves
                FROM eleve e
                WHERE e.niveau_etude = :niveau AND e.statut = 'actif'
            ");
            $stmt_eleves->execute(['niveau' => $devoir['niveau_etude']]);
            $result = $stmt_eleves->fetch(PDO::FETCH_ASSOC);
            
            $devoir['total_eleves'] = $result['total_eleves'] ?? 0;
            $devoir['progression'] = $devoir['total_eleves'] > 0 
                ? round(($devoir['rendus_count'] / $devoir['total_eleves']) * 100) 
                : 0;

            // Mapper les types
            $typeMap = [
                'contrôle' => 'Contrôle',
                'devoir_maison' => 'Devoir maison',
                'exercice' => 'Exercice',
                'projet' => 'Projet'
            ];
            $devoir['type_label'] = $typeMap[$devoir['type_devoir']] ?? $devoir['type_devoir'];

            // Mapper les matières
            $matiereKeyMap = [
                'Mathématiques' => 'maths',
                'Physique-Chimie' => 'physique',
                'Sciences de la Vie et de la Terre' => 'svt',
                'Français' => 'francais',
                'Anglais' => 'anglais',
                'Histoire-Géographie' => 'histoire',
                'Philosophie' => 'philo',
                'Sport' => 'sport',
                'Informatique' => 'informatique',
                'Économie' => 'economie'
            ];
            $devoir['matiere_key'] = $matiereKeyMap[$devoir['nom_matiere']] ?? 'maths';
        }

        echo json_encode(['success' => true, 'devoirs' => $devoirs]);
    }
    
    // Liste des classes du professeur
    elseif ($action === 'classes') {
        $stmt = $pdo->prepare("
            SELECT DISTINCT d.niveau_etude
            FROM devoir d
            WHERE d.id_professeur = :id_professeur
            ORDER BY d.niveau_etude
        ");
        $stmt->execute(['id_professeur' => $id_professeur]);
        $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode(['success' => true, 'classes' => $classes]);
    }
    
    // Liste des matières du professeur
    elseif ($action === 'matieres') {
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id_matiere, m.nom_matiere
            FROM matiere m
            INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
            WHERE pm.id_professeur = :id_professeur AND pm.statut = 'actif'
            ORDER BY m.nom_matiere
        ");
        $stmt->execute(['id_professeur' => $id_professeur]);
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'matieres' => $matieres]);
    }
    
    // Récupérer un devoir spécifique
    elseif ($action === 'get' && isset($_GET['id'])) {
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom_matiere
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            WHERE d.id_devoir = :id AND d.id_professeur = :id_professeur
        ");
        $stmt->execute(['id' => $_GET['id'], 'id_professeur' => $id_professeur]);
        $devoir = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($devoir) {
            echo json_encode(['success' => true, 'devoir' => $devoir]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Devoir non trouvé']);
        }
    }
    
    // Télécharger un fichier (devoir publié ou rendu)
    elseif ($action === 'download' && isset($_GET['id']) && isset($_GET['type'])) {
        $type = $_GET['type']; // 'enonce' ou 'rendu'
        $id = $_GET['id'];
        
        if ($type === 'enonce') {
            $stmt = $pdo->prepare("
                SELECT fichier_enonce, titre_devoir
                FROM devoir
                WHERE id_devoir = :id AND id_professeur = :id_professeur
            ");
            $stmt->execute(['id' => $id, 'id_professeur' => $id_professeur]);
            $devoir = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($devoir && $devoir['fichier_enonce'] && file_exists($devoir['fichier_enonce'])) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($devoir['fichier_enonce']) . '"');
                readfile($devoir['fichier_enonce']);
                exit;
            }
        } 
        elseif ($type === 'rendu') {
            $stmt = $pdo->prepare("
                SELECT dr.fichier_rendu, dr.titre_devoir, e.nom_eleve, e.prenom_eleve
                FROM devoirs_rendre dr
                INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
                WHERE dr.id_devoir_rendre = :id AND dr.id_professeur = :id_professeur
            ");
            $stmt->execute(['id' => $id, 'id_professeur' => $id_professeur]);
            $rendu = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rendu && $rendu['fichier_rendu'] && file_exists($rendu['fichier_rendu'])) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($rendu['fichier_rendu']) . '"');
                readfile($rendu['fichier_rendu']);
                exit;
            }
        }
        
        echo json_encode(['success' => false, 'message' => 'Fichier non trouvé']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}