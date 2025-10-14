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
<main class="main-content" id="mainContent">
    <div class="page-header">
        <div class="page-header-left">
            <h1><i class="fas fa-pencil-alt"></i> Gestion des Devoirs</h1>
            <p><span id="devoirsCount"><?php echo count($devoirs); ?></span> devoirs créés</p>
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
            <!-- Rempli dynamiquement avec les niveaux depuis PHP -->
            <?php foreach ($niveaux as $niveau): ?>
                <option value="<?php echo htmlspecialchars($niveau); ?>"><?php echo htmlspecialchars($niveau); ?></option>
            <?php endforeach; ?>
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
        <!-- Les devoirs créés seront ajoutés dynamiquement ici avec les données PHP -->
        <?php if (empty($devoirs)): ?>
            <div style="text-align: center; padding: 40px; width: 100%;">
                <i class="fas fa-pencil-alt" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <p style="color: #666; font-size: 18px;">Aucun devoir créé pour le moment</p>
                <button class="new-course-btn" id="emptyStateBtn" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i>
                    Créer votre premier devoir
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Nouvelle section pour les devoirs rendus -->
    <div class="page-header" style="margin-top: 50px;">
        <div class="page-header-left">
            <h1><i class="fas fa-inbox"></i> Devoirs Rendus par les Élèves</h1>
            <p><span id="rendusCount"><?php echo count($devoirs_rendus); ?></span> devoirs rendus au total</p>
        </div>
    </div>

    <div class="filter-controls">
        <select class="filter-select" id="filterRendusClass">
            <option value="">Toutes les classes</option>
            <!-- Rempli dynamiquement avec les classes depuis les devoirs rendus -->
            <?php 
            $classes_rendus = [];
            foreach ($devoirs_rendus as $rendu) {
                if (!in_array($rendu['niveau_etude'], $classes_rendus)) {
                    $classes_rendus[] = $rendu['niveau_etude'];
                }
            }
            sort($classes_rendus);
            foreach ($classes_rendus as $classe): ?>
                <option value="<?php echo htmlspecialchars($classe); ?>"><?php echo htmlspecialchars($classe); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" id="filterRendusType">
            <option value="">Tous les types</option>
            <option value="maison">Devoir de maison</option>
            <option value="recherche">Devoir de recherche</option>
            <option value="application">Exercice d'application</option>
            <option value="exercice">Exercice de maison</option>
        </select>
        <select class="filter-select" id="filterRendusDevoir">
            <option value="">Tous les devoirs</option>
            <!-- Sera rempli dynamiquement avec les devoirs créés -->
            <?php foreach ($devoirs as $devoir): ?>
                <option value="<?php echo $devoir['id_devoir']; ?>">
                    <?php echo htmlspecialchars($devoir['titre_devoir'] . ' (' . $devoir['niveau_etude'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" class="filter-select" id="searchStudent" placeholder="Rechercher un élève..." style="max-width: 250px;">
    </div>

    <div class="courses-grid list-view" id="rendusGrid">
        <!-- Les devoirs rendus seront ajoutés dynamiquement ici avec les données PHP -->
        <?php if (empty($devoirs_rendus)): ?>
            <div style="text-align: center; padding: 40px; width: 100%;">
                <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <p style="color: #666; font-size: 18px;">Aucun devoir rendu pour le moment</p>
                <p style="color: #999; font-size: 14px;">Les devoirs rendus par vos élèves apparaîtront ici</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <div class="filter-controls" style="justify-content: center; margin-top: 30px;">
        <button class="action-btn btn-edit" id="prevPageBtn" style="margin-right: 10px;">
            <i class="fas fa-chevron-left"></i>
            Précédent
        </button>
        <span style="padding: 10px 20px; font-weight: bold;" id="pageInfo">Page 1</span>
        <button class="action-btn btn-edit" id="nextPageBtn" style="margin-left: 10px;">
            Suivant
            <i class="fas fa-chevron-right"></i>
        </button>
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
                                <!-- Rempli avec les matières du professeur depuis PHP -->
                                <?php foreach ($matieres as $matiere): ?>
                                    <option value="<?php echo $matiere['id_matiere']; ?>">
                                        <?php echo htmlspecialchars($matiere['nom_matiere']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Classe</label>
                            <select class="form-control" id="courseClass" required>
                                <option value="">Sélectionner une classe</option>
                                <!-- Rempli avec les niveaux du professeur depuis PHP -->
                                <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?php echo htmlspecialchars($niveau); ?>"><?php echo htmlspecialchars($niveau); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date limite</label>
                            <input type="date" id="courseDate" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Note maximale</label>
                            <input type="number" id="courseBareme" class="form-control" min="1" value="20" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="courseDescription" placeholder="Description du devoir..." rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Énoncé du devoir (optionnel)</label>
                        <textarea class="form-control" id="courseEnonce" placeholder="Énoncé détaillé du devoir..." rows="6"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Fichier support (optionnel)</label>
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

<?php require_once './comon/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/javascript/logout.js"></script>
  
  <?php require_once'./comon/footer.php' ?>  
 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
<script>
// Données des devoirs créés - Remplacé par les données PHP
let devoirs = <?php echo $devoirs_json ?: '[]'; ?>;

// Données des devoirs rendus par les élèves - Remplacé par les données PHP
let devoirsRendus = <?php echo $devoirs_rendus_json ?: '[]'; ?>;

// Données des matières et niveaux depuis PHP
let matieres = <?php echo $matieres_json ?: '[]'; ?>;
let niveaux = <?php echo $niveaux_json ?: '[]'; ?>;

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

// Mapping des matières vers les couleurs et icônes (adapté aux données réelles)
const subjectStyles = {
    'maths': { color: 'blue', icon: 'fa-calculator' },
    'mathematiques': { color: 'blue', icon: 'fa-calculator' },
    'physique': { color: 'blue', icon: 'fa-atom' },
    'chimie': { color: 'red', icon: 'fa-flask' },
    'svt': { color: 'cyan', icon: 'fa-microscope' },
    'biologie': { color: 'cyan', icon: 'fa-microscope' },
    'francais': { color: 'purple', icon: 'fa-book' },
    'anglais': { color: 'green', icon: 'fa-language' },
    'histoire': { color: 'yellow', icon: 'fa-globe' },
    'geographie': { color: 'yellow', icon: 'fa-globe' },
    'philo': { color: 'purple', icon: 'fa-brain' },
    'philosophie': { color: 'purple', icon: 'fa-brain' }
};

// Fonction pour obtenir le style d'une matière
function getSubjectStyle(subjectName) {
    const key = subjectName.toLowerCase();
    return subjectStyles[key] || subjectStyles.maths;
}

// Fonction pour formater le type de devoir
function formatTypeDevoir(type) {
    const types = {
        'maison': 'Devoir maison',
        'recherche': 'Devoir de recherche',
        'application': 'Exercice d\'application',
        'exercice': 'Exercice de maison'
    };
    return types[type] || type;
}

// Fonction pour formater le statut
function formatStatut(statut) {
    const statuts = {
        'publie': 'Publié',
        'brouillon': 'Brouillon',
        'ferme': 'Fermé',
        'rendu': 'Rendu',
        'noté': 'Noté',
        'en_attente': 'En attente',
        'en_retard': 'En retard'
    };
    return statuts[statut] || statut;
}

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

// Filtres devoirs créés
const filterType = document.getElementById('filterType');
const filterClass = document.getElementById('filterClass');
const filterStatus = document.getElementById('filterStatus');

let isListView = false;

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
        if (currentFilters.type && devoir.type_devoir !== currentFilters.type) return false;
        if (currentFilters.class && devoir.niveau_etude !== currentFilters.class) return false;
        if (currentFilters.status && devoir.statut !== currentFilters.status) return false;
        return true;
    });

    filteredDevoirs.forEach(devoir => {
        const style = getSubjectStyle(devoir.nom_matiere);
        const statusClass = devoir.statut === 'publie' ? 'status-publie' : 
                          devoir.statut === 'brouillon' ? 'status-brouillon' : 'status-ferme';
        const statusText = formatStatut(devoir.statut);
        
        const progressPercent = devoir.total_eleves > 0 ? 
            Math.round((devoir.rendus_count / devoir.total_eleves) * 100) : 0;
        
        const courseCard = document.createElement('div');
        courseCard.className = `course-card ${style.color}`;
        if (isListView) {
            courseCard.classList.add('list-view-card');
        }
        
        courseCard.innerHTML = `
            <div class="course-header">
                <div class="course-title-section">
                    <div class="course-title">${devoir.titre_devoir}</div>
                    <div class="course-teacher">${devoir.nom_matiere} - ${devoir.niveau_etude}</div>
                </div>
                <div class="course-icon ${style.color}">
                    <i class="fas ${style.icon}"></i>
                </div>
            </div>
            <div class="course-body">
                <div class="course-info">
                    <div class="course-info-item">
                        <i class="fas fa-tag"></i>
                        <span>${formatTypeDevoir(devoir.type_devoir)}</span>
                    </div>
                    <div class="course-info-item">
                        <i class="fas fa-calendar"></i>
                        <span>Date limite: ${formatDate(devoir.date_limite)}</span>
                    </div>
                    <div class="course-info-item">
                        <i class="fas fa-star"></i>
                        <span>Barème: ${devoir.note_max} points</span>
                    </div>
                    <div class="course-info-item">
                        <i class="fas fa-info-circle"></i>
                        <span class="status-badge ${statusClass}">${statusText}</span>
                    </div>
                </div>
                <div class="progress-section">
                    <div class="progress-header">
                        <span class="progress-label">Rendus</span>
                        <span class="progress-count">${devoir.rendus_count}/${devoir.total_eleves} (${progressPercent}%)</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" style="width: ${progressPercent}%"></div>
                    </div>
                </div>
            </div>
            <div class="course-actions">
                <button class="action-btn btn-edit" onclick="downloadDevoir(${devoir.id_devoir})">
                    <i class="fas fa-download"></i>
                    Télécharger
                </button>
                <button class="action-btn btn-edit" onclick="editCourse(${devoir.id_devoir})">
                    <i class="fas fa-edit"></i>
                    Modifier
                </button>
                <button class="action-btn btn-delete" onclick="deleteCourse(${devoir.id_devoir})">
                    <i class="fas fa-trash-alt"></i>
                    Supprimer
                </button>
            </div>
        `;
        
        customCoursesGrid.appendChild(courseCard);
    });
    
    updateCoursesCount();
    populateDevoirFilter();
    populateClassFilters();
}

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
            const style = getSubjectStyle(rendu.nom_matiere);
            
            const renduCard = document.createElement('div');
            renduCard.className = `course-card ${style.color} list-view-card`;
            
            renduCard.innerHTML = `
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">${rendu.titre_devoir}</div>
                        <div class="course-teacher">
                            <i class="fas fa-user"></i> ${rendu.prenom_eleve} ${rendu.nom_eleve} - ${rendu.niveau_etude}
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
                            <span>${formatTypeDevoir(rendu.type_devoir)}</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-calendar"></i>
                            <span>Rendu le: ${formatDateTime(rendu.date_rendu)}</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-file-pdf"></i>
                            <span>${rendu.fichier_rendu || 'Aucun fichier'}</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-book"></i>
                            <span>${rendu.nom_matiere}</span>
                        </div>
                        ${rendu.note_obtenue ? `
                        <div class="course-info-item">
                            <i class="fas fa-star"></i>
                            <span>Note: ${rendu.note_obtenue}/${rendu.note_max}</span>
                        </div>
                        ` : ''}
                        <div class="course-info-item">
                            <i class="fas fa-info-circle"></i>
                            <span class="status-badge status-${rendu.statut}">${formatStatut(rendu.statut)}</span>
                        </div>
                    </div>
                    ${rendu.commentaire_professeur ? `
                    <div class="comment-section">
                        <strong>Commentaire:</strong>
                        <p>${rendu.commentaire_professeur}</p>
                    </div>
                    ` : ''}
                </div>
                <div class="course-actions">
                    ${rendu.fichier_rendu ? `
                    <button class="action-btn btn-edit" onclick="downloadRendu(${rendu.id_devoir_rendre})">
                        <i class="fas fa-download"></i>
                        Télécharger le rendu
                    </button>
                    ` : ''}
                    <button class="action-btn btn-delete" onclick="viewRenduDetails(${rendu.id_devoir_rendre})">
                        <i class="fas fa-eye"></i>
                        Voir détails
                    </button>
                    ${rendu.statut === 'rendu' ? `
                    <button class="action-btn btn-edit" onclick="noterDevoir(${rendu.id_devoir_rendre})">
                        <i class="fas fa-edit"></i>
                        Noter
                    </button>
                    ` : ''}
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
        // Filtrer par classe
        if (rendusFilters.class && rendu.niveau_etude !== rendusFilters.class) return false;
        
        // Filtrer par type de devoir
        if (rendusFilters.type && rendu.type_devoir !== rendusFilters.type) return false;
        
        // Filtrer par devoir spécifique
        if (rendusFilters.devoir && rendu.id_devoir !== parseInt(rendusFilters.devoir)) return false;
        
        // Recherche par nom d'élève
        if (rendusFilters.search) {
            const fullName = `${rendu.prenom_eleve} ${rendu.nom_eleve}`.toLowerCase();
            if (!fullName.includes(rendusFilters.search)) return false;
        }
        
        return true;
    });
}

// Remplir les filtres avec les données réelles
function populateClassFilters() {
    // Remplir le filtre des classes pour les devoirs créés
    filterClass.innerHTML = '<option value="">Toutes les classes</option>';
    niveaux.forEach(niveau => {
        const option = document.createElement('option');
        option.value = niveau;
        option.textContent = niveau;
        filterClass.appendChild(option);
    });

    // Remplir le filtre des classes pour les devoirs rendus
    filterRendusClass.innerHTML = '<option value="">Toutes les classes</option>';
    const classesRendus = [...new Set(devoirsRendus.map(rendu => rendu.niveau_etude))];
    classesRendus.forEach(classe => {
        const option = document.createElement('option');
        option.value = classe;
        option.textContent = classe;
        filterRendusClass.appendChild(option);
    });
}

// Remplir le filtre des devoirs
function populateDevoirFilter() {
    filterRendusDevoir.innerHTML = '<option value="">Tous les devoirs</option>';
    
    devoirs.forEach(devoir => {
        const option = document.createElement('option');
        option.value = devoir.id_devoir;
        option.textContent = `${devoir.titre_devoir} (${devoir.niveau_etude})`;
        filterRendusDevoir.appendChild(option);
    });
}

function formatDate(dateStr) {
    if (!dateStr) return 'Non définie';
    const date = new Date(dateStr);
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    return date.toLocaleDateString('fr-FR', options);
}

function formatDateTime(dateStr) {
    if (!dateStr) return 'Non définie';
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

// Télécharger un devoir créé
window.downloadDevoir = function(id) {
    const devoir = devoirs.find(d => d.id_devoir === id);
    if (!devoir) return;
    
    showToast('Téléchargement', `Téléchargement du devoir "${devoir.titre_devoir}" en cours...`, 'success');
    // Ici vous pouvez ajouter la logique réelle de téléchargement
};

// Télécharger un devoir rendu
window.downloadRendu = function(id) {
    const rendu = devoirsRendus.find(r => r.id_devoir_rendre === id);
    if (!rendu) return;
    
    showToast('Téléchargement', `Téléchargement de "${rendu.fichier_rendu}" en cours...`, 'success');
    // Simulation du téléchargement
    setTimeout(() => {
        showToast('Téléchargement réussi', `Le fichier "${rendu.fichier_rendu}" a été téléchargé`, 'success');
    }, 1500);
};

// Voir les détails d'un rendu
window.viewRenduDetails = function(id) {
    const rendu = devoirsRendus.find(r => r.id_devoir_rendre === id);
    if (!rendu) return;
    
    showToast('Détails du rendu', `Élève: ${rendu.prenom_eleve} ${rendu.nom_eleve} | Classe: ${rendu.niveau_etude} | Fichier: ${rendu.fichier_rendu || 'Aucun'}`, 'success');
};

// Noter un devoir
window.noterDevoir = function(id) {
    const rendu = devoirsRendus.find(r => r.id_devoir_rendre === id);
    if (!rendu) return;
    
    showToast('Noter le devoir', `Ouverture de l'interface de notation pour ${rendu.prenom_eleve} ${rendu.nom_eleve}`, 'success');
    // Ici vous pouvez ajouter la logique de notation
};

// Les autres fonctions (modal, édition, suppression) restent similaires mais doivent être adaptées
// aux nouvelles structures de données...

// Initialiser
renderCourses();
renderDevoirsRendus();
</script>
    
</body>
</html>