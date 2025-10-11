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
 <script>
    
        const coursesData = [
            {id: 1, name: 'Mathématiques', teacher: 'M. Dubois', room: 'B204', day: 0, startHour: 8, duration: 2, color: 'math'},
            {id: 2, name: 'Physique', teacher: 'M. Bernard', room: 'D201', day: 0, startHour: 10, duration: 2, color: 'physique'},
            {id: 3, name: 'Anglais', teacher: 'Mme Johnson', room: 'B105', day: 0, startHour: 14, duration: 1.5, color: 'anglais'},
            {id: 4, name: 'Informatique', teacher: 'M. Leroux', room: 'Labo Info', day: 0, startHour: 16, duration: 1.5, color: 'informatique'},
            {id: 5, name: 'Français', teacher: 'Mme Martin', room: 'A101', day: 1, startHour: 8, duration: 2, color: 'francais'},
            {id: 6, name: 'Chimie', teacher: 'M. Lefebvre', room: 'C301', day: 1, startHour: 10, duration: 2, color: 'chimie'},
            {id: 7, name: 'Histoire', teacher: 'M. Moreau', room: 'A203', day: 1, startHour: 14, duration: 2, color: 'histoire'},
            {id: 8, name: 'SVT', teacher: 'Mme Lambert', room: 'Labo SVT', day: 2, startHour: 8, duration: 1.5, color: 'svt'},
            {id: 9, name: 'Philosophie', teacher: 'Mme Petit', room: 'A105', day: 2, startHour: 10, duration: 1.5, color: 'philo'},
            {id: 10, name: 'Espagnol', teacher: 'Mme Rodriguez', room: 'B107', day: 2, startHour: 14, duration: 2, color: 'espagnol'},
            {id: 11, name: 'Mathématiques', teacher: 'M. Dubois', room: 'B204', day: 3, startHour: 8, duration: 2, color: 'math'},
            {id: 12, name: 'Physique', teacher: 'M. Bernard', room: 'D201', day: 3, startHour: 10, duration: 2, color: 'physique'},
            {id: 13, name: 'Anglais', teacher: 'Mme Johnson', room: 'B105', day: 3, startHour: 14, duration: 1.5, color: 'anglais'},
            {id: 14, name: 'Français', teacher: 'Mme Martin', room: 'A101', day: 4, startHour: 8, duration: 2, color: 'francais'},
            {id: 15, name: 'Histoire', teacher: 'M. Moreau', room: 'A203', day: 4, startHour: 10, duration: 2, color: 'histoire'},
            {id: 16, name: 'SVT', teacher: 'Mme Lambert', room: 'Labo SVT', day: 4, startHour: 14, duration: 1.5, color: 'svt'}
        ];

        const CALENDAR_CONFIG = {
            days: ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'],
            daysFull: ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'],
            hours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18],
            months: ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
            monthsShort: ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
            cellHeight: 80
        };

        const colorMap = {
            'math': { bg: '#4F7CFF', icon: '#4F7CFF' },
            'physique': { bg: '#ef4444', icon: '#ef4444' },
            'francais': { bg: '#8b5cf6', icon: '#8b5cf6' },
            'chimie': { bg: '#06b6d4', icon: '#06b6d4' },
            'philo': { bg: '#ec4899', icon: '#ec4899' },
            'histoire': { bg: '#f59e0b', icon: '#f59e0b' },
            'anglais': { bg: '#10b981', icon: '#10b981' },
            'svt': { bg: '#7c3aed', icon: '#7c3aed' },
            'informatique': { bg: '#f97316', icon: '#f97316' },
            'espagnol': { bg: '#ea580c', icon: '#ea580c' }
        };

        let currentWeekOffset = 0;

        function updateDateTime() {
            const now = new Date();
            const dayName = CALENDAR_CONFIG.daysFull[now.getDay()];
            const day = now.getDate();
            const month = CALENDAR_CONFIG.months[now.getMonth()];
            const year = now.getFullYear();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            const dateTimeElement = document.getElementById('currentDateTime');
            dateTimeElement.textContent = `${dayName} ${day} ${month} ${year} / ${hours}:${minutes}`;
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
            courseBlock.className = `course-block course-${course.color}`;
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
            const popupCourseTeacher = document.getElementById('popupCourseTeacher');
            const popupCourseRoom = document.getElementById('popupCourseRoom');
            const popupCourseDuration = document.getElementById('popupCourseDuration');
            const popupCourseTime = document.getElementById('popupCourseTime');
            const popupCourseTitle = document.getElementById('popupCourseTitle');

            const colorInfo = colorMap[course.color];

            popupCourseIcon.style.background = colorInfo.bg;
            popupCourseTitle.textContent = course.name;
            popupCourseName.textContent = course.name;
            popupCourseTeacher.textContent = course.teacher;
            popupCourseRoom.textContent = course.room;
            popupCourseDuration.textContent = `${course.duration} heure${course.duration > 1 ? 's' : ''}`;
            
            const startMinutes = (course.startHour % 1) * 60;
            const endMinutes = (endHour % 1) * 60;
            const startTime = `${Math.floor(course.startHour)}h${startMinutes === 0 ? '00' : startMinutes}`;
            const endTime = `${Math.floor(endHour)}h${endMinutes === 0 ? '00' : endMinutes}`;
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
                        return course.startHour === hour;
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
                        courseItem.className = `mobile-course-item course-${course.color}`;

                        const endHour = course.startHour + course.duration;
                        const startMinutes = (course.startHour % 1) * 60;
                        const endMinutes = (endHour % 1) * 60;

                        courseItem.innerHTML = `
                            <div class="mobile-course-header">
                                <div class="mobile-course-time">
                                    <div class="mobile-time-range">${Math.floor(course.startHour)}h${startMinutes === 0 ? '00' : startMinutes} - ${Math.floor(endHour)}h${endMinutes === 0 ? '00' : endMinutes}</div>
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

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });

            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.getElementById('coursePopup').classList.remove('active');
            });
        }

        function initializeTheme() {
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const body = document.body;

            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') {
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

        function initializePopup() {
            const popupClose = document.getElementById('popupClose');

            popupClose.addEventListener('click', () => {
                document.getElementById('coursePopup').classList.remove('active');
                document.getElementById('overlay').classList.remove('active');
            });
        }

        function initializeApp() {
            initializeSidebar();
            initializeTheme();
            initializeNavigation();
            initializePopup();
            generateCalendar();
            updateDateTime();
            setInterval(updateDateTime, 1000);
        }

        document.addEventListener('DOMContentLoaded', initializeApp);
   
 </script>
   <script src="assets/javascript/logout.js"></script>
</body>
</html>