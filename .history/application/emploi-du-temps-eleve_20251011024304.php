<?php
require_once './config/cheksession.php';

checkUserType('eleve');

// Vérifier qu'un utilisateur est connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Palette de couleurs pour générer automatiquement des couleurs
$colorPalette = [
    '#4F7CFF', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899', 
    '#f59e0b', '#10b981', '#7c3aed', '#f97316', '#ea580c',
    '#14b8a6', '#f43f5e', '#a855f7', '#3b82f6', '#22c55e',
    '#eab308', '#ec4899', '#6366f1', '#84cc16', '#fb923c'
];

// Fonction pour générer une couleur basée sur le nom de la matière
function getColorForMatiere($nomMatiere, $palette) {
    $hash = crc32($nomMatiere);
    $index = abs($hash) % count($palette);
    return $palette[$index];
}

// Mapper les jours en indices (0 = Lundi, 1 = Mardi, etc.)
$jourMap = [
    'Lundi' => 0,
    'Mardi' => 1,
    'Mercredi' => 2,
    'Jeudi' => 3,
    'Vendredi' => 4,
    'Samedi' => 5
];

try {
    $seances = [];
    
    if ($user_type === 'eleve') {
        // REQUÊTE POUR LES ÉLÈVES
        // Récupérer uniquement les séances des matières auxquelles l'élève est inscrit et validées
        $query = "
            SELECT 
                s.id_seance,
                s.jour_semaine,
                s.heure_debut,
                s.heure_fin,
                s.salle,
                s.statut as statut_seance,
                c.id_cours,
                c.titre_cours,
                c.niveau_etude,
                m.id_matiere,
                m.nom_matiere,
                p.id_professeur,
                CONCAT(p.prenom, ' ', p.nom) as nom_professeur,
                i.statut_inscription
            FROM inscription i
            INNER JOIN matiere m ON i.id_matiere = m.id_matiere
            INNER JOIN cours c ON c.id_matiere = m.id_matiere
            INNER JOIN seances_cours s ON s.id_cours = c.id_cours
            INNER JOIN professeur p ON c.id_professeur = p.id_professeur
            WHERE i.id_eleve = :user_id
            AND i.statut_inscription = 'en_attente'
            AND i.annee_scolaire = '2024-2025'
            AND c.statut = 'publié'
            AND c.annee_scolaire = '2024-2025'
            AND s.statut IN ('planifié', 'effectué')
            AND m.statut = 'active'
            ORDER BY 
                FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
                s.heure_debut
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute(['user_id' => $user_id]);
        $seances = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else if ($user_type === 'professeur') {
        // REQUÊTE POUR LES PROFESSEURS
        // Récupérer toutes les séances des cours enseignés par le professeur
        $query = "
            SELECT 
                s.id_seance,
                s.jour_semaine,
                s.heure_debut,
                s.heure_fin,
                s.salle,
                s.statut as statut_seance,
                c.id_cours,
                c.titre_cours,
                c.niveau_etude,
                m.id_matiere,
                m.nom_matiere,
                p.id_professeur,
                CONCAT(p.prenom, ' ', p.nom) as nom_professeur
            FROM seances_cours s
            INNER JOIN cours c ON s.id_cours = c.id_cours
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            INNER JOIN professeur p ON c.id_professeur = p.id_professeur
            WHERE c.id_professeur = :user_id
            AND c.statut = 'publié'
            AND c.annee_scolaire = '2024-2025'
            AND s.statut IN ('planifié', 'effectué')
            AND m.statut = 'active'
            ORDER BY 
                FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
                s.heure_debut
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute(['user_id' => $user_id]);
        $seances = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Type d\'utilisateur non reconnu'
        ]);
        exit;
    }

    // Formater les données pour JavaScript
    $coursesData = [];
    foreach ($seances as $seance) {
        // Extraire l'heure de début (format HH:MM:SS -> HH.MM en décimal)
        $heureDebut = explode(':', $seance['heure_debut']);
        $startHour = (int)$heureDebut[0] + ((int)$heureDebut[1] / 60);

        // Extraire l'heure de fin pour calculer la durée
        $heureFin = explode(':', $seance['heure_fin']);
        $endHour = (int)$heureFin[0] + ((int)$heureFin[1] / 60);
        $duration = $endHour - $startHour;

        // Déterminer la couleur automatiquement
        $color = getColorForMatiere($seance['nom_matiere'], $colorPalette);

        $coursesData[] = [
            'id' => (int)$seance['id_seance'],
            'name' => $seance['nom_matiere'],
            'title' => $seance['titre_cours'],
            'teacher' => $seance['nom_professeur'],
            'room' => $seance['salle'] ?? 'Non définie',
            'day' => $jourMap[$seance['jour_semaine']],
            'startHour' => $startHour,
            'duration' => round($duration, 2),
            'color' => $color, // Couleur hexadécimale directe
            'niveau' => $seance['niveau_etude'],
            'statut' => $seance['statut_seance']
        ];
    }

    echo json_encode([
        'success' => true,
        'courses' => $coursesData,
        'count' => count($coursesData),
        'user_type' => $user_type
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération de l\'emploi du temps',
        'error' => $e->getMessage()
    ]);
}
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
                <div class="course-popup-value" id="popupCourseName"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #8b5cf6;">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Titre du cours</div>
                <div class="course-popup-value" id="popupCourseTitle2"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #8b5cf6;">
                <i class="fas fa-user"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Professeur</div>
                <div class="course-popup-value" id="popupCourseTeacher"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #06b6d4;">
                <i class="fas fa-door-open"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Salle</div>
                <div class="course-popup-value" id="popupCourseRoom"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #f59e0b;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Durée</div>
                <div class="course-popup-value" id="popupCourseDuration"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #ef4444;">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Heure</div>
                <div class="course-popup-value" id="popupCourseTime"></div>
            </div>
        </div>
        <div class="course-popup-item">
            <div class="course-popup-icon" style="background: #10b981;">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="course-popup-info">
                <div class="course-popup-label">Niveau</div>
                <div class="course-popup-value" id="popupCourseNiveau"></div>
            </div>
        </div>
    </div>
</div>

<main class="main-content" id="mainContent">
    <div class="page-header">
        <h1>📅 Mon Emploi du Temps</h1>
        <p id="userTypeLabel">
            <?php 
            if ($userInfo['user_type'] === 'eleve') {
                echo 'Consultez votre emploi du temps de la semaine - ' . htmlspecialchars($userInfo['niveau_etude']);
            } else {
                echo 'Consultez votre emploi du temps d\'enseignement';
            }
            ?>
        </p>
    </div>

    <div id="loadingSpinner" style="text-align: center; padding: 40px;">
        <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #4F7CFF;"></i>
        <p>Chargement de votre emploi du temps...</p>
    </div>

    <div class="calendar-container" id="calendarContainer" style="display: none;">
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

    <div id="noCoursesMessage" style="display: none; text-align: center; padding: 60px 20px;">
        <i class="fas fa-calendar-times" style="font-size: 64px; color: #94a3b8; margin-bottom: 20px;"></i>
        <h3 style="color: #64748b; margin-bottom: 10px;">Aucun cours programmé</h3>
        <p style="color: #94a3b8;" id="noCoursesText">
            <?php 
            if ($userInfo['user_type'] === 'eleve') {
                echo 'Vous n\'avez pas encore de cours dans votre emploi du temps. Assurez-vous d\'être inscrit à des matières validées.';
            } else {
                echo 'Vous n\'avez pas encore de cours programmés dans votre emploi du temps.';
            }
            ?>
        </p>
    </div>
</main>

<?php require_once './comon/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let coursesData = [];
    let userType = '<?php echo $userInfo['user_type']; ?>';

    const CALENDAR_CONFIG = {
        days: ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'],
        daysFull: ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'],
        hours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18],
        months: ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        monthsShort: ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
        cellHeight: 80
    };

    let currentWeekOffset = 0;

    // Fonction pour charger l'emploi du temps depuis la base de données
    async function loadEmploiDuTemps() {
        try {
            const response = await fetch('/application de prépas/application/config/emploi_temps.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                coursesData = data.courses;
                
                console.log(`Emploi du temps chargé: ${data.count} séance(s) pour ${data.user_type}`);
                
                // Masquer le spinner
                document.getElementById('loadingSpinner').style.display = 'none';
                
                if (coursesData.length > 0) {
                    // Afficher le calendrier
                    document.getElementById('calendarContainer').style.display = 'block';
                    generateCalendar();
                } else {
                    // Afficher le message "aucun cours"
                    document.getElementById('noCoursesMessage').style.display = 'block';
                }
            } else {
                console.error('Erreur:', data.message);
                document.getElementById('loadingSpinner').innerHTML = `
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #ef4444;"></i>
                    <p style="color: #ef4444;">${data.message}</p>
                `;
            }
        } catch (error) {
            console.error('Erreur lors du chargement:', error);
            document.getElementById('loadingSpinner').innerHTML = `
                <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #ef4444;"></i>
                <p style="color: #ef4444;">Erreur de connexion au serveur</p>
            `;
        }
    }

    function getWeekDates(offset = 0) {
        const today = new Date();
        const currentDay = today.getDay();
        const diff = currentDay === 0 ? -6 : 1 - currentDay;
        const monday = new Date(today);
        monday.setDate(today.getDate() + diff + (offset * 7));

        const weekDates = [];
        for (let i = 0; i < 5; i++) {
            const date = new Date(monday);
            date.setDate(monday.getDate() + i);
            weekDates.push(date);
        }
        return weekDates;
    }

    function formatDate(date) {
        const day = date.getDate();
        const month = CALENDAR_CONFIG.monthsShort[date.getMonth()];
        return `${day} ${month}`;
    }

    function createHeaderCell(content) {
        const cell = document.createElement('div');
        cell.className = 'calendar-header-cell';
        cell.innerHTML = content;
        return cell;
    }

    function createTimeCell(hour) {
        const cell = document.createElement('div');
        cell.className = 'calendar-time-cell';
        cell.textContent = `${hour}h`;
        return cell;
    }

    function createCourseBlock(course) {
        const courseBlock = document.createElement('div');
        courseBlock.className = 'course-block';
        courseBlock.style.backgroundColor = course.color;
        courseBlock.style.borderLeft = `4px solid ${course.color}`;
        courseBlock.style.height = `${course.duration * CALENDAR_CONFIG.cellHeight - 4}px`;
        courseBlock.style.top = `${(course.startHour - CALENDAR_CONFIG.hours[0]) * CALENDAR_CONFIG.cellHeight}px`;

        courseBlock.innerHTML = `
            <div class="course-name">${course.name}</div>
            <div class="course-teacher">
                <i class="fas fa-user"></i> ${course.teacher}
            </div>
            <div class="course-room">
                <i class="fas fa-map-marker-alt"></i> ${course.room}
            </div>
        `;

        courseBlock.addEventListener('click', () => {
            showCourseDetails(course);
        });

        return courseBlock;
    }

    function showCourseDetails(course) {
        const endHour = course.startHour + course.duration;
        const popup = document.getElementById('coursePopup');
        const popupCourseIcon = document.getElementById('popupCourseIcon');
        const popupCourseName = document.getElementById('popupCourseName');
        const popupCourseTitle2 = document.getElementById('popupCourseTitle2');
        const popupCourseTeacher = document.getElementById('popupCourseTeacher');
        const popupCourseRoom = document.getElementById('popupCourseRoom');
        const popupCourseDuration = document.getElementById('popupCourseDuration');
        const popupCourseTime = document.getElementById('popupCourseTime');
        const popupCourseTitle = document.getElementById('popupCourseTitle');
        const popupCourseNiveau = document.getElementById('popupCourseNiveau');

        // Utiliser la couleur dynamique du cours
        popupCourseIcon.style.background = course.color;
        popupCourseTitle.textContent = course.name;
        popupCourseName.textContent = course.name;
        popupCourseTitle2.textContent = course.title || 'Non défini';
        popupCourseTeacher.textContent = course.teacher;
        popupCourseRoom.textContent = course.room;
        popupCourseDuration.textContent = `${course.duration} heure${course.duration > 1 ? 's' : ''}`;
        popupCourseNiveau.textContent = course.niveau || 'Non défini';

        const startMinutes = Math.round((course.startHour % 1) * 60);
        const endMinutes = Math.round((endHour % 1) * 60);
        const startTime = `${Math.floor(course.startHour)}h${startMinutes.toString().padStart(2, '0')}`;
        const endTime = `${Math.floor(endHour)}h${endMinutes.toString().padStart(2, '0')}`;
        popupCourseTime.textContent = `${startTime} - ${endTime}`;

        popup.classList.add('active');
        document.getElementById('overlay').classList.add('active');
    }

    function getCoursesForDay(dayIndex) {
        return coursesData.filter(course => course.day === dayIndex);
    }

    function generateCalendarHeader(grid, weekDates) {
        grid.appendChild(createHeaderCell(''));

        CALENDAR_CONFIG.days.forEach((day, index) => {
            const headerContent = `
                <div class="day-name">${day}</div>
                <div class="day-date">${formatDate(weekDates[index])}</div>
            `;
            grid.appendChild(createHeaderCell(headerContent));
        });
    }

    function generateCalendarRows(grid) {
        CALENDAR_CONFIG.hours.forEach(hour => {
            grid.appendChild(createTimeCell(hour));

            CALENDAR_CONFIG.days.forEach((day, dayIndex) => {
                const cell = document.createElement('div');
                cell.className = 'calendar-cell';
                cell.setAttribute('data-day', dayIndex);
                cell.setAttribute('data-hour', hour);

                const courses = getCoursesForDay(dayIndex).filter(course => {
                    return Math.floor(course.startHour) === hour;
                });

                courses.forEach(course => {
                    cell.appendChild(createCourseBlock(course));
                });

                grid.appendChild(cell);
            });
        });
    }

    function generateMobileSchedule(weekDates) {
        const mobileSchedule = document.getElementById('mobileSchedule');
        mobileSchedule.innerHTML = '';

        CALENDAR_CONFIG.days.forEach((dayName, dayIndex) => {
            const dayCard = document.createElement('div');
            dayCard.className = 'mobile-day-card';

            const dayHeader = document.createElement('div');
            dayHeader.className = 'mobile-day-header';
            dayHeader.innerHTML = `
                <div class="mobile-day-name">${dayName}</div>
                <div class="mobile-day-date">${formatDate(weekDates[dayIndex])}</div>
            `;
            dayCard.appendChild(dayHeader);

            const dayCourses = coursesData
                .filter(course => course.day === dayIndex)
                .sort((a, b) => a.startHour - b.startHour);

            if (dayCourses.length === 0) {
                const noCourses = document.createElement('div');
                noCourses.className = 'mobile-no-courses';
                noCourses.innerHTML = '<i class="fas fa-calendar-times"></i><br>Aucun cours prévu ce jour';
                dayCard.appendChild(noCourses);
            } else {
                dayCourses.forEach(course => {
                    const courseItem = document.createElement('div');
                    courseItem.className = 'mobile-course-item';
                    courseItem.style.borderLeft = `4px solid ${course.color}`;
                    courseItem.style.backgroundColor = `${course.color}15`;

                    const endHour = course.startHour + course.duration;
                    const startMinutes = Math.round((course.startHour % 1) * 60);
                    const endMinutes = Math.round((endHour % 1) * 60);

                    courseItem.innerHTML = `
                        <div class="mobile-course-header">
                            <div class="mobile-course-time">
                                <div class="mobile-time-range">${Math.floor(course.startHour)}h${startMinutes.toString().padStart(2, '0')} - ${Math.floor(endHour)}h${endMinutes.toString().padStart(2, '0')}</div>
                            </div>
                            <div class="mobile-course-subject">
                                <div class="mobile-subject-name">${course.name}</div>
                            </div>
                        </div>
                        <div class="mobile-course-details">
                            <div class="mobile-detail-item">
                                <i class="fas fa-user"></i>
                                <span>${course.teacher}</span>
                            </div>
                            <div class="mobile-detail-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>Salle ${course.room}</span>
                            </div>
                        </div>
                    `;

                    courseItem.addEventListener('click', () => {
                        showCourseDetails(course);
                    });

                    dayCard.appendChild(courseItem);
                });
            }

            mobileSchedule.appendChild(dayCard);
        });
    }

    function updateWeekTitle(weekDates) {
        const weekTitle = document.getElementById('weekTitle');
        const firstDay = weekDates[0];
        const lastDay = weekDates[4];
        weekTitle.textContent = `Semaine du ${formatDate(firstDay)} - ${formatDate(lastDay)} ${lastDay.getFullYear()}`;
    }

    function generateCalendar() {
        const calendarGrid = document.getElementById('calendarGrid');
        const weekDates = getWeekDates(currentWeekOffset);

        updateWeekTitle(weekDates);
        calendarGrid.innerHTML = '';
        generateCalendarHeader(calendarGrid, weekDates);
        generateCalendarRows(calendarGrid);
        generateMobileSchedule(weekDates);
    }

    function initializeNavigation() {
        document.getElementById('prevWeek').addEventListener('click', () => {
            currentWeekOffset--;
            generateCalendar();
        });
        document.getElementById('nextWeek').addEventListener('click', () => {
            currentWeekOffset++;
            generateCalendar();
        });
        document.getElementById('currentWeek').addEventListener('click', () => {
            currentWeekOffset = 0;
            generateCalendar();
        });
    }

    function initializeSidebar() {
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        if (hamburger) {
            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.getElementById('coursePopup').classList.remove('active');
            });
        }
    }

    function initializePopup() {
        const popupClose = document.getElementById('popupClose');

        popupClose.addEventListener('click', () => {
            document.getElementById('coursePopup').classList.remove('active');
            document.getElementById('overlay').classList.remove('active');
        });
    }

    function initializeApp() {
        console.log('Initialisation de l\'emploi du temps pour:', userType);
        initializeSidebar();
        initializeNavigation();
        initializePopup();
        
        // Charger l'emploi du temps depuis la base de données
        loadEmploiDuTemps();
    }

    document.addEventListener('DOMContentLoaded', initializeApp);
</script>
   <script src="assets/javascript/logout.js"></script>
</body>
</html>