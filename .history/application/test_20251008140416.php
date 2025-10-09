<?php
require_once './config/database.php';

header('Content-Type: application/json');

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM matiere");
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => 'Connexion OK ! Nombre d\'élèves: ' . $result['count']
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur requête: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => '$pdo n\'existe pas !'
    ]);
}
?>