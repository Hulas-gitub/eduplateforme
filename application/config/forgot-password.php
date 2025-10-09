<?php
// Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Inclure le fichier de connexion
require_once './database.php'; // Assurez-vous que ce chemin est correct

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

// Ligne 15 : Récupérer l'email (cette ligne ne devrait plus contenir de caractère inattendu)
$email = trim($_POST['email'] ?? '');

// Validation de l'email
if (empty($email)) {
    echo json_encode([
        'success' => false,
        'message' => 'Veuillez entrer votre adresse email'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'L\'adresse email n\'est pas valide'
    ]);
    exit;
}

try {
    $user_found = false;
    $user_type = null;
    $user_id = null;
    
    // 1. Vérifier dans la table élève
    $stmt = $pdo->prepare("SELECT id_eleve, email_eleve FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        $user_found = true;
        $user_type = 'eleve';
        $user_id = $eleve['id_eleve'];
    }
    
    // 2. Si pas trouvé, vérifier dans professeur
    if (!$user_found) {
        $stmt = $pdo->prepare("SELECT id_professeur, email FROM professeur WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($professeur) {
            $user_found = true;
            $user_type = 'professeur';
            $user_id = $professeur['id_professeur'];
        }
    }
    
    // 3. Répondre selon le résultat
    if ($user_found) {
        // Succès : l'utilisateur est trouvé. On renvoie l'ID et le type pour la redirection.
        echo json_encode([
            'success' => true,
            'message' => 'Email vérifié. Redirection pour la réinitialisation.',
            'user_id' => $user_id, // L'ID pour la page nouveau mot de passe
            'user_type' => $user_type // Le type pour la page nouveau mot de passe
        ]);
    } else {
        // Échec : l'utilisateur n'est pas trouvé. Message générique.
        echo json_encode([
            'success' => false,
            'message' => 'Aucun compte actif trouvé avec cette adresse email.'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Erreur PDO forgot-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur de base de données est survenue. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale forgot-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur inattendue est survenue.'
    ]);
}
?>