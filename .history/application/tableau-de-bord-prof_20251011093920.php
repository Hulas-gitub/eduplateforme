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
    </div>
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
                    <div class="stat-value">1247</div>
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
                    <div class="stat-value">4</div>
                    <div class="stat-trend">
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card card-green">
                    <div class="stat-header">
                        <span class="stat-title">NOMBRE COURS CRÉÉS</span>
                        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">
                            <i class="fas fa-trophy"></i>
                        </div>
                    </div>
                    <div class="stat-value">10</div>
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
                            <i class="fas fa-credit-card"></i>
                        </div>
                    </div>
                    <div class="stat-value">8</div>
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
                        <h3>Progression Moyenne</h3>
                        <p>Évolution des notes par matière ce trimestre</p>
                    </div>
                    <div class="chart-canvas">
                        <canvas id="attendanceChart"></canvas>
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
                            
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #4F7CFF, #8b5cf6); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                        MD
                                    </div>
                                    <div>
                                        <strong>Marie Dupont</strong>
                                        <div style="font-size: 12px; color: var(--text-secondary);">Né(e) le 15/03/2006</div>
                                    </div>
                                </div>
                            </td>
                            <td>marie.dupont@example.com</td>
                            <td>06 12 34 56 78</td>
                            <td><span style="padding: 4px 12px; background: rgba(79, 124, 255, 0.1); color: #4F7CFF; border-radius: 6px; font-size: 13px; font-weight: 600;">Terminale S</span></td>
    
                        </tr>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #06b6d4); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                        PM
                                    </div>
                                    <div>
                                        <strong>Pierre Martin</strong>
                                        <div style="font-size: 12px; color: var(--text-secondary);">Né(e) le 22/07/2006</div>
                                    </div>
                                </div>
                            </td>
                            <td>pierre.martin@example.com</td>
                            <td>06 23 45 67 89</td>
                            <td><span style="padding: 4px 12px; background: rgba(139, 92, 246, 0.1); color: #8b5cf6; border-radius: 6px; font-size: 13px; font-weight: 600;">Terminale L</span></td>
                        </tr>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b, #ef4444); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                        SB
                                    </div>
                                    <div>
                                        <strong>Sophie Bernard</strong>
                                        <div style="font-size: 12px; color: var(--text-secondary);">Né(e) le 08/11/2006</div>
                                    </div>
                                </div>
                            </td>
                            <td>sophie.bernard@example.com</td>
                            <td>06 34 56 78 90</td>
                            <td><span style="padding: 4px 12px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 6px; font-size: 13px; font-weight: 600;">Terminale ES</span></td>
                        </tr>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #06b6d4, #4F7CFF); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                        LD
                                    </div>
                                    <div>
                                        <strong>Lucas Dubois</strong>
                                        <div style="font-size: 12px; color: var(--text-secondary);">Né(e) le 30/05/2006</div>
                                    </div>
                                </div>
                            </td>
                            <td>lucas.dubois@example.com</td>
                            <td>06 45 67 89 01</td>
                            <td><span style="padding: 4px 12px; background: rgba(79, 124, 255, 0.1); color: #4F7CFF; border-radius: 6px; font-size: 13px; font-weight: 600;">Terminale S</span></td>
                       </tr>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #8b5cf6, #ef4444); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                        EP
                                    </div>
                                    <div>
                                        <strong>Emma Petit</strong>
                                        <div style="font-size: 12px; color: var(--text-secondary);">Né(e) le 12/09/2006</div>
                                    </div>
                                </div>
                            </td>
                            <td>emma.petit@example.com</td>
                            <td>06 56 78 90 12</td>
                            <td><span style="padding: 4px 12px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-radius: 6px; font-size: 13px; font-weight: 600;">Première S</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <!-- Footer -->
    <footer class="footer" id="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>À Propos</h3>
                <p style="color: var(--text-secondary); font-size: 13px; line-height: 1.6; margin-top: 10px;">
                    EduPlatform est votre plateforme de cours de soutien pour élèves du second cycle.
                    Tous niveaux, toutes filières, tous objectifs.
                </p>
                <div class="social-links">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Liens Utiles</h3>
                <ul class="footer-links">
                    <li><a href="#">Nos Matières</a></li>
                    <li><a href="#">Planning des Cours</a></li>
                    <li><a href="#">Nos Professeurs</a></li>
                    <li><a href="#">Tarifs</a></li>
                    <li><a href="#">FAQ</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul class="footer-links">
                    <li><a href="#">Centre d'Aide</a></li>
                    <li><a href="#">Nous Contacter</a></li>
                    <li><a href="#">Modalités de Paiement</a></li>
                    <li><a href="#">Remboursement</a></li>
                    <li><a href="#">Politique de Confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <ul class="footer-links">
                    <li><i class="fas fa-envelope" style="margin-right: 6px; color: var(--accent-color);"></i> contact@eduplatform.com</li>
                    <li><i class="fas fa-phone" style="margin-right: 6px; color: var(--accent-color);"></i> +241 01 23 45 67</li>
                    <li><i class="fas fa-map-marker-alt" style="margin-right: 6px; color: var(--accent-color);"></i> Libreville, Gabon</li>
                </ul>
                <div style="margin-top: 12px;">
                    <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 6px;">Méthodes de paiement acceptées :</p>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #FF6B35;">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #003087;">
                            <i class="fab fa-cc-paypal"></i>
                        </div>
                        <div style="width: 40px; height: 26px; background: var(--bg-primary); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #1A1F71;">
                            <i class="fab fa-cc-visa"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div>© 2025 EduPlatform. Tous droits réservés.</div>
            <div class="footer-bottom-links">
                <a href="#">Mentions Légales</a>
                <a href="#">Conditions d'Utilisation</a>
                <a href="#">Politique de Cookies</a>
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        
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
        const attendance = [12.5, 13.2, 14.8, 14.1, 15.3, 15.8];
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
                const value = (20 - (i * 4)).toFixed(1);
                const y = padding + (chartHeight / 5) * i;
                attendanceCtx.fillText(value + '/20', padding- 10, y + 4);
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
                const y = height - padding - ((value / 20) * chartHeight);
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
                const y = height - padding - ((value / 20) * chartHeight);
                if (i === 0) {
                    attendanceCtx.moveTo(x, y);
                } else {
                    attendanceCtx.lineTo(x, y);
                }
            });
            attendanceCtx.stroke();
            attendance.forEach((value, i) => {
                const x = padding + (chartWidth / (attendance.length - 1)) * i;
                const y = height - padding - ((value / 20) * chartHeight);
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
   
    </script>
</body>
</html>