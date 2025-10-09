<?php
// Inclure la base de données
require_once __DIR__ . '/database.php';

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fonction pour vérifier si l'utilisateur est connecté
 */
function checkUserLogin() {
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        // Rediriger vers la page de connexion
        header('Location: /Application de prépas/index.php');
        exit;
    }
    
    // Vérifier si la session n'a pas expiré (2 heures par défaut)
    $session_timeout = 7200; // 2 heures en secondes
    
    if (isset($_SESSION['login_time'])) {
        $elapsed_time = time() - $_SESSION['login_time'];
        
        if ($elapsed_time > $session_timeout) {
            // Session expirée
            session_unset();
            session_destroy();
            header('Location: /Application de prépas/index.php?error=session_expired');
            exit;
        }
    }
    
    // Mettre à jour le temps de dernière activité
    $_SESSION['last_activity'] = time();
}

/**
 * Fonction pour vérifier le type d'utilisateur
 * @param string $required_type Type requis ('eleve' ou 'professeur')
 */
function checkUserType($required_type) {
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== $required_type) {
        // Rediriger vers le bon tableau de bord
        if (isset($_SESSION['user_type'])) {
            if ($required_type === 'eleve' && $_SESSION['user_type'] === 'professeur') {
                header('Location: tableau-de-bord-prof.php');
                exit;
            } elseif ($required_type === 'professeur' && $_SESSION['user_type'] === 'eleve') {
                header('Location: tableau-de-bord-eleve.php');
                exit;
            }
        }
        
        // Type non reconnu ou non défini, rediriger vers la connexion
        header('Location: ../index.html');
        exit;
    }
}

/**
 * Fonction pour récupérer les informations de l'utilisateur connecté
 * @return array Tableau associatif avec les infos de l'utilisateur
 */
function getUserInfo() {
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'nom' => $_SESSION['nom'] ?? '',
        'prenom' => $_SESSION['prenom'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'user_type' => $_SESSION['user_type'] ?? '',
        // Infos spécifiques aux élèves
        'niveau_etude' => $_SESSION['niveau_etude'] ?? null,
        'sexe' => $_SESSION['sexe'] ?? null,
        'telephone' => $_SESSION['telephone'] ?? null,
        'date_naissance' => $_SESSION['date_naissance'] ?? null,
        // Infos spécifiques aux professeurs
        'quartier' => $_SESSION['quartier'] ?? null,
        'date_embauche' => $_SESSION['date_embauche'] ?? null,
       
    ];
}

// Vérifier automatiquement la connexion lors de l'inclusion du fichier
checkUserLogin();
?>