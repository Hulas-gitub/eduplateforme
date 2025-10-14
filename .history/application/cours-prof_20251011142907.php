<?php
require_once './config/cheksession.php';

checkUserType('professeur');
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
    
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-book-open"></i> Mes matières</h1>
                <p>6 cours cette année</p>
            </div>
            <button class="new-course-btn" id="newCourseBtn">
                <i class="fas fa-graduation-cap"></i>
                Nouveau cours
            </button>
        </div>
        
        <div class="courses-grid">
            <div class="course-card blue">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">Mathématiques</div>
                        <div class="course-teacher">M. Dubois</div>
                    </div>
                    <div class="course-icon blue">
                        <i class="fas fa-calculator"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Lundi 14h-16h</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="course-card purple">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">Français</div>
                        <div class="course-teacher">Mme Martin</div>
                    </div>
                    <div class="course-icon purple">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Mardi 10h-12h</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="course-card green">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">Anglais</div>
                        <div class="course-teacher">Mme Johnson</div>
                    </div>
                    <div class="course-icon green">
                        <i class="fas fa-language"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Mercredi 14h-15h</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="course-card yellow">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">Histoire-Géographie</div>
                        <div class="course-teacher">M. Lefebvre</div>
                    </div>
                    <div class="course-icon yellow">
                        <i class="fas fa-globe"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Jeudi 9h-11h</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="course-card cyan">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">SVT</div>
                        <div class="course-teacher">Mme Rousseau</div>
                    </div>
                    <div class="course-icon cyan">
                        <i class="fas fa-flask"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Vendredi 14h-16h</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="course-card red">
                <div class="course-header">
                    <div class="course-title-section">
                        <div class="course-title">Physique-Chimie</div>
                        <div class="course-teacher">M. Bernard</div>
                    </div>
                    <div class="course-icon red">
                        <i class="fas fa-atom"></i>
                    </div>
                </div>
                <div class="course-body">
                    <div class="course-info">
                        <div class="course-info-item">
                            <i class="fas fa-users"></i>
                            <span>28 élèves</span>
                        </div>
                        <div class="course-info-item">
                            <i class="fas fa-clock"></i>
                            <span>Lundi 10h-12h</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section des cours créés par le professeur -->
        <div class="section-divider">
            <span class="section-divider-label">Mes cours créés</span>
        </div>

        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-chalkboard-teacher"></i> Cours créés</h1>
                <p><span id="coursesCount">3</span> cours publiés</p>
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
                <form id="courseForm">
                    <input type="hidden" id="courseId">
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du cours</h3>
                            <p>Remplissez les détails du cours</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du cours</label>
                            <input type="text" id="courseTitle" class="form-control" placeholder="Ex: Introduction à la physique quantique" required>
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

                        <div class="form-group">
                            <label class="form-label">Date du cours</label>
                            <input type="date" id="courseDate" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description courte</label>
                            <textarea class="form-control" id="courseDescription" placeholder="Brève description du cours..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Support de cours (optionnel)</label>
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
                                <option value="archive">Archivé</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="submit" form="courseForm" class="btn btn-primary" id="submitBtn">Enregistrer le cours</button>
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
    
    <footer class="footer" id="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>À Propos</h3>
                <p style="color: var(--text-secondary); font-size: 13px; line-height: 1.6; margin-top: 10px;">
                    EduPlatform est votre plateforme de cours de soutien pour élèves du second cycle.
                    Tous niveaux, toutes filières, tous objectifs.
                </p>
                <div class="social-links">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Liens Utiles</h3>
                <ul class="footer-links">
                    <li><a href="#">Nos Matières</a></li>
                    <li><a href="#">Planning des Cours</a></li>
                    <li><a href="#">Nos Professeurs</a></li>
                    <li><a href="#">Tarifs</a></li>
                    <li><a href="#">FAQ</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="#">Centre d'Aide</a></li>
                    <li><a href="#">Nous Contacter</a></li>
                    <li><a href="#">Modalités de Paiement</a></li>
                    <li><a href="#">Remboursement</a></li>
                    <li><a href="#">Politique de Confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <ul class="footer-links">
                    <li><i class="fas fa-envelope" style="margin-right: 6px; color: var(--accent-color);"></i> contact@eduplatform.com</li>
                    <li><i class="fas fa-phone" style="margin-right: 6px; color: var(--accent-color);"></i> +241 01 23 45 67</li>
                    <li><i class="fas fa-map-marker-alt" style="margin-right: 6px; color: var(--accent-color);"></i> Libreville, Gabon</li>
                </ul>
                <div style="margin-top: 12px;">
                    <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 6px;">Méthodes de paiement acceptées :</p>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #FF6B35;">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #003087;">
                            <i class="fab fa-cc-paypal"></i>
                        </div>
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #1A1F71;">
                            <i class="fab fa-cc-visa"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div>© 2025 EduPlatform. Tous droits réservés.</div>
            <div class="footer-bottom-links">
                <a href="#">Mentions Légales</a>
                <a href="#">Conditions d'Utilisation</a>
                <a href="#">Politique de Cookies</a>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        // Données des cours créés (simulation)
        let customCourses = [
            {
                id: 1,
                title: "Introduction à la physique quantique",
                subject: "Physique",
                subjectKey: "physique",
                class: "Terminale S",
                date: "2025-01-15",
                description: "Découverte des principes fondamentaux de la mécanique quantique",
                content: "Ce cours introduit les concepts de base...",
                status: "publie",
                file: null
            },
            {
                id: 2,
                title: "Les équations différentielles",
                subject: "Mathématiques",
                subjectKey: "maths",
                class: "Première S",
                date: "2025-01-14",
                description: "Résolution et applications des équations différentielles",
                content: "Nous allons étudier...",
                status: "publie",
                file: null
            },
            {
                id: 3,
                title: "La révolution française",
                subject: "Histoire-Géographie",
                subjectKey: "histoire",
                class: "Seconde A",
                date: "2025-01-13",
                description: "Causes et conséquences de la révolution de 1789",
                content: "Un tournant majeur dans l'histoire...",
                status: "brouillon",
                file: null
            }
        ];

        let editingCourseId = null;
        let courseToDelete = null;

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
            document.body.style.overflow= 'auto';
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

        // Afficher les cours
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            
            customCourses.forEach(course => {
                const style = subjectStyles[course.subjectKey] || subjectStyles.maths;
                const statusClass = course.status === 'publie' ? 'status-publie' : 
                                  course.status === 'brouillon' ? 'status-brouillon' : 'status-archive';
                const statusText = course.status === 'publie' ? 'Publié' : 
                                 course.status === 'brouillon' ? 'Brouillon' : 'Archivé';
                
                const courseCard = document.createElement('div');
                courseCard.className = `course-card ${style.color}`;
                courseCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${course.title}</div>
                            <div class="course-teacher">${course.class}</div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-book"></i>
                                <span>${course.subject}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>${formatDate(course.date)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-info-circle"></i>
                                <span class="status-badge ${statusClass}">${statusText}</span>
                            </div>
                        </div>
                    </div>
                    <div class="course-actions">
                        <button class="action-btn btn-edit" onclick="editCourse(${course.id})">
                            <i class="fas fa-edit"></i>
                            Modifier
                        </button>
                        <button class="action-btn btn-delete" onclick="deleteCourse(${course.id})">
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
            const publishedCount = customCourses.filter(c => c.status === 'publie').length;
            document.getElementById('coursesCount').textContent = publishedCount;
        }

        // Ouvrir modal pour nouveau cours
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Ajoutez un nouveau cours pour vos élèves';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        // Éditer un cours
        window.editCourse = function(id) {
            const course = customCourses.find(c => c.id === id);
            if (!course) return;
            
            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le cours';
            
            // Remplir le formulaire
            document.getElementById('courseTitle').value = course.title;
            document.getElementById('courseSubject').value = course.subjectKey;
            document.getElementById('courseClass').value = course.class.toLowerCase().replace(' ', '-');
            document.getElementById('courseDate').value = course.date;
            document.getElementById('courseDescription').value = course.description;
            document.getElementById('courseContent').value = course.content;
            document.getElementById('courseStatus').value = course.status;
            
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        // Supprimer un cours
        window.deleteCourse = function(id) {
            courseToDelete = id;
            confirmModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        // Confirmer suppression
        confirmDeleteBtn.addEventListener('click', () => {
            if (courseToDelete) {
                const courseIndex = customCourses.findIndex(c => c.id === courseToDelete);
                if (courseIndex !== -1) {
                    const courseName = customCourses[courseIndex].title;
                    customCourses.splice(courseIndex, 1);
                    renderCourses();
                    showToast('Cours supprimé', `Le cours "${courseName}" a été supprimé avec succès`, 'success');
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
            
            const formData = {
                title: document.getElementById('courseTitle').value,
                subjectKey: document.getElementById('courseSubject').value,
                subject: document.getElementById('courseSubject').selectedOptions[0].text,
                class: document.getElementById('courseClass').selectedOptions[0].text,
                date: document.getElementById('courseDate').value,
                description: document.getElementById('courseDescription').value,
                content: document.getElementById('courseContent').value,
                status: document.getElementById('courseStatus').value,
                file: uploadedFile
            };
            
            if (editingCourseId) {
                // Modifier
                const courseIndex = customCourses.findIndex(c => c.id === editingCourseId);
                if (courseIndex !== -1) {
                    customCourses[courseIndex] = { ...customCourses[courseIndex], ...formData };
                    showToast('Cours modifié', 'Le cours a été modifié avec succès', 'success');
                }
            } else {
                // Créer
                const newCourse = {
                    id: Date.now(),
                    ...formData
                };
                customCourses.push(newCourse);
                showToast('Cours créé', 'Le cours a été créé avec succès', 'success');
            }
            
            renderCourses();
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
    </script>
</body>
</html>