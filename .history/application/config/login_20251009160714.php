<?php

header('Content-Type: application/json');
require_once __DIR__ . './database.php';

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données du formulaire
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validation des champs obligatoires
if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs obligatoires doivent être remplis'
    ]);
    exit;
}

// Validation de l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'L\'adresse email n\'est pas valide'
    ]);
    exit;
}

try {
    $user = null;
    $user_type = null;
    $user_id = null;
    $password_verified = false;
    
    // Vérifier d'abord dans la table élève
    $stmt = $pdo->prepare("SELECT * FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        // Utilisateur trouvé dans la table élève
        $user = $eleve;
        $user_type = 'eleve';
        $user_id = $eleve['id_eleve'];
        $password_verified = password_verify($password, $eleve['mot_de_passe']);
    } else {
        // Si pas trouvé dans élève, vérifier dans professeur
        $stmt = $pdo->prepare("SELECT * FROM professeur WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($professeur) {
            // Utilisateur trouvé dans la table professeur
            $user = $professeur;
            $user_type = 'professeur';
            $user_id = $professeur['id_professeur'];
            $password_verified = password_verify($password, $professeur['mot_de_passe_professeur']);
        }
    }
    
    // Si aucun utilisateur trouvé
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Si le mot de passe ne correspond pas
    if (!$password_verified) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Stocker les informations dans la session PHP
    if ($user_type === 'eleve') {
        $_SESSION['user_id'] = $user['id_eleve'];
        $_SESSION['nom'] = $user['nom_eleve'];
        $_SESSION['prenom'] = $user['prenom_eleve'];
        $_SESSION['email'] = $user['email_eleve'];
        $_SESSION['niveau_etude'] = $user['niveau_etude'];
        $_SESSION['sexe'] = $user['sexe'];
        $_SESSION['telephone'] = $user['telephone'];
        $_SESSION['date_naissance'] = $user['date_naissance'];
        $welcome_name = $user['prenom_eleve'] . ' ' . $user['nom_eleve'];
    } else {
        $_SESSION['user_id'] = $user['id_professeur'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['telephone'] = $user['telephone'];
        $_SESSION['quartier'] = $user['quartier'];
        $_SESSION['date_embauche'] = $user['date_embauche'];
        $welcome_name = 'Professeur ' . $user['prenom'] . ' ' . $user['nom'];
    }
    
    $_SESSION['logged_in'] = true;
    $_SESSION['user_type'] = $user_type;
    $_SESSION['login_time'] = time();
    
    // Mettre à jour la dernière connexion
    if ($user_type === 'eleve') {
        $update_stmt = $pdo->prepare("UPDATE eleve SET derniere_connexion = NOW() WHERE id_eleve = ?");
    } else {
        $update_stmt = $pdo->prepare("UPDATE professeur SET derniere_connexion = NOW() WHERE id_professeur = ?");
    }
    $update_stmt->execute([$user_id]);
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie ! Bienvenue ' . $welcome_name . ' !',
        'user_type' => $user_type,
        'user_id' => $user_id
    ]);
    
} catch (PDOException $e) {
    // Logger l'erreur détaillée
    error_log("Erreur connexion détaillée: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la connexion. Veuillez réessayer.'
    ]);
}
?>