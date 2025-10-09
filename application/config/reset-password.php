<?php
// Fichier : application/config/reset-password.php

// Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

require_once './database.php'; // Chemin à vérifier (relativement à ce fichier)

// Définir le header JSON
header('Content-Type: application/json');

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données envoyées par le JavaScript
$user_id = trim($_POST['user_id'] ?? '');
$user_type = trim($_POST['user_type'] ?? '');
$newPassword = $_POST['newPassword'] ?? '';

// Validation des données de base
if (empty($user_id) || empty($user_type) || empty($newPassword)) {
    echo json_encode([
        'success' => false,
        'message' => 'Données de compte ou mot de passe manquants.'
    ]);
    exit;
}

// Validation de la sécurité du mot de passe
if (strlen($newPassword) < 8) {
    echo json_encode([
        'success' => false,
        'message' => 'Le mot de passe doit contenir au moins 8 caractères'
    ]);
    exit;
}

try {
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $table = '';
    $id_col = '';
    $pass_col = '';

    // Déterminer la table et les colonnes en fonction du type d'utilisateur
    if ($user_type === 'eleve') {
        $table = 'eleve';
        $id_col = 'id_eleve';
        $pass_col = 'mot_de_passe';
    } elseif ($user_type === 'professeur') {
        $table = 'professeur';
        $id_col = 'id_professeur';
        $pass_col = 'mot_de_passe_professeur';
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Type d\'utilisateur invalide.'
        ]);
        exit;
    }

    // Mettre à jour le mot de passe dans la table appropriée
    $update_stmt = $pdo->prepare("
        UPDATE {$table} 
        SET {$pass_col} = ? 
        WHERE {$id_col} = ?
    ");
    
    $update_stmt->execute([$hashedPassword, $user_id]);

    // Vérifier si une ligne a été affectée (l'utilisateur existe)
    if ($update_stmt->rowCount() === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Compte introuvable ou aucune modification n\'a été faite.'
        ]);
        exit;
    }
    
    // Succès
    echo json_encode([
        'success' => true,
        'message' => 'Votre mot de passe a été réinitialisé avec succès !'
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur PDO reset-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur de base de données est survenue. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale reset-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur inattendue est survenue lors du traitement.'
    ]);
}
?>