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
           <a href="devoir_rendu.php" class="menu-item">
                <i class="fas fa-book-open"                        ></i>
                <span>Devoirs rendus</span>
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
    
   
     <?php require_once'./comon/header.php' ?>  
    
     <?php require_once'./comon/notification.php' ?>  
    
    <main class="main-content" id="mainContent">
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
                <option value="contrôle">Contrôle</option>
                <option value="devoir_maison">Devoir de maison</option>
                <option value="exercice">Exercice</option>
                <option value="projet">Projet</option>
            </select>
            <select class="filter-select" id="filterClass">
                <option value="">Toutes les classes</option>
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
            <!-- Les devoirs seront ajoutés dynamiquement ici -->
        </div>

        <!-- Pagination -->
        <div class="pagination" id="pagination" style="display: none;">
            <button class="pagination-btn" id="prevPage" disabled>
                <i class="fas fa-chevron-left"></i> Précédent
            </button>
            <div class="pagination-info">
                Page <span id="currentPage">1</span> sur <span id="totalPages">1</span>
            </div>
            <button class="pagination-btn" id="nextPage">
                Suivant <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </main>

    <!-- Modal Nouveau/Modifier Devoir -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Créer un nouveau devoir</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm" enctype="multipart/form-data">
                    <input type="hidden" id="courseId">
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du devoir</h3>
                            <p>Remplissez les détails du devoir</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du devoir *</label>
                            <input type="text" id="courseTitle" class="form-control" placeholder="Ex: Devoir de mathématiques - Chapitre 5" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Type de devoir *</label>
                            <select class="form-control" id="courseType" required>
                                <option value="">Sélectionner un type</option>
                                <option value="contrôle">Contrôle</option>
                                <option value="devoir_maison">Devoir de maison</option>
                                <option value="exercice">Exercice</option>
                                <option value="projet">Projet</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Matière *</label>
                                <select class="form-control" id="courseSubject" required>
                                    <option value="">Chargement...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Classe *</label>
                                <select class="form-control" id="courseClass" required>
                                    <option value="">Chargement...</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date limite *</label>
                                <input type="datetime-local" id="courseDate" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Barème (points) *</label>
                                <input type="number" id="courseBareme" class="form-control" min="1" value="20" step="0.5" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description / Énoncé *</label>
                            <textarea class="form-control" id="courseDescription" placeholder="Description du devoir..." rows="4" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Support de devoir (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Cliquez pour télécharger un fichier</p>
                                <small>Formats acceptés: PDF, Word, Image (max 50 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" accept=".pdf,.doc,.docx,image/*" style="display: none;">
                            <div id="uploadedFileDisplay"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Statut *</label>
                            <select class="form-control" id="courseStatus" required>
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
    
    <?php require_once'./comon/footer.php' ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        // Variables globales
        let devoirs = [];
        let matieres = [];
        let niveaux = [];
        let editingCourseId = null;
        let courseToDelete = null;
        let currentPage = 1;
        let totalPages = 1;
        let isListView = false;
        let currentFilters = {
            type: '',
            class: '',
            status: ''
        };

        // Mapping des matières vers les couleurs et icônes
        const subjectStyles = {
            'mathématiques': { color: 'blue', icon: 'fa-calculator' },
            'physique-chimie': { color: 'blue', icon: 'fa-atom' },
            'sciences de la vie et de la terre': { color: 'cyan', icon: 'fa-microscope' },
            'français': { color: 'purple', icon: 'fa-book' },
            'anglais': { color: 'green', icon: 'fa-language' },
            'histoire-géographie': { color: 'yellow', icon: 'fa-globe' },
            'philosophie': { color: 'purple', icon: 'fa-brain' },
            'informatique': { color: 'blue', icon: 'fa-laptop-code' },
            'économie': { color: 'green', icon: 'fa-chart-line' },
            'sport': { color: 'red', icon: 'fa-running' }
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
        const submitBtn = document.getElementById('submitBtn');
        const toast = document.getElementById('toast');
        const toastClose = document.getElementById('toastClose');
        const gridViewBtn = document.getElementById('gridViewBtn');
        const listViewBtn = document.getElementById('listViewBtn');
        const filterType = document.getElementById('filterType');
        const filterClass = document.getElementById('filterClass');
        const filterStatus = document.getElementById('filterStatus');
        const prevPageBtn = document.getElementById('prevPage');
        const nextPageBtn = document.getElementById('nextPage');
        const paginationDiv = document.getElementById('pagination');
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        const uploadedFileDisplay = document.getElementById('uploadedFileDisplay');
        
        let uploadedFile = null;

        // Initialisation au chargement
        document.addEventListener('DOMContentLoaded', () => {
            loadMatieres();
            loadNiveaux();
            loadDevoirs();
        });

        // Charger les matières du professeur
        async function loadMatieres() {
            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php?action=get_matieres');
                const data = await response.json();
                
                if (data.success) {
                    matieres = data.matieres;
                    const select = document.getElementById('courseSubject');
                    select.innerHTML = '<option value="">Sélectionner une matière</option>';
                    
                    matieres.forEach(matiere => {
                        const option = document.createElement('option');
                        option.value = matiere.id_matiere;
                        option.textContent = matiere.nom_matiere;
                        select.appendChild(option);
                    });
                }
            } catch (error) {
                console.error('Erreur chargement matières:', error);
                showToast('Erreur', 'Impossible de charger les matières', 'error');
            }
        }

        // Charger les niveaux du professeur
        async function loadNiveaux() {
            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php?action=get_niveaux');
                const data = await response.json();
                
                if (data.success) {
                    niveaux = data.niveaux;
                    const selectForm = document.getElementById('courseClass');
                    const selectFilter = document.getElementById('filterClass');
                    
                    selectForm.innerHTML = '<option value="">Sélectionner une classe</option>';
                    selectFilter.innerHTML = '<option value="">Toutes les classes</option>';
                    
                    niveaux.forEach(niveau => {
                        const optionForm = document.createElement('option');
                        optionForm.value = niveau;
                        optionForm.textContent = niveau;
                        selectForm.appendChild(optionForm);
                        
                        const optionFilter = document.createElement('option');
                        optionFilter.value = niveau;
                        optionFilter.textContent = niveau;
                        selectFilter.appendChild(optionFilter);
                    });
                }
            } catch (error) {
                console.error('Erreur chargement niveaux:', error);
                showToast('Erreur', 'Impossible de charger les niveaux', 'error');
            }
        }

        // Charger les devoirs avec filtres et pagination
        async function loadDevoirs() {
            try {
                const params = new URLSearchParams({
                    action: 'get_devoirs',
                    page: currentPage,
                    type: currentFilters.type,
                    class: currentFilters.class,
                    status: currentFilters.status
                });

                const response = await fetch(`/application de prépas/application/config/devoir_prof.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    devoirs = data.devoirs;
                    totalPages = data.pagination.total_pages;
                    
                    renderCourses();
                    updatePagination(data.pagination);
                    updateCoursesCount(data.pagination.total_devoirs);
                }
            } catch (error) {
                console.error('Erreur chargement devoirs:', error);
                showToast('Erreur', 'Impossible de charger les devoirs', 'error');
            }
        }

        // Afficher les devoirs
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            
            if (isListView) {
                customCoursesGrid.classList.add('list-view');
            } else {
                customCoursesGrid.classList.remove('list-view');
            }

            if (devoirs.length === 0) {
                customCoursesGrid.innerHTML = '<div style="text-align: center; padding: 40px; color: #999;">Aucun devoir trouvé</div>';
                return;
            }

            devoirs.forEach(devoir => {
                const matiereLower = devoir.subject.toLowerCase();
                const style = subjectStyles[matiereLower] || { color: 'blue', icon: 'fa-book' };
                const statusClass = devoir.status === 'publié' ? 'status-publie' : 
                                  devoir.status === 'brouillon' ? 'status-brouillon' : 'status-ferme';
                const statusText = devoir.status === 'publié' ? 'Publié' : 
                                 devoir.status === 'brouillon' ? 'Brouillon' : 'Fermé';
                
                const progressPercent = devoir.totalStudents > 0 ? Math.round((devoir.submittedCount / devoir.totalStudents) * 100) : 0;
                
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
                        <button class="action-btn btn-edit" onclick="editCourse(${devoir.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="action-btn btn-delete" onclick="deleteCourse(${devoir.id})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                `;
                
                customCoursesGrid.appendChild(courseCard);
            });
        }

        // Formater la date
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' };
            return date.toLocaleDateString('fr-FR', options);
        }

        // Mettre à jour la pagination
        function updatePagination(pagination) {
            document.getElementById('currentPage').textContent = pagination.current_page;
            document.getElementById('totalPages').textContent = pagination.total_pages;
            
            prevPageBtn.disabled = pagination.current_page === 1;
            nextPageBtn.disabled = pagination.current_page === pagination.total_pages;
            
            paginationDiv.style.display = pagination.total_pages > 1 ? 'flex' : 'none';
        }

        // Mettre à jour le compteur
        function updateCoursesCount(total) {
            document.getElementById('devoirsCount').textContent = total;
        }

        // Navigation pagination
        prevPageBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadDevoirs();
            }
        });

        nextPageBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                loadDevoirs();
            }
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
            currentPage = 1;
            loadDevoirs();
        });

        filterClass.addEventListener('change', (e) => {
            currentFilters.class = e.target.value;
            currentPage = 1;
            loadDevoirs();
        });

        filterStatus.addEventListener('change', (e) => {
            currentFilters.status = e.target.value;
            currentPage = 1;
            loadDevoirs();
        });

        // Ouvrir modal pour nouveau devoir
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Créer un nouveau devoir';
            courseForm.reset();
            uploadedFileDisplay.innerHTML = '';
            uploadedFile = null;
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        // Éditer un devoir
        window.editCourse = function(id) {
            const devoir = devoirs.find(d => d.id === id);
            if (!devoir) return;
            
            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le devoir';
            
            document.getElementById('courseTitle').value = devoir.title;
            document.getElementById('courseType').value = devoir.type;
            
            // Trouver l'ID de la matière
            const matiere = matieres.find(m => m.nom_matiere === devoir.subject);
            if (matiere) {
                document.getElementById('courseSubject').value = matiere.id_matiere;
            }
            
            document.getElementById('courseClass').value = devoir.class;
            
            // Formater la date pour datetime-local
            const dateLimite = new Date(devoir.date);
            const dateFormatted = dateLimite.toISOString().slice(0, 16);
            document.getElementById('courseDate').value = dateFormatted;
            
            document.getElementById('courseBareme').value = devoir.bareme;
            document.getElementById('courseDescription').value = devoir.description;
            document.getElementById('courseStatus').value = devoir.status;
            
            if (devoir.file) {
                uploadedFileDisplay.innerHTML = `
                    <div class="uploaded-file">
                        <div class="uploaded-file-info">
                            <div class="uploaded-file-icon">
                                <i class="fas fa-file"></i>
                            </div>
                            <div class="uploaded-file-details">
                                <h4>Fichier existant</h4>
                                <p>${devoir.file}</p>
                            </div>
                        </div>
                    </div>
                `;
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
        confirmDeleteBtn.addEventListener('click', async () => {
            if (courseToDelete) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('id_devoir', courseToDelete);

                    const response = await fetch('/application de prépas/application/config/devoir_prof.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        showToast('Devoir supprimé', data.message, 'success');
                        loadDevoirs();
                    } else {
                        showToast('Erreur', data.message, 'error');
                    }
                } catch (error) {
                    console.error('Erreur suppression:', error);
                    showToast('Erreur', 'Impossible de supprimer le devoir', 'error');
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
            uploadedFileDisplay.innerHTML = '';
            uploadedFile = null;
        });

        // Soumettre formulaire
        submitBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (!courseForm.checkValidity()) {
                courseForm.reportValidity();
                return;
            }

            const formData = new FormData();
            formData.append('action', editingCourseId ? 'update' : 'create');
            
            if (editingCourseId) {
                formData.append('id_devoir', editingCourseId);
            }
            
            formData.append('titre_devoir', document.getElementById('courseTitle').value);
            formData.append('type_devoir', document.getElementById('courseType').value);
            formData.append('id_matiere', document.getElementById('courseSubject').value);
            formData.append('niveau_etude', document.getElementById('courseClass').value);
            formData.append('date_limite', document.getElementById('courseDate').value);
            formData.append('note_max', document.getElementById('courseBareme').value);
            formData.append('description_devoir', document.getElementById('courseDescription').value);
            formData.append('enonce_devoir', document.getElementById('courseDescription').value);
            formData.append('statut', document.getElementById('courseStatus').value);
            
            if (uploadedFile) {
                formData.append('fichier_enonce', uploadedFile);
            }

            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    showToast(
                        editingCourseId ? 'Devoir modifié' : 'Devoir créé',
                        data.message,
                        'success'
                    );
                    courseModal.classList.remove('active');
                    document.body.style.overflow = 'auto';
                    courseForm.reset();
                    uploadedFileDisplay.innerHTML = '';
                    uploadedFile = null;
                    loadDevoirs();
                } else {
                    showToast('Erreur', data.message, 'error');
                }
            } catch (error) {
                console.error('Erreur soumission:', error);
                showToast('Erreur', 'Impossible de sauvegarder le devoir', 'error');
            }
        });

        // File Upload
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
            let fileType = 'Document';
            let icon = 'fa-file';
            
            if (file.type.includes('pdf')) {
                fileType = 'PDF';
                icon = 'fa-file-pdf';
            } else if (file.type.includes('word') || file.name.endsWith('.docx') || file.name.endsWith('.doc')) {
                fileType = 'Word';
                icon = 'fa-file-word';
            } else if (file.type.includes('image')) {
                fileType = 'Image';
                icon = 'fa-file-image';
            }
            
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

        // Toast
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
    </script>
</body>
</html>