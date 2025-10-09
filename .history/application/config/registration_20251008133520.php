<?php
header('Content-Type: application/json');
session_start();

$host = 'localhost';
$dbname = 'eduplateforme';
$username = 'root';
$password = ''; 

$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);  
return $pdo;
try{
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);  
    return $pdo;
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
    return null;
}
// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données du formulaire
$nom_eleve = trim($_POST['nom_eleve'] ?? '');
$prenom_eleve = trim($_POST['prenom_eleve'] ?? '');
$email_eleve = trim($_POST['email_eleve'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$date_naissance = $_POST['date_naissance'] ?? '';
$niveau_etude = $_POST['niveau_etude'] ?? '';
$sexe = $_POST['sexe'] ?? '';
$mot_de_passe = $_POST['mot_de_passe'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// Validation des champs obligatoires
if (empty($nom_eleve) || empty($prenom_eleve) || empty($email_eleve) || 
    empty($telephone) || empty($date_naissance) || empty($niveau_etude) || 
    empty($sexe) || empty($mot_de_passe)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs obligatoires doivent être remplis'
    ]);
    exit;
}

// Validation de l'email
if (!filter_var($email_eleve, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'L\'adresse email n\'est pas valide'
    ]);
    exit;
}

// Validation de la correspondance des mots de passe
if ($mot_de_passe !== $confirm_password) {
    echo json_encode([
        'success' => false,
        'message' => 'Les mots de passe ne correspondent pas'
    ]);
    exit;
}

// Validation de la longueur du mot de passe
if (strlen($mot_de_passe) < 6) {
    echo json_encode([
        'success' => false,
        'message' => 'Le mot de passe doit contenir au moins 6 caractères'
    ]);
    exit;
}

// Validation du format de la date de naissance
$date = DateTime::createFromFormat('Y-m-d', $date_naissance);
if (!$date || $date->format('Y-m-d') !== $date_naissance) {
    echo json_encode([
        'success' => false,
        'message' => 'Format de date de naissance invalide'
    ]);
    exit;
}

// Vérifier que l'élève a au moins 10 ans
$age = (new DateTime())->diff($date)->y;
if ($age < 10) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez avoir au moins 10 ans pour vous inscrire'
    ]);
    exit;
}

try {
    // Vérifier si l'email existe déjà dans la base de données
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleves WHERE email_eleve = ?");
    $stmt->execute([$email_eleve]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cette adresse email est déjà utilisée'
        ]);
        exit;
    }
    
    // Hacher le mot de passe pour la sécurité
    $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    
    // Préparer la requête d'insertion dans la table eleves
    $sql = "INSERT INTO eleves (nom_eleve, prenom_eleve, email_eleve, telephone, date_naissance, niveau_etude, sexe, mot_de_passe, statut, date_inscription) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'actif', NOW())";
    
    $stmt = $pdo->prepare($sql);
    
    // Exécuter l'insertion avec les données du formulaire
    $result = $stmt->execute([
        $nom_eleve,
        $prenom_eleve,
        $email_eleve,
        $telephone,
        $date_naissance,
        $niveau_etude,
        $sexe,
        $mot_de_passe_hash
    ]);
    
    if ($result) {
        // Récupérer l'ID du nouvel élève inséré
        $id_eleve = $pdo->lastInsertId();
        
        // Stocker les informations dans la session
        $_SESSION['eleve_id'] = $id_eleve;
        $_SESSION['nom_eleve'] = $nom_eleve;
        $_SESSION['prenom_eleve'] = $prenom_eleve;
        $_SESSION['email_eleve'] = $email_eleve;
        $_SESSION['niveau_etude'] = $niveau_etude;
        $_SESSION['logged_in'] = true;
        
        // Réponse de succès
        echo json_encode([
            'success' => true,
            'message' => 'Inscription réussie ! Bienvenue ' . $prenom_eleve . ' ' . $nom_eleve . ' !'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'insertion des données'
        ]);
    }
    
} catch (PDOException $e) {
    // En production, ne pas afficher le message d'erreur détaillé
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'inscription. Veuillez réessayer plus tard.'
    ]);
    
    // Logger l'erreur dans un fichier (optionnel)
    error_log("Erreur inscription: " . $e->getMessage());
}
?>