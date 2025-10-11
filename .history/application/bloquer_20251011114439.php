<?php
require_once '../config/cheksession.php';
checkUserType('professeur');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_eleve = isset($_POST['id_eleve']) ? (int)$_POST['id_eleve'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($id_eleve <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID élève invalide']);
        exit;
    }
    
    try {
        if ($action === 'bloquer') {
            $stmt = $pdo->prepare("UPDATE eleve SET statut = 'suspendu' WHERE id_eleve = ?");
            $stmt->execute([$id_eleve]);
            echo json_encode(['success' => true, 'message' => 'Élève bloqué avec succès']);
        } elseif ($action === 'debloquer') {
            $stmt = $pdo->prepare("UPDATE eleve SET statut = 'actif' WHERE id_eleve = ?");
            $stmt->execute([$id_eleve]);
            echo json_encode(['success' => true, 'message' => 'Élève débloqué avec succès']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Action invalide']);
        }
    } catch (PDOException $e) {
        error_log("Erreur lors du changement de statut : " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur de base de données']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>