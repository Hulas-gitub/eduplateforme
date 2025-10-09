<?php
// Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Inclure le fichier de connexion (qui démarre déjà la session)
require_once './database.php';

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
    $stmt = $pdo->prepare("SELECT * FROM eleve WHERE email_eleve = ?");
    $stmt->execute([$email]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($eleve) {
        // Vérifier si le compte est actif
        if ($eleve['statut'] !== 'actif') {
            echo json_encode([
                'success' => false,
                'message' => 'Votre compte est ' . $eleve['statut'] . '. Contactez l\'administrateur.'
            ]);
            exit;
        }
        
        // Vérifier le mot de passe (haché avec password_hash)
        $password_verified = password_verify($password, $eleve['mot_de_passe']);
        
        if ($password_verified) {
            $user = $eleve;
            $user_type = 'eleve';
            $user_id = $eleve['id_eleve'];
        }
    }
    
    // Si pas trouvé ou mot de passe incorrect dans élève, vérifier dans professeur
    if (!$password_verified) {
        $stmt = $pdo->prepare("SELECT * FROM professeur WHERE email = ?");
        $stmt->execute([$email]);
        $professeur = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($professeur) {
            // Vérifier si le compte est actif
            if ($professeur['statut'] !== 'actif') {
                echo json_encode([
                    'success' => false,
                    'message' => 'Votre compte est ' . $professeur['statut'] . '. Contactez l\'administrateur.'
                ]);
                exit;
            }
            
            // IMPORTANT: Vérifier si le mot de passe est haché ou en clair
            // Si le hash commence par $2y$, c'est un hash bcrypt
            if (strpos($professeur['mot_de_passe_professeur'], '$2y$') === 0) {
                // Mot de passe haché - utiliser password_verify
                $password_verified = password_verify($password, $professeur['mot_de_passe_professeur']);
            } else {
                // Mot de passe en clair - comparaison directe (temporaire)
                $password_verified = ($password === $professeur['mot_de_passe_professeur']);
                
                // Si le mot de passe est correct, le hacher pour la prochaine fois
                if ($password_verified) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_pwd = $pdo->prepare("UPDATE professeur SET mot_de_passe_professeur = ? WHERE id_professeur = ?");
                    $update_pwd->execute([$hashed_password, $professeur['id_professeur']]);
                    error_log("Mot de passe du professeur " . $professeur['email'] . " haché automatiquement");
                }
            }
            
            if ($password_verified) {
                $user = $professeur;
                $user_type = 'professeur';
                $user_id = $professeur['id_professeur'];
            }
        }
    }
    
    // Si aucun utilisateur trouvé ou mot de passe incorrect
    if (!$user || !$password_verified) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Stocker les informations dans la session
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
    
    // Mettre à jour la dernière connexion (optionnel)
    try {
        if ($user_type === 'eleve') {
            $update_stmt = $pdo->prepare("UPDATE eleve SET derniere_connexion = NOW() WHERE id_eleve = ?");
        } else {
            $update_stmt = $pdo->prepare("UPDATE professeur SET derniere_connexion = NOW() WHERE id_professeur = ?");
        }
        $update_stmt->execute([$user_id]);
    } catch (PDOException $e) {
        // Ignorer l'erreur si la colonne n'existe pas
        error_log("Avertissement derniere_connexion: " . $e->getMessage());
    }
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie ! Bienvenue ' . $welcome_name . ' !',
        'user_type' => $user_type,
        'user_id' => $user_id
    ]);
    
} catch (PDOException $e) {
    // Logger l'erreur
    error_log("Erreur PDO connexion: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la connexion. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur générale connexion: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de la connexion.'
    ]);
}
?>