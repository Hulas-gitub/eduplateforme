<?php
require_once './config/cheksession.php';

checkUserType('eleve');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Emploi du Temps</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
   <link rel="stylesheet" href="assets/css/emploi-time-eleve.css">
   <link rel="stylesheet" href="assets/css/style.css">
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
            <a href="tableau-de-bord-eleve.html" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="cours-eleve.html" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes matières</span>
            </a>
            <a href="devoirs-eleve.html" class="menu-item">
                <i class="fas fa-pencil"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-calendar-alt"></i>
                <span>Emploi du temps</span>
            </a>
            <a href="profile.html" class="menu-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
        <a href="#" class="menu-item logout-btn" id="logoutBtn" style="margin-top: 40px;">
    <i class="fas fa-sign-out-alt"></i>
    <span>Déconnexion</span>
</a>
    </aside>
    <header class="header" id="header">
        <div class="header-left">
            <i class="fas fa-bars hamburger" id="hamburger"></i>
          
        </div>
        <div class="header-right">
            <div class="theme-toggle" id="themeToggle">
                <i class="fas fa-moon" id="themeIcon"></i>
            </div>
            <div class="notification-btn" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">5</span>
            </div>
            <div class="user-profile">
                <div class="user-avatar">JD</div>
                <div class="user-info d-none d-md-block">
                    <div class="user-name">Jean Dupont</div>
                    <div class="user-role">Terminale S</div>
                </div>
            </div>
        </div>
    </header>

    <div class="course-popup" id="coursePopup">
        <div class="course-popup-header">
            <div class="course-popup-title" id="popupCourseTitle">Détails du cours</div>
            <button class="course-popup-close" id="popupClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="course-popup-content">
            <div class="course-popup-item">
                <div class="course-popup-icon" id="popupCourseIcon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Matière</div>
                    <div class="course-popup-value" id="popupCourseName">Mathématiques</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #8b5cf6;">
                    <i class="fas fa-user"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Professeur</div>
                    <div class="course-popup-value" id="popupCourseTeacher">M. Dubois</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #06b6d4;">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Salle</div>
                    <div class="course-popup-value" id="popupCourseRoom">B2</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #f59e0b;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Durée</div>
                    <div class="course-popup-value" id="popupCourseDuration">2 heures</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #ef4444;">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Heure</div>
                    <div class="course-popup-value" id="popupCourseTime">8h00 - 10h00</div>
                </div>
            </div>
        </div>
    </div>

    <main class="main-content" id="mainContent">
        <div class="page-header">
            <h1>📅 Mon Emploi du Temps</h1>
            <p>Consultez votre emploi du temps de la semaine</p>
        </div>

        <div class="calendar-container">
            <div class="calendar-header">
                <div class="calendar-title" id="weekTitle">Semaine du 29 sept. - 3 oct. 2025</div>
                <div class="calendar-nav">
                    <button class="calendar-nav-btn" id="prevWeek">
                        <i class="fas fa-chevron-left"></i> Précédent
                    </button>
                    <button class="calendar-nav-btn" id="currentWeek">Aujourd'hui</button>
                    <button class="calendar-nav-btn" id="nextWeek">
                        Suivant <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="calendar-grid" id="calendarGrid"></div>
            <div class="mobile-schedule" id="mobileSchedule"></div>
        </div>
    </main>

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
   <script src="assets/javascript/emploitime-eleve.js"></script>
   <script src="assets/javascript/logout.js"></script>
</body>
</html>