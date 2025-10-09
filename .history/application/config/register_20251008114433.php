<?php

require_once 'database.php';

header('Content-Type: application/json');

// Fonction pour envoyer une réponse JSON
function sendResponse($success, $message, $redirect = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit;
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Méthode de requête invalide');
}

try {
    // Récupérer et valider les données du formulaire (noms exacts des champs de la table)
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
    if (empty($nom_eleve) || empty($prenom_eleve) || empty($email_eleve) || empty($telephone) || 
        empty($date_naissance) || empty($niveau_etude) || empty($sexe) || empty($mot_de_passe)) {
        sendResponse(false, 'Tous les champs obligatoires doivent être remplis');
    }

    // Validation du nom et prénom (lettres, espaces, tirets uniquement)
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s\-']+$/u", $nom_eleve)) {
        sendResponse(false, 'Le nom contient des caractères invalides');
    }
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s\-']+$/u", $prenom_eleve)) {
        sendResponse(false, 'Le prénom contient des caractères invalides');
    }

    // Validation de l'email
    if (!filter_var($email_eleve, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'Format d\'email invalide');
    }

    // Validation du téléphone
    $telephone = preg_replace('/\s+/', '', $telephone);
    if (!preg_match("/^[0-9]{10,15}$/", $telephone)) {
        sendResponse(false, 'Format de téléphone invalide (10 à 15 chiffres)');
    }

    // Validation de la date de naissance
    $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
    if (!$date || $date->format('Y-m-d') !== $date_naissance) {
        sendResponse(false, 'Format de date invalide');
    }

    // Vérifier que l'élève a au moins 5 ans et moins de 100 ans
    $age = (new DateTime())->diff($date)->y;
    if ($age < 5 || $age > 100) {
        sendResponse(false, 'La date de naissance n\'est pas valide');
    }

    // Validation du sexe
    if (!in_array($sexe, ['M', 'F'])) {
        sendResponse(false, 'Sexe invalide');
    }

    // Validation du mot de passe
    if (strlen($mot_de_passe) < 6) {
        sendResponse(false, 'Le mot de passe doit contenir au moins 6 caractères');
    }

    // Vérification de la correspondance des mots de passe
    if ($mot_de_passe !== $confirm_password) {
        sendResponse(false, 'Les mots de passe ne correspondent pas');
    }

    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE email_eleve = ?");
    $stmt->execute([$email_eleve]);
    if ($stmt->fetch()) {
        sendResponse(false, 'Cet email est déjà utilisé');
    }

    // Vérifier si le téléphone existe déjà
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE telephone = ?");
    $stmt->execute([$telephone]);
    if ($stmt->fetch()) {
        sendResponse(false, 'Ce numéro de téléphone est déjà utilisé');
    }

    // Hacher le mot de passe
    $hashedPassword = password_hash($mot_de_passe, PASSWORD_DEFAULT);

    // Insérer l'élève dans la base de données (noms de colonnes exacts)
    $sql = "INSERT INTO eleve (
        nom_eleve, 
        prenom_eleve, 
        email_eleve, 
        telephone, 
        date_naissance, 
        niveau_etude, 
        sexe, 
        mot_de_passe, 
        statut
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'actif')";

    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $nom_eleve,
        $prenom_eleve,
        $email_eleve,
        $telephone,
        $date_naissance,
        $niveau_etude,
        $sexe,
        $hashedPassword
    ]);

    if ($result) {
        // Récupérer l'ID de l'élève créé
        $idEleve = $pdo->lastInsertId();
        
        // Créer une session pour l'élève (connexion automatique)
        $_SESSION['user_id'] = $idEleve;
        $_SESSION['user_type'] = 'eleve';
        $_SESSION['nom_eleve'] = $nom_eleve;
        $_SESSION['prenom_eleve'] = $prenom_eleve;
        $_SESSION['email_eleve'] = $email_eleve;
        $_SESSION['niveau_etude'] = $niveau_etude;

        sendResponse(
            true, 
            'Inscription réussie ! Bienvenue ' . $prenom_eleve . ' ' . $nom_eleve . ' !',
            'index.html'
        );
    } else {
        sendResponse(false, 'Erreur lors de l\'inscription. Veuillez réessayer');
    }

} catch (PDOException $e) {
    // Log l'erreur (en production, utiliser un système de log approprié)
    error_log("Erreur d'inscription: " . $e->getMessage());
    sendResponse(false, 'Une erreur est survenue. Veuillez réessayer plus tard');
} catch (Exception $e) {
    error_log("Erreur générale: " . $e->getMessage());
    sendResponse(false, 'Une erreur inattendue est survenue');
}
?>