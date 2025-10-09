<?php// creation_compte.php - Script d'insertion des données du formulaire dans la base de données
header('Content-Type: application/json');

session_start();
// Connexion à la base de données
$host = 'localhost';
$dbname = 'eduplateforme';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
    exit;
}
?>