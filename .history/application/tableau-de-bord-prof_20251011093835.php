<?php
require_once './config/cheksession.php';

checkUserType('professeur');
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
 <link rel="stylesheet" href="assets/css/dashboard-prof.css">
   <link rel="icon" type="image/png" href="assets/images/logo.png">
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
            <a href="cours-prof.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes Matières</span>
            </a>
            <a href="devoir-prof.php" class="menu-item">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes devoirs</span>
            </a>
              <a href="emploi-du-temps-prof.php" class="menu-item">
                <i class="fas fa-credit-card"></i>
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
    <!-- Header -->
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
    </div><?php
require_once './config/cheksession.php';

checkUserType('professeur');

// Récupérer l'ID du professeur connecté
$id_professeur = $_SESSION['user_id'];

$total_eleves = 0;
$total_matieres_dispensees = 0;
$total_cours = 0;
$total_devoirs = 0;

try {
    // 1. COMPTER LE NOMBRE TOTAL D'ÉLÈVES INSCRITS
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM inscription");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_eleves = (int)$result['total'];
    
    // 2. COMPTER LE NOMBRE TOTAL DE MATIÈRES DISPENSÉES PAR CE PROFESSEUR
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT id_matiere) as total 
        FROM prof_matiere 
        WHERE id_professeur = ? AND statut = 'actif'
    ");
    $stmt->execute([$id_professeur]);
    $result = $stmt->fetch();
    $total_matieres_dispensees = (int)$result['total'];
    
    // 3. COMPTER LE NOMBRE TOTAL DE COURS CRÉÉS PAR CE PROFESSEUR
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM cours 
        WHERE id_professeur = ?
    ");
    $stmt->execute([$id_professeur]);
    $result = $stmt->fetch();
    $total_cours = (int)$result['total'];
    
    // 4. COMPTER LE NOMBRE TOTAL DE DEVOIRS CRÉÉS PAR CE PROFESSEUR
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM devoir 
        WHERE id_professeur = ?
    ");
    $stmt->execute([$id_professeur]);
    $result = $stmt->fetch();
    $total_devoirs = (int)$result['total'];

} catch (PDOException $e) {
    error_log("Erreur lors du calcul des statistiques : " . $e->getMessage());
}

// Initialiser les tableaux
$matieres_populaires = [];
$repartition_niveaux = [];

try {
    // 1. COMPTAGE DES MATIÈRES LES PLUS CHOISIES (par ordre décroissant)
    $stmt = $pdo->prepare("
        SELECT 
            m.id_matiere,
            m.nom_matiere,
            COUNT(*) as nombre_inscriptions
        FROM inscription i
        JOIN matiere m ON i.id_matiere = m.id_matiere
        GROUP BY m.id_matiere, m.nom_matiere
        ORDER BY nombre_inscriptions DESC
    ");
    $stmt->execute();
    $matieres_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir en entiers
    foreach ($matieres_populaires as &$matiere) {
        $matiere['nombre_inscriptions'] = (int)$matiere['nombre_inscriptions'];
    }
    
    // Si aucune donnée
    if (empty($matieres_populaires)) {
        $matieres_populaires = [
            ['id_matiere' => 0, 'nom_matiere' => 'Aucune donnée', 'nombre_inscriptions' => 0]
        ];
    }
    
    // 2. COMPTAGE DES ÉLÈVES PAR NIVEAU D'ÉTUDE
    $stmt = $pdo->prepare("
        SELECT 
            e.niveau_etude,
            COUNT(*) as nombre_eleves
        FROM eleve e
        JOIN inscription i ON e.id_eleve = i.id_eleve
        GROUP BY e.niveau_etude
        ORDER BY nombre_eleves DESC
    ");
    $stmt->execute();
    $repartition_niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir en entiers
    foreach ($repartition_niveaux as &$niveau) {
        $niveau['nombre_eleves'] = (int)$niveau['nombre_eleves'];
    }
    
    // Si aucune donnée
    if (empty($repartition_niveaux)) {
        $repartition_niveaux = [
            ['niveau_etude' => 'Aucune donnée', 'nombre_eleves' => 0]
        ];
    }

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
    
    $matieres_populaires = [
        ['id_matiere' => 0, 'nom_matiere' => 'Erreur', 'nombre_inscriptions' => 0]
    ];
    
    $repartition_niveaux = [
        ['niveau_etude' => 'Erreur', 'nombre_eleves' => 0]
    ];
}

// Convertir en JSON pour JavaScript
$matieres_json = json_encode($matieres_populaires, JSON_UNESCAPED_UNICODE);
$niveaux_json = json_encode($repartition_niveaux, JSON_UNESCAPED_UNICODE);

// PAGINATION ET RÉCUPÉRATION DES ÉLÈVES
$limit = 6; // 6 élèves par page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$eleves = [];
$total_pages = 0;

try {
    // Compter le nombre total d'élèves inscrits
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT e.id_eleve) as total
        FROM eleve e
        INNER JOIN inscription i ON e.id_eleve = i.id_eleve
    ");
    $stmt->execute();
    $total_eleves_inscrits = (int)$stmt->fetch()['total'];
    $total_pages = ceil($total_eleves_inscrits / $limit);
    
    // Récupérer les élèves avec pagination
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            e.id_eleve,
            e.nom_eleve,
            e.prenom_eleve,
            e.email_eleve,
            e.telephone,
            e.date_naissance,
            e.niveau_etude,
            e.statut
        FROM eleve e
        INNER JOIN inscription i ON e.id_eleve = i.id_eleve
        ORDER BY e.nom_eleve ASC, e.prenom_eleve ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des élèves : " . $e->getMessage());
}

// Fonction pour obtenir les initiales
function getInitiales($nom, $prenom) {
    return strtoupper(substr($nom, 0, 1) . substr($prenom, 0, 1));
}

// Fonction pour formater la date
function formatDate($date) {
    if (empty($date)) return 'N/A';
    $timestamp = strtotime($date);
    return date('d/m/Y', $timestamp);
}

// Couleurs de gradient pour les avatars
$gradients = [
    'linear-gradient(135deg, #4F7CFF, #8b5cf6)',
    'linear-gradient(135deg, #10b981, #06b6d4)',
    'linear-gradient(135deg, #f59e0b, #ef4444)',
    'linear-gradient(135deg, #06b6d4, #4F7CFF)',
    'linear-gradient(135deg, #8b5cf6, #ef4444)',
    'linear-gradient(135deg, #10b981, #4F7CFF)'
];

// Couleurs pour les badges de classe
$badge_colors = [
    'background' => 'rgba(79, 124, 255, 0.1)',
    'color' => '#4F7CFF'
];

?>
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <h1>📊 Tableau de Bord Analytique</h1>
            <p>Vue d'ensemble de vos cours de soutien et statistiques de performance</p>
        </div>
        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="stat-card card-blue">
                    <div class="stat-header">
                        <span class="stat-title">ÉLÈVES INSCRITS</span>
                        <div class="stat-icon" style="background: rgba(79, 124, 255, 0.15); color: #4F7CFF;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_eleves, 0, ',', ' '); ?></div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card card-purple">
                    <div class="stat-header">
                        <span class="stat-title">MATIÈRES DISPENSÉES</span>
                        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6;">
                            <i class="fas fa-book-open"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_matieres_dispensees; ?></div>
                    <div class="stat-trend">
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card card-green">
                    <div class="stat-header">
                        <span class="stat-title">NOMBRE COURS CRÉÉS</span>
                        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_cours; ?></div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card card-yellow">
                    <div class="stat-header">
                        <span class="stat-title">NOMBRE DE DEVOIR CRÉÉS</span>
                        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_devoirs; ?></div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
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
                        <h3>Matières Populaires</h3>
                        <p>Nombre d'inscriptions par matière (cliquez pour détails)</p>
                    </div>
                    <div class="chart-canvas">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-6">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Répartition par Niveau d'Étude</h3>
                        <p>Distribution des élèves par niveau</p>
                    </div>
                    <div class="chart-canvas">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <!-- Students Table -->
        <div class="table-card">
            <div class="chart-header mb-3">
                <h3>👥 Liste des Élèves</h3>
                <p>Consultez les profils et performances de vos élèves</p>
            </div>
            <div class="table-responsive">
                <table class="table table-borderless">
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Classe</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($eleves)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
                                    <p style="margin: 0;">Aucun élève inscrit pour le moment</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($eleves as $index => $eleve): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <div style="width: 40px; height: 40px; border-radius: 50%; background: <?php echo $gradients[$index % count($gradients)]; ?>; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                                <?php echo getInitiales($eleve['nom_eleve'], $eleve['prenom_eleve']); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($eleve['nom_eleve'] . ' ' . $eleve['prenom_eleve']); ?></strong>
                                                <div style="font-size: 12px; color: var(--text-secondary);">
                                                    Né(e) le <?php echo formatDate($eleve['date_naissance']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($eleve['email_eleve']); ?></td>
                                    <td><?php echo htmlspecialchars($eleve['telephone']); ?></td>
                                    <td>
                                        <span style="padding: 4px 12px; background: rgba(79, 124, 255, 0.1); color: #4F7CFF; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                            <?php echo htmlspecialchars($eleve['niveau_etude']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($eleve['statut'] === 'actif'): ?>
                                            <button class="btn btn-sm" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: none; padding: 6px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;" 
                                                    onclick="bloquerEleve(<?php echo $eleve['id_eleve']; ?>)">
                                                <i class="fas fa-ban"></i> Bloquer
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border: none; padding: 6px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;" 
                                                    onclick="debloquerEleve(<?php echo $eleve['id_eleve']; ?>)">
                                                <i class="fas fa-check-circle"></i> Débloquer
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 20px; padding: 20px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" style="padding: 8px 16px; background: var(--bg-primary); border: 1px solid var(--border-color); border-radius: 6px; text-decoration: none; color: var(--text-primary); font-size: 14px; font-weight: 600;">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php endif; ?>
                    
                    <span style="padding: 8px 16px; color: var(--text-secondary); font-size: 14px;">
                        Page <?php echo $page; ?> sur <?php echo $total_pages; ?>
                    </span>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" style="padding: 8px 16px; background: var(--accent-color); color: white; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600;">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
      <?php require_once './common/footer.php'; ?> <!-- Footer -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        // THÈME DARK/LIGHT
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
        
        // HAMBURGER MENU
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
        
        // NOTIFICATIONS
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
        
        // GRAPHIQUE DES MATIÈRES POPULAIRES (avec données réelles)
        const barCanvas = document.getElementById('barChart');
        const barCtx = barCanvas.getContext('2d');
        barCanvas.width = barCanvas.parentElement.offsetWidth;
        barCanvas.height = 240;
        
        // Récupérer les données PHP
        const matieresData = <?php echo $matieres_json; ?>;
        
        function drawBarChart() {
            const width = barCanvas.width;
            const height = barCanvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            
            if (matieresData.length === 0 || (matieresData.length === 1 && matieresData[0].nombre_inscriptions === 0)) {
                barCtx.clearRect(0, 0, width, height);
                barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
                barCtx.font = '14px sans-serif';
                barCtx.textAlign = 'center';
                barCtx.fillText('Aucune donnée disponible', width / 2, height / 2);
                return;
            }
            
            const barWidth = Math.min(chartWidth / (matieresData.length * 2), 60);
            
            barCtx.clearRect(0, 0, width, height);
            
            // Lignes de grille
            barCtx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--border-color');
            barCtx.lineWidth = 1;
            for (let i = 0; i <= 5; i++) {
                const y = padding + (chartHeight / 5) * i;
                barCtx.beginPath();
                barCtx.moveTo(padding, y);
                barCtx.lineTo(width - padding, y);
                barCtx.stroke();
            }
            
            // Échelle Y
            barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
            barCtx.font = '12px sans-serif';
            barCtx.textAlign = 'right';
            const maxInscriptions = Math.max(...matieresData.map(m => m.nombre_inscriptions));
            for (let i = 0; i <= 5; i++) {
                const value = Math.round(maxInscriptions - (i * maxInscriptions / 5));
                const y = padding + (chartHeight / 5) * i;
                barCtx.fillText(value, padding - 10, y + 4);
            }
            
            // Couleurs pour les barres
            const colors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ef4444', '#ec4899', '#14b8a6'];
            
            // Dessiner les barres
            matieresData.forEach((matiere, i) => {
                const x = padding + (chartWidth / matieresData.length) * i + (chartWidth / matieresData.length - barWidth) / 2;
                const barHeight = (matiere.nombre_inscriptions / maxInscriptions) * chartHeight;
                const y = height - padding - barHeight;
                
                // Barre
                barCtx.fillStyle = colors[i % colors.length];
                barCtx.fillRect(x, y, barWidth, barHeight);
                
                // Nom de la matière (tronqué si trop long)
                barCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                barCtx.font = '11px sans-serif';
                barCtx.textAlign = 'center';
                const maxLength = 15;
                let displayName = matiere.nom_matiere;
                if (displayName.length > maxLength) {
                    displayName = displayName.substring(0, maxLength - 3) + '...';
                }
                barCtx.fillText(displayName, x + barWidth / 2, height - 12);
                
                // Valeur au-dessus de la barre
                barCtx.font = 'bold 12px sans-serif';
                barCtx.fillText(matiere.nombre_inscriptions, x + barWidth / 2, y - 6);
            });
        }
        
        drawBarChart();
        
        // Ajout de l'interactivité - Clic sur les barres
        barCanvas.addEventListener('click', function(event) {
            const rect = barCanvas.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;
            
            const padding = 40;
            const chartWidth = barCanvas.width - padding * 2;
            const barWidth = Math.min(chartWidth / (matieresData.length * 2), 60);
            
            matieresData.forEach((matiere, i) => {
                const barX = padding + (chartWidth / matieresData.length) * i + (chartWidth / matieresData.length - barWidth) / 2;
                
                if (x >= barX && x <= barX + barWidth) {
                    // Afficher les détails de la matière
                    alert(`Matière: ${matiere.nom_matiere}\nNombre total d'inscriptions: ${matiere.nombre_inscriptions}\nID Matière: ${matiere.id_matiere}`);
                }
            });
        });
        
        // GRAPHIQUE RÉPARTITION PAR NIVEAU D'ÉTUDE (avec données réelles)
        const pieCanvas = document.getElementById('pieChart');
        const pieCtx = pieCanvas.getContext('2d');
        pieCanvas.width = pieCanvas.parentElement.offsetWidth;
        pieCanvas.height = 240;
        
        // Récupérer les données PHP
        const niveauxData = <?php echo $niveaux_json; ?>;
        
        // Couleurs pour le graphique
        const pieColors = ['#4F7CFF', '#8b5cf6', '#10b981', '#f59e0b', '#06b6d4', '#ef4444', '#ec4899', '#14b8a6'];
        
        function drawPieChart() {
            const width = pieCanvas.width;
            const height = pieCanvas.height;
            const centerX = width / 2;
            const centerY = height / 2 - 10;
            const radius = Math.min(width, height) / 2 - 50;
            
            pieCtx.clearRect(0, 0, width, height);
            
            if (niveauxData.length === 0 || (niveauxData.length === 1 && niveauxData[0].nombre_eleves === 0)) {
                pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
                pieCtx.font = '14px sans-serif';
                pieCtx.textAlign = 'center';
                pieCtx.fillText('Aucune donnée disponible', width / 2, height / 2);
                return;
            }
            
            const total = niveauxData.reduce((sum, n) => sum + n.nombre_eleves, 0);
            let currentAngle = -Math.PI / 2;
            
            // Dessiner les parts
            niveauxData.forEach((niveau, i) => {
                const sliceAngle = (niveau.nombre_eleves / total) * Math.PI * 2;
                
                pieCtx.beginPath();
                pieCtx.moveTo(centerX, centerY);
                pieCtx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
                pieCtx.closePath();
                pieCtx.fillStyle = pieColors[i % pieColors.length];
                pieCtx.fill();
                
                // Pourcentage au centre de la part
                const midAngle = currentAngle + sliceAngle / 2;
                const textX = centerX + Math.cos(midAngle) * (radius * 0.7);
                const textY = centerY + Math.sin(midAngle) * (radius * 0.7);
                const percentage = Math.round((niveau.nombre_eleves / total) * 100);
                
                pieCtx.fillStyle = '#ffffff';
                pieCtx.font = 'bold 14px sans-serif';
                pieCtx.textAlign = 'center';
                pieCtx.fillText(`${percentage}%`, textX, textY);
                
                currentAngle += sliceAngle;
            });
            
            // Légende
            const legendX = 20;
            let legendY = height - (Math.min(niveauxData.length, 5) * 22) - 10;
            
            niveauxData.slice(0, 5).forEach((niveau, i) => {
                pieCtx.fillStyle = pieColors[i % pieColors.length];
                pieCtx.fillRect(legendX, legendY + (i * 22), 14, 14);
                
                pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-primary');
                pieCtx.font = '12px sans-serif';
                pieCtx.textAlign = 'left';
                
                // Tronquer le texte si trop long
                let displayText = `${niveau.niveau_etude} (${niveau.nombre_eleves})`;
                if (displayText.length > 25) {
                    displayText = displayText.substring(0, 22) + '...';
                }
                pieCtx.fillText(displayText, legendX + 20, legendY + (i * 22) + 12);
            });
            
            if (niveauxData.length > 5) {
                pieCtx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-secondary');
                pieCtx.font = '11px sans-serif';
                pieCtx.fillText(`+${niveauxData.length - 5} autres...`, legendX, legendY + (5 * 22) + 12);
            }
        }
        
        drawPieChart();
        
        // REDIMENSIONNEMENT DES GRAPHIQUES
        window.addEventListener('resize', () => {
            barCanvas.width = barCanvas.parentElement.offsetWidth;
            pieCanvas.width = pieCanvas.parentElement.offsetWidth;
            
            drawBarChart();
            drawPieChart();
        });
        
        // RESPONSIVE SIDEBAR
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
        
        // MARQUER TOUTES LES NOTIFICATIONS COMME LUES
        const markReadBtn = document.querySelector('.mark-read-btn');
        if (markReadBtn) {
            markReadBtn.addEventListener('click', () => {
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });
                const notificationBadge = document.querySelector('.notification-badge');
                if (notificationBadge) {
                    notificationBadge.textContent = '0';
                }
            });
        }
        
        // FONCTION POUR BLOQUER UN ÉLÈVE
        function bloquerEleve(idEleve) {
            if (confirm('Êtes-vous sûr de vouloir bloquer cet élève ?')) {
                fetch('actions/bloquer_eleve.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id_eleve=' + idEleve + '&action=bloquer'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Élève bloqué avec succès');
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Une erreur est survenue');
                });
            }
        }
        
        // FONCTION POUR DÉBLOQUER UN ÉLÈVE
        function debloquerEleve(idEleve) {
            if (confirm('Êtes-vous sûr de vouloir débloquer cet élève ?')) {
                fetch('actions/bloquer_eleve.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id_eleve=' + idEleve + '&action=debloquer'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Élève débloqué avec succès');
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Une erreur est survenue');
                });
            }
        }
   
    </script>
</body>
</html>