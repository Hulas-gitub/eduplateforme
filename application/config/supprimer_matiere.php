<?php

header('Content-Type: application/json');
require_once './cheksession.php';
// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour effectuer cette action'
    ]);
    exit;
}

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

try {
    // Récupérer les données JSON
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!isset($data['id_inscription'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID d\'inscription manquant'
        ]);
        exit;
    }
    
    $id_inscription = $data['id_inscription'];
    $id_eleve = $_SESSION['user_id'];
    
    // Vérifier que l'inscription appartient bien à cet élève
    $query_check = "SELECT i.id_inscription, m.nom_matiere, i.statut_inscription
                    FROM inscription i
                    INNER JOIN matiere m ON i.id_matiere = m.id_matiere
                    WHERE i.id_inscription = ? AND i.id_eleve = ?";
    
    $stmt_check = $pdo->prepare($query_check);
    $stmt_check->execute([$id_inscription, $id_eleve]);
    $inscription = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$inscription) {
        echo json_encode([
            'success' => false,
            'message' => 'Inscription introuvable ou vous n\'avez pas les droits pour la supprimer'
        ]);
        exit;
    }
    
    // Vérifier si l'inscription est déjà validée (on peut empêcher la suppression dans ce cas)
    if ($inscription['statut_inscription'] === 'validée') {
        echo json_encode([
            'success' => false,
            'message' => 'Impossible de supprimer une inscription validée. Veuillez contacter l\'administration.'
        ]);
        exit;
    }
    
    // Supprimer l'inscription (ou la marquer comme annulée)
    // Option 1: Suppression définitive
    // $query_delete = "DELETE FROM inscription WHERE id_inscription = ? AND id_eleve = ?";
    
    // Option 2: Marquer comme annulée (recommandé pour garder l'historique)
    $query_delete = "UPDATE inscription 
                     SET statut_inscription = 'annulée' 
                     WHERE id_inscription = ? AND id_eleve = ?";
    
    $stmt_delete = $pdo->prepare($query_delete);
    $result = $stmt_delete->execute([$id_inscription, $id_eleve]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => "La matière \"{$inscription['nom_matiere']}\" a été supprimée avec succès"
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la suppression de l\'inscription'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression',
        'error' => $e->getMessage()
    ]);
}
?>