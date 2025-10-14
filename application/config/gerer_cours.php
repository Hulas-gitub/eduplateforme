<?php
/**
 * Fichier AJAX pour gérer les cours (Créer, Modifier, Supprimer)
 * Emplacement: config/gerer_cours.php
 */

// Nettoyer tout output buffer pour éviter les caractères parasites
ob_start();

require_once './cheksession.php';

// Nettoyer l'output buffer avant d'envoyer du JSON
ob_end_clean();

// Fonction pour retourner une réponse JSON propre
function jsonResponse($success, $message, $data = null) {
    // S'assurer qu'aucun output n'a été envoyé avant
    if (ob_get_length()) ob_clean();
    
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Vérifier que l'utilisateur est connecté et est un professeur
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    jsonResponse(false, 'Session expirée. Veuillez vous reconnecter.');
}

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'professeur') {
    jsonResponse(false, 'Accès non autorisé. Réservé aux professeurs.');
}

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, 'ID utilisateur introuvable.');
}

$id_professeur_session = $_SESSION['user_id'];

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Méthode non autorisée.');
}

// Récupérer l'action
$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if (empty($action)) {
    jsonResponse(false, 'Action non spécifiée.');
}

try {
    switch ($action) {
        case 'create':
            creerCours($pdo, $id_professeur_session);
            break;
            
        case 'update':
            modifierCours($pdo, $id_professeur_session);
            break;
            
        case 'delete':
            supprimerCours($pdo, $id_professeur_session);
            break;
            
        default:
            jsonResponse(false, 'Action non reconnue.');
    }
} catch (Exception $e) {
    error_log("Erreur gerer_cours.php: " . $e->getMessage());
    jsonResponse(false, 'Une erreur est survenue. Veuillez réessayer.');
}

/**
 * Créer un nouveau cours
 */
function creerCours($pdo, $id_professeur_session) {
    // Validation des champs obligatoires
    $titre_cours = isset($_POST['titre_cours']) ? trim($_POST['titre_cours']) : '';
    $id_matiere = isset($_POST['id_matiere']) ? intval($_POST['id_matiere']) : 0;
    $niveau_etude = isset($_POST['niveau_etude']) ? trim($_POST['niveau_etude']) : '';
    $description_cours = isset($_POST['description_cours']) ? trim($_POST['description_cours']) : '';
    $contenu_cours = isset($_POST['contenu_cours']) ? trim($_POST['contenu_cours']) : '';
    $semestre = isset($_POST['semestre']) ? trim($_POST['semestre']) : '1';
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : 'brouillon';
    $annee_scolaire = isset($_POST['annee_scolaire']) ? trim($_POST['annee_scolaire']) : '2024-2025';
    
    // Vérifications
    if (empty($titre_cours)) {
        jsonResponse(false, 'Le titre du cours est obligatoire.');
    }
    
    if ($id_matiere <= 0) {
        jsonResponse(false, 'Veuillez sélectionner une matière.');
    }
    
    if (empty($niveau_etude)) {
        jsonResponse(false, 'Veuillez sélectionner une classe.');
    }
    
    if (empty($description_cours)) {
        jsonResponse(false, 'La description du cours est obligatoire.');
    }
    
    // Vérifier que la matière est bien assignée au professeur
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM prof_matiere 
        WHERE id_professeur = ? 
        AND id_matiere = ? 
        AND annee_scolaire = ? 
        AND statut = 'actif'
    ");
    $stmt->execute([$id_professeur_session, $id_matiere, $annee_scolaire]);
    
    if ($stmt->fetchColumn() == 0) {
        jsonResponse(false, 'Cette matière ne vous est pas assignée.');
    }
    
    // Vérifier que le niveau d'étude est bien assigné au professeur
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM niveau_etude 
        WHERE id_professeur = ? 
        AND niveau_etude = ? 
        AND annee_scolaire = ? 
        AND statut = 'actif'
    ");
    $stmt->execute([$id_professeur_session, $niveau_etude, $annee_scolaire]);
    
    if ($stmt->fetchColumn() == 0) {
        jsonResponse(false, 'Ce niveau d\'étude ne vous est pas assigné. Contactez l\'administrateur.');
    }
    
    // Gérer l'upload du fichier
    $support_cours = null;
    if (isset($_FILES['support_cours']) && $_FILES['support_cours']['error'] === UPLOAD_ERR_OK) {
        $support_cours = uploadFichier($_FILES['support_cours'], $id_professeur_session);
        if ($support_cours === false) {
            jsonResponse(false, 'Erreur lors du téléchargement du fichier. Vérifiez le format et la taille.');
        }
    } elseif (isset($_FILES['support_cours']) && $_FILES['support_cours']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par le serveur.',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée (10 Mo).',
            UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement uploadé.',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
            UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque.',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté l\'upload du fichier.'
        ];
        $error_code = $_FILES['support_cours']['error'];
        $error_msg = isset($error_messages[$error_code]) ? $error_messages[$error_code] : 'Erreur inconnue lors de l\'upload.';
        jsonResponse(false, $error_msg);
    }
    
    // Insérer le cours dans la base de données
    try {
        $stmt = $pdo->prepare("
            INSERT INTO cours (
                titre_cours, description_cours, contenu_cours, support_cours,
                id_matiere, id_professeur, niveau_etude, annee_scolaire,
                semestre, statut, date_creation
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $titre_cours,
            $description_cours,
            $contenu_cours,
            $support_cours,
            $id_matiere,
            $id_professeur_session,
            $niveau_etude,
            $annee_scolaire,
            $semestre,
            $statut
        ]);
        
        $id_cours = $pdo->lastInsertId();
        
        // Récupérer le cours créé avec les informations de la matière
        $stmt = $pdo->prepare("
            SELECT 
                c.id_cours,
                c.titre_cours,
                c.description_cours,
                c.contenu_cours,
                c.support_cours,
                c.date_creation,
                c.niveau_etude,
                c.semestre,
                c.statut,
                m.nom_matiere,
                m.id_matiere
            FROM cours c
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            WHERE c.id_cours = ?
        ");
        $stmt->execute([$id_cours]);
        $cours = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(true, 'Le cours a été créé avec succès.', ['cours' => $cours]);
    } catch (PDOException $e) {
        error_log("Erreur SQL lors de la création du cours: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la création du cours. Veuillez réessayer.');
    }
}

/**
 * Modifier un cours existant
 */
function modifierCours($pdo, $id_professeur_session) {
    $id_cours = isset($_POST['courseId']) ? intval($_POST['courseId']) : 0;
    
    if ($id_cours <= 0) {
        jsonResponse(false, 'ID du cours invalide.');
    }
    
    // Vérifier que le cours appartient bien au professeur
    $stmt = $pdo->prepare("SELECT id_professeur, support_cours FROM cours WHERE id_cours = ?");
    $stmt->execute([$id_cours]);
    $cours_existant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cours_existant) {
        jsonResponse(false, 'Cours introuvable.');
    }
    
    if ($cours_existant['id_professeur'] != $id_professeur_session) {
        jsonResponse(false, 'Vous n\'êtes pas autorisé à modifier ce cours.');
    }
    
    // Validation des champs
    $titre_cours = isset($_POST['titre_cours']) ? trim($_POST['titre_cours']) : '';
    $id_matiere = isset($_POST['id_matiere']) ? intval($_POST['id_matiere']) : 0;
    $niveau_etude = isset($_POST['niveau_etude']) ? trim($_POST['niveau_etude']) : '';
    $description_cours = isset($_POST['description_cours']) ? trim($_POST['description_cours']) : '';
    $contenu_cours = isset($_POST['contenu_cours']) ? trim($_POST['contenu_cours']) : '';
    $semestre = isset($_POST['semestre']) ? trim($_POST['semestre']) : '1';
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : 'brouillon';
    $annee_scolaire = isset($_POST['annee_scolaire']) ? trim($_POST['annee_scolaire']) : '2024-2025';
    
    if (empty($titre_cours) || $id_matiere <= 0 || empty($niveau_etude) || empty($description_cours)) {
        jsonResponse(false, 'Veuillez remplir tous les champs obligatoires.');
    }
    
    // Gérer le fichier
    $support_cours = $cours_existant['support_cours']; // Garder l'ancien fichier par défaut
    
    // Si un nouveau fichier est uploadé
    if (isset($_FILES['support_cours']) && $_FILES['support_cours']['error'] === UPLOAD_ERR_OK) {
        // Supprimer l'ancien fichier
        if (!empty($cours_existant['support_cours']) && file_exists('../' . $cours_existant['support_cours'])) {
            unlink('../' . $cours_existant['support_cours']);
        }
        
        // Upload du nouveau fichier
        $support_cours = uploadFichier($_FILES['support_cours'], $id_professeur_session);
        if ($support_cours === false) {
            jsonResponse(false, 'Erreur lors du téléchargement du fichier.');
        }
    }
    // Si le fichier existant est supprimé (champ existing_file vide)
    elseif (isset($_POST['existing_file']) && empty($_POST['existing_file']) && !empty($cours_existant['support_cours'])) {
        if (file_exists('../' . $cours_existant['support_cours'])) {
            unlink('../' . $cours_existant['support_cours']);
        }
        $support_cours = null;
    }
    
    // Mettre à jour le cours
    try {
        $stmt = $pdo->prepare("
            UPDATE cours SET
                titre_cours = ?,
                description_cours = ?,
                contenu_cours = ?,
                support_cours = ?,
                id_matiere = ?,
                niveau_etude = ?,
                semestre = ?,
                statut = ?,
                annee_scolaire = ?
            WHERE id_cours = ? AND id_professeur = ?
        ");
        
        $stmt->execute([
            $titre_cours,
            $description_cours,
            $contenu_cours,
            $support_cours,
            $id_matiere,
            $niveau_etude,
            $semestre,
            $statut,
            $annee_scolaire,
            $id_cours,
            $id_professeur_session
        ]);
        
        // Récupérer le cours mis à jour
        $stmt = $pdo->prepare("
            SELECT 
                c.id_cours,
                c.titre_cours,
                c.description_cours,
                c.contenu_cours,
                c.support_cours,
                c.date_creation,
                c.niveau_etude,
                c.semestre,
                c.statut,
                m.nom_matiere,
                m.id_matiere
            FROM cours c
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            WHERE c.id_cours = ?
        ");
        $stmt->execute([$id_cours]);
        $cours = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(true, 'Le cours a été modifié avec succès.', ['cours' => $cours]);
    } catch (PDOException $e) {
        error_log("Erreur SQL lors de la modification du cours: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la modification du cours. Veuillez réessayer.');
    }
}

/**
 * Supprimer un cours
 */
function supprimerCours($pdo, $id_professeur_session) {
    $id_cours = isset($_POST['id_cours']) ? intval($_POST['id_cours']) : 0;
    
    if ($id_cours <= 0) {
        jsonResponse(false, 'ID du cours invalide.');
    }
    
    // Vérifier que le cours appartient bien au professeur
    $stmt = $pdo->prepare("SELECT id_professeur, support_cours, titre_cours FROM cours WHERE id_cours = ?");
    $stmt->execute([$id_cours]);
    $cours = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cours) {
        jsonResponse(false, 'Cours introuvable.');
    }
    
    if ($cours['id_professeur'] != $id_professeur_session) {
        jsonResponse(false, 'Vous n\'êtes pas autorisé à supprimer ce cours.');
    }
    
    try {
        // Supprimer le fichier physique s'il existe
        if (!empty($cours['support_cours']) && file_exists('../' . $cours['support_cours'])) {
            unlink('../' . $cours['support_cours']);
        }
        
        // Supprimer le cours de la base de données
        $stmt = $pdo->prepare("DELETE FROM cours WHERE id_cours = ? AND id_professeur = ?");
        $stmt->execute([$id_cours, $id_professeur_session]);
        
        jsonResponse(true, 'Le cours "' . htmlspecialchars($cours['titre_cours']) . '" a été supprimé avec succès.');
    } catch (PDOException $e) {
        error_log("Erreur SQL lors de la suppression du cours: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la suppression du cours. Veuillez réessayer.');
    }
}

/**
 * Upload d'un fichier
 * @param array $file Fichier $_FILES
 * @param int $id_professeur ID du professeur
 * @return string|false Chemin du fichier ou false en cas d'erreur
 */
function uploadFichier($file, $id_professeur) {
    // Dossier de destination
    $upload_dir = '../cours_prof/';
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Vérifier la taille du fichier (10 Mo max)
    $max_size = 10 * 1024 * 1024; // 10 Mo
    if ($file['size'] > $max_size) {
        return false;
    }
    
    // Extensions autorisées
    $allowed_extensions = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return false;
    }
    
    // Générer un nom de fichier unique
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    $new_filename = $id_professeur . '_' . $timestamp . '_' . $random . '.' . $file_extension;
    $destination = $upload_dir . $new_filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Retourner le chemin relatif
        return 'cours_prof/' . $new_filename;
    }
    
    return false;
}
?>