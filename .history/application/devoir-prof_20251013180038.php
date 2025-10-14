<?php
require_once './config/cheksession.php';

/**
 * Code à placer en HAUT de la page HTML des devoirs du professeur
 * Récupère tous les devoirs créés par le prof et les devoirs rendus par les élèves
 */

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

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Devoirs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
          <link rel="icon" type="image/png" href="./application/assets/images/logo.png ">
  <link rel="stylesheet" href="assets/css/devoir-prof.css">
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
            <a href="cours-prof.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes Cours</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes Devoirs</span>
            </a>
            <a href="emploi-du-temps-prof.php" class="menu-item">
                <i class="fas fa-calendar"></i>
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
                    <h4>Nouveau devoir rendu</h4>
                    <p>3 élèves ont rendu leur devoir de mathématiques</p>
                    <span class="notification-time">Il y a 2 heures</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir complété</h4>
                    <p>Tous les élèves ont rendu leur devoir de physique</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Date limite approche</h4>
                    <p>Le devoir de chimie expire dans 2 jours</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
        </div>
    </div>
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
        header('Location: ../index.php');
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
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-pencil-alt"></i> Gestion des Devoirs</h1>
                <p><span id="devoirsCount">6</span> devoirs créés</p>
            </div>
            <button class="new-course-btn" id="newCourseBtn">
                <i class="fas fa-plus"></i>
                Ajouter un devoir
            </button>
        </div>

        <div class="filter-controls">
            <select class="filter-select" id="filterType">
                <option value="">Tous les types</option>
                <option value="maison">Devoir de maison</option>
                <option value="recherche">Devoir de recherche</option>
                <option value="application">Exercice d'application</option>
                <option value="exercice">Exercice de maison</option>
            </select>
            <select class="filter-select" id="filterClass">
                <option value="">Toutes les classes</option>
                <option value="seconde">Seconde</option>
                <option value="premiere">Première</option>
                <option value="terminale">Terminale</option>
            </select>
            <select class="filter-select" id="filterStatus">
                <option value="">Tous les statuts</option>
                <option value="publie">Publié</option>
                <option value="brouillon">Brouillon</option>
                <option value="ferme">Fermé</option>
            </select>
            <div class="view-toggle">
                <button class="view-btn active" id="gridViewBtn">
                    <i class="fas fa-th-large"></i>
                </button>
                <button class="view-btn" id="listViewBtn">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </div>
       
        <div class="courses-grid" id="customCoursesGrid">
            <!-- Les devoirs seront ajoutés dynamiquement ici -->
        </div>
    </main>

    <!-- Modal ajouter devoir/Modifier Devoir -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Créer un nouveau devoir</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm">
                    <input type="hidden" id="courseId">
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du devoir</h3>
                            <p>Remplissez les détails du devoir</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du devoir</label>
                            <input type="text" id="courseTitle" class="form-control" placeholder="Ex: Devoir de mathématiques - Chapitre 5" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Type de devoir</label>
                            <select class="form-control" id="courseType" required>
                                <option value="">Sélectionner un type</option>
                                <option value="maison">Devoir de maison</option>
                                <option value="recherche">Devoir de recherche</option>
                                <option value="application">Exercice d'application</option>
                                <option value="exercice">Exercice de maison</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Matière</label>
                                <select class="form-control" id="courseSubject" required>
                                    <option value="">Sélectionner une matière</option>
                                    <option value="maths">Mathématiques</option>
                                    <option value="physique">Physique</option>
                                    <option value="chimie">Chimie</option>
                                    <option value="svt">SVT</option>
                                    <option value="francais">Français</option>
                                    <option value="anglais">Anglais</option>
                                    <option value="histoire">Histoire-Géographie</option>
                                    <option value="philo">Philosophie</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Classe</label>
                                <select class="form-control" id="courseClass" required>
                                    <option value="">Sélectionner une classe</option>
                                    <option value="seconde">Seconde</option>
                                    <option value="premiere">Première</option>
                                    <option value="terminale">Terminale</option>
                                    <option value="premiere-s">Première S</option>
                                    <option value="premiere-l">Première L</option>
                                    <option value="premiere-es">Première ES</option>
                                    <option value="terminale-s">Terminale S</option>
                                    <option value="terminale-l">Terminale L</option>
                                    <option value="terminale-es">Terminale ES</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date limite</label>
                                <input type="date" id="courseDate" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nombre d'élèves</label>
                                <input type="number" id="totalStudents" class="form-control" min="1" value="25" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Barème (points)</label>
                            <input type="number" id="courseBareme" class="form-control" min="1" value="20" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="courseDescription" placeholder="Description du devoir..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Support de devoir (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Télécharger un fichier PDF</p>
                                <small>Format accepté: PDF, Image (max 50 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" accept=".pdf,image/*">
                            <div id="uploadedFileDisplay"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Statut</label>
                            <select class="form-control" id="courseStatus" required>
                                <option value="brouillon">Brouillon</option>
                                <option value="publie">Publié</option>
                                <option value="ferme">Fermé</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="submit" form="courseForm" class="btn btn-primary" id="submitBtn">Enregistrer le devoir</button>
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
            <p>Êtes-vous sûr de vouloir supprimer ce devoir ? Cette action est irréversible et toutes les données associées seront définitivement perdues.</p>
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
  <?php require_once'./comon/footer.php' ?>  
 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
 <!-- Section HTML - À ajouter dans le main après la section des devoirs créés -->


<!-- JAVASCRIPT COMPLET -->
<script>
    // Données des devoirs créés
    let devoirs = [
        {
            id: 1,
            title: "Devoir de mathématiques - Chapitre 5",
            type: "maison",
            typeLabel: "Devoir maison",
            subject: "Mathématiques",
            subjectKey: "maths",
            class: "Terminale S",
            date: "2025-01-16",
            description: "Exercices sur les équations différentielles",
            status: "publie",
            bareme: 20,
            totalStudents: 25,
            submittedCount: 18,
            file: null
        },
        {
            id: 2,
            title: "Exercices de physique quantique",
            type: "application",
            typeLabel: "Exercice",
            subject: "Physique",
            subjectKey: "physique",
            class: "Terminale S",
            date: "2025-01-17",
            description: "Applications sur la mécanique quantique",
            status: "publie",
            bareme: 20,
            totalStudents: 25,
            submittedCount: 22,
            file: null
        },
        {
            id: 3,
            title: "Contrôle sur les équations différentielles",
            type: "application",
            typeLabel: "Contrôle",
            subject: "Mathématiques",
            subjectKey: "maths",
            class: "Première S",
            date: "2025-01-18",
            description: "Évaluation sur les équations différentielles",
            status: "publie",
            bareme: 20,
            totalStudents: 28,
            submittedCount: 15,
            file: null
        },
        {
            id: 4,
            title: "Dissertation sur la révolution française",
            type: "maison",
            typeLabel: "Devoir maison",
            subject: "Histoire-Géographie",
            subjectKey: "histoire",
            class: "Seconde A",
            date: "2025-01-20",
            description: "Analyse des causes et conséquences",
            status: "brouillon",
            bareme: 20,
            totalStudents: 30,
            submittedCount: 0,
            file: null
        },
        {
            id: 5,
            title: "Projet de recherche en biologie",
            type: "recherche",
            typeLabel: "Projet",
            subject: "Biologie",
            subjectKey: "svt",
            class: "Première S",
            date: "2025-01-25",
            description: "Recherche sur l'ADN et la génétique",
            status: "publie",
            bareme: 40,
            totalStudents: 28,
            submittedCount: 8,
            file: null
        },
        {
            id: 6,
            title: "TP Chimie - Réactions acido-basiques",
            type: "exercice",
            typeLabel: "Exercice",
            subject: "Chimie",
            subjectKey: "chimie",
            class: "Terminale S",
            date: "2025-01-12",
            description: "Travaux pratiques sur les réactions",
            status: "ferme",
            bareme: 20,
            totalStudents: 25,
            submittedCount: 25,
            file: null
        }
    ];

    // Données des devoirs rendus par les élèves
    let devoirsRendus = [
        // Terminale S - Devoir de mathématiques
        { id: 1, devoirId: 1, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-15T14:30:00", fileName: "devoir_maths_jean.pdf", fileSize: 2.5 },
        { id: 2, devoirId: 1, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-15T16:20:00", fileName: "math_chapitre5_marie.pdf", fileSize: 3.1 },
        { id: 3, devoirId: 1, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-16T09:15:00", fileName: "equations_paul.pdf", fileSize: 1.8 },
        { id: 4, devoirId: 1, studentName: "OMBIGHA Sarah", class: "Terminale S", dateRendu: "2025-01-16T11:45:00", fileName: "devoir_sarah_maths.pdf", fileSize: 2.2 },
        { id: 5, devoirId: 1, studentName: "MFOUBOU Pierre", class: "Terminale S", dateRendu: "2025-01-16T13:10:00", fileName: "maths_pierre.pdf", fileSize: 2.9 },
        
        // Terminale S - Physique quantique
        { id: 6, devoirId: 2, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-16T15:30:00", fileName: "physique_jean.pdf", fileSize: 4.2 },
        { id: 7, devoirId: 2, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-16T17:00:00", fileName: "quantique_marie.pdf", fileSize: 3.8 },
        { id: 8, devoirId: 2, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-17T08:30:00", fileName: "physique_paul.pdf", fileSize: 3.5 },
        { id: 9, devoirId: 2, studentName: "MAKAYA Lucie", class: "Terminale S", dateRendu: "2025-01-17T10:15:00", fileName: "devoir_lucie_physique.pdf", fileSize: 4.0 },
        
        // Première S - Contrôle équations
        { id: 10, devoirId: 3, studentName: "IBINGA David", class: "Première S", dateRendu: "2025-01-17T14:20:00", fileName: "controle_david.pdf", fileSize: 2.1 },
        { id: 11, devoirId: 3, studentName: "LEYAMA Sophie", class: "Première S", dateRendu: "2025-01-17T16:45:00", fileName: "equations_sophie.pdf", fileSize: 2.4 },
        { id: 12, devoirId: 3, studentName: "NDONG Michel", class: "Première S", dateRendu: "2025-01-18T09:00:00", fileName: "devoir_michel.pdf", fileSize: 1.9 },
        { id: 13, devoirId: 3, studentName: "OYONO Claire", class: "Première S", dateRendu: "2025-01-18T11:30:00", fileName: "maths_claire.pdf", fileSize: 2.6 },
        
        // Première S - Projet biologie
        { id: 14, devoirId: 5, studentName: "IBINGA David", class: "Première S", dateRendu: "2025-01-24T15:00:00", fileName: "projet_adn_david.pdf", fileSize: 5.2 },
        { id: 15, devoirId: 5, studentName: "LEYAMA Sophie", class: "Première S", dateRendu: "2025-01-24T17:30:00", fileName: "recherche_genetique_sophie.pdf", fileSize: 6.1 },
        { id: 16, devoirId: 5, studentName: "NDONG Michel", class: "Première S", dateRendu: "2025-01-25T10:00:00", fileName: "biologie_michel.pdf", fileSize: 4.8 },
        
        // Terminale S - TP Chimie
        { id: 17, devoirId: 6, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-11T14:00:00", fileName: "tp_chimie_jean.pdf", fileSize: 3.2 },
        { id: 18, devoirId: 6, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-11T15:30:00", fileName: "acides_bases_marie.pdf", fileSize: 3.5 },
        { id: 19, devoirId: 6, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-12T08:45:00", fileName: "chimie_paul.pdf", fileSize: 2.9 },
        { id: 20, devoirId: 6, studentName: "MAKAYA Lucie", class: "Terminale S", dateRendu: "2025-01-12T10:20:00", fileName: "tp_lucie.pdf", fileSize: 3.1 },
        { id: 21, devoirId: 6, studentName: "MFOUBOU Pierre", class: "Terminale S", dateRendu: "2025-01-12T11:50:00", fileName: "reactions_pierre.pdf", fileSize: 3.4 },
    ];

    let editingCourseId = null;
    let courseToDelete = null;
    let currentFilters = {
        type: '',
        class: '',
        status: ''
    };
    
    let rendusFilters = {
        class: '',
        type: '',
        devoir: '',
        search: ''
    };
    
    let currentPage = 1;
    const itemsPerPage = 5;

    // Mapping des matières vers les couleurs et icônes
    const subjectStyles = {
        maths: { color: 'blue', icon: 'fa-calculator' },
        physique: { color: 'blue', icon: 'fa-atom' },
        chimie: { color: 'red', icon: 'fa-flask' },
        svt: { color: 'cyan', icon: 'fa-microscope' },
        francais: { color: 'purple', icon: 'fa-book' },
        anglais: { color: 'green', icon: 'fa-language' },
        histoire: { color: 'yellow', icon: 'fa-globe' },
        philo: { color: 'purple', icon: 'fa-brain' }
    };

    // Éléments DOM
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    const sidebar = document.getElementById('sidebar');
    const header = document.getElementById('header');
    const mainContent = document.getElementById('mainContent');
    const footer = document.getElementById('footer');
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
    const gridViewBtn = document.getElementById('gridViewBtn');
    const listViewBtn = document.getElementById('listViewBtn');
    
    // Nouveaux éléments pour les devoirs rendus
    const rendusGrid = document.getElementById('rendusGrid');
    const filterRendusClass = document.getElementById('filterRendusClass');
    const filterRendusType = document.getElementById('filterRendusType');
    const filterRendusDevoir = document.getElementById('filterRendusDevoir');
    const searchStudent = document.getElementById('searchStudent');
    const prevPageBtn = document.getElementById('prevPageBtn');
    const nextPageBtn = document.getElementById('nextPageBtn');
    const pageInfo = document.getElementById('pageInfo');
    
    let isListView = false;
    
    // Filtres devoirs créés
    const filterType = document.getElementById('filterType');
    const filterClass = document.getElementById('filterClass');
    const filterStatus = document.getElementById('filterStatus');

    // Thème
    const currentTheme = localStorage.getItem('theme') || 'light';
    if (currentTheme === 'dark') {
        body.classList.add('dark-mode');
        themeIcon.className = 'fas fa-sun';
    }
    
    themeToggle.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        if (body.classList.contains('dark-mode')) {
            themeIcon.className = 'fas fa-sun';
            localStorage.setItem('theme', 'dark');
        } else {
            themeIcon.className = 'fas fa-moon';
            localStorage.setItem('theme', 'light');
        }
    });
    
    // Menu hamburger
    const hamburger = document.getElementById('hamburger');
    const overlay = document.getElementById('overlay');
    
    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });
    
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        notificationPopup.classList.remove('active');
        courseModal.classList.remove('active');
        confirmModal.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
    
    // Notifications
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationPopup = document.getElementById('notificationPopup');
    
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationPopup.classList.toggle('active');
    });
    
    document.addEventListener('click', (e) => {
        if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
            notificationPopup.classList.remove('active');
        }
    });
    
    document.querySelector('.mark-read-btn').addEventListener('click', () => {
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.classList.remove('unread');
        });
        document.querySelector('.notification-badge').textContent = '0';
    });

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

    // Basculer entre vue grille et liste
    gridViewBtn.addEventListener('click', () => {
        isListView = false;
        gridViewBtn.classList.add('active');
        listViewBtn.classList.remove('active');
        renderCourses();
    });

    listViewBtn.addEventListener('click', () => {
        isListView = true;
        listViewBtn.classList.add('active');
        gridViewBtn.classList.remove('active');
        renderCourses();
    });

    // Filtres devoirs créés
    filterType.addEventListener('change', (e) => {
        currentFilters.type = e.target.value;
        renderCourses();
    });

    filterClass.addEventListener('change', (e) => {
        currentFilters.class = e.target.value;
        renderCourses();
    });

    filterStatus.addEventListener('change', (e) => {
        currentFilters.status = e.target.value;
        renderCourses();
    });

    // Filtres devoirs rendus
    filterRendusClass.addEventListener('change', (e) => {
        rendusFilters.class = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    filterRendusType.addEventListener('change', (e) => {
        rendusFilters.type = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    filterRendusDevoir.addEventListener('change', (e) => {
        rendusFilters.devoir = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    searchStudent.addEventListener('input', (e) => {
        rendusFilters.search = e.target.value.toLowerCase();
        currentPage = 1;
        renderDevoirsRendus();
    });

    // Pagination
    prevPageBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            renderDevoirsRendus();
        }
    });

    nextPageBtn.addEventListener('click', () => {
        const filtered = getFilteredDevoirsRendus();
        const totalPages = Math.ceil(filtered.length / itemsPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            renderDevoirsRendus();
        }
    });

    // Afficher les devoirs créés
    function renderCourses() {
        customCoursesGrid.innerHTML = '';
        
        if (isListView) {
            customCoursesGrid.classList.add('list-view');
        } else {
            customCoursesGrid.classList.remove('list-view');
        }
        
        let filteredDevoirs = devoirs.filter(devoir => {
            if (currentFilters.type && devoir.type !== currentFilters.type) return false;
            if (currentFilters.class && !devoir.class.toLowerCase().includes(currentFilters.class)) return false;
            if (currentFilters.status && devoir.status !== currentFilters.status) return false;
            return true;
        });

        filteredDevoirs.forEach(devoir => {
            const style = subjectStyles[devoir.subjectKey] || subjectStyles.maths;
            const statusClass = devoir.status === 'publie' ? 'status-publie' : 
                              devoir.status === 'brouillon' ? 'status-brouillon' : 'status-ferme';
            const statusText = devoir.status === 'publie' ? 'Publié' : 
                             devoir.status === 'brouillon' ? 'Brouillon' : 'Fermé';
            
            const progressPercent = Math.round((devoir.submittedCount / devoir.totalStudents) * 100);
            
            const courseCard = document.createElement('div');
            courseCard.className = `course-card ${style.color}`;
            if (isListView) {
                courseCard.classList.add('list-view-card');
            }
            
            courseCard.innerHTML = `
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">${devoir.title}</div>
                        <div class="course-teacher">${devoir.subject} - ${devoir.class}</div>
                    </div>
                    <div class="course-icon ${style.color}">
                        <i class="fas ${style.icon}"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-tag"></i>
                            <span>${devoir.typeLabel}</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-calendar"></i>
                            <span>Date limite: ${formatDate(devoir.date)}</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-star"></i>
                            <span>Barème: ${devoir.bareme} points</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-info-circle"></i>
                            <span class="status-badge ${statusClass}">${statusText}</span>
                        </div>
                    </div>
                    <div class="progress-section">
                        <div class="progress-header">
                            <span class="progress-label">Rendus</span>
                            <span class="progress-count">${devoir.submittedCount}/${devoir.totalStudents} (${progressPercent}%)</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" style="width: ${progressPercent}%"></div>
                        </div>
                    </div>
                </div>
                <div class="course-actions">
                    <button class="action-btn btn-edit" onclick="downloadDevoir(${devoir.id})">
                        <i class="fas fa-download"></i>
                        Télécharger
                    </button>
                    <button class="action-btn btn-edit" onclick="editCourse(${devoir.id})">
                        <i class="fas fa-edit"></i>
                        Modifier
                    </button>
                    <button class="action-btn btn-delete" onclick="deleteCourse(${devoir.id})">
                        <i class="fas fa-trash-alt"></i>
                        Supprimer
                    </button>
                </div>
            `;
            
            customCoursesGrid.appendChild(courseCard);
        });
        
        updateCoursesCount();
        populateDevoirFilter();
    }

    // Télécharger un devoir créé
    window.downloadDevoir = function(id) {
        const devoir = devoirs.find(d => d.id === id);
        if (!devoir) return;
        
        showToast('Téléchargement', `Téléchargement du devoir "${devoir.title}" en cours...`, 'success');
        // Ici vous pouvez ajouter la logique réelle de téléchargement
    };

    // Afficher les devoirs rendus
    function renderDevoirsRendus() {
        const filtered = getFilteredDevoirsRendus();
        const totalPages = Math.ceil(filtered.length / itemsPerPage);
        
        // Pagination
        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const paginatedRendus = filtered.slice(startIndex, endIndex);
        
        rendusGrid.innerHTML = '';
        
        if (paginatedRendus.length === 0) {
            rendusGrid.innerHTML = `
                <div style="text-align: center; padding: 40px; width: 100%;">
                    <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                    <p style="color: #666; font-size: 18px;">Aucun devoir rendu trouvé</p>
                </div>
            `;
        } else {
            paginatedRendus.forEach(rendu => {
                const devoir = devoirs.find(d => d.id === rendu.devoirId);
                if (!devoir) return;
                
                const style = subjectStyles[devoir.subjectKey] || subjectStyles.maths;
                
                const renduCard = document.createElement('div');
                renduCard.className = `course-card ${style.color} list-view-card`;
                
                renduCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${devoir.title}</div>
                            <div class="course-teacher">
                                <i class="fas fa-user"></i> ${rendu.studentName} - ${rendu.class}
                            </div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-tag"></i>
                                <span>${devoir.typeLabel}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Rendu le: ${formatDateTime(rendu.dateRendu)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-file-pdf"></i>
                                <span>${rendu.fileName} (${rendu.fileSize} Mo)</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-book"></i>
                                <span>${devoir.subject}</span>
                            </div>
                        </div>
                    </div>
                    <div class="course-actions">
                        <button class="action-btn btn-edit" onclick="downloadRendu(${rendu.id})">
                            <i class="fas fa-download"></i>
                            Télécharger le rendu
                        </button>
                        <button class="action-btn btn-delete" onclick="viewRenduDetails(${rendu.id})">
                            <i class="fas fa-eye"></i>
                            Voir détails
                        </button>
                    </div>
                `;
                
                rendusGrid.appendChild(renduCard);
            });
        }
        
        // Mettre à jour les informations de pagination
        pageInfo.textContent = `Page ${currentPage} sur ${totalPages || 1}`;
        prevPageBtn.disabled = currentPage === 1;
        nextPageBtn.disabled = currentPage >= totalPages;
        
        updateRendusCount(filtered.length);
    }

    // Filtrer les devoirs rendus
    function getFilteredDevoirsRendus() {
        return devoirsRendus.filter(rendu => {
            const devoir = devoirs.find(d => d.id === rendu.devoirId);
            if (!devoir) return false;
            
            // Filtrer par classe
            if (rendusFilters.class && rendu.class !== rendusFilters.class) return false;
            
            // Filtrer par type de devoir
            if (rendusFilters.type && devoir.type !== rendusFilters.type) return false;
            
            // Filtrer par devoir spécifique
            if (rendusFilters.devoir && devoir.id !== parseInt(rendusFilters.devoir)) return false;
            
            // Recherche par nom d'élève
            if (rendusFilters.search && !rendu.studentName.toLowerCase().includes(rendusFilters.search)) return false;
            
            return true;
        });
    }

    // Télécharger un devoir rendu
    window.downloadRendu = function(id) {
        const rendu = devoirsRendus.find(r => r.id === id);
        if (!rendu) return;
        
        showToast('Téléchargement', `Téléchargement de "${rendu.fileName}" en cours...`, 'success');
        // Simulation du téléchargement
        setTimeout(() => {
            showToast('Téléchargement réussi', `Le fichier "${rendu.fileName}" a été téléchargé`, 'success');
        }, 1500);
    };

    // Voir les détails d'un rendu
    window.viewRenduDetails = function(id) {
        const rendu = devoirsRendus.find(r => r.id === id);
        if (!rendu) return;
        
        const devoir = devoirs.find(d => d.id === rendu.devoirId);
        if (!devoir) return;
        
        showToast('Détails du rendu', `Élève: ${rendu.studentName} | Classe: ${rendu.class} | Fichier: ${rendu.fileName}`, 'success');
    };

    // Remplir le filtre des devoirs
    function populateDevoirFilter() {
        filterRendusDevoir.innerHTML = '<option value="">Tous les devoirs</option>';
        
        devoirs.forEach(devoir => {
            const option = document.createElement('option');
            option.value = devoir.id;
            option.textContent = `${devoir.title} (${devoir.class})`;
            filterRendusDevoir.appendChild(option);
        });
    }

    function formatDate(dateStr) {
        const date = new Date(dateStr);
        const options = { day: 'numeric', month: 'long', year: 'numeric' };
        return date.toLocaleDateString('fr-FR', options);
    }

    function formatDateTime(dateStr) {
        const date = new Date(dateStr);
        const options = { 
            day: 'numeric', 
            month: 'long', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('fr-FR', options);
    }

    function updateCoursesCount() {
        document.getElementById('devoirsCount').textContent = devoirs.length;
    }

    function updateRendusCount(count) {
        document.getElementById('rendusCount').textContent = count;
    }

    // Ouvrir modal pour nouveau devoir
    newCourseBtn.addEventListener('click', () => {
        editingCourseId = null;
        document.getElementById('modalTitle').textContent = 'Créer un nouveau devoir';
        courseForm.reset();
        document.getElementById('uploadedFileDisplay').innerHTML = '';
        courseModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    });

    // Éditer un devoir
    window.editCourse = function(id) {
        const devoir = devoirs.find(d => d.id === id);
        if (!devoir) return;
        
        editingCourseId = id;
        document.getElementById('modalTitle').textContent = 'Modifier le devoir';
        
        // Remplir le formulaire
        document.getElementById('courseTitle').value = devoir.title;
        document.getElementById('courseType').value = devoir.type;
        document.getElementById('courseSubject').value = devoir.subjectKey;
        document.getElementById('courseClass').value = devoir.class.toLowerCase().replace(' ', '-');
        document.getElementById('courseDate').value = devoir.date;
        document.getElementById('totalStudents').value = devoir.totalStudents;
        document.getElementById('courseBareme').value = devoir.bareme;
        document.getElementById('courseDescription').value = devoir.description;
        document.getElementById('courseStatus').value = devoir.status;
        
        courseModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    };

    // Supprimer un devoir
    window.deleteCourse = function(id) {
        courseToDelete = id;
        confirmModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    };

    // Confirmer suppression
    confirmDeleteBtn.addEventListener('click', () => {
        if (courseToDelete) {
            const devoirIndex = devoirs.findIndex(d => d.id === courseToDelete);
            if (devoirIndex !== -1) {
                const devoirName = devoirs[devoirIndex].title;
                
                // Supprimer aussi les rendus associés
                devoirsRendus = devoirsRendus.filter(r => r.devoirId !== courseToDelete);
                
                devoirs.splice(devoirIndex, 1);
                renderCourses();
                renderDevoirsRendus();
                showToast('Devoir supprimé', `Le devoir "${devoirName}" a été supprimé avec succès`, 'success');
            }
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

    // Annuler modal devoir
    cancelBtn.addEventListener('click', () => {
        courseModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        courseForm.reset();
        document.getElementById('uploadedFileDisplay').innerHTML = '';
    });

    // Soumettre formulaire
    courseForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const typeValue = document.getElementById('courseType').value;
        const typeLabelMap = {
            'maison': 'Devoir maison',
            'recherche': 'Devoir de recherche',
            'application': 'Exercice',
            'exercice': 'Exercice'
        };

        const formData = {
            title: document.getElementById('courseTitle').value,
            type: typeValue,
            typeLabel: typeLabelMap[typeValue] || 'Devoir',
            subjectKey: document.getElementById('courseSubject').value,
            subject: document.getElementById('courseSubject').selectedOptions[0].text,
            class: document.getElementById('courseClass').selectedOptions[0].text,
            date: document.getElementById('courseDate').value,
            totalStudents: parseInt(document.getElementById('totalStudents').value),
            bareme: parseInt(document.getElementById('courseBareme').value),
            description: document.getElementById('courseDescription').value,
            status: document.getElementById('courseStatus').value,
            file: uploadedFile
        };
        
        if (editingCourseId) {
            // Modifier
            const devoirIndex = devoirs.findIndex(d => d.id === editingCourseId);
            if (devoirIndex !== -1) {
                devoirs[devoirIndex] = { ...devoirs[devoirIndex], ...formData };
                showToast('Devoir modifié', 'Le devoir a été modifié avec succès', 'success');
            }
        } else {
            // Créer
            const newDevoir = {
                id: Date.now(),
                submittedCount: 0,
                ...formData
            };
            devoirs.push(newDevoir);
            showToast('Devoir créé', 'Le devoir a été créé avec succès', 'success');
        }
        
        renderCourses();
        renderDevoirsRendus();
        courseModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        courseForm.reset();
        document.getElementById('uploadedFileDisplay').innerHTML = '';
        uploadedFile = null;
    });

    // File Upload
    const fileUploadArea = document.getElementById('fileUploadArea');
    const fileInput = document.getElementById('fileInput');
    const uploadedFileDisplay = document.getElementById('uploadedFileDisplay');
    
    let uploadedFile = null;
    
    fileUploadArea.addEventListener('click', () => {
        fileInput.click();
    });
    
    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 50 * 1024 * 1024) {
                alert('Le fichier est trop volumineux. Taille maximale: 50 Mo');
                return;
            }
            
            uploadedFile = file;
            displayUploadedFile(file);
        }
    });
    
    function displayUploadedFile(file) {
        const fileSize = (file.size / 1024 / 1024).toFixed(2);
        const fileType = file.type.includes('pdf') ? 'PDF' : 'Image';
        const icon = file.type.includes('pdf') ? 'fa-file-pdf' : 'fa-file-image';
        
        uploadedFileDisplay.innerHTML = `
            <div class="uploaded-file">
                <div class="uploaded-file-info">
                    <div class="uploaded-file-icon">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="uploaded-file-details">
                        <h4>${file.name}</h4>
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
        uploadedFile = null;
        fileInput.value = '';
        uploadedFileDisplay.innerHTML = '';
    };

    // Responsive
    function checkScreenSize() {
        if (window.innerWidth <= 992) {
            sidebar.classList.add('hidden');
            header.classList.add('full-width');
            mainContent.classList.add('full-width');
            footer.classList.add('full-width');
        } else {
            sidebar.classList.remove('hidden');
            sidebar.classList.remove('active');
            header.classList.remove('full-width');
            mainContent.classList.remove('full-width');
            footer.classList.remove('full-width');
            overlay.classList.remove('active');
        }
    }
    
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);

    // Initialiser
    renderCourses();
    renderDevoirsRendus();
</script>

</body>
</html>