
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
        const sidebar = document.getElementById('sidebar');
        const header = document.getElementById('header');
        const mainContent = document.getElementById('mainContent');
        const footer = document.getElementById('footer');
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
        });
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
        const lineCanvas = document.getElementById('lineChart');
        const lineCtx = lineCanvas.getContext('2d');
        lineCanvas.width = lineCanvas.parentElement.offsetWidth;
        lineCanvas.height = 240;
        const months = ['Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct'];
        const enrollments = [850, 920, 1050, 1100, 1180, 1247];
        function drawLineChart() {
            const width = lineCanvas.width;
            const height = lineCanvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            lineCtx.clearRect(0, 0, width, height);
            lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            lineCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                lineCtx.beginPath();
                lineCtx.moveTo(padding, y);
                lineCtx.lineTo(width - padding, y);
                lineCtx.stroke();
            }
            lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            lineCtx.font = '12px sans-serif';
            lineCtx.textAlign = 'right';
            const maxValue = Math.max(...enrollments);
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxValue - (i * maxValue / 5));
                const y = padding + (chartHeight / 5) * i;
                lineCtx.fillText(value, padding - 10, y + 4);
            }
            lineCtx.textAlign = 'center';
            lineCtx.font = '13px sans-serif';
            months.forEach((month, i) => {
                const x = padding + (chartWidth / (months.length - 1)) * i;
                lineCtx.fillText(month, x, height - 12);
            });
            const gradient = lineCtx.createLinearGradient(0, padding, 0, height - padding);
            gradient.addColorStop(0, 'rgba(79, 124, 255, 0.3)');
            gradient.addColorStop(1, 'rgba(79, 124, 255, 0)'); <script>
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
            lineCtx.beginPath();
            enrollments.forEach((value, i) => {
                const x = padding + (chartWidth / (enrollments.length - 1)) * i;
                const y = height - padding - ((value / maxValue) * chartHeight);
                if (i === 0) {
                    lineCtx.moveTo(x, y);
                } else {
                    lineCtx.lineTo(x, y);
                }
            });
            lineCtx.lineTo(width - padding, height - padding);
            lineCtx.lineTo(padding, height - padding);
            lineCtx.closePath();
            lineCtx.fillStyle = gradient;
            lineCtx.fill();
            lineCtx.strokeStyle = '#4F7CFF';
            lineCtx.lineWidth = 3;
            lineCtx.beginPath();
            enrollments.forEach((value, i) => {
                const x = padding + (chartWidth / (enrollments.length - 1)) * i;
                const y = height - padding - ((value / maxValue) * chartHeight);
                if (i === 0) {
                    lineCtx.moveTo(x, y);
                } else {
                    lineCtx.lineTo(x, y);
                }
            });
            lineCtx.stroke();
            enrollments.forEach((value, i) => {
                const x = padding + (chartWidth / (enrollments.length - 1)) * i;
                const y = height - padding - ((value / maxValue) * chartHeight);
                lineCtx.fillStyle = '#ffffff';
                lineCtx.beginPath();
                lineCtx.arc(x, y, 5, 0, Math.PI * 2);
                lineCtx.fill();
                lineCtx.strokeStyle = '#4F7CFF';
                lineCtx.lineWidth = 2;
                lineCtx.beginPath();
                lineCtx.arc(x, y, 5, 0, Math.PI * 2);
                lineCtx.stroke();
            });
        }
        drawLineChart();
        const barCanvas = document.getElementById('barChart');
        const barCtx = barCanvas.getContext('2d');
        barCanvas.width = barCanvas.parentElement.offsetWidth;
        barCanvas.height = 240;
        const subjects = [
            { name: 'Maths', students: 450 },
            { name: 'Physique', students: 380 },
            { name: 'Français', students: 340 },
            { name: 'SVT', students: 290 },
            { name: 'Anglais', students: 320 }
        ];
        function drawBarChart() {
            const width = barCanvas.width;
            const height = barCanvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            const barWidth = chartWidth / (subjects.length * 2);
            barCtx.clearRect(0, 0, width, height);
            barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            barCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                barCtx.beginPath();
                barCtx.moveTo(padding, y);
                barCtx.lineTo(width - padding, y);
                barCtx.stroke();
            }
            barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            barCtx.font = '12px sans-serif';
            barCtx.textAlign = 'right';
            const maxStudents = Math.max(...subjects.map(s => s.students));
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxStudents - (i * maxStudents / 5));
                const y = padding + (chartHeight / 5) * i;
                barCtx.fillText(value, padding - 10, y + 4);
            }
            const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4'];
            subjects.forEach((subject, i) => {
                const x = padding + (chartWidth / subjects.length) * i + barWidth / 2;
                const barHeight = (subject.students / maxStudents) * chartHeight;
                const y = height - padding - barHeight;
                barCtx.fillStyle = colors[i];
                barCtx.fillRect(x, y, barWidth, barHeight);
                barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                barCtx.font = '13px sans-serif';
                barCtx.textAlign = 'center';
                barCtx.fillText(subject.name, x + barWidth / 2, height - 12);
                barCtx.font = 'bold 12px sans-serif';
                barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
            });
        }
        drawBarChart();
        const pieCanvas = document.getElementById('pieChart');
        const pieCtx = pieCanvas.getContext('2d');
        pieCanvas.width = pieCanvas.parentElement.offsetWidth;
        pieCanvas.height = 240;
        const streams = [
            { name: 'Terminale S', value: 420, color: '#4F7CFF' },
            { name: 'Terminale L', value: 280, color: '#8b5cf6' },
            { name: 'Terminale ES', value: 310, color: '#10b981' },
            { name: 'Première', value: 237, color: '#f59e0b' }
        ];
        function drawPieChart() {
            const width = pieCanvas.width;
            const height = pieCanvas.height;
            const centerX = width / 2;
            const centerY = height / 2 - 10;
            const radius = Math.min(width, height) / 2 - 50;
            pieCtx.clearRect(0, 0, width, height);
            const total = streams.reduce((sum, s) => sum + s.value, 0);
            let currentAngle = -Math.PI / 2;
            streams.forEach((stream, i) => {
                const sliceAngle = (stream.value / total) * Math.PI * 2;
                pieCtx.beginPath();
                pieCtx.moveTo(centerX, centerY);
                pieCtx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
                pieCtx.closePath();
                pieCtx.fillStyle = stream.color;
                pieCtx.fill();
                const midAngle = currentAngle + sliceAngle / 2;
                const textX = centerX + Math.cos(midAngle) * (radius * 0.7);
                const textY = centerY + Math.sin(midAngle) * (radius * 0.7);
                const percentage = Math.round((stream.value / total) * 100);
                pieCtx.fillStyle = '#ffffff';
                pieCtx.font = 'bold 14px sans-serif';
                pieCtx.textAlign = 'center';
                pieCtx.fillText(`${percentage}%`, textX, textY);
                currentAngle += sliceAngle;
            });
            const legendX = 20;
            let legendY = height - (streams.length * 22) - 10;
            streams.forEach((stream, i) => {
                pieCtx.fillStyle = stream.color;
                pieCtx.fillRect(legendX, legendY + (i * 22), 14, 14);
                pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                pieCtx.font = '13px sans-serif';
                pieCtx.textAlign = 'left';
                pieCtx.fillText(`${stream.name} (${stream.value})`, legendX + 20, legendY + (i * 22) + 12);
            });
        }
        drawPieChart();
        const attendanceCanvas = document.getElementById('attendanceChart');
        const attendanceCtx = attendanceCanvas.getContext('2d');
        attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
        attendanceCanvas.height = 240;
        const weeks = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6'];
        const attendance = [92, 88, 95, 90, 93, 96];
        function drawAttendanceChart() {
            const width = attendanceCanvas.width;
            const height = attendanceCanvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            attendanceCtx.clearRect(0, 0, width, height);
            attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            attendanceCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.beginPath();
                attendanceCtx.moveTo(padding, y);
                attendanceCtx.lineTo(width - padding, y);
                attendanceCtx.stroke();
            }
            attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            attendanceCtx.font = '12px sans-serif';
            attendanceCtx.textAlign = 'right';
            for (let i = 0; i <= 5; i++) {
                const value = 100 - (i * 20);
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.fillText(value + '%', padding - 10, y + 4);
            }
            attendanceCtx.textAlign = 'center';
            attendanceCtx.font = '13px sans-serif';
            weeks.forEach((week, i) => {
                const x = padding + (chartWidth / (weeks.length - 1)) * i;
                attendanceCtx.fillText(week, x, height - 12);
            });
            const gradient = attendanceCtx.createLinearGradient(0, padding, 0, height - padding);
            gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
            gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');
            attendanceCtx.beginPath();
            attendance.forEach((value, i) => {
                const x = padding + (chartWidth / (attendance.length - 1)) * i;
                const y = height - padding - ((value / 100) * chartHeight);
                if (i === 0) {
                    attendanceCtx.moveTo(x, y);
                } else {
                    attendanceCtx.lineTo(x, y);
                }
            });
            attendanceCtx.lineTo(width - padding, height - padding);
            attendanceCtx.lineTo(padding, height - padding);
            attendanceCtx.closePath();
            attendanceCtx.fillStyle = gradient;
            attendanceCtx.fill();
            attendanceCtx.strokeStyle = '#10b981';
            attendanceCtx.lineWidth = 3;
            attendanceCtx.beginPath();
            attendance.forEach((value, i) => {
                const x = padding + (chartWidth / (attendance.length - 1)) * i;
                const y = height - padding - ((value / 100) * chartHeight);
                if (i === 0) {
                    attendanceCtx.moveTo(x, y);
                } else {
                    attendanceCtx.lineTo(x, y);
                }
            });
            attendanceCtx.stroke();
            attendance.forEach((value, i) => {
                const x = padding + (chartWidth / (attendance.length - 1)) * i;
                const y = height - padding - ((value / 100) * chartHeight);
                attendanceCtx.fillStyle = '#ffffff';
                attendanceCtx.beginPath();
                attendanceCtx.arc(x, y, 5, 0, Math.PI * 2);
                attendanceCtx.fill();
                attendanceCtx.strokeStyle = '#10b981';
                attendanceCtx.lineWidth = 2;
                attendanceCtx.beginPath();
                attendanceCtx.arc(x, y, 5, 0, Math.PI * 2);
                attendanceCtx.stroke();
            });
        }
        drawAttendanceChart();
        window.addEventListener('resize', () => {
            lineCanvas.width = lineCanvas.parentElement.offsetWidth;
            barCanvas.width = barCanvas.parentElement.offsetWidth;
            pieCanvas.width = pieCanvas.parentElement.offsetWidth;
            attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
            drawLineChart();
            drawBarChart();
            drawPieChart();
            drawAttendanceChart();
        });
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
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });
   