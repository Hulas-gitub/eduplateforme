<?php

require_once './config/check_session.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'professeur') {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté en tant que professeur'
    ]);
    exit;
}

$id_professeur = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$filter_type = $_GET['type'] ?? '';
$filter_class = $_GET['class'] ?? '';
$filter_status = $_GET['status'] ?? '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($action === 'list') {
        // Récupérer tous les devoirs publiés par le professeur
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
                    COUNT(DISTINCT dr.id_devoir_rendre) as rendus_count
                FROM devoir d
                INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir AND dr.statut IN ('rendu', 'noté')
                WHERE d.id_professeur = :id_professeur";

        $params = ['id_professeur' => $id_professeur];

        // Appliquer les filtres
        if (!empty($filter_type)) {
            $sql .= " AND d.type_devoir = :type";
            $params['type'] = $filter_type;
        }

        if (!empty($filter_class)) {
            $sql .= " AND d.niveau_etude LIKE :class";
            $params['class'] = "%$filter_class%";
        }

        if (!empty($filter_status)) {
            $sql .= " AND d.statut = :status";
            $params['status'] = $filter_status;
        }

        $sql .= " GROUP BY d.id_devoir ORDER BY d.date_creation DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Pour chaque devoir, calculer le nombre total d'élèves du niveau
        foreach ($devoirs as &$devoir) {
            // Compter les élèves du niveau concerné
            $stmt_eleves = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id_eleve) as total_eleves
                FROM eleve e
                WHERE e.niveau_etude = :niveau
                AND e.statut = 'actif'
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

            // Mapper les matières vers les clés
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

        echo json_encode([
            'success' => true,
            'devoirs' => $devoirs
        ]);

    } elseif ($action === 'classes') {
        // Récupérer les classes/niveaux du professeur
        $stmt = $pdo->prepare("
            SELECT DISTINCT d.niveau_etude
            FROM devoir d
            WHERE d.id_professeur = :id_professeur
            ORDER BY d.niveau_etude
        ");
        $stmt->execute(['id_professeur' => $id_professeur]);
        $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode([
            'success' => true,
            'classes' => $classes
        ]);

    } elseif ($action === 'get' && isset($_GET['id'])) {
        // Récupérer un devoir spécifique
        $stmt = $pdo->prepare("
            SELECT 
                d.*,
                m.nom_matiere
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            WHERE d.id_devoir = :id AND d.id_professeur = :id_professeur
        ");
        $stmt->execute([
            'id' => $_GET['id'],
            'id_professeur' => $id_professeur
        ]);
        $devoir = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($devoir) {
            echo json_encode([
                'success' => true,
                'devoir' => $devoir
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Devoir non trouvé'
            ]);
        }
    }

} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>