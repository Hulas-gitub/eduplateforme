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
const markReadBtn = document.querySelector('.mark-read-btn');
if (markReadBtn) {
    markReadBtn.addEventListener('click', () => {
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.classList.remove('unread');
        });
        const badge = document.querySelector('.notification-badge');
        if (badge) badge.textContent = '0';
    });
}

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

// Récupération des données depuis PHP
const months = typeof inscriptionsData !== 'undefined' && inscriptionsData.length > 0 
    ? inscriptionsData.map(item => item.mois_nom) 
    : ['Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct'];

const enrollments = typeof inscriptionsData !== 'undefined' && inscriptionsData.length > 0 
    ? inscriptionsData.map(item => parseInt(item.total)) 
    : [0, 0, 0, 0, 0, 0];

let lineChartPoints = [];

function drawLineChart() {
    const width = lineCanvas.width;
    const height = lineCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    lineCtx.clearRect(0, 0, width, height);
    lineChartPoints = [];

    // Grille
    lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    lineCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        lineCtx.beginPath();
        lineCtx.moveTo(padding, y);
        lineCtx.lineTo(width - padding, y);
        lineCtx.stroke();
    }

    // Axe Y
    lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    lineCtx.font = '12px sans-serif';
    lineCtx.textAlign = 'right';
    const maxValue = Math.max(...enrollments, 1);
    for (let i = 0; i <= 5; i++) {
        const value = Math.round(maxValue - (i * maxValue / 5));
        const y = padding + (chartHeight / 5) * i;
        lineCtx.fillText(value, padding - 10, y + 4);
    }

    // Axe X
    lineCtx.textAlign = 'center';
    lineCtx.font = '13px sans-serif';
    months.forEach((month, i) => {
        const x = padding + (chartWidth / (months.length - 1)) * i;
        lineCtx.fillText(month, x, height - 12);
    });

    // Gradient
    const gradient = lineCtx.createLinearGradient(0, padding, 0, height - padding);
    gradient.addColorStop(0, 'rgba(79, 124, 255, 0.3)');
    gradient.addColorStop(1, 'rgba(79, 124, 255, 0)');

    // Aire sous la courbe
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

    // Ligne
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

    // Points
    enrollments.forEach((value, i) => {
        const x = padding + (chartWidth / (enrollments.length - 1)) * i;
        const y = height - padding - ((value / maxValue) * chartHeight);
        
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

// Interaction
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
                 <strong>${point.value}</strong> élèves inscrits<br>
                 ${trend}: ${Math.abs(difference)} élèves<br>
                 ${previousValue > 0 ? `(${percentChange > 0 ? '+' : ''}${percentChange}%)` : ''}`
            );
        }
    });
});

lineCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// GRAPHIQUE 2 : MATIÈRES POPULAIRES (AVEC TOOLTIP) - AMÉLIORÉ
// ========================================
const barCanvas = document.getElementById('barChart');
const barCtx = barCanvas.getContext('2d');
barCanvas.width = barCanvas.parentElement.offsetWidth;
barCanvas.height = 240;

// Récupération et tri des matières par ordre décroissant
const subjects = typeof matieresData !== 'undefined' && matieresData.length > 0 
    ? matieresData.map(item => ({
        name: item.nom_matiere,
        students: parseInt(item.nombre_eleves)
      })).sort((a, b) => b.students - a.students)  // Tri décroissant
    : [{ name: 'Aucune donnée', students: 0 }];

let barChartBars = [];

function drawBarChart() {
    const width = barCanvas.width;
    const height = barCanvas.height;
    const padding = 50;
    const paddingBottom = 60;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding - paddingBottom;
    const barWidth = (chartWidth / subjects.length) * 0.7;
    const barSpacing = chartWidth / subjects.length;

    barCtx.clearRect(0, 0, width, height);
    barChartBars = [];

    // Grille horizontale
    barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    barCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        barCtx.beginPath();
        barCtx.moveTo(padding, y);
        barCtx.lineTo(width - padding, y);
        barCtx.stroke();
    }

    // Échelle Y (0 à 1000)
    barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    barCtx.font = 'bold 12px sans-serif';
    barCtx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = 1000 - (i * 200);
        const y = padding + (chartHeight / 5) * i;
        barCtx.fillText(value, padding - 10, y + 4);
    }

    // Label Axe Y
    barCtx.save();
    barCtx.translate(15, height / 2);
    barCtx.rotate(-Math.PI / 2);
    barCtx.textAlign = 'center';
    barCtx.font = 'bold 13px sans-serif';
    barCtx.fillText('Nombre d\'élèves', 0, 0);
    barCtx.restore();

    // Label Axe X
    barCtx.textAlign = 'center';
    barCtx.font = 'bold 13px sans-serif';
    barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    barCtx.fillText('Matières', width / 2, height - 10);

    // Couleurs pour les barres
    const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ec4899', '#14b8a6', '#f43f5e'];
    
    // Barres
    subjects.forEach((subject, i) => {
        const x = padding + (barSpacing * i) + (barSpacing - barWidth) / 2;
        const barHeight = Math.min((subject.students / 1000) * chartHeight, chartHeight);
        const y = padding + chartHeight - barHeight;

        barChartBars.push({
            x: x,
            y: y,
            width: barWidth,
            height: barHeight,
            subject: subject.name,
            students: subject.students,
            color: colors[i % colors.length],
            rank: i + 1
        });

        // Dessiner la barre
        barCtx.fillStyle = colors[i % colors.length];
        barCtx.fillRect(x, y, barWidth, barHeight);

        // Valeur au-dessus de la barre
        barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary') || '#1f2937';
        barCtx.font = 'bold 13px sans-serif';
        barCtx.textAlign = 'center';
        barCtx.fillText(subject.students, x + barWidth / 2, y - 8);

        // Nom de la matière en dessous (tronqué si nécessaire)
        barCtx.font = '11px sans-serif';
        barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
        const maxLabelWidth = barWidth + 10;
        let label = subject.name;
        
        // Tronquer le texte si trop long
        let labelWidth = barCtx.measureText(label).width;
        if (labelWidth > maxLabelWidth) {
            while (labelWidth > maxLabelWidth && label.length > 3) {
                label = label.substring(0, label.length - 1);
                labelWidth = barCtx.measureText(label + '...').width;
            }
            label = label + '...';
        }
        
        barCtx.save();
        barCtx.translate(x + barWidth / 2, height - paddingBottom + 20);
        barCtx.rotate(-Math.PI / 6);
        barCtx.textAlign = 'right';
        barCtx.fillText(label, 0, 0);
        barCtx.restore();
    });
}

drawBarChart();

// Interaction au clic
barCanvas.addEventListener('click', (e) => {
    const rect = barCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    barChartBars.forEach((bar) => {
        if (mouseX >= bar.x && mouseX <= bar.x + bar.width && 
            mouseY >= bar.y && mouseY <= bar.y + bar.height) {
            
            const totalStudents = subjects.reduce((sum, s) => sum + s.students, 0);
            const percentage = totalStudents > 0 ? ((bar.students / totalStudents) * 100).toFixed(1) : 0;
            
            showTooltip(
                e.clientX, 
                e.clientY, 
                `<strong>📚 ${bar.subject}</strong><br>
                 <strong>${bar.students}</strong> élèves inscrits<br>
                 ${percentage}% du total<br>
                 ${bar.rank === 1 ? '🏆 Matière la plus populaire' : `Rang #${bar.rank} sur ${subjects.length}`}`
            );
        }
    });
});

// Interaction au survol
barCanvas.addEventListener('mousemove', (e) => {
    const rect = barCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;
    
    let hovered = false;
    
    barChartBars.forEach((bar) => {
        if (mouseX >= bar.x && mouseX <= bar.x + bar.width && 
            mouseY >= bar.y && mouseY <= bar.y + bar.height) {
            
            hovered = true;
            const totalStudents = subjects.reduce((sum, s) => sum + s.students, 0);
            const percentage = totalStudents > 0 ? ((bar.students / totalStudents) * 100).toFixed(1) : 0;
            
            showTooltip(
                e.clientX, 
                e.clientY, 
                `<strong>📚 ${bar.subject}</strong><br>
                 <strong>${bar.students}</strong> élèves inscrits<br>
                 ${percentage}% du total<br>
                 ${bar.rank === 1 ? '🏆 Matière la plus populaire' : `Rang #${bar.rank} sur ${subjects.length}`}`
            );
            
            barCanvas.style.cursor = 'pointer';
        }
    });
    
    if (!hovered) {
        hideTooltip();
        barCanvas.style.cursor = 'default';
    }
});

barCanvas.addEventListener('mouseleave', () => {
    hideTooltip();
    barCanvas.style.cursor = 'default';
});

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
    : [{ name: 'Aucune donnée', value: 1, color: '#cccccc' }];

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

    // Légende
    const legendX = 20;
    let legendY = height - (streams.length * 22) - 10;

    streams.forEach((stream, i) => {
        pieCtx.fillStyle = stream.color;
        pieCtx.fillRect(legendX, legendY + (i * 22), 14, 14);

        pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary') || '#1f2937';
        pieCtx.font = '13px sans-serif';
        pieCtx.textAlign = 'left';
        pieCtx.fillText(`${stream.name} (${stream.value})`, legendX + 20, legendY + (i * 22) + 12);
    });
}

drawPieChart();

// Interaction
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
    : [0, 0, 0, 0, 0, 0];

let attendanceChartPoints = [];

function drawAttendanceChart() {
    const width = attendanceCanvas.width;
    const height = attendanceCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    attendanceCtx.clearRect(0, 0, width, height);
    attendanceChartPoints = [];

    // Grille
    attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    attendanceCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.beginPath();
        attendanceCtx.moveTo(padding, y);
        attendanceCtx.lineTo(width - padding, y);
        attendanceCtx.stroke();
    }

    // Axe Y
    attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    attendanceCtx.font = '12px sans-serif';
    attendanceCtx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = 100 - (i * 20);
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.fillText(value + '%', padding - 10, y + 4);
    }

    // Axe X
    attendanceCtx.textAlign = 'center';
    attendanceCtx.font = '13px sans-serif';
    weeks.forEach((week, i) => {
        const x = padding + (chartWidth / (weeks.length - 1)) * i;
        attendanceCtx.fillText(week, x, height - 12);
    });

    // Gradient
    const gradient = attendanceCtx.createLinearGradient(0, padding, 0, height - padding);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

    // Aire sous la courbe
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

    // Ligne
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

    // Points
    attendance.forEach((value, i) => {
        const x = padding + (chartWidth / (attendance.length - 1)) * i;
        const y = height - padding - ((value / 100) * chartHeight);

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

// Interaction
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
                 ${point.value >=90 ? 'Excellent taux d\'assiduité!' : 'À améliorer'}`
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