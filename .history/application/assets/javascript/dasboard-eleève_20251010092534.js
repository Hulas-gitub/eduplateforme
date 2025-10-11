// ========================================
// GESTION DU THÈME (DARK/LIGHT MODE)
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

// ========================================
// MENU HAMBURGER (MOBILE)
// ========================================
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

// ========================================
// NOTIFICATIONS
// ========================================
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

// ========================================
// MARQUER TOUTES LES NOTIFICATIONS COMME LUES
// ========================================
document.querySelector('.mark-read-btn').addEventListener('click', () => {
    document.querySelectorAll('.notification-item.unread').forEach(item => {
        item.classList.remove('unread');
    });
    document.querySelector('.notification-badge').textContent = '0';
});

// ========================================
// FONCTION POUR CRÉER UN TOOLTIP
// ========================================
function createTooltip() {
    let tooltip = document.getElementById('chartTooltip');
    if (!tooltip) {
        tooltip = document.createElement('div');
        tooltip.id = 'chartTooltip';
        tooltip.style.cssText = `
            position: fixed;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            pointer-events: none;
            z-index: 10000;
            display: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            max-width: 250px;
            line-height: 1.5;
        `;
        document.body.appendChild(tooltip);
    }
    return tooltip;
}

function showTooltip(x, y, content) {
    const tooltip = createTooltip();
    tooltip.innerHTML = content;
    tooltip.style.display = 'block';
    tooltip.style.left = (x + 15) + 'px';
    tooltip.style.top = (y - 10) + 'px';
}

function hideTooltip() {
    const tooltip = document.getElementById('chartTooltip');
    if (tooltip) {
        tooltip.style.display = 'none';
    }
}

// ========================================
// GRAPHIQUE 1 : INSCRIPTIONS PAR MOIS (AVEC TOOLTIP)
// ========================================
const lineCanvas = document.getElementById('lineChart');
const lineCtx = lineCanvas.getContext('2d');
lineCanvas.width = lineCanvas.parentElement.offsetWidth;
lineCanvas.height = 240;

const months = typeof inscriptionsData !== 'undefined' && inscriptionsData.length > 0 
    ? inscriptionsData.map(item => item.mois_nom) 
    : ['Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct'];

const enrollments = typeof inscriptionsData !== 'undefined' && inscriptionsData.length > 0 
    ? inscriptionsData.map(item => parseInt(item.total)) 
    : [850, 920, 1050, 1100, 1180, 1247];

// Stocker les positions des points pour la détection du clic
let lineChartPoints = [];

function drawLineChart() {
    const width = lineCanvas.width;
    const height = lineCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    lineCtx.clearRect(0, 0, width, height);
    lineChartPoints = []; // Réinitialiser les points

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
    gradient.addColorStop(1, 'rgba(79, 124, 255, 0)');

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
        
        // Stocker la position du point
        lineChartPoints.push({ x, y, value, month: months[i], index: i });
        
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

// INTERACTION : Clic sur les points du graphique des inscriptions
lineCanvas.addEventListener('click', (e) => {
    const rect = lineCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    lineChartPoints.forEach(point => {
        const distance = Math.sqrt(Math.pow(mouseX - point.x, 2) + Math.pow(mouseY - point.y, 2));
        if (distance < 10) {
            const previousValue = point.index > 0 ? enrollments[point.index - 1] : 0;
            const difference = point.value - previousValue;
            const percentChange = previousValue > 0 ? ((difference / previousValue) * 100).toFixed(1) : 0;
            const trend = difference > 0 ? '📈 Hausse' : difference < 0 ? '📉 Baisse' : '➡️ Stable';
            
            showTooltip(
                e.clientX, 
                e.clientY, 
                `<strong>📅 ${point.month}</strong><br>
                 <strong>${point.value}</strong> inscriptions<br>
                 ${trend}: ${Math.abs(difference)} élèves<br>
                 ${previousValue > 0 ? `(${percentChange > 0 ? '+' : ''}${percentChange}%)` : ''}`
            );
        }
    });
});

// Masquer le tooltip quand on clique ailleurs
lineCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// GRAPHIQUE 2 : MATIÈRES POPULAIRES (AVEC TOOLTIP)
// ========================================
const barCanvas = document.getElementById('barChart');
const barCtx = barCanvas.getContext('2d');
barCanvas.width = barCanvas.parentElement.offsetWidth;
barCanvas.height = 240;

const subjects = typeof matieresData !== 'undefined' && matieresData.length > 0 
    ? matieresData.map(item => ({
        name: item.nom_matiere,
        students: parseInt(item.nombre_eleves)
      }))
    : [
        { name: 'Maths', students: 450 },
        { name: 'Physique', students: 380 },
        { name: 'Français', students: 340 },
        { name: 'SVT', students: 290 },
        { name: 'Anglais', students: 320 }
    ];

let barChartBars = [];

function drawBarChart() {
    const width = barCanvas.width;
    const height = barCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const barWidth = chartWidth / (subjects.length * 2);

    barCtx.clearRect(0, 0, width, height);
    barChartBars = [];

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

        // Stocker les coordonnées des barres
        barChartBars.push({
            x: x,
            y: y,
            width: barWidth,
            height: barHeight,
            subject: subject.name,
            students: subject.students,
            color: colors[i]
        });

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

// INTERACTION : Clic sur les barres
barCanvas.addEventListener('click', (e) => {
    const rect = barCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    barChartBars.forEach(bar => {
        if (mouseX >= bar.x && mouseX <= bar.x + bar.width && 
            mouseY >= bar.y && mouseY <= bar.y + bar.height) {
            
            const totalStudents = subjects.reduce((sum, s) => sum + s.students, 0);
            const percentage = ((bar.students / totalStudents) * 100).toFixed(1);
            const rank = subjects.findIndex(s => s.students === bar.students) + 1;
            
            showTooltip(
                e.clientX, 
                e.clientY, 
                `<strong>📚 ${bar.subject}</strong><br>
                 <strong>${bar.students}</strong> élèves inscrits<br>
                 ${percentage}% du total<br>
                 Rang: ${rank}/${subjects.length}`
            );
        }
    });
});

barCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// GRAPHIQUE 3 : RÉPARTITION PAR FILIÈRE (AVEC TOOLTIP)
// ========================================
const pieCanvas = document.getElementById('pieChart');
const pieCtx = pieCanvas.getContext('2d');
pieCanvas.width = pieCanvas.parentElement.offsetWidth;
pieCanvas.height = 240;

const streams = typeof filieresData !== 'undefined' && filieresData.length > 0 
    ? filieresData.map((item, index) => {
        const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ec4899'];
        return {
            name: item.niveau_etude,
            value: parseInt(item.nombre_eleves),
            color: colors[index % colors.length]
        };
      })
    : [
        { name: 'Terminale S', value: 420, color: '#4F7CFF' },
        { name: 'Terminale L', value: 280, color: '#8b5cf6' },
        { name: 'Terminale ES', value: 310, color: '#10b981' },
        { name: 'Première', value: 237, color: '#f59e0b' }
    ];

let pieChartSlices = [];

function drawPieChart() {
    const width = pieCanvas.width;
    const height = pieCanvas.height;
    const centerX = width / 2;
    const centerY = height / 2 - 10;
    const radius = Math.min(width, height) / 2 - 50;

    pieCtx.clearRect(0, 0, width, height);
    pieChartSlices = [];

    const total = streams.reduce((sum, s) => sum + s.value, 0);
    let currentAngle = -Math.PI / 2;

    streams.forEach((stream, i) => {
        const sliceAngle = (stream.value / total) * Math.PI * 2;

        // Stocker les informations de la tranche
        pieChartSlices.push({
            startAngle: currentAngle,
            endAngle: currentAngle + sliceAngle,
            centerX: centerX,
            centerY: centerY,
            radius: radius,
            name: stream.name,
            value: stream.value,
            color: stream.color
        });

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

// INTERACTION : Clic sur les tranches du graphique circulaire
pieCanvas.addEventListener('click', (e) => {
    const rect = pieCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    pieChartSlices.forEach(slice => {
        const dx = mouseX - slice.centerX;
        const dy = mouseY - slice.centerY;
        const distance = Math.sqrt(dx * dx + dy * dy);
        
        if (distance <= slice.radius) {
            let angle = Math.atan2(dy, dx);
            if (angle < -Math.PI / 2) angle += 2 * Math.PI;
            
            if (angle >= slice.startAngle && angle <= slice.endAngle) {
                const total = streams.reduce((sum, s) => sum + s.value, 0);
                const percentage = ((slice.value / total) * 100).toFixed(1);
                const rank = streams.findIndex(s => s.value === slice.value) + 1;
                
                showTooltip(
                    e.clientX, 
                    e.clientY, 
                    `<strong>🎓 ${slice.name}</strong><br>
                     <strong>${slice.value}</strong> élèves<br>
                     ${percentage}% de l'effectif total<br>
                     ${rank === 1 ? '👑 Filière la plus choisie' : `Rang ${rank}/${streams.length}`}`
                );
            }
        }
    });
});

pieCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// GRAPHIQUE 4 : TAUX DE PRÉSENCE (AVEC TOOLTIP)
// ========================================
const attendanceCanvas = document.getElementById('attendanceChart');
const attendanceCtx = attendanceCanvas.getContext('2d');
attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
attendanceCanvas.height = 240;

const weeks = typeof presenceData !== 'undefined' && presenceData.length > 0 
    ? presenceData.map(item => item.semaine) 
    : ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6'];

const attendance = typeof presenceData !== 'undefined' && presenceData.length > 0 
    ? presenceData.map(item => parseInt(item.taux)) 
    : [92, 88, 95, 90, 93, 96];

let attendanceChartPoints = [];

function drawAttendanceChart() {
    const width = attendanceCanvas.width;
    const height = attendanceCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    attendanceCtx.clearRect(0, 0, width, height);
    attendanceChartPoints = [];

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

        // Stocker les points
        attendanceChartPoints.push({ x, y, value, week: weeks[i], index: i });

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

// INTERACTION : Clic sur les points du graphique de présence
attendanceCanvas.addEventListener('click', (e) => {
    const rect = attendanceCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    attendanceChartPoints.forEach(point => {
        const distance = Math.sqrt(Math.pow(mouseX - point.x, 2) + Math.pow(mouseY - point.y, 2));
        if (distance < 10) {
            const previousValue = point.index > 0 ? attendance[point.index - 1] : 0;
            const difference = point.value - previousValue;
            const trend = difference > 0 ? '📈 Amélioration' : difference < 0 ? '📉 Baisse' : '➡️ Stable';
            const emoji = point.value >= 95 ? '🌟' : point.value >= 90 ? '✅' : point.value >= 85 ? '⚠️' : '❌';
            
            showTooltip(
                e.clientX, 
                e.clientY, 
                `<strong>📅 ${point.week}</strong><br>
                 ${emoji} <strong>${point.value}%</strong> de présence<br>
                 ${trend}: ${Math.abs(difference)}%<br>
                 ${point.value >= 90 ? 'Excellent taux d\'assiduité!' : 'À améliorer'}`
            );
        }
    });
});

attendanceCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// REDIMENSIONNEMENT DES GRAPHIQUES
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
// GESTION RESPONSIVE DU MENU
// ========================================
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