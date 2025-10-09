<?php
// Définir le header JSON en premier
header('Content-Type: application/json');
// Inclure la connexion à la base de données
require_once 'database.php';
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
    // Vérifier si l'utilisateur existe (élève)
    $stmt = $pdo->prepare("SELECT * FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $user_type = 'eleve';
    
    // Si pas trouvé dans les élèves, vérifier dans les professeurs
    if (!$user) {
        $stmt = $pdo->prepare("SELECT * FROM professeur WHERE email_professeur = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_type = 'professeur';
    }
    
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Vérifier le mot de passe
    if ($user_type === 'eleve') {
        $password_verified = password_verify($password, $user['mot_de_passe']);
        $user_id = $user['id_eleve'];
    } else {
        $password_verified = password_verify($password, $user['mot_de_passe_prof']);
        $user_id = $user['id_professeur'];
    }
    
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
        $redirect_url = '../tableau-de-bord-eleve.php';
        $welcome_name = $user['prenom_eleve'] . ' ' . $user['nom_eleve'];
    } else {
        $_SESSION['user_id'] = $user['id_professeur'];
        $_SESSION['nom'] = $user['nom_professeur'];
        $_SESSION['prenom'] = $user['prenom_professeur'];
        $_SESSION['email'] = $user['email_professeur'];
        $_SESSION['matiere'] = $user['matiere_enseignee'];
        $_SESSION['telephone'] = $user['telephone_prof'];
        $redirect_url = '../tableau-de-bord-prof.php';
        $welcome_name = 'Professeur ' . $user['prenom_professeur'] . ' ' . $user['nom_professeur'];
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
    
    // Réponse de succès avec l'URL de redirection
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie ! Bienvenue ' . $welcome_name . ' !',
        'redirect_url' => $redirect_url,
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