<?php
require_once './config/cheksession.php';
checkUserType('eleve');

$total_eleves = 0;
$total_matieres_inscrites = 0;
$total_niveaux = 0;
$total_devoirs = 0;
$total_cours = 0;

try {
    // 1. COMPTER LE NOMBRE TOTAL D'ÉLÈVES INSCRITS (statut actif)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM eleve WHERE statut = 'actif'");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_eleves = (int)$result['total'];
    
    // 2. COMPTER LE NOMBRE TOTAL DE MATIÈRES CHOISIES (inscriptions validées)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT id_matiere) as total 
        FROM inscription 
        WHERE statut_inscription = 'validée'
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_matieres_inscrites = (int)$result['total'];
    
    // 3. COMPTER LE NOMBRE TOTAL DE NIVEAUX D'ÉTUDES (filières)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT niveau_etude) as total 
        FROM eleve 
        WHERE statut = 'actif'
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_niveaux = (int)$result['total'];
    
    // 4. COMPTER LE NOMBRE TOTAL DE DEVOIRS PUBLIÉS
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM devoir 
        WHERE statut = 'publié'
        
    ");

    $stmt->execute();
    $result = $stmt->fetch();
    $total_devoirs = (int)$result['total'];
 
// 5. COMPTER LE NOMBRE TOTAL DE COURS PUBLIÉS
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM cours 
        WHERE statut = 'publié'
        
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_cours = (int)$result['total'];

} catch (PDOException $e) {
    // Logger l'erreur sans l'afficher à l'utilisateur
    error_log("Erreur lors du calcul des statistiques : " . $e->getMessage());
}


// Initialiser les tableaux
$inscriptions_par_mois = [];
$matieres_populaires = [];
$repartition_filieres = [];
$taux_presence = [];

try {
    // 1. INSCRIPTIONS PAR MOIS (6 derniers mois)
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(date_inscription, '%b') as mois_nom,
            COUNT(*) as total
        FROM eleve
        WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(date_inscription, '%Y-%m')
        ORDER BY date_inscription ASC
        LIMIT 6
    ");
    $stmt->execute();
    $inscriptions_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. MATIÈRES POPULAIRES (Top 5)
    $stmt = $pdo->prepare("
        SELECT 
            m.nom_matiere,
            COUNT(DISTINCT i.id_eleve) as nombre_eleves
        FROM inscription i
        JOIN matiere m ON i.id_matiere = m.id_matiere
        WHERE i.statut_inscription = 'validée'
        GROUP BY m.id_matiere, m.nom_matiere
        ORDER BY nombre_eleves DESC
        LIMIT 5
    ");
    $stmt->execute();
    $matieres_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. RÉPARTITION PAR FILIÈRE
    $stmt = $pdo->prepare("
        SELECT 
            niveau_etude,
            COUNT(*) as nombre_eleves
        FROM eleve
        WHERE statut = 'actif'
        GROUP BY niveau_etude
        ORDER BY nombre_eleves DESC
    ");
    $stmt->execute();
    $repartition_filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. TAUX DE PRÉSENCE (Simulation car pas de table présence)
    // Tu peux modifier cette partie selon tes besoins
    $taux_presence = [
        ['semaine' => 'Sem 1', 'taux' => 92],
        ['semaine' => 'Sem 2', 'taux' => 88],
        ['semaine' => 'Sem 3', 'taux' => 95],
        ['semaine' => 'Sem 4', 'taux' => 90],
        ['semaine' => 'Sem 5', 'taux' => 93],
        ['semaine' => 'Sem 6', 'taux' => 96]
    ];
    
} catch (PDOException $e) {
    error_log("Erreur : " . $e->getMessage());
}

// IMPORTANT : Convertir en JSON pour JavaScript
$inscriptions_json = json_encode($inscriptions_par_mois);
$matieres_json = json_encode($matieres_populaires);
$filieres_json = json_encode($repartition_filieres);
$presence_json = json_encode($taux_presence);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Tableau de bord Analytique</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dasbord-eleve.css">
   <link rel="icon" type="image/png" href="assets/images/logo.png">
   <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Overlay -->
    <div class="overlay" id="overlay"></div>
    <!-- Sidebar -->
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
            <a href="#" class="menu-item active">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="cours-eleve.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes Matières</span>
            </a>
            <a href="devoirs-eleve.php" class="menu-item">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes devoirs</span>
            </a>
              <a href="emploi-du-temps-eleve.php" class="menu-item">
                <i class="fas fa-credit-card"></i>
                <span>Emploi du temps</span>
            </a>
           <a href="paiement.php" class="menu-item">
                <i class="fas fa-money-bill-wave"></i>
                <span>Paiement</span>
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
    <!-- Notification Popup -->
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
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <h1>📊 Tableau de Bord Analytique</h1>
            <p>Vue d'ensemble de vos cours de soutien et statistiques de performance</p>
        </div>
<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <!-- Card 1: Élèves Inscrits -->
    <div class="col-md-6 col-lg-3">
        <div class="stat-card card-blue">
            <div class="stat-header">
                <span class="stat-title">ÉLÈVES INSCRITS</span>
                <div class="stat-icon" style="background: rgba(79, 124, 255, 0.15); color: #4F7CFF;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-value">
                <?php echo htmlspecialchars($total_eleves, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>Actifs</span>
            </div>
        </div>
    </div>

    <!-- Card 2: Matières Choisies -->
    <div class="col-md-6 col-lg-3">
        <div class="stat-card card-purple">
            <div class="stat-header">
                <span class="stat-title">COURS PUBLIÉS</span>
                <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6;">
                    <i class="fas fa-book-open"></i>
                </div>
            </div>
            <div class="stat-value">
                <?php echo htmlspecialchars($total_cours, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="stat-trend">
                <span>Tous niveaux confondus</span>
            </div>
        </div>
    </div>

    <!-- Card 3: Toutes les Filières -->
    <div class="col-md-6 col-lg-3">
        <div class="stat-card card-green">
            <div class="stat-header">
                <span class="stat-title">TOUS LES NIVEAUX D'ETUDE</span>
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                    <i class="fas fa-school"></i>
                </div>
            </div>
            <div class="stat-value">
                <?php echo htmlspecialchars($total_niveaux, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>Niveaux actifs</span>
            </div>
        </div>
    </div>

    <!-- Card 4: Total Devoirs -->
    <div class="col-md-6 col-lg-3">
        <div class="stat-card card-yellow">
            <div class="stat-header">
                <span class="stat-title">TOTAL DEVOIRS</span>
                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                    <i class="fas fa-book"></i>
                </div>
            </div>
            <div class="stat-value">
                <?php echo htmlspecialchars($total_devoirs, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>Publiés</span>
            </div>
        </div>
    </div>
</div>
   

 <!-- Section des graphiques -->
    <div class="section-header mb-4">
        <h2>📈 Statistiques et Analyses</h2>
        <p>Évolution des inscriptions et performances par matière</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-6">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Inscriptions par Mois</h3>
                    <p>Évolution des inscriptions sur 6 mois</p>
                </div>
                <div class="chart-canvas">
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-6">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Matières Populaires</h3>
                    <p>Nombre d'élèves par matière</p>
                </div>
                <div class="chart-canvas">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-6">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Répartition par Filière</h3>
                    <p>Distribution des élèves du second cycle</p>
                </div>
                <div class="chart-canvas">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-6">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Taux de Présence</h3>
                    <p>Assiduité des élèves aux cours</p>
                </div>
                <div class="chart-canvas">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    </main>
    <?php require_once './comon/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
       <script>
        // ⚠️ CES VARIABLES REMPLACENT LES DONNÉES SIMULÉES
        const inscriptionsData = <?php echo $inscriptions_json; ?>;
        const matieresData = <?php echo $matieres_json; ?>;
        const filieresData = <?php echo $filieres_json; ?>;
        const presenceData = <?php echo $presence_json; ?>;
        
        // Debug : Afficher les données dans la console
        console.log('=== DONNÉES DEPUIS LA BASE ===');
        console.log('Inscriptions:', inscriptionsData);
        console.log('Matières:', matieresData);
        console.log('Filières:', filieresData);
        console.log('Présence:', presenceData);
    </script>

    <!-- Ton fichier JavaScript principal -->
    <script>
    // ========================================
    // GRAPHIQUE 1 : INSCRIPTIONS PAR MOIS
    // ========================================
    const lineCanvas = document.getElementById('lineChart');
    const lineCtx = lineCanvas.getContext('2d');
    lineCanvas.width = lineCanvas.parentElement.offsetWidth;
    lineCanvas.height = 240;

    // ⚠️ IMPORTANT : Utiliser inscriptionsData (vient de PHP)
    // ❌ AVANT : const months = ['Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct'];
    // ✅ APRÈS : 
    const months = inscriptionsData.length > 0 
        ? inscriptionsData.map(item => item.mois_nom) 
        : ['Aucune donnée'];
    
    // ❌ AVANT : const enrollments = [850, 920, 1050, 1100, 1180, 1247];
    // ✅ APRÈS :
    const enrollments = inscriptionsData.length > 0 
        ? inscriptionsData.map(item => parseInt(item.total)) 
        : [0];

    function drawLineChart() {
        const width = lineCanvas.width;
        const height = lineCanvas.height;
        const padding = 40;
        const chartWidth = width - padding * 2;
        const chartHeight = height - padding * 2;

        lineCtx.clearRect(0, 0, width, height);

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

        // Valeurs Y
        lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
        lineCtx.font = '12px sans-serif';
        lineCtx.textAlign = 'right';
        const maxValue = Math.max(...enrollments, 10);
        for (let i = 0; i <= 5; i++) {
            const value = Math.round(maxValue - (i * maxValue / 5));
            const y = padding + (chartHeight / 5) * i;
            lineCtx.fillText(value, padding - 10, y + 4);
        }

        // Labels X
        lineCtx.textAlign = 'center';
        lineCtx.font = '13px sans-serif';
        months.forEach((month, i) => {
            const x = padding + (chartWidth / Math.max(months.length - 1, 1)) * i;
            lineCtx.fillText(month, x, height - 12);
        });

        // Dégradé
        const gradient = lineCtx.createLinearGradient(0, padding, 0, height - padding);
        gradient.addColorStop(0, 'rgba(79, 124, 255, 0.3)');
        gradient.addColorStop(1, 'rgba(79, 124, 255, 0)');

        if (enrollments.length > 0) {
            lineCtx.beginPath();
            enrollments.forEach((value, i) => {
                const x = padding + (chartWidth / Math.max(enrollments.length - 1, 1)) * i;
                const y = height - padding - ((value / maxValue) * chartHeight);
                if (i === 0) lineCtx.moveTo(x, y);
                else lineCtx.lineTo(x, y);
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
                const x = padding + (chartWidth / Math.max(enrollments.length - 1, 1)) * i;
                const y = height - padding - ((value / maxValue) * chartHeight);
                if (i === 0) lineCtx.moveTo(x, y);
                else lineCtx.lineTo(x, y);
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
    // GRAPHIQUE 2 : MATIÈRES POPULAIRES
    // ========================================
    const barCanvas = document.getElementById('barChart');
    const barCtx = barCanvas.getContext('2d');
    barCanvas.width = barCanvas.parentElement.offsetWidth;
    barCanvas.height = 240;

    // ⚠️ IMPORTANT : Utiliser matieresData (vient de PHP)
    // ❌ AVANT : const subjects = [{name: 'Maths', students: 450}, ...];
    // ✅ APRÈS :
    const subjects = matieresData.length > 0 
        ? matieresData.map(item => ({
            name: item.nom_matiere,
            students: parseInt(item.nombre_eleves)
          }))
        : [{name: 'Aucune donnée', students: 0}];

    function drawBarChart() {
        const width = barCanvas.width;
        const height = barCanvas.height;
        const padding = 40;
        const chartWidth = width - padding * 2;
        const chartHeight = height - padding * 2;
        const barWidth = subjects.length > 0 ? chartWidth / (subjects.length * 2) : 50;

        barCtx.clearRect(0, 0, width, height);

        // Grille
        barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
        barCtx.lineWidth = 1;
        for (let i = 0; i <= 5; i++) {
            const y = padding + (chartHeight / 5) * i;
            barCtx.beginPath();
            barCtx.moveTo(padding, y);
            barCtx.lineTo(width - padding, y);
            barCtx.stroke();
        }

        // Valeurs Y
        barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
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

            barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary') || '#111827';
            barCtx.font = '13px sans-serif';
            barCtx.textAlign = 'center';
            barCtx.fillText(subject.name, x + barWidth / 2, height - 12);

            barCtx.font = 'bold 12px sans-serif';
            barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
        });
    }

    drawBarChart();

    // ========================================
    // GRAPHIQUE 3 : RÉPARTITION PAR FILIÈRE
    // ========================================
    const pieCanvas = document.getElementById('pieChart');
    const pieCtx = pieCanvas.getContext('2d');
    pieCanvas.width = pieCanvas.parentElement.offsetWidth;
    pieCanvas.height = 240;

    // ⚠️ IMPORTANT : Utiliser filieresData (vient de PHP)
    // ❌ AVANT : const streams = [{name: 'Terminale S', value: 420, color: '#4F7CFF'}, ...];
    // ✅ APRÈS :
    const streams = filieresData.length > 0 
        ? filieresData.map((item, index) => {
            const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ec4899'];
            return {
                name: item.niveau_etude,
                value: parseInt(item.nombre_eleves),
                color: colors[index % colors.length]
            };
          })
        : [{name: 'Aucune donnée', value: 0, color: '#cccccc'}];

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
            
            streams.forEach((stream) => {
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

            // Légende
            const legendX = 20;
            let legendY = height - (streams.length * 22) - 10;
            
            streams.forEach((stream, i) => {
                pieCtx.fillStyle = stream.color;
                pieCtx.fillRect(legendX, legendY + (i * 22), 14, 14);
                
                pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary') || '#111827';
                pieCtx.font = '13px sans-serif';
                pieCtx.textAlign = 'left';
                pieCtx.fillText(`${stream.name} (${stream.value})`, legendX + 20, legendY + (i * 22) + 12);
            });
        }
    }

    drawPieChart();

    // ========================================
    // GRAPHIQUE 4 : TAUX DE PRÉSENCE
    // ========================================
    const attendanceCanvas = document.getElementById('attendanceChart');
    const attendanceCtx = attendanceCanvas.getContext('2d');
    attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
    attendanceCanvas.height = 240;

    // ⚠️ IMPORTANT : Utiliser presenceData (vient de PHP)
    const weeks = presenceData.map(item => item.semaine);
    const attendance = presenceData.map(item => parseInt(item.taux));

    function drawAttendanceChart() {
        const width = attendanceCanvas.width;
        const height = attendanceCanvas.height;
        const padding = 40;
        const chartWidth = width - padding * 2;
        const chartHeight = height - padding * 2;

        attendanceCtx.clearRect(0, 0, width, height);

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

        // Valeurs Y
        attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
        attendanceCtx.font = '12px sans-serif';
        attendanceCtx.textAlign = 'right';
        for (let i = 0; i <= 5; i++) {
            const value = 100 - (i * 20);
            const y = padding + (chartHeight / 5) * i;
            attendanceCtx.fillText(value + '%', padding - 10, y + 4);
        }

        // Labels X
        attendanceCtx.textAlign = 'center';
        attendanceCtx.font = '13px sans-serif';
        weeks.forEach((week, i) => {
            const x = padding + (chartWidth / Math.max(weeks.length - 1, 1)) * i;
            attendanceCtx.fillText(week, x, height - 12);
        });

        // Dégradé
        const gradient = attendanceCtx.createLinearGradient(0, padding, 0, height - padding);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

        if (attendance.length > 0) {
            attendanceCtx.beginPath();
            attendance.forEach((value, i) => {
                const x = padding + (chartWidth / Math.max(attendance.length - 1, 1)) * i;
                const y = height - padding - ((value / 100) * chartHeight);
                if (i === 0) attendanceCtx.moveTo(x, y);
                else attendanceCtx.lineTo(x, y);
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
                const x = padding + (chartWidth / Math.max(attendance.length - 1, 1)) * i;
                const y = height - padding - ((value / 100) * chartHeight);
                if (i === 0) attendanceCtx.moveTo(x, y);
                else attendanceCtx.lineTo(x, y);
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
    </script>

    <script src="assets/javascript/logout.js"></script>
</body>
</html>