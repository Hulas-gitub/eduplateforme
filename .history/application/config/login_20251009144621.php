<?php
// Inclure la connexion à la base de données
require_once './database.php';

// Activer l'affichage des erreurs pour le débogage (À RETIRER EN PRODUCTION)
ini_set('display_errors', 1);
error_reporting(E_ALL);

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

// Log pour déboguer
error_log("=== DÉBUT CONNEXION ===");
error_log("Email reçu: " . $email);
error_log("Password présent: " . (!empty($password) ? 'OUI' : 'NON'));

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
    // Test de connexion à la base
    if (!isset($pdo)) {
        throw new Exception("La connexion à la base de données n'est pas établie");
    }
    
    error_log("Recherche de l'utilisateur dans la table eleve...");
    
    // Vérifier si l'utilisateur existe (élève)
    $stmt = $pdo->prepare("SELECT * FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $user_type = 'eleve';
    
    error_log("Résultat recherche élève: " . ($user ? 'TROUVÉ' : 'NON TROUVÉ'));
    
    // Si pas trouvé dans les élèves, vérifier dans les professeurs
    if (!$user) {
        error_log("Recherche de l'utilisateur dans la table professeur...");
        $stmt = $pdo->prepare("SELECT * FROM professeur WHERE email_professeur = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_type = 'professeur';
        
        error_log("Résultat recherche professeur: " . ($user ? 'TROUVÉ' : 'NON TROUVÉ'));
    }
    
    if (!$user) {
        error_log("Utilisateur non trouvé pour l'email: " . $email);
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    error_log("Type d'utilisateur: " . $user_type);
    
    // Vérifier le mot de passe
    if ($user_type === 'eleve') {
        $password_hash = $user['mot_de_passe'] ?? '';
        $user_id = $user['id_eleve'];
        error_log("Hash élève présent: " . (!empty($password_hash) ? 'OUI' : 'NON'));
    } else {
        $password_hash = $user['mot_de_passe_prof'] ?? '';
        $user_id = $user['id_professeur'];
        error_log("Hash professeur présent: " . (!empty($password_hash) ? 'OUI' : 'NON'));
    }
    
    if (empty($password_hash)) {
        error_log("ERREUR: Mot de passe non défini en base de données");
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de configuration du compte. Contactez l\'administrateur.'
        ]);
        exit;
    }
    
    $password_verified = password_verify($password, $password_hash);
    error_log("Vérification mot de passe: " . ($password_verified ? 'SUCCÈS' : 'ÉCHEC'));
    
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
        $_SESSION['nom'] = $user['nom_professeur'];
        $_SESSION['prenom'] = $user['prenom_professeur'];
        $_SESSION['email'] = $user['email_professeur'];
        $_SESSION['matiere'] = $user['matiere_enseignee'];
        $_SESSION['telephone'] = $user['telephone_prof'];
        $welcome_name = 'Professeur ' . $user['prenom_professeur'] . ' ' . $user['nom_professeur'];
    }
    
    $_SESSION['logged_in'] = true;
    $_SESSION['user_type'] = $user_type;
    $_SESSION['login_time'] = time();
    
    error_log("Sessions créées avec succès");
    
    // Mettre à jour la dernière connexion
    if ($user_type === 'eleve') {
        $update_stmt = $pdo->prepare("UPDATE eleve SET derniere_connexion = NOW() WHERE id_eleve = ?");
    } else {
        $update_stmt = $pdo->prepare("UPDATE professeur SET derniere_connexion = NOW() WHERE id_professeur = ?");
    }
    $update_stmt->execute([$user_id]);
    
    error_log("Connexion réussie pour: " . $welcome_name);
    error_log("=== FIN CONNEXION SUCCÈS ===");
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie ! Bienvenue ' . $welcome_name . ' !',
        'user_type' => $user_type,
        'user_id' => $user_id
    ]);
    
} catch (PDOException $e) {
    // Logger l'erreur détaillée
    error_log("=== ERREUR PDO ===");
    error_log("Message: " . $e->getMessage());
    error_log("Code: " . $e->getCode());
    error_log("Fichier: " . $e->getFile());
    error_log("Ligne: " . $e->getLine());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    // Logger les autres erreurs
    error_log("=== ERREUR GÉNÉRALE ===");
    error_log("Message: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}
?>