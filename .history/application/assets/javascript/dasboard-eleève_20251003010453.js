  
        // Theme Toggle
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

        // Hamburger Menu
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

        // Notification Popup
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

        // Line Chart - Inscriptions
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

            // Grid lines
            lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            lineCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                lineCtx.beginPath();
                lineCtx.moveTo(padding, y);
                lineCtx.lineTo(width - padding, y);
                lineCtx.stroke();
            }

            // Y-axis labels
            lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            lineCtx.font = '12px sans-serif';
            lineCtx.textAlign = 'right';
            const maxValue = Math.max(...enrollments);
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxValue - (i * maxValue / 5));
                const y = padding + (chartHeight / 5) * i;
                lineCtx.fillText(value, padding - 10, y + 4);
            }

            // X-axis labels
            lineCtx.textAlign = 'center';
            lineCtx.font = '13px sans-serif';
            months.forEach((month, i) => {
                const x = padding + (chartWidth / (months.length - 1)) * i;
                lineCtx.fillText(month, x, height - 12);
            });

            // Draw gradient area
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

            // Draw line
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

            // Draw points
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

        // Bar Chart - Matières Populaires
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

            // Grid lines
            barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            barCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                barCtx.beginPath();
                barCtx.moveTo(padding, y);
                barCtx.lineTo(width - padding, y);
                barCtx.stroke();
            }

            // Y-axis labels
            barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            barCtx.font = '12px sans-serif';
            barCtx.textAlign = 'right';
            const maxStudents = Math.max(...subjects.map(s => s.students));
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxStudents - (i * maxStudents / 5));
                const y = padding + (chartHeight / 5) * i;
                barCtx.fillText(value, padding - 10, y + 4);
            }

            // Draw bars
            const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4'];
            subjects.forEach((subject, i) => {
                const x = padding + (chartWidth / subjects.length) * i + barWidth / 2;
                const barHeight = (subject.students / maxStudents) * chartHeight;
                const y = height - padding - barHeight;

                // Bar
                barCtx.fillStyle = colors[i];
                barCtx.fillRect(x, y, barWidth, barHeight);

                // Label
                barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                barCtx.font = '13px sans-serif';
                barCtx.textAlign = 'center';
                barCtx.fillText(subject.name, x + barWidth / 2, height - 12);

                // Value
                barCtx.font = 'bold 12px sans-serif';
                barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
            });
        }

        drawBarChart();

        // Pie Chart - Répartition par Filière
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

                // Draw slice
                pieCtx.beginPath();
                pieCtx.moveTo(centerX, centerY);
                pieCtx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
                pieCtx.closePath();
                pieCtx.fillStyle = stream.color;
                pieCtx.fill();

                // Draw percentage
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

            // Draw legend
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

        // Attendance Chart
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

            // Grid lines
            attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            attendanceCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.beginPath();
                attendanceCtx.moveTo(padding, y);
                attendanceCtx.lineTo(width - padding, y);
                attendanceCtx.stroke();
            }

            // Y-axis labels
            attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            attendanceCtx.font = '12px sans-serif';
            attendanceCtx.textAlign = 'right';
            for (let i = 0; i <= 5; i++) {
                const value = 100 - (i * 20);
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.fillText(value + '%', padding - 10, y + 4);
            }

            // X-axis labels
            attendanceCtx.textAlign = 'center';
            attendanceCtx.font = '13px sans-serif';
            weeks.forEach((week, i) => {
                const x = padding + (chartWidth / (weeks.length - 1)) * i;
                attendanceCtx.fillText(week, x, height - 12);
            });

            // Draw gradient area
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

            // Draw line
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

            // Draw points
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

        // Redraw charts on resize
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

        // Check screen size and adjust sidebar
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

        // Mark notifications as read
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });

        // Add hover effects to table rows
        document.querySelectorAll('tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = getComputedStyle(document.documentElement).getPropertyValue('--bg-primary');
            });
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    </s>  <>
        // Theme Toggle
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

        // Hamburger Menu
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

        // Notification Popup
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

        // Line Chart - Inscriptions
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

            // Grid lines
            lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            lineCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                lineCtx.beginPath();
                lineCtx.moveTo(padding, y);
                lineCtx.lineTo(width - padding, y);
                lineCtx.stroke();
            }

            // Y-axis labels
            lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            lineCtx.font = '12px sans-serif';
            lineCtx.textAlign = 'right';
            const maxValue = Math.max(...enrollments);
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxValue - (i * maxValue / 5));
                const y = padding + (chartHeight / 5) * i;
                lineCtx.fillText(value, padding - 10, y + 4);
            }

            // X-axis labels
            lineCtx.textAlign = 'center';
            lineCtx.font = '13px sans-serif';
            months.forEach((month, i) => {
                const x = padding + (chartWidth / (months.length - 1)) * i;
                lineCtx.fillText(month, x, height - 12);
            });

            // Draw gradient area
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

            // Draw line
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

            // Draw points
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

        // Bar Chart - Matières Populaires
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

            // Grid lines
            barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            barCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                barCtx.beginPath();
                barCtx.moveTo(padding, y);
                barCtx.lineTo(width - padding, y);
                barCtx.stroke();
            }

            // Y-axis labels
            barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            barCtx.font = '12px sans-serif';
            barCtx.textAlign = 'right';
            const maxStudents = Math.max(...subjects.map(s => s.students));
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxStudents - (i * maxStudents / 5));
                const y = padding + (chartHeight / 5) * i;
                barCtx.fillText(value, padding - 10, y + 4);
            }

            // Draw bars
            const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4'];
            subjects.forEach((subject, i) => {
                const x = padding + (chartWidth / subjects.length) * i + barWidth / 2;
                const barHeight = (subject.students / maxStudents) * chartHeight;
                const y = height - padding - barHeight;

                // Bar
                barCtx.fillStyle = colors[i];
                barCtx.fillRect(x, y, barWidth, barHeight);

                // Label
                barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                barCtx.font = '13px sans-serif';
                barCtx.textAlign = 'center';
                barCtx.fillText(subject.name, x + barWidth / 2, height - 12);

                // Value
                barCtx.font = 'bold 12px sans-serif';
                barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
            });
        }

        drawBarChart();

        // Pie Chart - Répartition par Filière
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

                // Draw slice
                pieCtx.beginPath();
                pieCtx.moveTo(centerX, centerY);
                pieCtx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
                pieCtx.closePath();
                pieCtx.fillStyle = stream.color;
                pieCtx.fill();

                // Draw percentage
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

            // Draw legend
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

        // Attendance Chart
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

            // Grid lines
            attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            attendanceCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.beginPath();
                attendanceCtx.moveTo(padding, y);
                attendanceCtx.lineTo(width - padding, y);
                attendanceCtx.stroke();
            }

            // Y-axis labels
            attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            attendanceCtx.font = '12px sans-serif';
            attendanceCtx.textAlign = 'right';
            for (let i = 0; i <= 5; i++) {
                const value = 100 - (i * 20);
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.fillText(value + '%', padding - 10, y + 4);
            }

            // X-axis labels
            attendanceCtx.textAlign = 'center';
            attendanceCtx.font = '13px sans-serif';
            weeks.forEach((week, i) => {
                const x = padding + (chartWidth / (weeks.length - 1)) * i;
                attendanceCtx.fillText(week, x, height - 12);
            });

            // Draw gradient area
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

            // Draw line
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

            // Draw points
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

        // Redraw charts on resize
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

        // Check screen size and adjust sidebar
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

        // Mark notifications as read
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });

        // Add hover effects to table rows
        document.querySelectorAll('tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = getComputedStyle(document.documentElement).getPropertyValue('--bg-primary');
            });
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    