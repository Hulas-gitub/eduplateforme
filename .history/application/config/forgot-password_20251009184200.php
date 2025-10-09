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

// Récupérer l'email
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
    $user_name = '';
    
    // Vérifier d'abord dans la table élève
    $stmt = $pdo->prepare("SELECT id_eleve, nom_eleve, prenom_eleve, email_eleve FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        $user_found = true;
        $user_type = 'eleve';
        $user_id = $eleve['id_eleve'];
        $user_name = $eleve['prenom_eleve'] . ' ' . $eleve['nom_eleve'];
    }
    
    // Si pas trouvé dans élève, vérifier dans professeur
    if (!$user_found) {
        $stmt = $pdo->prepare("SELECT id_professeur, nom, prenom, email FROM professeur WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($professeur) {
            $user_found = true;
            $user_type = 'professeur';
            $user_id = $professeur['id_professeur'];
            $user_name = $professeur['prenom'] . ' ' . $professeur['nom'];
        }
    }
    
    // Si l'utilisateur n'est pas trouvé, renvoyer un message générique pour la sécurité
    if (!$user_found) {
        // Message générique pour éviter l'énumération d'emails
        echo json_encode([
            'success' => true,
            'message' => 'Si cet email existe dans notre base de données, un lien de réinitialisation a été envoyé.'
        ]);
        exit;
    }
    
    // Générer un token unique et sécurisé
    $token = bin2hex(random_bytes(32));
    $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour')); // Le token expire dans 1 heure
    
    // Stocker le token dans la base de données
    if ($user_type === 'eleve') {
        $update_stmt = $pdo->prepare("UPDATE eleve SET reset_token = ?, reset_token_expiry = ? WHERE id_eleve = ?");
    } else {
        $update_stmt = $pdo->prepare("UPDATE professeur SET reset_token = ?, reset_token_expiry = ? WHERE id_professeur = ?");
    }
    $update_stmt->execute([$token, $token_expiry, $user_id]);
    
    // Créer le lien de réinitialisation
    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/Application de prépas/application/reset-password.php?token=" . $token;
    
    // Préparer le contenu de l'email
    $subject = "Réinitialisation de votre mot de passe - EduPlatform";
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎓 EduPlatform</h1>
                <p>Réinitialisation de mot de passe</p>
            </div>
            <div class='content'>
                <p>Bonjour <strong>" . htmlspecialchars($user_name) . "</strong>,</p>
                <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                <p>Cliquez sur le bouton ci-dessous pour créer un nouveau mot de passe :</p>
                <div style='text-align: center;'>
                    <a href='" . $reset_link . "' class='button'>Réinitialiser mon mot de passe</a>
                </div>
                <p><strong>Important :</strong> Ce lien est valable pendant 1 heure.</p>
                <p>Si vous n'avez pas demandé cette réinitialisation, ignorez simplement cet email.</p>
                <p>Vous pouvez également copier ce lien dans votre navigateur :</p>
                <p style='word-break: break-all; background: #fff; padding: 10px; border-radius: 5px;'>" . $reset_link . "</p>
            </div>
            <div class='footer'>
                <p>© 2024 EduPlatform - Tous droits réservés</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // En-têtes pour l'email HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: EduPlatform <noreply@eduplatform.com>" . "\r\n";
    
    // Envoyer l'email
    $email_sent = mail($email, $subject, $message, $headers);
    
    if ($email_sent) {
        // Logger l'envoi réussi
        error_log("Email de réinitialisation envoyé à : " . $email . " (Type: " . $user_type . ", ID: " . $user_id . ")");
        
        echo json_encode([
            'success' => true,
            'message' => 'Un lien de réinitialisation a été envoyé à votre adresse email. Veuillez vérifier votre boîte de réception.'
        ]);
    } else {
        // Logger l'erreur d'envoi
        error_log("Erreur lors de l'envoi de l'email de réinitialisation à : " . $email);
        
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer plus tard.'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Erreur PDO forgot-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale forgot-password: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors du traitement de votre demande.'
    ]);
}
?>