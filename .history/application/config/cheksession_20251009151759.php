<?php
include_once 'database.php';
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
        header('Location: ../index.php');
        exit;
    }
    
    // Vérifier si la session n'a pas expiré (optionnel - 2 heures par défaut)
    $session_timeout = 7200; // 2 heures en secondes
    
    if (isset($_SESSION['login_time'])) {
        $elapsed_time = time() - $_SESSION['login_time'];
        
        if ($elapsed_time > $session_timeout) {
            // Session expirée
            session_unset();
            session_destroy();
            header('Location: ../index.php?error=session_expired');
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
        if ($required_type === 'eleve' && $_SESSION['user_type'] === 'professeur') {
            header('Location: tableau-de-bord-prof.php');
            exit;
        } elseif ($required_type === 'professeur' && $_SESSION['user_type'] === 'eleve') {
            header('Location: tableau-de-bord-eleve.php');
            exit;
        } else {
            // Type non reconnu, rediriger vers la connexion
            header('Location: ../index.php');
            exit;
        }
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

/**
 * Fonction pour récupérer l'ID de l'utilisateur avec son type
 * @return array Tableau avec user_id et user_type
 */
function getUserId() {
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'user_type' => $_SESSION['user_type'] ?? ''
    ];
}

/**
 * Fonction pour récupérer les informations complètes depuis la base de données
 * @param PDO $pdo Instance PDO
 * @return array Tableau avec toutes les infos utilisateur
 */
function getCompleteUserInfo($pdo) {
    $user_type = $_SESSION['user_type'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (!$user_id || !$user_type) {
        return null;
    }
    
    try {
        if ($user_type === 'eleve') {
            $stmt = $pdo->prepare("
                SELECT id_eleve as id, nom_eleve as nom, prenom_eleve as prenom, 
                       email_eleve as email, telephone, date_naissance, niveau_etude, 
                       sexe, photo_eleve as photo, date_inscription, statut
                FROM eleve 
                WHERE id_eleve = ?
            ");
        } else {
            $stmt = $pdo->prepare("
                SELECT id_professeur as id, nom, prenom, email, telephone, quartier, 
                       photo, date_embauche, date_creation, statut
                FROM professeur 
                WHERE id_professeur = ?
            ");
        }
        
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_info) {
            $user_info['user_type'] = $user_type;
            return $user_info;
        }
    } catch (PDOException $e) {
        error_log("Erreur récupération infos utilisateur: " . $e->getMessage());
    }
    
    return null;
}

/**
 * Fonction pour vérifier les permissions d'accès à une ressource
 * @param int $resource_id ID de la ressource
 * @param string $resource_type Type de ressource ('cours', 'devoir', etc.)
 * @param PDO $pdo Instance PDO
 * @return bool True si l'utilisateur a accès
 */
function checkResourceAccess($resource_id, $resource_type, $pdo) {
    $user_type = $_SESSION['user_type'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (!$user_id) return false;
    
    try {
        switch ($resource_type) {
            case 'cours':
                if ($user_type === 'eleve') {
                    // Vérifier si l'élève est inscrit à ce cours
                    $stmt = $pdo->prepare("
                        SELECT 1 FROM inscription_cours 
                        WHERE id_eleve = ? AND id_cours = ?
                    ");
                } else {
                    // Vérifier si le professeur enseigne ce cours
                    $stmt = $pdo->prepare("
                        SELECT 1 FROM cours 
                        WHERE id_cours = ? AND id_professeur = ?
                    ");
                }
                break;
                
            case 'devoir':
                if ($user_type === 'eleve') {
                    // Vérifier si l'élève a accès à ce devoir
                    $stmt = $pdo->prepare("
                        SELECT 1 FROM devoir d
                        JOIN inscription_cours ic ON d.id_cours = ic.id_cours
                        WHERE d.id_devoir = ? AND ic.id_eleve = ?
                    ");
                } else {
                    // Vérifier si le professeur a créé ce devoir
                    $stmt = $pdo->prepare("
                        SELECT 1 FROM devoir d
                        JOIN cours c ON d.id_cours = c.id_cours
                        WHERE d.id_devoir = ? AND c.id_professeur = ?
                    ");
                }
                break;
                
            default:
                return false;
        }
        
        $stmt->execute([$resource_id, $user_id]);
        return $stmt->fetch() !== false;
        
    } catch (PDOException $e) {
        error_log("Erreur vérification permission: " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction pour mettre à jour la dernière activité
 */
function updateLastActivity() {
    $_SESSION['last_activity'] = time();
}

/**
 * Fonction pour déconnecter l'utilisateur
 */
function logoutUser() {
    // Détruire toutes les variables de session
    $_SESSION = array();
    
    // Détruire le cookie de session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Détruire la session
    session_destroy();
}

// Vérifier automatiquement la connexion lors de l'inclusion du fichier
checkUserLogin();
?>