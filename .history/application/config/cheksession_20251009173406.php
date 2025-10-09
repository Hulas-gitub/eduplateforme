<?php
/**
 * Fichier de vérification de session
 * À inclure en haut de chaque page protégée (tableaux de bord)
 */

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
 * Fonction pour récupérer TOUTES les informations de l'utilisateur connecté depuis la BDD
 * @return array|null Tableau associatif avec TOUS les champs de l'utilisateur ou null si erreur
 */
function getUserInfo() {
    global $pdo;
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    
    try {
        if ($user_type === 'eleve') {
            // Récupérer TOUS les champs de la table eleve
            $stmt = $pdo->prepare("
                SELECT 
                    id_eleve,
                    nom_eleve,
                    prenom_eleve,
                    email_eleve,
                    telephone,
                    date_naissance,
                    niveau_etude,
                    sexe,
                    photo_eleve,
                    date_inscription,
                    statut
                FROM eleve 
                WHERE id_eleve = ? AND statut = 'actif'
            ");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Formater les données pour un accès uniforme
                return [
                    'user_id' => $user['id_eleve'],
                    'nom' => $user['nom_eleve'],
                    'prenom' => $user['prenom_eleve'],
                    'email' => $user['email_eleve'],
                    'telephone' => $user['telephone'],
                    'photo' => $user['photo_eleve'],
                    'statut' => $user['statut'],
                    'user_type' => 'eleve',
                    // Champs spécifiques élève
                    'date_naissance' => $user['date_naissance'],
                    'niveau_etude' => $user['niveau_etude'],
                    'sexe' => $user['sexe'],
                    'date_inscription' => $user['date_inscription'],
                    // Initiales pour avatar
                    'initiales' => strtoupper(substr($user['prenom_eleve'], 0, 1) . substr($user['nom_eleve'], 0, 1))
                ];
            }
            
        } else if ($user_type === 'professeur') {
            // Récupérer TOUS les champs de la table professeur
            $stmt = $pdo->prepare("
                SELECT 
                    id_professeur,
                    nom,
                    prenom,
                    email,
                    telephone,
                    quartier,
                    photo,
                    date_embauche,
                    statut,
                    date_creation
                FROM professeur 
                WHERE id_professeur = ? AND statut = 'actif'
            ");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Formater les données pour un accès uniforme
                return [
                    'user_id' => $user['id_professeur'],
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                    'email' => $user['email'],
                    'telephone' => $user['telephone'],
                    'photo' => $user['photo'],
                    'statut' => $user['statut'],
                    'user_type' => 'professeur',
                    // Champs spécifiques professeur
                    'quartier' => $user['quartier'],
                    'date_embauche' => $user['date_embauche'],
                    'date_creation' => $user['date_creation'],
                    // Initiales pour avatar
                    'initiales' => strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1))
                ];
            }
        }
        
        // Si aucun utilisateur trouvé, déconnecter
        session_unset();
        session_destroy();
        header('Location: /Application de prépas/index.php?error=user_not_found');
        exit;
        
    } catch (PDOException $e) {
        error_log("Erreur getUserInfo: " . $e->getMessage());
        return null;
    }
}

/**
 * Fonction pour obtenir le nom complet de l'utilisateur
 * @return string Nom complet
 */
function getUserFullName() {
    $user = getUserInfo();
    if ($user) {
        return $user['prenom'] . ' ' . $user['nom'];
    }
    return 'Utilisateur';
}

/**
 * Fonction pour obtenir les initiales de l'utilisateur
 * @return string Initiales (ex: "JD")
 */
function getUserInitials() {
    $user = getUserInfo();
    if ($user && isset($user['initiales'])) {
        return $user['initiales'];
    }
    return 'XX';
}

/**
 * Fonction pour obtenir le rôle/niveau de l'utilisateur
 * @return string Rôle ou niveau
 */
function getUserRole() {
    $user = getUserInfo();
    if ($user) {
        if ($user['user_type'] === 'eleve') {
            return $user['niveau_etude'];
        } else {
            return 'Professeur';
        }
    }
    return '';
}

/**
 * Fonction pour obtenir la photo de profil ou avatar par défaut
 * @return string URL de la photo ou initiales
 */
function getUserPhoto() {
    $user = getUserInfo();
    if ($user && !empty($user['photo'])) {
        return $user['photo'];
    }
    return null;
}

// Vérifier automatiquement la connexion lors de l'inclusion du fichier
checkUserLogin();
?>