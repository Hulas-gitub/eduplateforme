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
            <a href="tableau-de-bord-eleve.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="cours-eleve.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes matières</span>
            </a>
            <a href="devoirs-eleve.php" class="menu-item">
                <i class="fas fa-pencil"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-calendar-alt"></i>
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

   <?php require_once './comon/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
   <script src="assets/javascript/emploitime-eleve.js"></script>
   <script src="assets/javascript/logout.js"></script>
</body>
</html>