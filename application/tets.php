<?php
require_once './config/cheksession.php';


checkUserType('professeur');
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
        <!-- Section des devoirs créés -->
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-pencil-alt"></i> Gestion des Devoirs</h1>
                <p><span id="devoirsCount">0</span> devoirs créés</p>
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
            </select>
            <select class="filter-select" id="filterStatus">
                <option value="">Tous les statuts</option>
                <option value="publie">Publié</option>
                <option value="brouillon">Brouillon</option>
                <option value="ferme">Fermé</option>
            </select>
            <div class="view-toggle">
                <button class="view-btn active" id="gridViewBtn"><i class="fas fa-th-large"></i></button>
                <button class="view-btn" id="listViewBtn"><i class="fas fa-list"></i></button>
            </div>
        </div>
        <div class="courses-grid" id="customCoursesGrid"></div>

        <!-- Section des devoirs rendus -->
        <div class="page-header" style="margin-top: 50px;">
            <div class="page-header-left">
                <h1><i class="fas fa-inbox"></i> Devoirs Rendus par les Élèves</h1>
                <p><span id="rendusCount">0</span> devoirs rendus au total</p>
            </div>
        </div>
        <div class="filter-controls">
            <select class="filter-select" id="filterRendusClass">
                <option value="">Toutes les classes</option>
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
            </select>
            <input type="text" class="filter-select" id="searchStudent" placeholder="Rechercher un élève..." style="max-width: 250px;">
        </div>
        <div class="courses-grid list-view" id="rendusGrid"></div>
        <!-- Pagination -->
        <div class="filter-controls" style="justify-content: center; margin-top: 30px;">
            <button class="action-btn btn-edit" id="prevPageBtn" style="margin-right: 10px;">
                <i class="fas fa-chevron-left"></i> Précédent
            </button>
            <span style="padding: 10px 20px; font-weight: bold;" id="pageInfo">Page 1</span>
            <button class="action-btn btn-edit" id="nextPageBtn" style="margin-left: 10px;">
                Suivant <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </main>

    <!-- Modal pour ajouter/modifier un devoir -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Créer un nouveau devoir</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm" enctype="multipart/form-data">
                    <input type="hidden" id="courseId">
                    <input type="hidden" id="existingFile">
                    <div class="form-section">
                        <div class="form-group">
                            <label class="form-label">Titre du devoir</label>
                            <input type="text" id="courseTitle" class="form-control" required>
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
                                <select class="form-control" id="courseSubject" required></select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Classe</label>
                                <select class="form-control" id="courseClass" required></select>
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
                            <textarea class="form-control" id="courseDescription" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Support de devoir (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Télécharger un fichier PDF</p>
                                <small>Format accepté: PDF, Image (max 50 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" name="fileInput" accept=".pdf,image/*">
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

    <!-- Modal de confirmation de suppression -->
    <div class="modal" id="confirmModal">
        <div class="confirm-modal-content">
            <div class="confirm-modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Confirmer la suppression</h3>
            <p>Êtes-vous sûr de vouloir supprimer ce devoir ? Cette action est irréversible.</p>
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
        // Variables globales
        let devoirs = [];
        let devoirsRendus = [];
        let matieres = [];
        let niveaux = [];
        let editingCourseId = null;
        let courseToDelete = null;
        let currentFilters = { type: '', class: '', status: '' };
        let rendusFilters = { class: '', type: '', devoir: '', search: '' };
        let currentPage = 1;
        const itemsPerPage = 5;
        let isListView = false;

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
        const filterType = document.getElementById('filterType');
        const filterClass = document.getElementById('filterClass');
        const filterStatus = document.getElementById('filterStatus');
        const rendusGrid = document.getElementById('rendusGrid');
        const filterRendusClass = document.getElementById('filterRendusClass');
        const filterRendusType = document.getElementById('filterRendusType');
        const filterRendusDevoir = document.getElementById('filterRendusDevoir');
        const searchStudent = document.getElementById('searchStudent');
        const prevPageBtn = document.getElementById('prevPageBtn');
        const nextPageBtn = document.getElementById('nextPageBtn');
        const pageInfo = document.getElementById('pageInfo');

        // Initialisation
        document.addEventListener('DOMContentLoaded', async () => {
            await fetchData();
            renderCourses();
            renderDevoirsRendus();
            populateFilters();
        });

        // Récupérer les données depuis le serveur
        async function fetchData() {
            try {
                const response = await fetch('/application de prépas/application/config/get_devoir.php');
                const data = await response.json();
                if (data.success) {
                    matieres = data.matieres;
                    niveaux = data.niveaux;
                    devoirs = data.devoirs;
                    devoirsRendus = data.devoirsRendus;
                } else {
                    showToast('Erreur', data.message, 'error');
                }
            } catch (error) {
                showToast('Erreur', 'Impossible de charger les données', 'error');
            }
        }

        // Remplir les filtres dynamiques
        function populateFilters() {
            // Filtre des classes (devoirs créés)
            filterClass.innerHTML = '<option value="">Toutes les classes</option>';
            niveaux.forEach(niveau => {
                const option = document.createElement('option');
                option.value = niveau.nom_niveau.toLowerCase();
                option.textContent = niveau.nom_niveau;
                filterClass.appendChild(option);
            });

            // Filtre des classes (devoirs rendus)
            filterRendusClass.innerHTML = '<option value="">Toutes les classes</option>';
            niveaux.forEach(niveau => {
                const option = document.createElement('option');
                option.value = niveau.nom_niveau;
                option.textContent = niveau.nom_niveau;
                filterRendusClass.appendChild(option);
            });

            // Filtre des matières (modal)
            const courseSubject = document.getElementById('courseSubject');
            courseSubject.innerHTML = '<option value="">Sélectionner une matière</option>';
            matieres.forEach(matiere => {
                const option = document.createElement('option');
                option.value = matiere.code_matiere;
                option.textContent = matiere.nom_matiere;
                courseSubject.appendChild(option);
            });

            // Filtre des classes (modal)
            const courseClass = document.getElementById('courseClass');
            courseClass.innerHTML = '<option value="">Sélectionner une classe</option>';
            niveaux.forEach(niveau => {
                const option = document.createElement('option');
                option.value = niveau.nom_niveau.toLowerCase();
                option.textContent = niveau.nom_niveau;
                courseClass.appendChild(option);
            });

            // Filtre des devoirs (devoirs rendus)
            populateDevoirFilter();
        }

        // Remplir le filtre des devoirs rendus
        function populateDevoirFilter() {
            filterRendusDevoir.innerHTML = '<option value="">Tous les devoirs</option>';
            devoirs.forEach(devoir => {
                const option = document.createElement('option');
                option.value = devoir.id_devoir;
                option.textContent = `${devoir.titre} (${devoir.nom_niveau})`;
                filterRendusDevoir.appendChild(option);
            });
        }

        // Afficher les devoirs créés
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            if (isListView) customCoursesGrid.classList.add('list-view');
            else customCoursesGrid.classList.remove('list-view');

            let filteredDevoirs = devoirs.filter(devoir => {
                if (currentFilters.type && devoir.type !== currentFilters.type) return false;
                if (currentFilters.class && !devoir.nom_niveau.toLowerCase().includes(currentFilters.class)) return false;
                if (currentFilters.status && devoir.statut !== currentFilters.status) return false;
                return true;
            });

            filteredDevoirs.forEach(devoir => {
                const style = subjectStyles[devoir.code_matiere] || subjectStyles.maths;
                const statusClass = devoir.statut === 'publie' ? 'status-publie' :
                                  devoir.statut === 'brouillon' ? 'status-brouillon' : 'status-ferme';
                const statusText = devoir.statut === 'publie' ? 'Publié' :
                                 devoir.statut === 'brouillon' ? 'Brouillon' : 'Fermé';
                const progressPercent = Math.round((devoir.submittedCount / devoir.totalStudents) * 100);

                const courseCard = document.createElement('div');
                courseCard.className = `course-card ${style.color}`;
                if (isListView) courseCard.classList.add('list-view-card');

                courseCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${devoir.titre}</div>
                            <div class="course-teacher">${devoir.nom_matiere} - ${devoir.nom_niveau}</div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-tag"></i>
                                <span>${getTypeLabel(devoir.type)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Date limite: ${formatDate(devoir.date_limite)}</span>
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
                        ${devoir.fichier ? `<button class="action-btn btn-edit" onclick="downloadDevoir(${devoir.id_devoir})">
                            <i class="fas fa-download"></i> Télécharger
                        </button>` : ''}
                        <button class="action-btn btn-edit" onclick="editCourse(${devoir.id_devoir})">
                            <i class="fas fa-edit"></i> Modifier
                        </button>
                        <button class="action-btn btn-delete" onclick="deleteCourse(${devoir.id_devoir})">
                            <i class="fas fa-trash-alt"></i> Supprimer
                        </button>
                    </div>
                `;
                customCoursesGrid.appendChild(courseCard);
            });

            updateCoursesCount();
        }

        // Afficher les devoirs rendus
        function renderDevoirsRendus() {
            const filtered = getFilteredDevoirsRendus();
            const totalPages = Math.ceil(filtered.length / itemsPerPage);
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
                    const devoir = devoirs.find(d => d.id_devoir == rendu.id_devoir);
                    if (!devoir) return;
                    const style = subjectStyles[devoir.code_matiere] || subjectStyles.maths;

                    const renduCard = document.createElement('div');
                    renduCard.className = `course-card ${style.color} list-view-card`;
                    renduCard.innerHTML = `
                        <div class="course-header">
                            <div class="course-title-section">
                                <div class="course-title">${devoir.titre}</div>
                                <div class="course-teacher">
                                    <i class="fas fa-user"></i> ${rendu.prenom_eleve} ${rendu.nom_eleve} - ${rendu.classe}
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
                                    <span>${getTypeLabel(devoir.type)}</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Rendu le: ${formatDateTime(rendu.date_rendu)}</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>${rendu.fichier_rendu} (${(Math.random() * 5).toFixed(2)} Mo)</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-book"></i>
                                    <span>${devoir.nom_matiere}</span>
                                </div>
                            </div>
                        </div>
                        <div class="course-actions">
                            <button class="action-btn btn-edit" onclick="downloadRendu(${rendu.id_rendu})">
                                <i class="fas fa-download"></i> Télécharger
                            </button>
                        </div>
                    `;
                    rendusGrid.appendChild(renduCard);
                });
            }

            pageInfo.textContent = `Page ${currentPage} sur ${totalPages || 1}`;
            prevPageBtn.disabled = currentPage === 1;
            nextPageBtn.disabled = currentPage >= totalPages;
            updateRendusCount(filtered.length);
        }

        // Filtrer les devoirs rendus
        function getFilteredDevoirsRendus() {
            return devoirsRendus.filter(rendu => {
                const devoir = devoirs.find(d => d.id_devoir == rendu.id_devoir);
                if (!devoir) return false;

                if (rendusFilters.class && rendu.classe !== rendusFilters.class) return false;
                if (rendusFilters.type && devoir.type !== rendusFilters.type) return false;
                if (rendusFilters.devoir && rendu.id_devoir != parseInt(rendusFilters.devoir)) return false;
                if (rendusFilters.search && !`${rendu.prenom_eleve} ${rendu.nom_eleve}`.toLowerCase().includes(rendusFilters.search)) return false;

                return true;
            });
        }

        // Mettre à jour le compteur de devoirs
        function updateCoursesCount() {
            document.getElementById('devoirsCount').textContent = devoirs.length;
        }

        // Mettre à jour le compteur de rendus
        function updateRendusCount(count) {
            document.getElementById('rendusCount').textContent = count;
        }

        // Formater une date
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { day: 'numeric', month: 'long', year: 'numeric' };
            return date.toLocaleDateString('fr-FR', options);
        }

        // Formater une date et heure
        function formatDateTime(dateStr) {
            const date = new Date(dateStr);
            const options = {
                day: 'numeric', month: 'long', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            };
            return date.toLocaleDateString('fr-FR', options);
        }

        // Obtenir le label du type de devoir
        function getTypeLabel(type) {
            const labels = {
                'maison': 'Devoir maison',
                'recherche': 'Devoir de recherche',
                'application': 'Exercice d\'application',
                'exercice': 'Exercice de maison'
            };
            return labels[type] || 'Devoir';
        }

        // Afficher un toast
        function showToast(title, message, type = 'success') {
            const toastIcon = toast.querySelector('.toast-icon i');
            toast.className = `toast toast-${type}`;
            toastIcon.className = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastMessage').textContent = message;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 4000);
        }

        // Télécharger un devoir
        window.downloadDevoir = function(id) {
            const devoir = devoirs.find(d => d.id_devoir == id);
            if (!devoir || !devoir.fichier) {
                showToast('Erreur', 'Aucun fichier à télécharger', 'error');
                return;
            }
            window.open(`uploads/devoirs/${devoir.fichier}`, '_blank');
        };

        // Télécharger un rendu
        window.downloadRendu = function(id) {
            const rendu = devoirsRendus.find(r => r.id_rendu == id);
            if (!rendu || !rendu.fichier_rendu) {
                showToast('Erreur', 'Aucun fichier à télécharger', 'error');
                return;
            }
            window.open(`uploads/rendus/${rendu.fichier_rendu}`, '_blank');
        };

        // Éditer un devoir
        window.editCourse = function(id) {
            const devoir = devoirs.find(d => d.id_devoir == id);
            if (!devoir) return;

            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le devoir';
            document.getElementById('courseId').value = devoir.id_devoir;
            document.getElementById('courseTitle').value = devoir.titre;
            document.getElementById('courseType').value = devoir.type;
            document.getElementById('courseSubject').value = devoir.code_matiere;
            document.getElementById('courseClass').value = devoir.nom_niveau.toLowerCase();
            document.getElementById('courseDate').value = devoir.date_limite;
            document.getElementById('totalStudents').value = devoir.totalStudents;
            document.getElementById('courseBareme').value = devoir.bareme;
            document.getElementById('courseDescription').value = devoir.description;
            document.getElementById('courseStatus').value = devoir.statut;
            document.getElementById('existingFile').value = devoir.fichier || '';

            if (devoir.fichier) {
                document.getElementById('uploadedFileDisplay').innerHTML = `
                    <div class="uploaded-file">
                        <div class="uploaded-file-info">
                            <div class="uploaded-file-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <div class="uploaded-file-details">
                                <h4>${devoir.fichier}</h4>
                                <p>PDF • ${(Math.random() * 5).toFixed(2)} Mo</p>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                document.getElementById('uploadedFileDisplay').innerHTML = '';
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

        // Confirmer la suppression
        confirmDeleteBtn.addEventListener('click', async () => {
            if (!courseToDelete) return;

            try {
                const response = await fetch(`/application de prépas/application/config/devoir_prof.php?action=delete&id=${courseToDelete}`, {
                    method: 'GET'
                });
                const result = await response.json();
                if (result.success) {
                    showToast('Succès', result.message, 'success');
                    await fetchData();
                    renderCourses();
                    renderDevoirsRendus();
                } else {
                    showToast('Erreur', result.message, 'error');
                }
            } catch (error) {
                showToast('Erreur', 'Impossible de supprimer le devoir', 'error');
            }

            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseToDelete = null;
        });

        // Annuler la suppression
        confirmCancelBtn.addEventListener('click', () => {
            courseToDelete = null;
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Annuler le modal
        cancelBtn.addEventListener('click', () => {
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
        });

        // Soumettre le formulaire
        courseForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(courseForm);
            const url = editingCourseId
                ? `devoir_prof.php?action=update&id=${editingCourseId}`
                : 'devoir_prof.php?action=create';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showToast('Succès', result.message, 'success');
                    await fetchData();
                    renderCourses();
                    renderDevoirsRendus();
                } else {
                    showToast('Erreur', result.message, 'error');
                }
            } catch (error) {
                showToast('Erreur', 'Une erreur est survenue', 'error');
            }

            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
        });

        // Gestion du fichier uploadé
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        fileUploadArea.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', (e) => {
            if (e.target.files[0]) {
                const file = e.target.files[0];
                if (file.size > 50 * 1024 * 1024) {
                    showToast('Erreur', 'Le fichier est trop volumineux (max 50 Mo)', 'error');
                    return;
                }
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                const fileType = file.type.includes('pdf') ? 'PDF' : 'Image';
                const icon = file.type.includes('pdf') ? 'fa-file-pdf' : 'fa-file-image';

                document.getElementById('uploadedFileDisplay').innerHTML = `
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
        });

        // Supprimer le fichier
        window.removeFile = function() {
            fileInput.value = '';
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            document.getElementById('existingFile').value = '';
        };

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

        // Filtres des devoirs créés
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

        // Filtres des devoirs rendus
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

        // Ouvrir le modal pour un nouveau devoir
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Créer un nouveau devoir';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    </script>

</body>
</html>