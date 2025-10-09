<?php
// Définir le header JSON en premier
header('Content-Type: application/json');

// Inclure la connexion à la base de données
require_once './database.php';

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


// Récupérer le numéro depuis le formulaire
$telephone = $_POST['telephone'] ?? '';

// Vérification que le numéro n'est pas vide
if (empty($telephone)) {
    echo json_encode([
        'success' => false,
        'message' => 'Veuillez entrer un numéro de téléphone.'
    ]);
    exit;
}

// Vérifier que le numéro contient uniquement des chiffres
if (!preg_match('/^[0-9]+$/', $telephone)) {
    echo json_encode([
        'success' => false,
        'message' => 'Le numéro de téléphone n\'est pas valide.'
    ]);
    exit;
}

// Vérifier si le numéro existe déjà dans la base de données
$sql = "SELECT * FROM eleve WHERE telephone = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $telephone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Ce numéro de téléphone est déjà enregistré.'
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
    // ⚠️ CORRECTION : Utiliser "eleve" au lieu de "eleves"
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE email_eleve = ?");
    $stmt->execute([$email_eleve]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cette adresse email est déjà utilisée'
        ]);
        exit;
    }
    
    // Vérifier si le téléphone existe déjà (car UNIQUE dans votre table)
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE telephone = ?");
    $stmt->execute([$telephone]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Ce numéro de téléphone est déjà utilisé'
        ]);
        exit;
    }
    
    // Hacher le mot de passe pour la sécurité
    $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    
    // ⚠️ CORRECTION : Requête adaptée à votre structure de table
    $sql = "INSERT INTO eleve (nom_eleve, prenom_eleve, email_eleve, telephone, date_naissance, niveau_etude, sexe, mot_de_passe, statut) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'actif')";
    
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
        $_SESSION['sexe'] = $sexe;
        $_SESSION['logged_in'] = true;
        $_SESSION['user_type'] = 'eleve';
        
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
    // Logger l'erreur dans un fichier
    error_log("Erreur inscription: " . $e->getMessage());
    
    // Vérifier le code d'erreur pour donner un message plus précis
    if ($e->getCode() == 23000) {
        // Erreur de contrainte UNIQUE
        echo json_encode([
            'success' => false,
            'message' => 'Cette adresse email ou ce numéro de téléphone est déjà utilisé'
        ]);
    } else {
        // Autre erreur
        echo json_encode([
            'success' => false,
            'message' => 'Une erreur s\'est produite lors de l\'inscription. Veuillez réessayer.'
        ]);
    }
}
?>