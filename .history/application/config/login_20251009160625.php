<?php
// ACTIVER L'AFFICHAGE DES ERREURS POUR LE DÉBOGAGE
error_reporting(E_ALL);
ini_set('display_errors', 0); // 0 pour ne pas afficher dans le HTML
ini_set('log_errors', 1);
error_log("=== DÉBUT LOGIN ===");
error_log("Chemin du fichier: " . __FILE__);
error_log("Dossier du fichier: " . __DIR__);

// Essayer différents chemins pour database.php
$possible_paths = [
    __DIR__ . './database.php',           // Même dossier que login.php
    __DIR__ . '/../database.php',        // Dossier parent
    dirname(__DIR__) . '/database.php',  // Dossier parent (autre méthode)
    __DIR__ . '/../../database.php',     // 2 niveaux au-dessus
];

$db_loaded = false;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        error_log("Database.php trouvé à: " . $path);
        require_once $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    error_log("ERREUR: database.php introuvable! Chemins testés:");
    foreach ($possible_paths as $path) {
        error_log("  - " . $path . " : " . (file_exists($path) ? "EXISTE" : "N'EXISTE PAS"));
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de configuration du serveur'
    ]);
    exit;
}

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Erreur: Méthode non POST");
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données du formulaire
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

error_log("Email reçu: " . $email);
error_log("Password length: " . strlen($password));

// Validation des champs obligatoires
if (empty($email) || empty($password)) {
    error_log("Erreur: Champs vides");
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs obligatoires doivent être remplis'
    ]);
    exit;
}

// Validation de l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    error_log("Erreur: Email invalide");
    echo json_encode([
        'success' => false,
        'message' => 'L\'adresse email n\'est pas valide'
    ]);
    exit;
}

try {
    error_log("Tentative de connexion à la BD");
    
    // Vérifier que $pdo existe
    if (!isset($pdo)) {
        error_log("ERREUR CRITIQUE: PDO non défini!");
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de configuration de la base de données'
        ]);
        exit;
    }
    
    $user = null;
    $user_type = null;
    $user_id = null;
    $password_verified = false;
    
    // Vérifier d'abord dans la table élève
    error_log("Recherche dans la table eleve...");
    $stmt = $pdo->prepare("SELECT * FROM eleve WHERE email_eleve = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        error_log("Utilisateur trouvé dans eleve, ID: " . $eleve['id_eleve']);
        // Utilisateur trouvé dans la table élève
        $user = $eleve;
        $user_type = 'eleve';
        $user_id = $eleve['id_eleve'];
        $password_verified = password_verify($password, $eleve['mot_de_passe']);
        error_log("Vérification mot de passe élève: " . ($password_verified ? 'OK' : 'ÉCHEC'));
    } else {
        // Si pas trouvé dans élève, vérifier dans professeur
        error_log("Non trouvé dans eleve, recherche dans professeur...");
        $stmt = $pdo->prepare("SELECT * FROM professeur WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($professeur) {
            error_log("Utilisateur trouvé dans professeur, ID: " . $professeur['id_professeur']);
            // Utilisateur trouvé dans la table professeur
            $user = $professeur;
            $user_type = 'professeur';
            $user_id = $professeur['id_professeur'];
            $password_verified = password_verify($password, $professeur['mot_de_passe_professeur']);
            error_log("Vérification mot de passe professeur: " . ($password_verified ? 'OK' : 'ÉCHEC'));
        } else {
            error_log("Utilisateur non trouvé dans aucune table");
        }
    }
    
    // Si aucun utilisateur trouvé
    if (!$user) {
        error_log("Échec: Utilisateur non trouvé");
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Si le mot de passe ne correspond pas
    if (!$password_verified) {
        error_log("Échec: Mot de passe incorrect");
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    error_log("Authentification réussie, démarrage session...");
    
    // Démarrer la session si ce n'est pas déjà fait
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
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
    
    error_log("Session créée avec succès");
    
    // Mettre à jour la dernière connexion
    if ($user_type === 'eleve') {
        $update_stmt = $pdo->prepare("UPDATE eleve SET derniere_connexion = NOW() WHERE id_eleve = ?");
    } else {
        $update_stmt = $pdo->prepare("UPDATE professeur SET derniere_connexion = NOW() WHERE id_professeur = ?");
    }
    $update_stmt->execute([$user_id]);
    
    error_log("Dernière connexion mise à jour");
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie ! Bienvenue ' . $welcome_name . ' !',
        'user_type' => $user_type,
        'user_id' => $user_id
    ]);
    
    error_log("=== FIN LOGIN SUCCÈS ===");
    
} catch (PDOException $e) {
    // Logger l'erreur détaillée
    error_log("ERREUR PDO: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la connexion. Veuillez réessayer.',
        'debug' => $e->getMessage() // UNIQUEMENT POUR LE DÉBOGAGE - À RETIRER EN PRODUCTION
    ]);
} catch (Exception $e) {
    error_log("ERREUR GÉNÉRALE: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur inattendue. Veuillez réessayer.',
        'debug' => $e->getMessage() // UNIQUEMENT POUR LE DÉBOGAGE - À RETIRER EN PRODUCTION
    ]);
}
?>