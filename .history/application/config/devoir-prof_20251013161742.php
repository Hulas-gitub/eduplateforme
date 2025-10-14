<?php
/**
 * Code à placer en HAUT de la page HTML des devoirs du professeur
 * Récupère tous les devoirs créés par le prof et les devoirs rendus par les élèves
 */

require_once __DIR__ . '/config/cheksession.php';

// Vérifier que c'est bien un professeur
checkUserType('professeur');

// Récupérer les infos du professeur connecté
$user_info = getUserInfo();
$id_professeur = $user_info['user_id'];
$annee_scolaire = '2025-2026'; // Ou depuis une config

try {
    // ========================================
    // 1. RÉCUPÉRER LES MATIÈRES DU PROFESSEUR
    // ========================================
    $stmt_matieres = $pdo->prepare("
        SELECT DISTINCT 
            m.id_matiere,
            m.nom_matiere
        FROM prof_matiere pm
        INNER JOIN matiere m ON pm.id_matiere = m.id_matiere
        WHERE pm.id_professeur = :id_professeur
        AND pm.annee_scolaire = :annee_scolaire
        AND pm.statut = 'actif'
        ORDER BY m.nom_matiere
    ");
    $stmt_matieres->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
    $matieres_json = json_encode($matieres, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 2. RÉCUPÉRER LES NIVEAUX D'ÉTUDE DU PROFESSEUR
    // ========================================
    $stmt_niveaux = $pdo->prepare("
    
sql
SELECT DISTINCT n.niveau_etude
FROM niveau_etude n
WHERE n.id_professeur = ;id_professeur
  AND n.annee_scolaire = :annee_scolaire
ORDER BY n.niveau_etude;


    ");
    $stmt_niveaux->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $niveaux = $stmt_niveaux->fetchAll(PDO::FETCH_COLUMN);
    $niveaux_json = json_encode($niveaux, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 3. RÉCUPÉRER TOUS LES DEVOIRS CRÉÉS PAR LE PROF
    // ========================================
    $stmt_devoirs = $pdo->prepare("
        SELECT 
            d.id_devoir,
            d.titre_devoir,
            d.description_devoir,
            d.enonce_devoir,
            d.fichier_enonce,
            d.date_creation,
            d.date_limite,
            d.note_max,
            d.niveau_etude,
            d.type_devoir,
            d.statut,
            m.nom_matiere,
            m.id_matiere,
            -- Nombre d'élèves ayant rendu
            COUNT(DISTINCT CASE 
                WHEN dr.statut IN ('rendu', 'noté') 
                THEN dr.id_eleve 
            END) as rendus_count,
            -- Nombre total d'élèves concernés
            COUNT(DISTINCT CASE 
                WHEN i.statut_inscription IN ('validée', 'en_attente') 
                AND e.niveau_etude = d.niveau_etude 
                AND e.statut = 'actif'
                AND i.annee_scolaire = :annee_scolaire
                THEN e.id_eleve 
            END) as total_eleves
        FROM devoir d
        INNER JOIN matiere m ON d.id_matiere = m.id_matiere
        LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir
        LEFT JOIN inscription i ON i.id_matiere = d.id_matiere
        LEFT JOIN eleve e ON i.id_eleve = e.id_eleve
        WHERE d.id_professeur = :id_professeur
        GROUP BY 
            d.id_devoir,
            d.titre_devoir,
            d.description_devoir,
            d.enonce_devoir,
            d.fichier_enonce,
            d.date_creation,
            d.date_limite,
            d.note_max,
            d.niveau_etude,
            d.type_devoir,
            d.statut,
            m.nom_matiere,
            m.id_matiere
        ORDER BY d.date_creation DESC
    ");
    $stmt_devoirs->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $devoirs = $stmt_devoirs->fetchAll(PDO::FETCH_ASSOC);
    $devoirs_json = json_encode($devoirs, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 4. RÉCUPÉRER LES DEVOIRS RENDUS PAR LES ÉLÈVES
    // ========================================
    $stmt_rendus = $pdo->prepare("
        SELECT 
            dr.id_devoir_rendre,
            dr.id_devoir,
            dr.id_eleve,
            dr.titre_devoir,
            dr.description_devoir,
            dr.fichier_rendu,
            dr.date_rendu,
            dr.note_obtenue,
            dr.note_max,
            dr.statut,
            dr.commentaire_professeur,
            dr.niveau_etude,
            dr.type_devoir,
            dr.date_limite,
            e.nom_eleve,
            e.prenom_eleve,
            e.photo_eleve,
            m.nom_matiere,
            m.id_matiere
        FROM devoirs_rendre dr
        INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
        INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
        WHERE dr.id_professeur = :id_professeur
        AND e.statut = 'actif'
        ORDER BY 
            CASE dr.statut
                WHEN 'rendu' THEN 1
                WHEN 'en_attente' THEN 2
                WHEN 'noté' THEN 3
                WHEN 'en_retard' THEN 4
            END,
            dr.date_rendu DESC
    ");
    $stmt_rendus->execute([':id_professeur' => $id_professeur]);
    $devoirs_rendus = $stmt_rendus->fetchAll(PDO::FETCH_ASSOC);
    $devoirs_rendus_json = json_encode($devoirs_rendus, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log("Erreur récupération devoirs: " . $e->getMessage());
    $matieres = [];
    $niveaux = [];
    $devoirs = [];
    $devoirs_rendus = [];
    $matieres_json = '[]';
    $niveaux_json = '[]';
    $devoirs_json = '[]';
    $devoirs_rendus_json = '[]';
}
?>
<?php
/**
 * API CRUD pour la gestion des devoirs professeur
 * Emplacement: config/devoir_prof.php
 */

// Nettoyer l'output buffer
ob_start();

require_once './cheksession.php';

ob_end_clean();

// Fonction de réponse JSON
function jsonResponse($success, $message, $data = null) {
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

// Vérifications de session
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

// Vérifier la méthode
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
            creerDevoir($pdo, $id_professeur_session);
            break;
            
        case 'update':
            modifierDevoir($pdo, $id_professeur_session);
            break;
            
        case 'delete':
            supprimerDevoir($pdo, $id_professeur_session);
            break;
            
        case 'noter':
            noterDevoir($pdo, $id_professeur_session);
            break;
            
        default:
            jsonResponse(false, 'Action non reconnue.');
    }
} catch (Exception $e) {
    error_log("Erreur devoir_prof.php: " . $e->getMessage());
    jsonResponse(false, 'Une erreur est survenue. Veuillez réessayer.');
}

/**
 * Créer un nouveau devoir
 */
function creerDevoir($pdo, $id_professeur_session) {
    // Validation des champs
    $titre_devoir = isset($_POST['titre_devoir']) ? trim($_POST['titre_devoir']) : '';
    $description_devoir = isset($_POST['description_devoir']) ? trim($_POST['description_devoir']) : '';
    $enonce_devoir = isset($_POST['enonce_devoir']) ? trim($_POST['enonce_devoir']) : '';
    $id_matiere = isset($_POST['id_matiere']) ? intval($_POST['id_matiere']) : 0;
    $niveau_etude = isset($_POST['niveau_etude']) ? trim($_POST['niveau_etude']) : '';
    $type_devoir = isset($_POST['type_devoir']) ? trim($_POST['type_devoir']) : 'devoir_maison';
    $date_limite = isset($_POST['date_limite']) ? trim($_POST['date_limite']) : '';
    $note_max = isset($_POST['note_max']) ? floatval($_POST['note_max']) : 20.00;
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : 'brouillon';
    
    // Vérifications
    if (empty($titre_devoir)) {
        jsonResponse(false, 'Le titre du devoir est obligatoire.');
    }
    
    if ($id_matiere <= 0) {
        jsonResponse(false, 'Veuillez sélectionner une matière.');
    }
    
    if (empty($niveau_etude)) {
        jsonResponse(false, 'Veuillez sélectionner une classe.');
    }
    
    if (empty($date_limite)) {
        jsonResponse(false, 'La date limite est obligatoire.');
    }
    
    if (empty($enonce_devoir)) {
        jsonResponse(false, 'L\'énoncé du devoir est obligatoire.');
    }
    
    // Vérifier que la matière est assignée au prof
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM prof_matiere 
        WHERE id_professeur = ? 
        AND id_matiere = ? 
        AND statut = 'actif'
    ");
    $stmt->execute([$id_professeur_session, $id_matiere]);
    
    if ($stmt->fetchColumn() == 0) {
        jsonResponse(false, 'Cette matière ne vous est pas assignée.');
    }
    
    // Gérer l'upload du fichier
    $fichier_enonce = null;
    if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
        $fichier_enonce = uploadFichierDevoir($_FILES['fichier_enonce'], $id_professeur_session);
        if ($fichier_enonce === false) {
            jsonResponse(false, 'Erreur lors du téléchargement du fichier.');
        }
    }
    
    // Insérer le devoir
    try {
        $stmt = $pdo->prepare("
            INSERT INTO devoir (
                titre_devoir, description_devoir, enonce_devoir, fichier_enonce,
                date_limite, note_max, id_matiere, id_professeur,
                niveau_etude, type_devoir, statut, date_creation
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $titre_devoir,
            $description_devoir,
            $enonce_devoir,
            $fichier_enonce,
            $date_limite,
            $note_max,
            $id_matiere,
            $id_professeur_session,
            $niveau_etude,
            $type_devoir,
            $statut
        ]);
        
        $id_devoir = $pdo->lastInsertId();
        
        // Récupérer le devoir créé
        $stmt = $pdo->prepare("
            SELECT 
                d.*,
                m.nom_matiere,
                0 as rendus_count,
                0 as total_eleves
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            WHERE d.id_devoir = ?
        ");
        $stmt->execute([$id_devoir]);
        $devoir = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(true, 'Le devoir a été créé avec succès.', ['devoir' => $devoir]);
        
    } catch (PDOException $e) {
        error_log("Erreur création devoir: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la création du devoir.');
    }
}

/**
 * Modifier un devoir existant
 */
function modifierDevoir($pdo, $id_professeur_session) {
    $id_devoir = isset($_POST['id_devoir']) ? intval($_POST['id_devoir']) : 0;
    
    if ($id_devoir <= 0) {
        jsonResponse(false, 'ID du devoir invalide.');
    }
    
    // Vérifier que le devoir appartient au prof
    $stmt = $pdo->prepare("SELECT id_professeur, fichier_enonce FROM devoir WHERE id_devoir = ?");
    $stmt->execute([$id_devoir]);
    $devoir_existant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$devoir_existant) {
        jsonResponse(false, 'Devoir introuvable.');
    }
    
    if ($devoir_existant['id_professeur'] != $id_professeur_session) {
        jsonResponse(false, 'Vous n\'êtes pas autorisé à modifier ce devoir.');
    }
    
    // Récupérer les champs
    $titre_devoir = isset($_POST['titre_devoir']) ? trim($_POST['titre_devoir']) : '';
    $description_devoir = isset($_POST['description_devoir']) ? trim($_POST['description_devoir']) : '';
    $enonce_devoir = isset($_POST['enonce_devoir']) ? trim($_POST['enonce_devoir']) : '';
    $id_matiere = isset($_POST['id_matiere']) ? intval($_POST['id_matiere']) : 0;
    $niveau_etude = isset($_POST['niveau_etude']) ? trim($_POST['niveau_etude']) : '';
    $type_devoir = isset($_POST['type_devoir']) ? trim($_POST['type_devoir']) : 'devoir_maison';
    $date_limite = isset($_POST['date_limite']) ? trim($_POST['date_limite']) : '';
    $note_max = isset($_POST['note_max']) ? floatval($_POST['note_max']) : 20.00;
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : 'brouillon';
    
    if (empty($titre_devoir) || $id_matiere <= 0 || empty($niveau_etude) || empty($date_limite)) {
        jsonResponse(false, 'Veuillez remplir tous les champs obligatoires.');
    }
    
    // Gérer le fichier
    $fichier_enonce = $devoir_existant['fichier_enonce'];
    
    if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
        // Supprimer l'ancien fichier
        if (!empty($devoir_existant['fichier_enonce']) && file_exists('../' . $devoir_existant['fichier_enonce'])) {
            unlink('../' . $devoir_existant['fichier_enonce']);
        }
        
        $fichier_enonce = uploadFichierDevoir($_FILES['fichier_enonce'], $id_professeur_session);
        if ($fichier_enonce === false) {
            jsonResponse(false, 'Erreur lors du téléchargement du fichier.');
        }
    }
    
    // Mettre à jour
    try {
        $stmt = $pdo->prepare("
            UPDATE devoir SET
                titre_devoir = ?,
                description_devoir = ?,
                enonce_devoir = ?,
                fichier_enonce = ?,
                date_limite = ?,
                note_max = ?,
                id_matiere = ?,
                niveau_etude = ?,
                type_devoir = ?,
                statut = ?
            WHERE id_devoir = ? AND id_professeur = ?
        ");
        
        $stmt->execute([
            $titre_devoir,
            $description_devoir,
            $enonce_devoir,
            $fichier_enonce,
            $date_limite,
            $note_max,
            $id_matiere,
            $niveau_etude,
            $type_devoir,
            $statut,
            $id_devoir,
            $id_professeur_session
        ]);
        
        // Récupérer le devoir mis à jour
        $stmt = $pdo->prepare("
            SELECT 
                d.*,
                m.nom_matiere
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            WHERE d.id_devoir = ?
        ");
        $stmt->execute([$id_devoir]);
        $devoir = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse(true, 'Le devoir a été modifié avec succès.', ['devoir' => $devoir]);
        
    } catch (PDOException $e) {
        error_log("Erreur modification devoir: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la modification.');
    }
}

/**
 * Supprimer un devoir
 */
function supprimerDevoir($pdo, $id_professeur_session) {
    $id_devoir = isset($_POST['id_devoir']) ? intval($_POST['id_devoir']) : 0;
    
    if ($id_devoir <= 0) {
        jsonResponse(false, 'ID du devoir invalide.');
    }
    
    // Vérifier que le devoir appartient au prof
    $stmt = $pdo->prepare("SELECT id_professeur, fichier_enonce, titre_devoir FROM devoir WHERE id_devoir = ?");
    $stmt->execute([$id_devoir]);
    $devoir = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$devoir) {
        jsonResponse(false, 'Devoir introuvable.');
    }
    
    if ($devoir['id_professeur'] != $id_professeur_session) {
        jsonResponse(false, 'Vous n\'êtes pas autorisé à supprimer ce devoir.');
    }
    
    try {
        // Supprimer le fichier physique
        if (!empty($devoir['fichier_enonce']) && file_exists('../' . $devoir['fichier_enonce'])) {
            unlink('../' . $devoir['fichier_enonce']);
        }
        
        // Supprimer de la BDD
        $stmt = $pdo->prepare("DELETE FROM devoir WHERE id_devoir = ? AND id_professeur = ?");
        $stmt->execute([$id_devoir, $id_professeur_session]);
        
        jsonResponse(true, 'Le devoir "' . htmlspecialchars($devoir['titre_devoir']) . '" a été supprimé avec succès.');
        
    } catch (PDOException $e) {
        error_log("Erreur suppression devoir: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la suppression.');
    }
}

/**
 * Noter un devoir rendu par un élève
 */
function noterDevoir($pdo, $id_professeur_session) {
    $id_devoir_rendre = isset($_POST['id_devoir_rendre']) ? intval($_POST['id_devoir_rendre']) : 0;
    $note_obtenue = isset($_POST['note_obtenue']) ? floatval($_POST['note_obtenue']) : 0;
    $commentaire = isset($_POST['commentaire_professeur']) ? trim($_POST['commentaire_professeur']) : '';
    
    if ($id_devoir_rendre <= 0) {
        jsonResponse(false, 'ID du devoir rendu invalide.');
    }
    
    // Vérifier que le devoir appartient au prof
    $stmt = $pdo->prepare("SELECT note_max FROM devoirs_rendre WHERE id_devoir_rendre = ? AND id_professeur = ?");
    $stmt->execute([$id_devoir_rendre, $id_professeur_session]);
    $rendu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rendu) {
        jsonResponse(false, 'Devoir rendu introuvable ou non autorisé.');
    }
    
    if ($note_obtenue > $rendu['note_max']) {
        jsonResponse(false, 'La note ne peut pas dépasser ' . $rendu['note_max'] . ' points.');
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE devoirs_rendre 
            SET note_obtenue = ?,
                commentaire_professeur = ?,
                statut = 'noté'
            WHERE id_devoir_rendre = ? AND id_professeur = ?
        ");
        
        $stmt->execute([
            $note_obtenue,
            $commentaire,
            $id_devoir_rendre,
            $id_professeur_session
        ]);
        
        jsonResponse(true, 'Le devoir a été noté avec succès.');
        
    } catch (PDOException $e) {
        error_log("Erreur notation devoir: " . $e->getMessage());
        jsonResponse(false, 'Erreur lors de la notation.');
    }
}

/**
 * Upload d'un fichier devoir
 */
function uploadFichierDevoir($file, $id_professeur) {
    $upload_dir = '../upload/devoir_a_faire/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Taille max: 50 Mo
    $max_size = 50 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return false;
    }
    
    // Extensions autorisées
    $allowed_extensions = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return false;
    }
    
    // Nom unique
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    $new_filename = 'devoir_' . $id_professeur . '_' . $timestamp . '_' . $random . '.' . $file_extension;
    $destination = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'upload/devoir_a_faire/' . $new_filename;
    }
    
    return false;
}
?>