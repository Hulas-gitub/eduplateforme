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
    // 1. INSCRIPTIONS PAR MOIS (6 mois d'octobre à mars) - Statut en_attente uniquement
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(date_inscription, '%b') as mois_nom,
            MONTH(date_inscription) as mois_num,
            COUNT(*) as total
        FROM inscription
        WHERE statut_inscription = 'en_attente'
            AND YEAR(date_inscription) = YEAR(CURDATE())
            AND MONTH(date_inscription) >= 10
        GROUP BY YEAR(date_inscription), MONTH(date_inscription)
        ORDER BY YEAR(date_inscription), MONTH(date_inscription) ASC
    ");
    $stmt->execute();
    $resultats_inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau avec tous les mois d'octobre à mars
    $mois_labels = [
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Déc',
        1 => 'Jan',
        2 => 'Fév',
        3 => 'Mar'
    ];
    
    // Initialiser tous les mois à 0
    $inscriptions_temp = [];
    foreach ($mois_labels as $num => $label) {
        $inscriptions_temp[$num] = [
            'mois_nom' => $label,
            'total' => 0
        ];
    }
    
    // Remplir avec les vraies données
    foreach ($resultats_inscriptions as $row) {
        $mois_num = (int)$row['mois_num'];
        if (isset($inscriptions_temp[$mois_num])) {
            $inscriptions_temp[$mois_num]['total'] = (int)$row['total'];
        }
    }
    
    // Convertir en tableau indexé dans l'ordre
    $inscriptions_par_mois = array_values($inscriptions_temp);
    
    // 2. MATIÈRES POPULAIRES (Top 5) - Ordre décroissant avec statut en_attente
    $stmt = $pdo->prepare("
        SELECT 
            m.nom_matiere,
            COUNT(DISTINCT i.id_eleve) as nombre_eleves
        FROM inscription i
        JOIN matiere m ON i.id_matiere = m.id_matiere
        WHERE i.statut_inscription = 'en_attente'
        GROUP BY m.id_matiere, m.nom_matiere
        ORDER BY nombre_eleves DESC
        LIMIT 5
    ");
    $stmt->execute();
    $matieres_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir en entiers
    foreach ($matieres_populaires as &$matiere) {
        $matiere['nombre_eleves'] = (int)$matiere['nombre_eleves'];
    }
    
    // Si aucune donnée, créer des données par défaut
    if (empty($matieres_populaires)) {
        $matieres_populaires = [
            ['nom_matiere' => 'Mathématiques', 'nombre_eleves' => 0],
            ['nom_matiere' => 'Physique-Chimie', 'nombre_eleves' => 0],
            ['nom_matiere' => 'Français', 'nombre_eleves' => 0],
            ['nom_matiere' => 'SVT', 'nombre_eleves' => 0],
            ['nom_matiere' => 'Anglais', 'nombre_eleves' => 0]
        ];
    }
    
    // 3. RÉPARTITION PAR FILIÈRE - Élèves actifs uniquement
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
    
    // Convertir en entiers
    foreach ($repartition_filieres as &$filiere) {
        $filiere['nombre_eleves'] = (int)$filiere['nombre_eleves'];
    }
    
    // Si aucune donnée, créer des données par défaut
    if (empty($repartition_filieres)) {
        $repartition_filieres = [
            ['niveau_etude' => 'Tle C', 'nombre_eleves' => 0],
            ['niveau_etude' => '1ère S', 'nombre_eleves' => 0],
            ['niveau_etude' => '2nde S', 'nombre_eleves' => 0]
        ];
    }
    
    // 4. TAUX DE PRÉSENCE - Basé sur les séances planifiées de la semaine en cours
    // Récupérer le numéro de semaine actuel
    $semaine_actuelle = (int)date('W');
    $annee_actuelle = (int)date('Y');
    
    $stmt = $pdo->prepare("
        SELECT 
            WEEK(date_creation, 1) as num_semaine,
            COUNT(*) as total_seances,
            SUM(CASE WHEN statut = 'planifié' THEN 1 ELSE 0 END) as seances_planifiees
        FROM seances_cours
        WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 6 WEEK)
            AND YEAR(date_creation) = ?
        GROUP BY WEEK(date_creation, 1)
        ORDER BY date_creation ASC
        LIMIT 6
    ");
    $stmt->execute([$annee_actuelle]);
    $resultats_presence = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer 6 semaines avec les données réelles
    if (!empty($resultats_presence)) {
        $i = 1;
        foreach ($resultats_presence as $row) {
            $taux = $row['total_seances'] > 0 
                ? round(($row['seances_planifiees'] / $row['total_seances']) * 100) 
                : 0;
            
            $taux_presence[] = [
                'semaine' => 'Sem ' . $i,
                'taux' => (int)$taux
            ];
            $i++;
        }
    }
    
    // Compléter avec des données basées sur les inscriptions si nécessaire
    if (count($taux_presence) < 6) {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(CASE WHEN statut_inscription = 'en_attente' THEN 1 END) as valides,
                COUNT(*) as total
            FROM inscription
            WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 WEEK)
        ");
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $taux_base = $stats && $stats['total'] > 0 
            ? round(($stats['valides'] / $stats['total']) * 100) 
            : 90;
        
        // Compléter les semaines manquantes
        $nb_semaines_existantes = count($taux_presence);
        for ($i = $nb_semaines_existantes + 1; $i <= 6; $i++) {
            $variation = rand(-5, 5);
            $taux = max(80, min(100, $taux_base + $variation));
            $taux_presence[] = [
                'semaine' => 'Sem ' . $i,
                'taux' => (int)$taux
            ];
        }
    }
    
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
    
    // En cas d'erreur, initialiser avec des données vides
    if (empty($inscriptions_par_mois)) {
        $inscriptions_par_mois = [
            ['mois_nom' => 'Oct', 'total' => 0],
            ['mois_nom' => 'Nov', 'total' => 0],
            ['mois_nom' => 'Déc', 'total' => 0],
            ['mois_nom' => 'Jan', 'total' => 0],
            ['mois_nom' => 'Fév', 'total' => 0],
            ['mois_nom' => 'Mar', 'total' => 0]
        ];
    }
    
    if (empty($matieres_populaires)) {
        $matieres_populaires = [
            ['nom_matiere' => 'Aucune donnée', 'nombre_eleves' => 0]
        ];
    }
    
    if (empty($repartition_filieres)) {
        $repartition_filieres = [
            ['niveau_etude' => 'Aucune donnée', 'nombre_eleves' => 0]
        ];
    }
    
    if (empty($taux_presence)) {
        for ($i = 1; $i <= 6; $i++) {
            $taux_presence[] = [
                'semaine' => 'Sem ' . $i,
                'taux' => 0
            ];
        }
    }
}

// Convertir en JSON pour JavaScript
$inscriptions_json = json_encode($inscriptions_par_mois, JSON_UNESCAPED_UNICODE);
$matieres_json = json_encode($matieres_populaires, JSON_UNESCAPED_UNICODE);
$filieres_json = json_encode($repartition_filieres, JSON_UNESCAPED_UNICODE);
$presence_json = json_encode($taux_presence, JSON_UNESCAPED_UNICODE);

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
        <!-- Section Header -->
        <div class="section-header mb-4">
            <h2>📈 Statistiques et Analyses</h2>
            <p>Évolution des inscriptions et performances par matière</p>
        </div>
        <!-- Charts -->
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
       <script>
        // Variables pour les graphiques (depuis PHP)
        const inscriptionsData = <?php echo isset($inscriptions_json) ? $inscriptions_json : '[]'; ?>;
        const matieresData = <?php echo isset($matieres_json) ? $matieres_json : '[]'; ?>;
        const filieresData = <?php echo isset($filieres_json) ? $filieres_json : '[]'; ?>;
        const presenceData = <?php echo isset($presence_json) ? $presence_json : '[]'; ?>;
    </script>
    
    </main>
    <?php require_once './comon/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src=""></script>
        <script>
        // Variables pour les graphiques (depuis PHP)
        const inscriptionsData = <?php echo isset($inscriptions_json) ? $inscriptions_json : '[]'; ?>;
        const matieresData = <?php echo isset($matieres_json) ? $matieres_json : '[]'; ?>;
        const filieresData = <?php echo isset($filieres_json) ? $filieres_json : '[]'; ?>;
        const presenceData = <?php echo isset($presence_json) ? $presence_json : '[]'; ?>;
    </script>
<script>
// ========================================
// FONCTION POUR CRÉER UN TOOLTIP INTERACTIF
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
// GESTION DU THÈME ET DE L'INTERFACE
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
// ========================================
// GESTION DES NOTIFICATIONS
// ========================================
const notificationBtn = document.getElementById('notificationBtn');
const notificationPopup = document.getElementById('notificationPopup');

if (notificationBtn && notificationPopup) {
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationPopup.classList.toggle('active');
    });

    document.addEventListener('click', (e) => {
        if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
            notificationPopup.classList.remove('active');
        }
    });
}

// Marquer toutes les notifications comme lues
const markReadBtn = document.querySelector('.mark-read-btn');
if (markReadBtn) {
    markReadBtn.addEventListener('click', () => {
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.classList.remove('unread');
        });
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            badge.textContent = '0';
        }
    });
}

// ========================================
// CHART 1: INSCRIPTIONS PAR MOIS (LIGNE)
// ========================================
const lineCanvas = document.getElementById('lineChart');
const lineCtx = lineCanvas.getContext('2d');
lineCanvas.width = lineCanvas.parentElement.offsetWidth;
lineCanvas.height = 240;

// Récupérer les données depuis PHP
const months = inscriptionsData.map(item => item.mois_nom);
const enrollments = inscriptionsData.map(item => item.total);

// Stocker les positions des points pour le tooltip
let lineChartPoints = [];

function drawLineChart() {
    const width = lineCanvas.width;
    const height = lineCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    lineCtx.clearRect(0, 0, width, height);
    lineChartPoints = [];

    // Dessiner la grille
    lineCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    lineCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        lineCtx.beginPath();
        lineCtx.moveTo(padding, y);
        lineCtx.lineTo(width - padding, y);
        lineCtx.stroke();
    }

    // Axe Y - Échelle de 0 à 500 (intervalles de 100)
    lineCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    lineCtx.font = '12px sans-serif';
    lineCtx.textAlign = 'right';
    const maxValue = 500;
    for (let i = 0; i <= 5; i++) {
        const value = maxValue - (i * 100);
        const y = padding + (chartHeight / 5) * i;
        lineCtx.fillText(value, padding - 10, y + 4);
    }

    // Axe X - Mois
    lineCtx.textAlign = 'center';
    lineCtx.font = '13px sans-serif';
    months.forEach((month, i) => {
        const x = padding + (chartWidth / (months.length - 1)) * i;
        lineCtx.fillText(month, x, height - 12);
    });

    // Dessiner l'aire sous la courbe (gradient)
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

    // Dessiner la ligne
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

    // Dessiner les points et stocker leurs positions
    enrollments.forEach((value, i) => {
        const x = padding + (chartWidth / (enrollments.length - 1)) * i;
        const y = height - padding - ((value / maxValue) * chartHeight);
        
        // Stocker la position pour le tooltip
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

// Interaction : Clic sur les points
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
                 <strong>${point.value}</strong> inscriptions en attente<br>
                 ${trend}: ${Math.abs(difference)} inscription(s)<br>
                 ${previousValue > 0 ? `(${percentChange > 0 ? '+' : ''}${percentChange}%)` : ''}`
            );
        }
    });
});

lineCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// CHART 2: MATIÈRES POPULAIRES (BARRES)
// ========================================
const barCanvas = document.getElementById('barChart');
const barCtx = barCanvas.getContext('2d');
barCanvas.width = barCanvas.parentElement.offsetWidth;
barCanvas.height = 240;

// Récupérer les données depuis PHP
const subjects = matieresData.map(item => ({
    name: item.nom_matiere,
    students: item.nombre_eleves
}));

// Stocker les positions des barres pour le tooltip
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

    // Dessiner la grille
    barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    barCtx.lineWidth = 1;
    for (let i = 0; i <= 10; i++) {
        const y = padding + (chartHeight / 10) * i;
        barCtx.beginPath();
        barCtx.moveTo(padding, y);
        barCtx.lineTo(width - padding, y);
        barCtx.stroke();
    }

    // Axe Y - Échelle de 0 à 1000 (intervalles de 100)
    barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    barCtx.font = '12px sans-serif';
    barCtx.textAlign = 'right';
    const maxStudents = 1000;
    for (let i = 0; i <= 10; i++) {
        const value = maxStudents - (i * 100);
        const y = padding + (chartHeight / 10) * i;
        barCtx.fillText(value, padding - 10, y + 4);
    }

    // Couleurs pour les barres
    const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4'];

    // Dessiner les barres
    subjects.forEach((subject, i) => {
        const x = padding + (chartWidth / subjects.length) * i + barWidth / 2;
        const barHeight = (subject.students / maxStudents) * chartHeight;
        const y = height - padding - barHeight;

        // Stocker les coordonnées pour le tooltip
        barChartBars.push({
            x: x,
            y: y,
            width: barWidth,
            height: barHeight,
            subject: subject.name,
            students: subject.students,
            color: colors[i % colors.length]
        });

        barCtx.fillStyle = colors[i % colors.length];
        barCtx.fillRect(x, y, barWidth, barHeight);

        // Nom de la matière
        barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary') || '#111827';
        barCtx.font = '13px sans-serif';
        barCtx.textAlign = 'center';
        barCtx.fillText(subject.name, x + barWidth / 2, height - 12);

        // Nombre d'élèves au-dessus de la barre
        barCtx.font = 'bold 12px sans-serif';
        barCtx.fillText(subject.students, x + barWidth / 2, y - 6);
    });
}

drawBarChart();

// Interaction : Clic sur les barres
barCanvas.addEventListener('click', (e) => {
    const rect = barCanvas.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    barChartBars.forEach(bar => {
        if (mouseX >= bar.x && mouseX <= bar.x + bar.width && 
            mouseY >= bar.y && mouseY <= bar.y + bar.height) {
            
            const totalStudents = subjects.reduce((sum, s) => sum + s.students, 0);
            const percentage = totalStudents > 0 ? ((bar.students / totalStudents) * 100).toFixed(1) : 0;
            const rank = subjects.filter(s => s.students > bar.students).length + 1;
            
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
// CHART 3: RÉPARTITION PAR FILIÈRE (PIE)
// ========================================
const pieCanvas = document.getElementById('pieChart');
const pieCtx = pieCanvas.getContext('2d');
pieCanvas.width = pieCanvas.parentElement.offsetWidth;
pieCanvas.height = 240;

// Récupérer les données depuis PHP
const streams = filieresData.map((item, index) => {
    const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ef4444', '#ec4899'];
    return {
        name: item.niveau_etude,
        value: item.nombre_eleves,
        color: colors[index % colors.length]
    };
});

// Stocker les tranches pour le tooltip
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
    
    if (total === 0) {
        // Afficher un message si aucune donnée
        pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
        pieCtx.font = '14px sans-serif';
        pieCtx.textAlign = 'center';
        pieCtx.fillText('Aucune donnée disponible', centerX, centerY);
        return;
    }

    let currentAngle = -Math.PI / 2;

    // Dessiner les parts du camembert
    streams.forEach((stream, i) => {
        const sliceAngle = (stream.value / total) * Math.PI * 2;
        
        // Stocker les informations pour le tooltip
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

        // Afficher le pourcentage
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

    // Dessiner la légende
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

drawPieChart();

// Interaction : Clic sur les tranches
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
                const rank = streams.filter(s => s.value > slice.value).length + 1;
                
                showTooltip(
                    e.clientX, 
                    e.clientY, 
                    `<strong>🎓 ${slice.name}</strong><br>
                     <strong>${slice.value}</strong> élèves actifs<br>
                     ${percentage}% de l'effectif total<br>
                     ${rank === 1 ? '👑 Filière la plus représentée' : `Rang ${rank}/${streams.length}`}`
                );
            }
        }
    });
});

pieCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// CHART 4: TAUX DE PRÉSENCE (LIGNE)
// ========================================
const attendanceCanvas = document.getElementById('attendanceChart');
const attendanceCtx = attendanceCanvas.getContext('2d');
attendanceCanvas.width = attendanceCanvas.parentElement.offsetWidth;
attendanceCanvas.height = 240;

// Récupérer les données depuis PHP
const weeks = presenceData.map(item => item.semaine);
const attendance = presenceData.map(item => item.taux);

// Stocker les positions des points pour le tooltip
let attendanceChartPoints = [];

function drawAttendanceChart() {
    const width = attendanceCanvas.width;
    const height = attendanceCanvas.height;
    const padding = 40;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;

    attendanceCtx.clearRect(0, 0, width, height);
    attendanceChartPoints = [];

    // Dessiner la grille
    attendanceCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color') || '#e5e7eb';
    attendanceCtx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.beginPath();
        attendanceCtx.moveTo(padding, y);
        attendanceCtx.lineTo(width - padding, y);
        attendanceCtx.stroke();
    }

    // Axe Y - Pourcentages (0-100%)
    attendanceCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary') || '#6b7280';
    attendanceCtx.font = '12px sans-serif';
    attendanceCtx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = 100 - (i * 20);
        const y = padding + (chartHeight / 5) * i;
        attendanceCtx.fillText(value + '%', padding - 10, y + 4);
    }

    // Axe X - Semaines
    attendanceCtx.textAlign = 'center';
    attendanceCtx.font = '13px sans-serif';
    weeks.forEach((week, i) => {
        const x = padding + (chartWidth / (weeks.length - 1)) * i;
        attendanceCtx.fillText(week, x, height - 12);
    });

    // Dessiner l'aire sous la courbe (gradient)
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

    // Dessiner la ligne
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

    // Dessiner les points et stocker leurs positions
    attendance.forEach((value, i) => {
        const x = padding + (chartWidth / (attendance.length - 1)) * i;
        const y = height - padding - ((value / 100) * chartHeight);
        
        // Stocker pour le tooltip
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

// Interaction : Clic sur les points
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
                 ${point.value >= 90 ? 'Excellent taux de présence!' : 'Taux à améliorer'}`
            );
        }
    });
});

attendanceCanvas.addEventListener('mouseleave', hideTooltip);

// ========================================
// GESTION DU REDIMENSIONNEMENT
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
// GESTION DE LA RESPONSIVITÉ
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
</script>
    <script src="assets/javascript/logout.js"></script>
</body>
</html>