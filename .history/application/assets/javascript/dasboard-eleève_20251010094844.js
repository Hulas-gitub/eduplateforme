// DONNÉES DEPUIS PHP (déjà injectées via le script PHP ci-dessus)

// ========================================
// 1. GRAPHIQUE DES INSCRIPTIONS PAR MOIS
// ========================================
const lineCanvas = document.getElementById('lineChart');
const lineCtx = lineCanvas.getContext('2d');
lineCanvas.width = lineCanvas.parentElement.offsetWidth;
lineCanvas.height = 240;

// Préparer les données du graphique
const months = inscriptionsData.map(item => item.mois_nom || 'N/A');
const enrollments = inscriptionsData.map(item => parseInt(item.total) || 0);

function drawLineChart() {
    const width = lineCanvas.width;
    const height = lineCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    lineCtx.clearRect(0, 0, width, height);

    // Grille horizontale
    lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
    lineCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        lineCtx.beginPath();
        lineCtx.moveTo(padding, y);
        lineCtx.lineTo(width - padding, y);
        lineCtx.stroke();
    }

    // Valeurs Y
    lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
    lineCtx.font = '12px sans-serif';
    lineCtx.textAlign = 'right';
    const maxValue = Math.max(...enrollments, 10); // Minimum 10 pour éviter division par 0
    for (let i = 0; i <= 5; i++) {
        const value = Math.round(maxValue - (i * maxValue / 5));
        const y = padding + (chartHeight / 5) * i;
        lineCtx.fillText(value, padding - 10, y + 4);
    }

    // Étiquettes X
    lineCtx.textAlign = 'center';
    lineCtx.font = '13px sans-serif';
    months.forEach((month, i) => {
        const x = padding + (chartWidth / Math.max(months.length - 1, 1)) * i;
        lineCtx.fillText(month, x, height - 12);
    });

    // Aire sous la courbe
    const gradient = lineCtx.createLinearGradient(0, padding, 0, height - padding);
    gradient.addColorStop(0, 'rgba(79, 124, 255, 0.3)');
    gradient.addColorStop(1, 'rgba(79, 124, 255, 0)');
    
    if (enrollments.length > 0) {
        lineCtx.beginPath();
        enrollments.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(enrollments.length - 1, 1)) * i;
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

        // Ligne principale
        lineCtx.strokeStyle = '#4F7CFF';
        lineCtx.lineWidth = 3;
        lineCtx.beginPath();
        enrollments.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(enrollments.length - 1, 1)) * i;
            const y = height - padding - ((value / maxValue) * chartHeight);
            if (i === 0) {
                lineCtx.moveTo(x, y);
            } else {
                lineCtx.lineTo(x, y);
            }
        });
        lineCtx.stroke();

        // Points
        enrollments.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(enrollments.length - 1, 1)) * i;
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
}

drawLineChart();

// ========================================
// 2. GRAPHIQUE DES MATIÈRES POPULAIRES
// ========================================
const barCanvas = document.getElementById('barChart');
const barCtx = barCanvas.getContext('2d');
barCanvas.width = barCanvas.parentElement.offsetWidth;
barCanvas.height = 240;

// Préparer les données
const subjects = matieresData.map(item => ({
    name: item.nom_matiere || 'Inconnu',
    students: parseInt(item.nombre_eleves) || 0
}));

function drawBarChart() {
    const width = barCanvas.width;
    const height = barCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const barWidth = subjects.length > 0 ? chartWidth / (subjects.length * 2) : 50;

    barCtx.clearRect(0, 0, width, height);

    // Grille
    barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
    barCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        barCtx.beginPath();
        barCtx.moveTo(padding, y);
        barCtx.lineTo(width - padding, y);
        barCtx.stroke();
    }

    // Valeurs Y
    barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
    barCtx.font = '12px sans-serif';
    barCtx.textAlign = 'right';
    const maxStudents = Math.max(...subjects.map(s => s.students), 10);
    for (let i = 0; i <= 5; i++) {
        const value = Math.round(maxStudents - (i * maxStudents / 5));
        const y = padding + (chartHeight / 5) * i;
        barCtx.fillText(value, padding - 10, y + 4);
    }

    // Barres
    const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4'];
    subjects.forEach((subject, i) => {
        const x = padding + (chartWidth / subjects.length) * i + barWidth / 2;
        const barHeight = (subject.students / maxStudents) * chartHeight;
        const y = height - padding - barHeight;

        barCtx.fillStyle = colors[i % colors.length];
        barCtx.fillRect(x, y, barWidth, barHeight);

        // Nom de la matière
        barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
        barCtx.font = '13px sans-serif';
        barCtx.textAlign = 'center';
        barCtx.fillText(subject.name, x + barWidth / 2, height - 12);

        // Valeur
        barCtx.font = 'bold 12px sans-serif';
        barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
    });
}

drawBarChart();

// ========================================
// 3. GRAPHIQUE CIRCULAIRE DES FILIÈRES
// ========================================
const pieCanvas = document.getElementById('pieChart');
const pieCtx = pieCanvas.getContext('2d');
pieCanvas.width = pieCanvas.parentElement.offsetWidth;
pieCanvas.height = 240;

// Préparer les données
const streams = filieresData.map((item, index) => {
    const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ec4899'];
    return {
        name: item.niveau_etude || 'Inconnu',
        value: parseInt(item.nombre_eleves) || 0,
        color: colors[index % colors.length]
    };
});

function drawPieChart() {
    const width = pieCanvas.width;
    const height = pieCanvas.height;
    const centerX = width / 2;
    const centerY = height / 2 - 10;
    const radius = Math.min(width, height) / 2 - 50;

    pieCtx.clearRect(0, 0, width, height);

    const total = streams.reduce((sum, s) => sum + s.value, 0);
    
    if (total > 0) {
        let currentAngle = -Math.PI / 2;
        
        streams.forEach((stream, i) => {
            const sliceAngle = (stream.value / total) * Math.PI * 2;
            
            // Secteur
            pieCtx.beginPath();
            pieCtx.moveTo(centerX, centerY);
            pieCtx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
            pieCtx.closePath();
            pieCtx.fillStyle = stream.color;
            pieCtx.fill();

            // Pourcentage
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

        // Légende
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
}

drawPieChart();

// ========================================
// 4. GRAPHIQUE DU TAUX DE PRÉSENCE
// ========================================
const attendanceCanvas = document.getElementById('attendanceChart');
const attendanceCtx = attendanceCanvas.getContext('2d');
attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
attendanceCanvas.height = 240;

// Préparer les données
const weeks = presenceData.map(item => item.semaine || 'Sem');
const attendance = presenceData.map(item => parseInt(item.taux) || 0);

function drawAttendanceChart() {
    const width = attendanceCanvas.width;
    const height = attendanceCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    attendanceCtx.clearRect(0, 0, width, height);

    // Grille
    attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
    attendanceCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.beginPath();
        attendanceCtx.moveTo(padding, y);
        attendanceCtx.lineTo(width - padding, y);
        attendanceCtx.stroke();
    }

    // Valeurs Y
    attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
    attendanceCtx.font = '12px sans-serif';
    attendanceCtx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = 100 - (i * 20);
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.fillText(value + '%', padding - 10, y + 4);
    }

    // Étiquettes X
    attendanceCtx.textAlign = 'center';
    attendanceCtx.font = '13px sans-serif';
    weeks.forEach((week, i) => {
        const x = padding + (chartWidth / Math.max(weeks.length - 1, 1)) * i;
        attendanceCtx.fillText(week, x, height - 12);
    });

    // Aire sous la courbe
    const gradient = attendanceCtx.createLinearGradient(0, padding, 0, height - padding);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

    if (attendance.length > 0) {
        attendanceCtx.beginPath();
        attendance.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(attendance.length - 1, 1)) * i;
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

        // Ligne principale
        attendanceCtx.strokeStyle = '#10b981';
        attendanceCtx.lineWidth = 3;
        attendanceCtx.beginPath();
        attendance.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(attendance.length - 1, 1)) * i;
            const y = height - padding - ((value / 100) * chartHeight);
            if (i === 0) {
                attendanceCtx.moveTo(x, y);
            } else {
                attendanceCtx.lineTo(x, y);
            }
        });
        attendanceCtx.stroke();

        // Points
        attendance.forEach((value, i) => {
            const x = padding + (chartWidth / Math.max(attendance.length - 1, 1)) * i;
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
}

drawAttendanceChart();

// ========================================
// REDIMENSIONNEMENT
// ========================================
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

// ========================================
// RESTE DU CODE (sidebar, thème, etc.)
// ========================================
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