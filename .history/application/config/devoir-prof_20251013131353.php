<?php
require_once __DIR__ . './cheksession.php';



// Récupérer les matières et niveaux attribués au professeur
function getProfMatiereNiveau($pdo, $profId) {
    $stmt = $pdo->prepare("
        SELECT m.id_matiere, m.libelle_matiere, n.id_niveau, n.libelle_niveau
        FROM prof_matiere pm
        JOIN matiere m ON pm.id_matiere = m.id_matiere
        JOIN niveau_etude n ON pm.id_niveau = n.id_niveau
        WHERE pm.id_professeur = ?
    ");
    $stmt->execute([$profId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer les devoirs créés par le professeur (avec filtres)
function getDevoirsProf($pdo, $profId, $filters = []) {
    $baseQuery = "
        SELECT d.*
        FROM devoirs d
        JOIN prof_matiere pm ON d.id_matiere = pm.id_matiere AND d.id_niveau = pm.id_niveau
        WHERE pm.id_professeur = ?
    ";
    $params = [$profId];
    $conditions = [];

    if (!empty($filters['type'])) {
        $conditions[] = "d.type_devoir = ?";
        $params[] = $filters['type'];
    }
    if (!empty($filters['niveau'])) {
        $conditions[] = "d.id_niveau = ?";
        $params[] = $filters['niveau'];
    }
    if (!empty($filters['statut'])) {
        $conditions[] = "d.statut = ?";
        $params[] = $filters['statut'];
    }

    if (!empty($conditions)) {
        $baseQuery .= " AND " . implode(" AND ", $conditions);
    }

    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ajouter un devoir
function addDevoir($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO devoirs
        (titre, type_devoir, id_matiere, id_niveau, date_limite, bareme, description, statut, fichier, id_professeur)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['titre'],
        $data['type'],
        $data['matiere'],
        $data['niveau'],
        $data['date_limite'],
        $data['bareme'],
        $data['description'],
        $data['statut'],
        $data['fichier'],
        $data['id_professeur']
    ]);
}

// Modifier un devoir
function updateDevoir($pdo, $id, $data) {
    $stmt = $pdo->prepare("
        UPDATE devoirs
        SET titre = ?, type_devoir = ?, id_matiere = ?, id_niveau = ?, date_limite = ?, bareme = ?, description = ?, statut = ?, fichier = ?
        WHERE id_devoir = ?
    ");
    return $stmt->execute([
        $data['titre'],
        $data['type'],
        $data['matiere'],
        $data['niveau'],
        $data['date_limite'],
        $data['bareme'],
        $data['description'],
        $data['statut'],
        $data['fichier'],
        $id
    ]);
}

// Supprimer un devoir
function deleteDevoir($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM devoirs WHERE id_devoir = ?");
    return $stmt->execute([$id]);
}

// Gestion des requêtes
$action = $_POST['action'] ?? '';
$profId = $_SESSION['user_id'];

switch ($action) {
    case 'get':
        $filters = [
            'type' => $_POST['type'] ?? '',
            'niveau' => $_POST['niveau'] ?? '',
            'statut' => $_POST['statut'] ?? '',
        ];
        $devoirs = getDevoirsProf($pdo, $profId, $filters);
        header('Content-Type: application/json');
        echo json_encode($devoirs);
        break;
    case 'add':
        $data = [
            'titre' => $_POST['titre'],
            'type' => $_POST['type'],
            'matiere' => $_POST['matiere'],
            'niveau' => $_POST['niveau'],
            'date_limite' => $_POST['date_limite'],
            'bareme' => $_POST['bareme'],
            'description' => $_POST['description'],
            'statut' => $_POST['statut'],
            'fichier' => $_POST['fichier'] ?? null,
            'id_professeur' => $profId,
        ];
        if (addDevoir($pdo, $data)) {
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout']);
        }
        break;
    case 'update':
        $id = $_POST['id'];
        $data = [
            'titre' => $_POST['titre'],
            'type' => $_POST['type'],
            'matiere' => $_POST['matiere'],
            'niveau' => $_POST['niveau'],
            'date_limite' => $_POST['date_limite'],
            'bareme' => $_POST['bareme'],
            'description' => $_POST['description'],
            'statut' => $_POST['statut'],
            'fichier' => $_POST['fichier'] ?? null,
        ];
        if (updateDevoir($pdo, $id, $data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Erreur lors de la mise à jour']);
        }
        break;
    case 'delete':
        $id = $_POST['id'];
        if (deleteDevoir($pdo, $id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Erreur lors de la suppression']);
        }
        break;
    default:
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Action non valide']);
}
?>
