<?php
session_start();

// Headers pour JSON
header('Content-Type: application/json');
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration de la base de données
$host = 'localhost';
$dbname = 'eduplateforme';
$username = 'root';
$password = ''; 

try {
    // Créer la connexion PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Configurer PDO pour lancer des exceptions en cas d'erreur
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    // Logger l'erreur
    error_log("Erreur de connexion à la base de données : " . $e->getMessage());
    
    // Envoyer une réponse JSON d'erreur
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données. Veuillez réessayer plus tard.'
    ]);
    exit;
}
?>