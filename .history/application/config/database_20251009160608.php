<?php
// ACTIVER L'AFFICHAGE DES ERREURS POUR LE DÉBOGAGE
error_reporting(E_ALL);
ini_set('display_errors', 0); // 0 pour ne pas afficher dans le HTML
ini_set('log_errors', 1);
error_log("=== DÉBUT LOGIN ===");
error_log("Chemin du fichier: " . __FILE__);
error_log("Dossier du fichier: " . __DIR__);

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