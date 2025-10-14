// Confirmer suppression - MODIFIÉ pour utiliser l'API
confirmDeleteBtn.addEventListener('click', async () => {
    if (courseToDelete) {
        try {
            const formData =// Données des devoirs - maintenant chargées depuis l'API
let devoirs = [];

let editingCourseId = null;
let courseToDelete = null;
let currentFilters = {
    type: '',
    class: '',
    status: ''
};

// Mapping des matières vers les couleurs et icônes
const subjectStyles = {
    maths: { color: 'blue', icon: 'fa-calculator' },
    physique: { color: 'blue', icon: 'fa-atom' },
    chimie: { color: 'red', icon: 'fa-flask' },
    svt: { color: 'cyan', icon: 'fa-microscope' },
    francais: { color: 'purple', icon: 'fa-book' },
    anglais: { color: 'green', icon: 'fa-language' },
    histoire: { color: 'yellow', icon: 'fa-globe' },
    philo: { color: 'purple', icon: 'fa-brain' },
    informatique: { color: 'blue', icon: 'fa-laptop-code' },
    economie: { color: 'green', icon: 'fa-chart-line' },
    sport: { color: 'green', icon: 'fa-running' }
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

let isListView = false;

// Filtres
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

// Filtres - MODIFIÉ pour charger depuis l'API
filterType.addEventListener('change', (e) => {
    currentFilters.type = e.target.value;
    loadDevoirs();
});

filterClass.addEventListener('change', (e) => {
    currentFilters.class = e.target.value;
    loadDevoirs();
});

filterStatus.addEventListener('change', (e) => {
    currentFilters.status = e.target.value;
    loadDevoirs();
});

// NOUVELLE FONCTION - Charger les devoirs depuis l'API
async function loadDevoirs() {
    try {
        const params = new URLSearchParams();
        if (currentFilters.type) params.append('type', currentFilters.type);
        if (currentFilters.class) params.append('class', currentFilters.class);
        if (currentFilters.status) params.append('status', currentFilters.status);
        
        const response = await fetch(`get_devoirs.php?action=list&${params.toString()}`);
        const data = await response.json();
        
        if (data.success) {
            devoirs = data.devoirs;
            renderCourses();
        } else {
            showToast('Erreur', data.message, 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur', 'Impossible de charger les devoirs', 'error');
    }
}

// NOUVELLE FONCTION - Charger les classes disponibles
async function loadClasses() {
    try {
        const response = await fetch('get_devoirs.php?action=classes');
        const data = await response.json();
        
        if (data.success && data.classes.length > 0) {
            const filterClass = document.getElementById('filterClass');
            filterClass.innerHTML = '<option value="">Toutes les classes</option>';
            
            data.classes.forEach(classe => {
                const option = document.createElement('option');
                option.value = classe;
                option.textContent = classe;
                filterClass.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Erreur chargement classes:', error);
    }
}

// NOUVELLE FONCTION - Charger les matières disponibles
async function loadMatieres() {
    try {
        const response = await fetch('get_devoirs.php?action=matieres');
        const data = await response.json();
        
        if (data.success && data.matieres.length > 0) {
            const courseSubject = document.getElementById('courseSubject');
            courseSubject.innerHTML = '<option value="">Sélectionner une matière</option>';
            
            data.matieres.forEach(matiere => {
                const option = document.createElement('option');
                option.value = matiere.id_matiere;
                option.textContent = matiere.nom_matiere;
                courseSubject.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Erreur chargement matières:', error);
    }
}

// Afficher les devoirs - CONSERVÉ TEL QUEL avec ajustements mineurs
function renderCourses() {
    customCoursesGrid.innerHTML = '';
    
    // Appliquer la classe de vue
    if (isListView) {
        customCoursesGrid.classList.add('list-view');
    } else {
        customCoursesGrid.classList.remove('list-view');
    }
    
    if (devoirs.length === 0) {
        customCoursesGrid.innerHTML = '<p style="text-align:center;padding:40px;color:var(--text-secondary);">Aucun devoir trouvé</p>';
        updateCoursesCount();
        return;
    }

    devoirs.forEach(devoir => {
        const style = subjectStyles[devoir.matiere_key] || subjectStyles.maths;
        const statusClass = devoir.statut === 'publié' ? 'status-publie' : 
                          devoir.statut === 'brouillon' ? 'status-brouillon' : 'status-ferme';
        const statusText = devoir.statut === 'publié' ? 'Publié' : 
                         devoir.statut === 'brouillon' ? 'Brouillon' : 'Fermé';
        
        const progressPercent = devoir.progression || 0;
        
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
                        <span>${devoir.type_label}</span>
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

function formatDate(dateStr) {
    const date = new Date(dateStr);
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    return date.toLocaleDateString('fr-FR', options);
}

function updateCoursesCount() {
    document.getElementById('devoirsCount').textContent = devoirs.length;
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

// Éditer un devoir - MODIFIÉ pour charger depuis l'API
window.editCourse = async function(id) {
    try {
        const response = await fetch(`get_devoirs.php?action=get&id=${id}`);
        const data = await response.json();
        
        if (data.success) {
            const devoir = data.devoir;
            editingCourseId = id;
            
            document.getElementById('modalTitle').textContent = 'Modifier le devoir';
            document.getElementById('courseTitle').value = devoir.titre_devoir;
            document.getElementById('courseType').value = devoir.type_devoir;
            document.getElementById('courseSubject').value = devoir.id_matiere;
            document.getElementById('courseClass').value = devoir.niveau_etude;
            document.getElementById('courseDate').value = devoir.date_limite.split(' ')[0];
            document.getElementById('courseBareme').value = devoir.note_max;
            document.getElementById('courseDescription').value = devoir.description_devoir || '';
            document.getElementById('courseStatus').value = devoir.statut;
            
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            showToast('Erreur', data.message, 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur', 'Impossible de charger le devoir', 'error');
    }
};

// Supprimer un devoir
window.deleteCourse = function(id) {
    courseToDelete = id;
    confirmModal.classList.add('active');
    document.body.style.overflow = 'hidden';
};

// Confirmer suppression - MODIFIÉ pour utiliser l'API
confirmDeleteBtn.addEventListener('click', async () => {
    if (courseToDelete) {
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id_devoir', courseToDelete);
            
            const response = await fetch('./config/gestion_devoir.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showToast('Devoir supprimé', data.message, 'success');
                await loadDevoirs();
            } else {
                showToast('Erreur', data.message, 'error');
            }
        } catch (error) {
            console.error('Erreur:', error);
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
    document.getElementById('uploadedFileDisplay').innerHTML = '';
});

// Soumettre formulaire - MODIFIÉ pour utiliser l'API
courseForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData();
    
    if (editingCourseId) {
        formData.append('id_devoir', editingCourseId);
    }
    
    formData.append('titre', document.getElementById('courseTitle').value);
    formData.append('description', document.getElementById('courseDescription').value);
    formData.append('enonce', document.getElementById('courseDescription').value);
    formData.append('date_limite', document.getElementById('courseDate').value + ' 23:59:59');
    formData.append('note_max', document.getElementById('courseBareme').value);
    formData.append('id_matiere', document.getElementById('courseSubject').value);
    formData.append('niveau_etude', document.getElementById('courseClass').value);
    formData.append('type_devoir', document.getElementById('courseType').value);
    formData.append('statut', document.getElementById('courseStatus').value);
    
    const fileInput = document.getElementById('fileInput');
    if (fileInput.files.length > 0) {
        formData.append('fichier', fileInput.files[0]);
    }
    
    try {
        const response = await fetch('api/save_devoir.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Succès', data.message, 'success');
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            editingCourseId = null;
            await loadDevoirs();
        } else {
            showToast('Erreur', data.message, 'error');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur', 'Impossible de sauvegarder le devoir', 'error');
    }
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

// Initialiser - MODIFIÉ pour charger depuis l'API
loadDevoirs();
loadClasses();
loadMatieres();