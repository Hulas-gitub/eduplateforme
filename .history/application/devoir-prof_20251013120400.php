<?php
require_once './config/cheksession.php';

checkUserType('professeur');
// Récupérer les matières et niveaux attribués au professeur
$sql_prof_info = "SELECT DISTINCT 
                    pm.id_matiere,
                    m.nom_matiere,
                    c.niveau_etude
                FROM prof_matiere pm
                INNER JOIN matiere m ON pm.id_matiere = m.id_matiere
                INNER JOIN cours c ON c.id_matiere = pm.id_matiere AND c.id_professeur = pm.id_professeur
                WHERE pm.id_professeur = :id_professeur 
                AND pm.statut = 'actif'
                AND pm.annee_scolaire = '2025-2026'";

$stmt_prof = $pdo->prepare($sql_prof_info);
$stmt_prof->execute(['id_professeur' => $id_professeur]);
$prof_info = $stmt_prof->fetchAll(PDO::FETCH_ASSOC);

// Créer des tableaux pour les matières et niveaux
$matieres_attribuees = [];
$niveaux_attribues = [];

foreach ($prof_info as $info) {
    if (!in_array($info['id_matiere'], $matieres_attribuees)) {
        $matieres_attribuees[] = $info['id_matiere'];
    }
    if (!empty($info['niveau_etude']) && !in_array($info['niveau_etude'], $niveaux_attribues)) {
        $niveaux_attribues[] = $info['niveau_etude'];
    }
}

// Récupérer tous les devoirs du professeur
$sql_devoirs = "SELECT 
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
                COUNT(DISTINCT dr.id_eleve) as rendus_count,
                COUNT(DISTINCT i.id_eleve) as total_eleves
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir AND dr.statut IN ('rendu', 'noté')
            LEFT JOIN inscription i ON i.id_matiere = d.id_matiere 
                AND i.statut_inscription = 'validée' 
                AND i.annee_scolaire = '2025-2026'
            WHERE d.id_professeur = :id_professeur
            GROUP BY d.id_devoir
            ORDER BY d.date_creation DESC";

$stmt_devoirs = $pdo->prepare($sql_devoirs);
$stmt_devoirs->execute(['id_professeur' => $id_professeur]);
$devoirs = $stmt_devoirs->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les matières disponibles pour ce professeur
$sql_matieres = "SELECT DISTINCT m.id_matiere, m.nom_matiere
                FROM matiere m
                INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
                WHERE pm.id_professeur = :id_professeur 
                AND pm.statut = 'actif'
                AND pm.annee_scolaire = '2025-2026'
                ORDER BY m.nom_matiere";

$stmt_matieres = $pdo->prepare($sql_matieres);
$stmt_matieres->execute(['id_professeur' => $id_professeur]);
$matieres_disponibles = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les niveaux d'étude disponibles
$sql_niveaux = "SELECT DISTINCT niveau_etude
                FROM cours
                WHERE id_professeur = :id_professeur
                ORDER BY niveau_etude";

$stmt_niveaux = $pdo->prepare($sql_niveaux);
$stmt_niveaux->execute(['id_professeur' => $id_professeur]);
$niveaux_disponibles = $stmt_niveaux->fetchAll(PDO::FETCH_COLUMN);

// Fonction pour mapper les types de devoir
function mapTypeDevoirToLabel($type) {
    $types = [
        'contrôle' => 'Contrôle',
        'devoir_maison' => 'Devoir de maison',
        'exercice' => 'Exercice de maison',
        'projet' => 'Devoir de recherche'
    ];
    return isset($types[$type]) ? $types[$type] : $type;
}

// Fonction pour mapper les statuts
function mapStatutToLabel($statut) {
    $statuts = [
        'brouillon' => 'Brouillon',
        'publié' => 'Publié',
        'fermé' => 'Fermé'
    ];
    return isset($statuts[$statut]) ? $statuts[$statut] : $statut;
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
                <option value="devoir_maison">Devoir de maison</option>
                <option value="projet">Devoir de recherche</option>
                <option value="exercice">Exercice de maison</option>
                <option value="contrôle">Contrôle</option>
            </select>
            <select class="filter-select" id="filterClass">
                <option value="">Tous les niveaux</option>
                <?php foreach ($niveaux_disponibles as $niveau): ?>
                <option value="<?php echo htmlspecialchars($niveau); ?>"><?php echo htmlspecialchars($niveau); ?></option>
                <?php endforeach; ?>
            </select>
            <select class="filter-select" id="filterStatus">
                <option value="">Tous les statuts</option>
                <option value="publié">Publié</option>
                <option value="brouillon">Brouillon</option>
                <option value="fermé">Fermé</option>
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
            <!-- Les devoirs seront affichés ici -->
        </div>
    </main>

    <!-- Modal ajouter/modifier devoir -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Créer un nouveau devoir</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm" enctype="multipart/form-data">
                    <input type="hidden" id="courseId" name="id_devoir">
                    <input type="hidden" id="formAction" name="action" value="ajouter">
                    
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du devoir</h3>
                            <p>Remplissez les détails du devoir</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du devoir *</label>
                            <input type="text" id="courseTitle" name="titre_devoir" class="form-control" placeholder="Ex: Devoir de mathématiques - Chapitre 5" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Type de devoir *</label>
                            <select class="form-control" id="courseType" name="type_devoir" required>
                                <option value="">Sélectionner un type</option>
                                <option value="devoir_maison">Devoir de maison</option>
                                <option value="projet">Devoir de recherche</option>
                                <option value="exercice">Exercice de maison</option>
                                <option value="contrôle">Contrôle</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Matière *</label>
                                <select class="form-control" id="courseSubject" name="id_matiere" required>
                                    <option value="">Sélectionner une matière</option>
                                    <?php foreach ($matieres_disponibles as $matiere): ?>
                                    <option value="<?php echo $matiere['id_matiere']; ?>">
                                        <?php echo htmlspecialchars($matiere['nom_matiere']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Niveau d'étude *</label>
                                <select class="form-control" id="courseClass" name="niveau_etude" required>
                                    <option value="">Sélectionner un niveau</option>
                                    <?php foreach ($niveaux_disponibles as $niveau): ?>
                                    <option value="<?php echo htmlspecialchars($niveau); ?>">
                                        <?php echo htmlspecialchars($niveau); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date limite *</label>
                                <input type="datetime-local" id="courseDate" name="date_limite" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Barème (points) *</label>
                                <input type="number" id="courseBareme" name="note_max" class="form-control" min="1" value="20" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" id="courseDescription" name="description_devoir" placeholder="Description du devoir..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Énoncé du devoir *</label>
                            <textarea class="form-control" id="courseEnonce" name="enonce_devoir" placeholder="Énoncé détaillé du devoir..." rows="6" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Fichier joint (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Télécharger un fichier PDF ou image</p>
                                <small>Format accepté: PDF, JPG, PNG (max 50 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" name="fichier_enonce" accept=".pdf,.jpg,.jpeg,.png">
                            <div id="uploadedFileDisplay"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Statut *</label>
                            <select class="form-control" id="courseStatus" name="statut" required>
                                <option value="brouillon">Brouillon</option>
                                <option value="publié">Publié</option>
                                <option value="fermé">Fermé</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="button" class="btn btn-primary" id="submitBtn">Enregistrer le devoir</button>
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
    <script>
        // Données des devoirs depuis PHP
        let devoirs = <?php echo json_encode($devoirs); ?>;
        
        let editingCourseId = null;
        let courseToDelete = null;
        let currentFilters = {
            type: '',
            class: '',
            status: ''
        };

        // Mapping des matières vers les couleurs et icônes
        const subjectStyles = {
            'Mathématiques': { color: 'blue', icon: 'fa-calculator' },
            'Physique-Chimie': { color: 'blue', icon: 'fa-atom' },
            'Sciences de la Vie et de la Terre': { color: 'cyan', icon: 'fa-microscope' },
            'Français': { color: 'purple', icon: 'fa-book' },
            'Anglais': { color: 'green', icon: 'fa-language' },
            'Histoire-Géographie': { color: 'yellow', icon: 'fa-globe' },
            'Philosophie': { color: 'purple', icon: 'fa-brain' },
            'Informatique': { color: 'blue', icon: 'fa-laptop-code' },
            'Économie': { color: 'green', icon: 'fa-chart-line' },
            'Sport': { color: 'red', icon: 'fa-running' }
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
        const submitBtn = document.getElementById('submitBtn');
        
        let isListView = false;
        
        // Filtres
        const filterType = document.getElementById('filterType');
        const filterClass = document.getElementById('filterClass');
        const filterStatus = document.getElementById('filterStatus');

        // Thème
        if (themeToggle && themeIcon) {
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
        }
        
        // Menu hamburger
        const hamburger = document.getElementById('hamburger');
        const overlay = document.getElementById('overlay');
        
        if (hamburger && overlay) {
            hamburger.addEventListener('click', () => {
                if (sidebar) sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });
            
            overlay.addEventListener('click', () => {
                if (sidebar) sidebar.classList.remove('active');
                overlay.classList.remove('active');
                const notificationPopup = document.getElementById('notificationPopup');
                if (notificationPopup) notificationPopup.classList.remove('active');
                courseModal.classList.remove('active');
                confirmModal.classList.remove('active');
                document.body.style.overflow = 'auto';
            });
        }
        
        // Notifications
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
        }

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

        // Filtres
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

        // Afficher les devoirs
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            
            // Appliquer la classe de vue
            if (isListView) {
                customCoursesGrid.classList.add('list-view');
            } else {
                customCoursesGrid.classList.remove('list-view');
            }
            
            // Appliquer les filtres
            let filteredDevoirs = devoirs.filter(devoir => {
                if (currentFilters.type && devoir.type_devoir !== currentFilters.type) return false;
                if (currentFilters.class && devoir.niveau_etude !== currentFilters.class) return false;
                if (currentFilters.status && devoir.statut !== currentFilters.status) return false;
                return true;
            });

            if (filteredDevoirs.length === 0) {
                customCoursesGrid.innerHTML = '<div class="no-data"><i class="fas fa-inbox"></i><p>Aucun devoir trouvé</p></div>';
                return;
            }

            filteredDevoirs.forEach(devoir => {
                const style = subjectStyles[devoir.nom_matiere] || { color: 'blue', icon: 'fa-book' };
                const statusClass = devoir.statut === 'publié' ? 'status-publie' : 
                                  devoir.statut === 'brouillon' ? 'status-brouillon' : 'status-ferme';
                const statusText = devoir.statut === 'publié' ? 'Publié' : 
                                 devoir.statut === 'brouillon' ? 'Brouillon' : 'Fermé';
                
                const totalEleves = parseInt(devoir.total_eleves) || 0;
                const rendusCount = parseInt(devoir.rendus_count) || 0;
                const progressPercent = totalEleves > 0 ? Math.round((rendusCount / totalEleves) * 100) : 0;
                
                const typeLabel = mapTypeDevoirLabel(devoir.type_devoir);
                
                const courseCard = document.createElement('div');
                courseCard.className = `course-card ${style.color}`;
                if (isListView) {
                    courseCard.classList.add('list-view-card');
                }
                
                courseCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${escapeHtml(devoir.titre_devoir)}</div>
                            <div class="course-teacher">${escapeHtml(devoir.nom_matiere)} - ${escapeHtml(devoir.niveau_etude)}</div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-tag"></i>
                                <span>${typeLabel}</span>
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
                            ${devoir.fichier_enonce ? `
                            <div class="course-info-item">
                                <i class="fas fa-paperclip"></i>
                                <span>Fichier joint</span>
                            </div>
                            ` : ''}
                        </div>
                        <div class="progress-section">
                            <div class="progress-header">
                                <span class="progress-label">Rendus</span>
                                <span class="progress-count">${rendusCount}/${totalEleves} (${progressPercent}%)</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: ${progressPercent}%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="course-actions">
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
        }

        function mapTypeDevoirLabel(type) {
            const types = {
                'contrôle': 'Contrôle',
                'devoir_maison': 'Devoir de maison',
                'exercice': 'Exercice de maison',
                'projet': 'Devoir de recherche'
            };
            return types[type] || type;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' };
            return date.toLocaleDateString('fr-FR', options);
        }

        function updateCoursesCount() {
            document.getElementById('devoirsCount').textContent = devoirs.length;
        }

        // Ouvrir modal pour nouveau devoir
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Créer un nouveau devoir';
            document.getElementById('formAction').value = 'ajouter';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        // Éditer un devoir
        window.editCourse = function(id) {
            const devoir = devoirs.find(d => d.id_devoir == id);
            if (!devoir) return;
            
            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le devoir';
            document.getElementById('formAction').value = 'modifier';
            
            // Remplir le formulaire
            document.getElementById('courseId').value = devoir.id_devoir;
            document.getElementById('courseTitle').value = devoir.titre_devoir;
            document.getElementById('courseType').value = devoir.type_devoir;
            document.getElementById('courseSubject').value = devoir.id_matiere;
            document.getElementById('courseClass').value = devoir.niveau_etude;
            
            // Formater la date pour datetime-local
            const dateLimite = new Date(devoir.date_limite);
            const year = dateLimite.getFullYear();
            const month = String(dateLimite.getMonth() + 1).padStart(2, '0');
            const day = String(dateLimite.getDate()).padStart(2, '0');
            const hours = String(dateLimite.getHours()).padStart(2, '0');
            const minutes = String(dateLimite.getMinutes()).padStart(2, '0');
            document.getElementById('courseDate').value = `${year}-${month}-${day}T${hours}:${minutes}`;
            
            document.getElementById('courseBareme').value = devoir.note_max;
            document.getElementById('courseDescription').value = devoir.description_devoir;
            document.getElementById('courseEnonce').value = devoir.enonce_devoir;
            document.getElementById('courseStatus').value = devoir.statut;
            
            // Afficher le fichier existant
            if (devoir.fichier_enonce) {
                displayExistingFile(devoir.fichier_enonce);
            }
            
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
                const formData = new FormData();
                formData.append('action', 'supprimer');
                formData.append('id_devoir', courseToDelete);
                
                fetch('./config/devoir_prof.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Devoir supprimé', data.message, 'success');
                        // Retirer le devoir de la liste
                        devoirs = devoirs.filter(d => d.id_devoir != courseToDelete);
                        renderCourses();
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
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

        // Annuler modal devoir
        cancelBtn.addEventListener('click', () => {
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
        });

        // Soumettre formulaire
        submitBtn.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Validation
            if (!courseForm.checkValidity()) {
                courseForm.reportValidity();
                return;
            }
            
            const formData = new FormData(courseForm);
            
            // Afficher un indicateur de chargement
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            fetch('./config/devoir_prof.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Enregistrer le devoir';
                
                if (data.success) {
                    showToast('Succès', data.message, 'success');
                    courseModal.classList.remove('active');
                    document.body.style.overflow = 'auto';
                    courseForm.reset();
                    document.getElementById('uploadedFileDisplay').innerHTML = '';
                    
                    // Recharger la page après 1.5 secondes
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('Erreur', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Enregistrer le devoir';
                showToast('Erreur', 'Une erreur est survenue lors de l\'enregistrement', 'error');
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
                if (file.size > 50 * 1024 * 1024) {
                    showToast('Erreur', 'Le fichier est trop volumineux (max 50 Mo)', 'error');
                    fileInput.value = '';
                    return;
                }
                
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

        function displayExistingFile(filename) {
            const extension = filename.split('.').pop().toLowerCase();
            const fileType = extension === 'pdf' ? 'PDF' : 'Image';
            const icon = extension === 'pdf' ? 'fa-file-pdf' : 'fa-file-image';
            
            uploadedFileDisplay.innerHTML = `
                <div class="uploaded-file">
                    <div class="uploaded-file-info">
                        <div class="uploaded-file-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="uploaded-file-details">
                            <h4>${escapeHtml(filename)}</h4>
                            <p>${fileType} • Fichier existant</p>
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
            uploadedFileDisplay.innerHTML = '';
        };

        // Responsive
        function checkScreenSize() {
            if (window.innerWidth <= 992) {
                if (sidebar) {
                    sidebar.classList.add('hidden');
                    if (header) header.classList.add('full-width');
                    if (mainContent) mainContent.classList.add('full-width');
                    if (footer) footer.classList.add('full-width');
                }
            } else {
                if (sidebar) {
                    sidebar.classList.remove('hidden');
                    sidebar.classList.remove('active');
                    if (header) header.classList.remove('full-width');
                    if (mainContent) mainContent.classList.remove('full-width');
                    if (footer) footer.classList.remove('full-width');
                    if (overlay) overlay.classList.remove('active');
                }
            }
        }
        
        checkScreenSize();
        window.addEventListener('resize', checkScreenSize);

        // Initialiser
        renderCourses();
    </script>
</body>
</html>