<?php
// Inclure les fichiers nécessaires
require_once './comon/checksession.php';
require_once './comon/database.php';

// Vérifier que l'utilisateur est un professeur
checkUserType('professeur');

// Récupérer les informations du professeur connecté
$user = getUserInfo();
$id_professeur = $user['user_id'];
$annee_scolaire = '2024-2025'; // Année scolaire en cours

// Fonction pour récupérer les matières du professeur
function getMatieresProfesseur($pdo, $id_professeur, $annee_scolaire) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id_matiere, m.nom_matiere, m.coefficient
            FROM prof_matiere pm
            INNER JOIN matiere m ON pm.id_matiere = m.id_matiere
            WHERE pm.id_professeur = ? 
            AND pm.annee_scolaire = ? 
            AND pm.statut = 'actif'
            AND m.statut = 'active'
            ORDER BY m.nom_matiere ASC
        ");
        $stmt->execute([$id_professeur, $annee_scolaire]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getMatieresProfesseur: " . $e->getMessage());
        return [];
    }
}

// Fonction pour récupérer les niveaux d'étude du professeur
function getNiveauxProfesseur($pdo, $id_professeur, $annee_scolaire) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT niveau_etude
            FROM niveau_etude
            WHERE id_professeur = ? 
            AND annee_scolaire = ? 
            AND statut = 'actif'
            ORDER BY 
                CASE 
                    WHEN niveau_etude LIKE '2nde%' THEN 1
                    WHEN niveau_etude LIKE '1ère%' OR niveau_etude LIKE '1Ã¨re%' THEN 2
                    WHEN niveau_etude LIKE 'Tle%' THEN 3
                    ELSE 4
                END,
                niveau_etude ASC
        ");
        $stmt->execute([$id_professeur, $annee_scolaire]);
        $niveaux = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Log pour debug
        error_log("Niveaux récupérés pour prof $id_professeur: " . json_encode($niveaux));
        
        return $niveaux;
    } catch (PDOException $e) {
        error_log("Erreur getNiveauxProfesseur: " . $e->getMessage());
        return [];
    }
}

// Fonction pour récupérer les cours du professeur
function getCoursProfesseur($pdo, $id_professeur, $annee_scolaire) {
    try {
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
            WHERE c.id_professeur = ?
            AND c.annee_scolaire = ?
            ORDER BY c.date_creation DESC
        ");
        $stmt->execute([$id_professeur, $annee_scolaire]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getCoursProfesseur: " . $e->getMessage());
        return [];
    }
}

// Récupérer les données
$matieres = getMatieresProfesseur($pdo, $id_professeur, $annee_scolaire);
$niveaux = getNiveauxProfesseur($pdo, $id_professeur, $annee_scolaire);
$cours = getCoursProfesseur($pdo, $id_professeur, $annee_scolaire);

// Convertir en JSON pour JavaScript
$matieres_json = json_encode($matieres, JSON_HEX_APOS | JSON_HEX_QUOT);
$niveaux_json = json_encode($niveaux, JSON_HEX_APOS | JSON_HEX_QUOT);
$cours_json = json_encode($cours, JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Matières</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
   <link rel="stylesheet" href="assets/css/cours-prof.css">
</head>
<body>
    <div class="overlay" id="overlay"></div>
    
    <aside class="sidebar" id="sidebar">
        <div class="logo-container">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="logo-text">
                <h2>EduPlatform</h2>
                <p>Cours de Soutien</p>
            </div>
        </div>
        <nav>
            <a href="tableau-de-bord-prof.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-book-open"></i>
                <span>Mes Matières</span>
            </a>
            <a href="devoir-prof.php" class="menu-item">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="emploi-du-temps-prof.php" class="menu-item">
                <i class="fas fa-credit-card"></i>
                <span>Emploi du temps</span>
            </a>
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
        <a href="#" class="menu-item logout-btn" id="logoutBtn" style="margin-top: 40px;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Déconnexion</span>
        </a>
    </aside>
    
    <?php require_once './comon/header.php'; ?>
    
    <div class="notification-popup" id="notificationPopup">
        <div class="notification-header">
            <h3>Notifications</h3>
            <span class="mark-read-btn">Tout marquer lu</span>
        </div>
        <div class="notification-list">
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(79, 124, 255, 0.1); color: #4F7CFF;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="notification-content">
                    <h4>Nouveau cours disponible</h4>
                    <p>Mathématiques - Analyse : Les suites numériques</p>
                    <span class="notification-time">Il y a 2 jours</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="notification-content">
                    <h4>Cours confirmé</h4>
                    <p>Votre cours de Physique est confirmé pour demain à 14h</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Paiement en attente</h4>
                    <p>Votre dernier paiement est en attente de validation</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="notification-content">
                    <h4>Nouveau rapport disponible</h4>
                    <p>Votre rapport de progression du mois est disponible</p>
                    <span class="notification-time">Il y a 5 jours</span>
                </div>
            </div>
        </div>
    </div>
    

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Cours - Professeur</title>
    <link rel="stylesheet" href="path/to/your/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require_once './comon/header.php'; ?>
   
<?php
require_once './cheksession.php'; // Ajuste le chemin selon ta structure

header('Content-Type: application/json');


// Fonction pour retourner une réponse JSON
function jsonResponse($success, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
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
        jsonResponse(false, 'Ce niveau d\'étude ne vous est pas assigné.');
    }
    
    // Gérer l'upload du fichier
    $support_cours = null;
    if (isset($_FILES['support_cours']) && $_FILES['support_cours']['error'] === UPLOAD_ERR_OK) {
        $support_cours = uploadFichier($_FILES['support_cours'], $id_professeur_session);
        if ($support_cours === false) {
            jsonResponse(false, 'Erreur lors du téléchargement du fichier.');
        }
    }
    
    // Insérer le cours dans la base de données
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
}

/**
 * Modifier un cours existant
 */
function modifierCours($pdo, $id_professeur_session) {
    // Récupérer l'ID du cours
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
}

/**
 * Supprimer un cours
 */
function supprimerCours($pdo, $id_professeur_session) {
    // Récupérer l'ID du cours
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
    
    // Supprimer le fichier physique s'il existe
    if (!empty($cours['support_cours']) && file_exists('../' . $cours['support_cours'])) {
        unlink('../' . $cours['support_cours']);
    }
    
    // Supprimer le cours de la base de données
    $stmt = $pdo->prepare("DELETE FROM cours WHERE id_cours = ? AND id_professeur = ?");
    $stmt->execute([$id_cours, $id_professeur_session]);
    
    jsonResponse(true, 'Le cours "' . $cours['titre_cours'] . '" a été supprimé avec succès.');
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
   <main class="main-content" id="mainContent">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-book-open"></i> Mes matières</h1>
                <p><span id="totalCoursCount"><?php echo count($matieres); ?></span> matières assignées</p>
            </div>
            <button class="new-course-btn" id="newCourseBtn">
                <i class="fas fa-plus"></i>
                Nouveau cours
            </button>
        </div>
        
        <!-- Section des matières assignées -->
        <div class="courses-grid" id="assignedSubjectsGrid">
            <?php
            $colors = ['blue', 'purple', 'green', 'yellow', 'cyan', 'red', 'orange', 'pink'];
            $icons = [
                'Mathématiques' => 'fa-calculator',
                'Physique-Chimie' => 'fa-atom',
                'Sciences de la Vie et de la Terre' => 'fa-microscope',
                'Français' => 'fa-book',
                'Anglais' => 'fa-language',
                'Histoire-Géographie' => 'fa-globe',
                'Philosophie' => 'fa-brain',
                'Sport' => 'fa-running',
                'Informatique' => 'fa-laptop-code',
                'Économie' => 'fa-chart-line'
            ];
            
            foreach ($matieres as $index => $matiere) {
                $color = $colors[$index % count($colors)];
                $icon = isset($icons[$matiere['nom_matiere']]) ? $icons[$matiere['nom_matiere']] : 'fa-book';
                
                // Compter les cours pour cette matière
                $cours_count = 0;
                foreach ($cours as $c) {
                    if ($c['id_matiere'] == $matiere['id_matiere']) {
                        $cours_count++;
                    }
                }
            ?>
            <div class="course-card <?php echo $color; ?>">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title"><?php echo htmlspecialchars($matiere['nom_matiere']); ?></div>
                        <div class="course-teacher">Coefficient: <?php echo $matiere['coefficient']; ?></div>
                    </div>
                    <div class="course-icon <?php echo $color; ?>">
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-book-reader"></i>
                            <span><?php echo $cours_count; ?> cours créés</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

        <!-- Section des cours créés par le professeur -->
        <div class="section-divider">
            <span class="section-divider-label">Mes cours créés</span>
        </div>

        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-chalkboard-teacher"></i> Cours créés</h1>
                <p><span id="coursesCount">0</span> cours publiés</p>
            </div>
        </div>

        <div class="courses-grid" id="customCoursesGrid">
            <!-- Les cours seront ajoutés dynamiquement ici -->
        </div>
    </main>

    <!-- Modal Nouveau/Modifier Cours -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajoutez un nouveau cours pour vos élèves</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm" enctype="multipart/form-data">
                    <input type="hidden" id="courseId" name="courseId">
                    <input type="hidden" name="id_professeur" value="<?php echo $id_professeur; ?>">
                    <input type="hidden" name="annee_scolaire" value="<?php echo $annee_scolaire; ?>">
                    
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du cours</h3>
                            <p>Remplissez les détails du cours</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du cours *</label>
                            <input type="text" id="courseTitle" name="titre_cours" class="form-control" placeholder="Ex: Introduction à la physique quantique" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Matière *</label>
                                <select class="form-control" id="courseSubject" name="id_matiere" required>
                                    <option value="">Sélectionner une matière</option>
                                    <?php foreach ($matieres as $matiere): ?>
                                    <option value="<?php echo $matiere['id_matiere']; ?>">
                                        <?php echo htmlspecialchars($matiere['nom_matiere']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Classe *</label>
                                <select class="form-control" id="courseClass" name="niveau_etude" required>
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?php echo htmlspecialchars($niveau); ?>">
                                        <?php echo htmlspecialchars($niveau['niveau_etude']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Semestre *</label>
                                <select class="form-control" id="courseSemester" name="semestre" required>
                                    <option value="1">Semestre 1</option>
                                    <option value="2">Semestre 2</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Statut *</label>
                                <select class="form-control" id="courseStatus" name="statut" required>
                                    <option value="brouillon">Brouillon</option>
                                    <option value="publié">Publié</option>
                                    <option value="archivé">Archivé</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description courte *</label>
                            <textarea class="form-control" id="courseDescription" name="description_cours" placeholder="Brève description du cours..." rows="3" required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Contenu du cours</label>
                            <textarea class="form-control" id="courseContent" name="contenu_cours" placeholder="Contenu détaillé du cours..." rows="5"></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Support de cours (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Télécharger un fichier</p>
                                <small>Formats acceptés: PDF, DOC, DOCX, PNG, JPG, JPEG (max 10 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" name="support_cours" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                            <input type="hidden" id="existingFile" name="existing_file">
                            <div id="uploadedFileDisplay"></div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="submit" form="courseForm" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> Enregistrer le cours
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Confirmation Suppression -->
    <div class="modal" id="confirmModal">
        <div class="confirm-modal-content">
            <div class="confirm-modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Confirmer la suppression</h3>
            <p>Êtes-vous sûr de vouloir supprimer ce cours ? Cette action est irréversible et toutes les données associées seront définitivement perdues.</p>
            <div class="confirm-modal-actions">
                <button type="button" class="btn btn-secondary" id="confirmCancelBtn">Annuler</button>
                <button type="button" class="btn btn-primary" style="background: var(--danger-color);" id="confirmDeleteBtn">Supprimer</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-content">
            <h4 id="toastTitle">Succès</h4>
            <p id="toastMessage">L'opération a été effectuée avec succès</p>
        </div>
        <button class="toast-close" id="toastClose">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <?php require_once './comon/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        // Données PHP injectées en JavaScript
        const ID_PROFESSEUR = <?php echo $id_professeur; ?>;
        const ANNEE_SCOLAIRE = '<?php echo $annee_scolaire; ?>';
        const MATIERES = <?php echo $matieres_json; ?>;
        const NIVEAUX = <?php echo $niveaux_json; ?>;
        let customCourses = <?php echo $cours_json; ?>;
        
        let editingCourseId = null;
        let courseToDelete = null;

        // Mapping des matières vers les couleurs et icônes
        const subjectStyles = {
            'Mathématiques': { color: 'blue', icon: 'fa-calculator' },
            'Physique-Chimie': { color: 'blue', icon: 'fa-atom' },
            'Sciences de la Vie et de la Terre': { color: 'cyan', icon: 'fa-microscope' },
            'Français': { color: 'purple', icon: 'fa-book' },
            'Anglais': { color: 'green', icon: 'fa-language' },
            'Histoire-Géographie': { color: 'yellow', icon: 'fa-globe' },
            'Philosophie': { color: 'purple', icon: 'fa-brain' },
            'Sport': { color: 'green', icon: 'fa-running' },
            'Informatique': { color: 'red', icon: 'fa-laptop-code' },
            'Économie': { color: 'yellow', icon: 'fa-chart-line' }
        };

        // Éléments DOM
        const customCoursesGrid = document.getElementById('customCoursesGrid');
        const newCourseBtn = document.getElementById('newCourseBtn');
        const courseModal = document.getElementById('courseModal');
        const confirmModal = document.getElementById('confirmModal');
        const cancelBtn = document.getElementById('cancelBtn');
        const confirmCancelBtn = document.getElementById('confirmCancelBtn');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        const courseForm = document.getElementById('courseForm');
        const toast = document.getElementById('toast');
        const toastClose = document.getElementById('toastClose');

        // Fonctions Toast
        function showToast(title, message, type = 'success') {
            const toastIcon = toast.querySelector('.toast-icon i');
            toast.className = `toast toast-${type}`;
            
            if (type === 'success') {
                toastIcon.className = 'fas fa-check-circle';
            } else {
                toastIcon.className = 'fas fa-exclamation-circle';
            }
            
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastMessage').textContent = message;
            
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 4000);
        }

        toastClose.addEventListener('click', () => {
            toast.classList.remove('show');
        });

        // Afficher les cours
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            
            if (customCourses.length === 0) {
                customCoursesGrid.innerHTML = '<p style="text-align: center; padding: 2rem; color: #666;">Aucun cours créé pour le moment. Cliquez sur "Nouveau cours" pour commencer.</p>';
                updateCoursesCount();
                return;
            }
            
            customCourses.forEach(course => {
                const style = subjectStyles[course.nom_matiere] || { color: 'blue', icon: 'fa-book' };
                const statusClass = course.statut === 'publié' ? 'status-publie' : 
                                  course.statut === 'brouillon' ? 'status-brouillon' : 'status-archive';
                const statusText = course.statut === 'publié' ? 'Publié' : 
                                 course.statut === 'brouillon' ? 'Brouillon' : 'Archivé';
                
                const courseCard = document.createElement('div');
                courseCard.className = `course-card ${style.color}`;
                courseCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${escapeHtml(course.titre_cours)}</div>
                            <div class="course-teacher">${escapeHtml(course.niveau_etude)}</div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-book"></i>
                                <span>${escapeHtml(course.nom_matiere)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>${formatDate(course.date_creation)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-info-circle"></i>
                                <span class="status-badge ${statusClass}">${statusText}</span>
                            </div>
                            ${course.support_cours ? `
                            <div class="course-info-item">
                                <i class="fas fa-paperclip"></i>
                                <span>Fichier joint</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                    <div class="course-actions">
                        ${course.support_cours ? `
                        <button class="action-btn btn-download" onclick="downloadFile('${course.support_cours}')">
                            <i class="fas fa-download"></i>
                            Télécharger
                        </button>
                        ` : ''}
                        <button class="action-btn btn-edit" onclick="editCourse(${course.id_cours})">
                            <i class="fas fa-edit"></i>
                            Modifier
                        </button>
                        <button class="action-btn btn-delete" onclick="deleteCourse(${course.id_cours})">
                            <i class="fas fa-trash-alt"></i>
                            Supprimer
                        </button>
                    </div>
                `;
                
                customCoursesGrid.appendChild(courseCard);
            });
            
            updateCoursesCount();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { day: 'numeric', month: 'long', year: 'numeric' };
            return date.toLocaleDateString('fr-FR', options);
        }

        function updateCoursesCount() {
            const publishedCount = customCourses.filter(c => c.statut === 'publié').length;
            document.getElementById('coursesCount').textContent = publishedCount;
        }

        // Télécharger un fichier
        window.downloadFile = function(filepath) {
            window.open(filepath, '_blank');
        };

        // Ouvrir modal pour nouveau cours
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Ajoutez un nouveau cours pour vos élèves';
            courseForm.reset();
            document.getElementById('courseId').value = '';
            document.getElementById('existingFile').value = '';
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        // Éditer un cours
        window.editCourse = function(id) {
            const course = customCourses.find(c => c.id_cours === id);
            if (!course) return;
            
            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le cours';
            
            // Remplir le formulaire
            document.getElementById('courseId').value = course.id_cours;
            document.getElementById('courseTitle').value = course.titre_cours;
            document.getElementById('courseSubject').value = course.id_matiere;
            document.getElementById('courseClass').value = course.niveau_etude;
            document.getElementById('courseSemester').value = course.semestre;
            document.getElementById('courseDescription').value = course.description_cours || '';
            document.getElementById('courseContent').value = course.contenu_cours || '';
            document.getElementById('courseStatus').value = course.statut;
            
            // Afficher le fichier existant
            if (course.support_cours) {
                document.getElementById('existingFile').value = course.support_cours;
                const fileName = course.support_cours.split('/').pop();
                displayExistingFile(fileName, course.support_cours);
            }
            
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        function displayExistingFile(fileName, filePath) {
            const fileExt = fileName.split('.').pop().toLowerCase();
            let icon = 'fa-file';
            let fileType = 'Document';
            
            if (['pdf'].includes(fileExt)) {
                icon = 'fa-file-pdf';
                fileType = 'PDF';
            } else if (['doc', 'docx'].includes(fileExt)) {
                icon = 'fa-file-word';
                fileType = 'Word';
            } else if (['png', 'jpg', 'jpeg'].includes(fileExt)) {
                icon = 'fa-file-image';
                fileType = 'Image';
            }
            
            document.getElementById('uploadedFileDisplay').innerHTML = `
                <div class="uploaded-file">
                    <div class="uploaded-file-info">
                        <div class="uploaded-file-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="uploaded-file-details">
                            <h4>${fileName}</h4>
                            <p>${fileType} • Fichier existant</p>
                        </div>
                    </div>
                    <button type="button" class="remove-file-btn" onclick="removeFile()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }

        // Supprimer un cours
        window.deleteCourse = function(id) {
            courseToDelete = id;
            confirmModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        // Confirmer suppression
        confirmDeleteBtn.addEventListener('click', () => {
            if (courseToDelete) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id_cours', courseToDelete);
                formData.append('id_professeur', ID_PROFESSEUR);

                fetch('/application de prépas/application/config/gerer_cours.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Supprimer du tableau local
                        customCourses = customCourses.filter(c => c.id_cours !== courseToDelete);
                        renderCourses();
                        showToast('Cours supprimé', data.message, 'success');
                    } else {
                        showToast('Erreur', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showToast('Erreur', 'Une erreur est survenue lors de la suppression', 'error');
                });
                
                courseToDelete = null;
            }
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Annuler suppression
        confirmCancelBtn.addEventListener('click', () => {
            courseToDelete = null;
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Annuler modal cours
        cancelBtn.addEventListener('click', () => {
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
        });

        // Soumettre formulaire
        courseForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const formData = new FormData(courseForm);
            formData.append('action', editingCourseId ? 'update' : 'create');
            
            // Afficher un loader sur le bouton
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            fetch('/application de prépas/application/config/', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (editingCourseId) {
                        // Mettre à jour le cours
                        const index = customCourses.findIndex(c => c.id_cours === editingCourseId);
                        if (index !== -1) {
                            customCourses[index] = data.cours;
                        }
                        showToast('Cours modifié', data.message, 'success');
                    } else {
                        // Ajouter le nouveau cours
                        customCourses.unshift(data.cours);
                        showToast('Cours créé', data.message, 'success');
                    }
                    
                    renderCourses();
                    courseModal.classList.remove('active');
                    document.body.style.overflow = 'auto';
                    courseForm.reset();
                    document.getElementById('uploadedFileDisplay').innerHTML = '';
                } else {
                    showToast('Erreur', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showToast('Erreur', 'Une erreur est survenue lors de l\'enregistrement', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });

        // File Upload
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        const uploadedFileDisplay = document.getElementById('uploadedFileDisplay');
        
        fileUploadArea.addEventListener('click', () => {
            fileInput.click();
        });
        
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 10 * 1024 * 1024) {
                    showToast('Erreur', 'Le fichier est trop volumineux. Taille maximale: 10 Mo', 'error');
                    fileInput.value = '';
                    return;
                }
                
                displayUploadedFile(file);
            }
        });
        
        function displayUploadedFile(file) {
            const fileSize = (file.size / 1024 / 1024).toFixed(2);
            const fileExt = file.name.split('.').pop().toLowerCase();
            let icon = 'fa-file';
            let fileType = 'Document';
            
            if (['pdf'].includes(fileExt)) {
                icon = 'fa-file-pdf';
                fileType = 'PDF';
            } else if (['doc', 'docx'].includes(fileExt)) {
                icon = 'fa-file-word';
                fileType = 'Word';
            } else if (['png', 'jpg', 'jpeg'].includes(fileExt)) {
                icon = 'fa-file-image';
                fileType = 'Image';
            }
            
            uploadedFileDisplay.innerHTML = `
                <div class="uploaded-file">
                    <div class="uploaded-file-info">
                        <div class="uploaded-file-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="uploaded-file-details">
                            <h4>${escapeHtml(file.name)}</h4>
                            <p>${fileType} • ${fileSize} Mo</p>
                        </div>
                    </div>
                    <button type="button" class="remove-file-btn" onclick="removeFile()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }
        
        window.removeFile = function() {
            fileInput.value = '';
            document.getElementById('existingFile').value = '';
            uploadedFileDisplay.innerHTML = '';
        };

        // Initialiser
        renderCourses();
    </script>
</body>
</html>
</body>
</html>