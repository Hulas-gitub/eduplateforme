<?php
// Inclure database.php EN PREMIER (qui démarre la session)
require_once './database.php';

// Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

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

try {
    // Récupérer les informations de l'utilisateur avant de détruire la session
    $user_id = $_SESSION['user_id'] ?? null;
    $user_type = $_SESSION['user_type'] ?? null;
    
    // Mettre à jour la dernière déconnexion (optionnel)
    if ($user_id && $user_type) {
        try {
            if ($user_type === 'eleve') {
                $update_stmt = $pdo->prepare("UPDATE eleve SET derniere_deconnexion = NOW() WHERE id_eleve = ?");
            } else {
                $update_stmt = $pdo->prepare("UPDATE professeur SET derniere_deconnexion = NOW() WHERE id_professeur = ?");
            }
            $update_stmt->execute([$user_id]);
        } catch (PDOException $e) {
            // Ignorer l'erreur si la colonne n'existe pas
            error_log("Avertissement derniere_deconnexion: " . $e->getMessage());
        }
    }
    
    // Détruire toutes les variables de session
    $_SESSION = array();
    
    // Détruire le cookie de session si il existe
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Détruire la session
    session_destroy();
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Déconnexion réussie. À bientôt !'
    ]);
    
} catch (PDOException $e) {
    // Logger l'erreur PDO
    error_log("Erreur PDO déconnexion: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la déconnexion. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale déconnexion: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de la déconnexion.'
    ]);
}
?>