<?php
// Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Inclure le fichier de connexion (qui démarre déjà la session)
require_once '../database.php';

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

$action = $_POST['action'] ?? '';
$token = trim($_POST['token'] ?? '');

// Validation du token
if (empty($token)) {
    echo json_encode([
        'success' => false,
        'message' => 'Token manquant'
    ]);
    exit;
}

try {
    // Action: Vérifier le token
    if ($action === 'verify') {
        $user_found = false;
        
        // Vérifier dans la table élève
        $stmt = $pdo->prepare("
            SELECT id_eleve, email_eleve, reset_token_expiry 
            FROM eleve 
            WHERE reset_token = ? AND statut = 'actif'
        ");
        $stmt->execute([$token]);
        $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($eleve) {
            $user_found = true;
            $expiry = $eleve['reset_token_expiry'];
        }
        
        // Si pas trouvé dans élève, vérifier dans professeur
        if (!$user_found) {
            $stmt = $pdo->prepare("
                SELECT id_professeur, email, reset_token_expiry 
                FROM professeur 
                WHERE reset_token = ? AND statut = 'actif'
            ");
            $stmt->execute([$token]);
            $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($professeur) {
                $user_found = true;
                $expiry = $professeur['reset_token_expiry'];
            }
        }
        
        if (!$user_found) {
            echo json_encode([
                'success' => false,
                'message' => 'Lien de réinitialisation invalide ou expiré'
            ]);
            exit;
        }
        
        // Vérifier si le token n'est pas expiré
        $current_time = date('Y-m-d H:i:s');
        if ($current_time > $expiry) {
            echo json_encode([
                'success' => false,
                'message' => 'Ce lien de réinitialisation a expiré. Veuillez en demander un nouveau.'
            ]);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Token valide'
        ]);
        exit;
    }
    
    // Action: Réinitialiser le mot de passe
    if ($action === 'reset') {
        $newPassword = $_POST['newPassword'] ?? '';
        
        // Validation du mot de passe
        if (empty($newPassword)) {
            echo json_encode([
                'success' => false,
                'message' => 'Veuillez entrer un nouveau mot de passe'
            ]);
            exit;
        }
        
        if (strlen($newPassword) < 8) {
            echo json_encode([
                'success' => false,
                'message' => 'Le mot de passe doit contenir au moins 8 caractères'
            ]);
            exit;
        }
        
        $user_found = false;
        $user_type = null;
        $user_id = null;
        
        // Vérifier dans la table élève
        $stmt = $pdo->prepare("
            SELECT id_eleve, email_eleve, reset_token_expiry 
            FROM eleve 
            WHERE reset_token = ? AND statut = 'actif'
        ");
        $stmt->execute([$token]);
        $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($eleve) {
            $user_found = true;
            $user_type = 'eleve';
            $user_id = $eleve['id_eleve'];
            $expiry = $eleve['reset_token_expiry'];
        }
        
        // Si pas trouvé dans élève, vérifier dans professeur
        if (!$user_found) {
            $stmt = $pdo->prepare("
                SELECT id_professeur, email, reset_token_expiry 
                FROM professeur 
                WHERE reset_token = ? AND statut = 'actif'
            ");
            $stmt->execute([$token]);
            $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($professeur) {
                $user_found = true;
                $user_type = 'professeur';
                $user_id = $professeur['id_professeur'];
                $expiry = $professeur['reset_token_expiry'];
            }
        }
        
        if (!$user_found) {
            echo json_encode([
                'success' => false,
                'message' => 'Lien de réinitialisation invalide'
            ]);
            exit;
        }
        
        // Vérifier si le token n'est pas expiré
        $current_time = date('Y-m-d H:i:s');
        if ($current_time > $expiry) {
            echo json_encode([
                'success' => false,
                'message' => 'Ce lien de réinitialisation a expiré. Veuillez en demander un nouveau.'
            ]);
            exit;
        }
        
        // Hacher le nouveau mot de passe
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Mettre à jour le mot de passe et supprimer le token
        if ($user_type === 'eleve') {
            $update_stmt = $pdo->prepare("
                UPDATE eleve 
                SET mot_de_passe = ?, reset_token = NULL, reset_token_expiry = NULL 
                WHERE id_eleve = ?
            ");
        } else {
            $update_stmt = $pdo->prepare("
                UPDATE professeur 
                SET mot_de_passe_professeur = ?, reset_token = NULL, reset_token_expiry = NULL 
                WHERE id_professeur = ?
            ");
        }
        
        $update_stmt->execute([$hashedPassword, $user_id]);
        
        // Logger le succès
        error_log("Mot de passe réinitialisé avec succès pour " . $user_type . " ID: " . $user_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Votre mot de passe a été réinitialisé avec succès ! Vous pouvez maintenant vous connecter.'
        ]);
        exit;
    }
    
    // Action non reconnue
    echo json_encode([
        'success' => false,
        'message' => 'Action non reconnue'
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur PDO process-reset: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale process-reset: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors du traitement de votre demande.'
    ]);
}
?>