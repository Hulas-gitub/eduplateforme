<?php
/**
 * Fichier php placé en haut de la page html pour charger les matières les cours preremplir les popup  
 */
require_once './config/cheksession.php';

checkUserType('professeur');
// Récupérer les informations du professeur connecté
$user = getUserInfo();
$id_professeur = $user['user_id'];
$annee_scolaire = '2025-2026'; // Année scolaire en cours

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
            AND statut = 'actif'
            ORDER BY niveau_etude ASC
        ");
        $stmt->execute([$id_professeur]);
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
         <link rel="icon" type="image/png" href="./application/assets/images/logo.png ">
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
             <a href="devoir_rendu.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Devoirs rendus</span>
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
                                <?php if (!empty($matieres)): ?>
                                    <?php foreach ($matieres as $matiere): ?>
                                        <option value="<?php echo htmlspecialchars($matiere['id_matiere']); ?>">
                                            <?php echo htmlspecialchars($matiere['nom_matiere']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Aucune matière assignée</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Classe *</label>
                            <select class="form-control" id="courseClass" name="niveau_etude" required>
                                <option value="">Sélectionner une classe</option>
                                <?php if (!empty($niveaux)): ?>
                                    <?php foreach ($niveaux as $niveau): ?>
                                        <option value="<?php echo htmlspecialchars($niveau); ?>">
                                            <?php echo htmlspecialchars($niveau); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Aucune classe assignée</option>
                                <?php endif; ?>
                            </select>
                            <?php if (empty($niveaux)): ?>
                                <small class="form-text text-danger">
                                    ⚠️ Aucun niveau d'étude trouvé. Contactez l'administrateur.
                                </small>
                            <?php endif; ?>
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

// ✅ Éléments DOM pour le thème (AJOUT DE LA CORRECTION)
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const body = document.body;

// ✅ Gestion du thème (AJOUT DE LA CORRECTION)
const currentTheme = localStorage.getItem('theme') || 'light';
if (currentTheme === 'dark') {
    body.classList.add('dark-mode');
    if (themeIcon) themeIcon.className = 'fas fa-sun';
}

if (themeToggle) {
    themeToggle.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        if (body.classList.contains('dark-mode')) {
            if (themeIcon) themeIcon.className = 'fas fa-sun';
            localStorage.setItem('theme', 'dark');
        } else {
            if (themeIcon) themeIcon.className = 'fas fa-moon';
            localStorage.setItem('theme', 'light');
        }
    });
}

// ✅ Menu hamburger (AJOUT DE LA CORRECTION)
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
const header = document.getElementById('header');
const mainContent = document.getElementById('mainContent');
const footer = document.getElementById('footer');

if (hamburger && sidebar && overlay) {
    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });
    
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        if (courseModal) courseModal.classList.remove('active');
        if (confirmModal) confirmModal.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
}

// ✅ Notifications (AJOUT DE LA CORRECTION)
const notificationBtn = document.getElementById('notificationBtn');
const notificationPopup = document.getElementById('notificationPopup');

if (notificationBtn && notificationPopup) {
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationPopup.classList.toggle('active');
    });
    
    document.addEventListener('click', (e) => {
        if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
            notificationPopup.classList.remove('active');
        }
    });
    
    const markReadBtn = document.querySelector('.mark-read-btn');
    if (markReadBtn) {
        markReadBtn.addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            const notificationBadge = document.querySelector('.notification-badge');
            if (notificationBadge) {
                notificationBadge.textContent = '0';
            }
        });
    }
}

// ✅ Responsive (AJOUT DE LA CORRECTION)
function checkScreenSize() {
    if (window.innerWidth <= 992) {
        if (sidebar) sidebar.classList.add('hidden');
        if (header) header.classList.add('full-width');
        if (mainContent) mainContent.classList.add('full-width');
        if (footer) footer.classList.add('full-width');
    } else {
        if (sidebar) {
            sidebar.classList.remove('hidden');
            sidebar.classList.remove('active');
        }
        if (header) header.classList.remove('full-width');
        if (mainContent) mainContent.classList.remove('full-width');
        if (footer) footer.classList.remove('full-width');
        if (overlay) overlay.classList.remove('active');
    }
}

checkScreenSize();
window.addEventListener('resize', checkScreenSize);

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

// Fonctions Toast améliorées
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
    
    // Auto-hide après 4 secondes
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
    const countElement = document.getElementById('coursesCount');
    if (countElement) {
        countElement.textContent = publishedCount;
    }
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
        .then(response => {
            // Vérifier si la réponse est OK
            if (!response.ok) {
                throw new Error('Erreur réseau: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            // Parser le JSON manuellement pour gérer les erreurs
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Erreur parsing JSON:', text);
                throw new Error('Réponse serveur invalide');
            }
            
            if (data.success) {
                // Supprimer du tableau local
                customCourses = customCourses.filter(c => c.id_cours !== courseToDelete);
                renderCourses();
                showToast('✓ Cours supprimé', data.message, 'success');
                
                // Rafraîchir la page après 3 secondes
                setTimeout(() => {
                    location.reload();
                }, 3000);
            } else {
                showToast('✗ Erreur', data.message || 'Une erreur est survenue', 'error');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showToast('✗ Erreur', 'Une erreur est survenue lors de la suppression', 'error');
        })
        .finally(() => {
            courseToDelete = null;
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });
    }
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

// Fermer les modals en cliquant à l'extérieur
courseModal.addEventListener('click', (e) => {
    if (e.target === courseModal) {
        courseModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        courseForm.reset();
        document.getElementById('uploadedFileDisplay').innerHTML = '';
    }
});

confirmModal.addEventListener('click', (e) => {
    if (e.target === confirmModal) {
        confirmModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        courseToDelete = null;
    }
});

// Soumettre formulaire avec gestion améliorée des erreurs
courseForm.addEventListener('submit', (e) => {
    e.preventDefault();
    
    const formData = new FormData(courseForm);
    formData.append('action', editingCourseId ? 'update' : 'create');
    
    // Afficher un loader sur le bouton
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
    
    fetch('/application de prépas/application/config/gerer_cours.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Vérifier si la réponse HTTP est OK
        if (!response.ok) {
            throw new Error('Erreur réseau: ' + response.status);
        }
        return response.text();
    })
    .then(text => {
        // Parser le JSON manuellement pour mieux gérer les erreurs
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('Erreur parsing JSON:', text);
            throw new Error('Réponse serveur invalide. Veuillez vérifier les logs.');
        }
        
        if (data.success) {
            if (editingCourseId) {
                // Mettre à jour le cours
                const index = customCourses.findIndex(c => c.id_cours === editingCourseId);
                if (index !== -1 && data.data && data.data.cours) {
                    customCourses[index] = data.data.cours;
                }
                showToast('✓ Cours modifié', data.message, 'success');
            } else {
                // Ajouter le nouveau cours
                if (data.data && data.data.cours) {
                    customCourses.unshift(data.data.cours);
                }
                showToast('✓ Cours créé', data.message, 'success');
            }
            
            renderCourses();
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            
            // Rafraîchir la page après 3 secondes
            setTimeout(() => {
                location.reload();
            }, 3000);
        } else {
            showToast('✗ Erreur', data.message || 'Une erreur est survenue', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur complète:', error);
        showToast('✗ Erreur', 'Impossible de communiquer avec le serveur. Vérifiez votre connexion.', 'error');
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
            showToast('✗ Fichier trop volumineux', 'Le fichier est trop volumineux. Taille maximale: 10 Mo', 'error');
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