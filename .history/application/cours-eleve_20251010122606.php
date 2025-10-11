
<?php
require_once './config/cheksession.php';

checkUserType('eleve');
// Traitement AJAX pour charger les matières
if (isset($_GET['action']) && $_GET['action'] === 'charger_matieres') {
    header('Content-Type: application/json');
    
    try {
        // Récupérer toutes les matières actives
        $stmt = $pdo->prepare("
            SELECT 
                id_matiere,
                nom_matiere,
                description_matiere,
                coefficient
            FROM matiere 
            WHERE statut = 'active'
            ORDER BY nom_matiere ASC
        ");
        $stmt->execute();
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Classifier les matières par catégorie basé sur les noms dans la BDD
        $categories = [
            'Scientifiques' => [],
            'Littéraires' => [],
            'Économiques' => [],
            'Langues Étrangères' => [],
            'Techniques' => [],
            'Autres' => []
        ];
        
        foreach ($matieres as $matiere) {
            $nom = strtolower($matiere['nom_matiere']);
            $classee = false;
            
            // Matières Scientifiques
            if (strpos($nom, 'mathématique') !== false || 
                strpos($nom, 'physique') !== false || 
                strpos($nom, 'chimie') !== false || 
                strpos($nom, 'svt') !== false || 
                strpos($nom, 'sciences de la vie') !== false ||
                strpos($nom, 'informatique') !== false ||
                strpos($nom, 'sciences de l\'ingénieur') !== false) {
                $categories['Scientifiques'][] = $matiere;
                $classee = true;
            }
            // Matières Littéraires
            elseif (strpos($nom, 'français') !== false || 
                    strpos($nom, 'philosophie') !== false || 
                    strpos($nom, 'histoire') !== false || 
                    strpos($nom, 'géographie') !== false ||
                    strpos($nom, 'éducation civique') !== false) {
                $categories['Littéraires'][] = $matiere;
                $classee = true;
            }
            // Matières Économiques
            elseif (strpos($nom, 'économie') !== false || 
                    strpos($nom, 'gestion') !== false || 
                    strpos($nom, 'droit') !== false || 
                    strpos($nom, 'comptabilité') !== false) {
                $categories['Économiques'][] = $matiere;
                $classee = true;
            }
            // Langues Étrangères
            elseif (strpos($nom, 'anglais') !== false || 
                    strpos($nom, 'espagnol') !== false || 
                    strpos($nom, 'allemand') !== false || 
                    strpos($nom, 'italien') !== false ||
                    strpos($nom, 'chinois') !== false ||
                    strpos($nom, 'arabe') !== false ||
                    strpos($nom, 'portugais') !== false) {
                $categories['Langues Étrangères'][] = $matiere;
                $classee = true;
            }
            // Matières Techniques
            elseif (strpos($nom, 'technologie') !== false || 
                    strpos($nom, 'dessin') !== false || 
                    strpos($nom, 'électrotechnique') !== false || 
                    strpos($nom, 'mécanique') !== false ||
                    strpos($nom, 'sport') !== false) {
                $categories['Techniques'][] = $matiere;
                $classee = true;
            }
            // Autres
            else {
                $categories['Autres'][] = $matiere;
            }
        }
        
        // Supprimer les catégories vides
        foreach ($categories as $key => $value) {
            if (empty($value)) {
                unset($categories[$key]);
            }
        }
        
        echo json_encode([
            'success' => true,
            'matieres' => $categories
        ]);
        exit;
        
    } catch (PDOException $e) {
        error_log("Erreur charger_matieres: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors du chargement des matières: ' . $e->getMessage()
        ]);
        exit;
    }
}

$user = getUserInfo();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Visualisation des Cours</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --bg-primary: #f8f9fa;
            --bg-secondary: #ffffff;
            --bg-sidebar: #ffffff;
            --text-primary: #1a1a1a;
            --text-secondary: #6c757d;
            --border-color: #e9ecef;
            --accent-color: #4F7CFF;
            --accent-hover: #3D6AE8;
            --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --purple-color: #8b5cf6;
        }
        body.dark-mode {
            --bg-primary: #0f0f0f;
            --bg-secondary: #1a1a1a;
            --bg-sidebar: #1a1a1a;
            --text-primary: #ffffff;
            --text-secondary: rgba(255, 255, 255, 0.6);
            --border-color: #2a2a2a;
            --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            padding: 20px;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
            transform: translateX(-100%);
        }
        .sidebar.active {
            transform: translateX(0);
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }
        @media (min-width: 993px) {
            .sidebar {
                transform: translateX(0);
            }
        }
        .logo-container {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        .logo {
            width: 42px;
            height: 42px;
            background: var(--accent-color);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        .logo-text h2 {
            font-size: 20px;
            font-weight: 700;
        }
        .logo-text p {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            margin-bottom: 8px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 15px;
        }
        .menu-item:hover {
            background: var(--bg-primary);
        }
        .menu-item.active {
            background: var(--accent-color);
            color: white;
        }
        .menu-item i {
            width: 22px;
            font-size: 19px;
        }
        .logout-btn {
            color: var(--danger-color);
            margin-top: auto;
        }
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 80px;
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 999;
            transition: all 0.3s ease;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .hamburger {
            display: none;
            font-size: 26px;
            cursor: pointer;
            color: var(--text-primary);
        }
        @media (max-width: 992px) {
            .hamburger {
                display: block;
            }
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .theme-toggle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 18px;
        }
        .theme-toggle:hover {
            border-color: var(--accent-color);
        }
        .notification-btn {
            position: relative;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 18px;
        }
        .notification-btn:hover {
            border-color: var(--accent-color);
        }
        .notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 20px;
            height: 20px;
            background: var(--danger-color);
            border-radius: 50%;
            font-size: 11px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 10px;
            transition: background 0.2s ease;
        }
        .user-profile:hover {
            background: var(--bg-primary);
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-color), var(--purple-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            border: 2px solid var(--bg-secondary);
            box-shadow: 0 2px 8px rgba(79, 124, 255, 0.2);
        }
        .user-info {
            display: flex;
            flex-direction: column;
        }
        .user-name {
            font-size: 14px;
            font-weight: 600;
        }
        .user-role {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .notification-popup {
            display: none;
            position: fixed;
            top: 80px;
            right: 30px;
            width: 380px;
            max-height: 500px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            z-index: 1001;
        }
        .notification-popup.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .notification-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notification-header h3 {
            font-size: 17px;
            font-weight: 700;
        }
        .mark-read-btn {
            font-size: 13px;
            color: var(--accent-color);
            cursor: pointer;
            font-weight: 600;
        }
        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .notification-item {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background 0.2s ease;
            display: flex;
            gap: 14px;
        }
        .notification-item:hover {
            background: var(--bg-primary);
        }
        .notification-item.unread {
            background: rgba(79, 124, 255, 0.05);
        }
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notification-content h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .notification-content p {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }
        .notification-time {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .main-content {
            margin-left: 0;
            margin-top: 80px;
            padding: 20px;
            flex: 1;
            transition: margin-left 0.3s ease;
        }
        @media (min-width: 993px) {
            .main-content {
                margin-left: 280px;
            }
        }
        .page-header {
            margin-bottom: 25px;
        }
        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .page-header p {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .courses-section {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .section-subtitle {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 20px;
        }
        .course-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .course-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }
        .course-card.blue::before { background: #4F7CFF; }
        .course-card.purple::before { background: #8b5cf6; }
        .course-card.green::before { background: #10b981; }
        .course-card.orange::before { background: #f59e0b; }
        .course-card.cyan::before { background: #06b6d4; }
        .course-card.red::before { background: #ef4444; }
        .course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }
        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }
        .course-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .course-teacher {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .course-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }
        .course-icon.blue { background: #4F7CFF; }
        .course-icon.purple { background: #8b5cf6; }
        .course-icon.green { background: #10b981; }
        .course-icon.orange { background: #f59e0b; }
        .course-icon.cyan { background: #06b6d4; }
        .course-icon.red { background: #ef4444; }
        .course-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 16px;
        }
        .course-info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-secondary);
        }
        .course-info-item i {
            width: 18px;
            font-size: 14px;
        }
        .course-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid var(--border-color);
        }
        .course-average {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .course-average strong {
            font-size: 20px;
            color: var(--text-primary);
            margin-left: 6px;
        }
        .course-actions {
            display: flex;
            gap: 8px;
        }
        .course-btn {
            padding: 8px 18px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            color: var(--text-primary);
        }
        .course-btn:hover {
            background: var(--accent-color);
            color: white;
            border-color: var(--accent-color);
        }
        .delete-btn {
            padding: 8px 12px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--danger-color);
        }
        .delete-btn:hover {
            background: var(--danger-color);
            color: white;
            border-color: var(--danger-color);
        }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }
        .overlay.active {
            display: block;
        }
        .prepa-popup, .delete-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            z-index: 1002;
        }
        .delete-popup {
            max-width: 480px;
        }
        .prepa-popup.active, .delete-popup.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        .prepa-header, .delete-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .prepa-header h3, .delete-header h3 {
            font-size: 17px;
            font-weight: 700;
        }
        .prepa-close, .delete-close {
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
        }
        .prepa-content, .delete-content {
            padding: 20px;
            max-height: 60vh;
            overflow-y: auto;
        }
        .delete-content {
            text-align: center;
        }
        .delete-icon-container {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .delete-icon-container i {
            font-size: 40px;
            color: var(--danger-color);
        }
        .delete-content h4 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .delete-content p {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.6;
        }
        .course-name-highlight {
            font-weight: 600;
            color: var(--text-primary);
        }
        .prepa-section {
            margin-bottom: 24px;
        }
        .prepa-section h4 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--accent-color);
        }
        .matieres-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }
        .matiere-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .matiere-item:hover {
            background: var(--bg-primary);
        }
        .matiere-item.selected {
            background: rgba(79, 124, 255, 0.1);
            border-color: var(--accent-color);
        }
        .matiere-checkbox {
            width: 18px;
            height: 18px;
            border: 2px solid var(--border-color);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .matiere-item.selected .matiere-checkbox {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: white;
        }
        .matiere-name {
            font-size: 14px;
            font-weight: 500;
        }
        .prepa-footer, .delete-footer {
            padding: 18px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        .prepa-btn, .delete-popup-btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .prepa-btn-cancel, .cancel-delete-btn {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
        }
        .prepa-btn-cancel:hover, .cancel-delete-btn:hover {
            background: var(--border-color);
        }
        .prepa-btn-submit {
            background: var(--accent-color);
            border: 1px solid var(--accent-color);
            color: white;
        }
        .prepa-btn-submit:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }
        .prepa-btn-submit:disabled {
            background: var(--text-secondary);
            border-color: var(--text-secondary);
            cursor: not-allowed;
        }
        .confirm-delete-btn {
            background: var(--danger-color);
            border: 1px solid var(--danger-color);
            color: white;
        }
        .confirm-delete-btn:hover {
            background: #dc2626;
            border-color: #dc2626;
        }
        @media (max-width: 992px) {
            .main-content {
                padding: 20px 15px;
            }
        }
        @media (max-width: 576px) {
            .header {
                padding: 0 12px;
            }
            .page-header h1 {
                font-size: 22px;
            }
            .header-right {
                gap: 8px;
            }
            .theme-toggle, .notification-btn {
                width: 36px;
                height: 36px;
                font-size: 15px;
            }
            .matieres-grid {
                grid-template-columns: 1fr;
            }
            .course-actions {
                flex-direction: column;
                width: 100%;
            }
            .course-btn, .delete-btn {
                width: 100%;
            }
        }
    </style>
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
              <a href="#" class="menu-item active">
                 <i class="fas fa-book-open"></i>
                <span>Mes matières</span>
            </a>
            <a href="devoirs-eleve.php" class="menu-item">
                <i class="fas fa-pencil"></i>
                <span>Mes devoirs</span>
            </a>
              <a href="emploi-du-temps-eleve.php" class="menu-item">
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
   <?php require_once './comon/header.php'; ?>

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
        </div>
    </div><!-- Popup d'inscription aux classes préparatoires -->

   <!-- Popup d'inscription -->
    <div class="prepa-popup" id="prepaPopup">
        <div class="prepa-popup-content">
            <div class="prepa-header">
                <h3><i class="fas fa-book"></i> Inscription aux Classes Préparatoires</h3>
                <i class="fas fa-times prepa-close" id="prepaClose"></i>
            </div>
            <div class="prepa-content">
                <p>Sélectionnez une ou plusieurs matières pour votre inscription aux classes préparatoires.</p>
                
                <form id="prepaInscriptionForm">
                    <div id="matieresContainer">
                        <div class="loading">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Chargement des matières...</p>
                        </div>
                    </div>
                </form>
            </div>
            <div class="prepa-footer">
                <button type="button" class="prepa-btn prepa-btn-cancel" id="prepaCancel">
                    <i class="fas fa-times"></i> Annuler
                </button>
                <button type="button" class="prepa-btn prepa-btn-submit" id="prepaSubmit" disabled>
                    <i class="fas fa-check"></i> Valider l'inscription
                </button>
            </div>
        </div>
    </div>
<!-- Popup d'erreur -->
<div class="error-popup" id="errorPopup">
    <div class="error-content">
        <i class="fas fa-times-circle error-icon"></i>
        <h3>Erreur</h3>
        <p id="errorMessage">Une erreur est survenue</p>
        <button type="button" class="error-btn" id="errorOk">
            <i class="fas fa-check"></i> OK
        </button>
    </div>
</div>
    <!-- Popup de succès -->
    <div class="success-popup" id="successPopup">
        <div class="success-content">
            <i class="fas fa-check-circle success-icon"></i>
            <h3>Inscription réussie !</h3>
            <p id="successMessage">Vos inscriptions aux matières ont été enregistrées avec succès.</p>
            <p class="redirect-text">
                <i class="fas fa-spinner fa-spin"></i> Redirection vers la page de paiement dans <span id="countdown">2</span>s...
            </p>
        </div>
    </div>
   
    <!-- Popup de confirmation de suppression -->
    <div class="delete-popup" id="deletePopup">
        <div class="delete-header">
            <h3>Confirmer la suppression</h3>
            <i class="fas fa-times delete-close" id="deleteClose"></i>
        </div>
        <div class="delete-content">
            <div class="delete-icon-container">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h4>Supprimer cette matière ?</h4>
            <p>Êtes-vous sûr de vouloir supprimer le cours <span class="course-name-highlight" id="courseToDelete"></span> ? Cette action est irréversible et vous perdrez l'accès à tous les contenus associés.</p>
        </div>
        <div class="delete-footer">
            <button class="delete-popup-btn cancel-delete-btn" id="cancelDelete">Annuler</button>
            <button class="delete-popup-btn confirm-delete-btn" id="confirmDelete">Supprimer</button>
        </div>
    </div>
    
    <main class="main-content" id="mainContent">
       <div class="page-header">
            <h1>📊 Visualisation des cours</h1>
            <p>Vue d'ensemble de vos matières et cours suivis</p>
        </div>
        
        <!-- Section Mes Matières avec bouton d'inscription -->
        <div class="courses-section">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="section-title">📚 Mes matières</h3>
                    <p class="section-subtitle">6 cours cette année</p>
                </div>
                <button id="btnOuvrirPopup" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2">
                    <i class="fas fa-graduation-cap"></i>
                    S'inscrire au prépa
                </button>
            </div>
            <div class="row g-3" id="coursesContainer">
                <div class="col-md-6 col-lg-4" data-course="Mathématiques">
                    <div class="course-card blue">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">Mathématiques</h4>
                                <p class="course-teacher">M. Dubois</p>
                            </div>
                            <div class="course-icon blue">
                                <i class="fas fa-calculator"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Lundi 14h-16h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                          
                            <div class="course-actions">
                              
                                <button class="delete-btn" data-course-name="Mathématiques">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-course="Français">
                    <div class="course-card purple">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">Français</h4>
                                <p class="course-teacher">Mme Martin</p>
                            </div>
                            <div class="course-icon purple">
                                <i class="fas fa-book"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Mardi 10h-12h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                           
                            <div class="course-actions">
                               
                                <button class="delete-btn" data-course-name="Français">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-course="Anglais">
                    <div class="course-card green">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">Anglais</h4>
                                <p class="course-teacher">Mme Johnson</p>
                            </div>
                            <div class="course-icon green">
                                <i class="fas fa-language"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Mercredi 14h-15h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                            
                            <div class="course-actions">
                                <button class="delete-btn" data-course-name="Anglais">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-course="Histoire-Géographie">
                    <div class="course-card orange">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">Histoire-Géographie</h4>
                                <p class="course-teacher">M. Lefebvre</p>
                            </div>
                            <div class="course-icon orange">
                                <i class="fas fa-globe"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Jeudi 9h-11h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                           
                            <div class="course-actions">
                             
                                <button class="delete-btn" data-course-name="Histoire-Géographie">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-course="SVT">
                    <div class="course-card cyan">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">SVT</h4>
                                <p class="course-teacher">Mme Rousseau</p>
                            </div>
                            <div class="course-icon cyan">
                                <i class="fas fa-seedling"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Vendredi 14h-16h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                            
                            <div class="course-actions">
                                <button class="delete-btn" data-course-name="SVT">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-course="Physique-Chimie">
                    <div class="course-card red">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">Physique-Chimie</h4>
                                <p class="course-teacher">M. Bernard</p>
                            </div>
                            <div class="course-icon red">
                                <i class="fas fa-atom"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-users"></i>
                                <span>28 élèves</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-clock"></i>
                                <span>Lundi 10h-12h</span>
                            </div>
                        </div>
                        <div class="course-footer">
                          
                            <div class="course-actions">
                              
                                <button class="delete-btn" data-course-name="Physique-Chimie">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
    const btnOuvrirPopup = document.getElementById('btnOuvrirPopup');
    const prepaPopup = document.getElementById('prepaPopup');
    const prepaClose = document.getElementById('prepaClose');
    const prepaCancel = document.getElementById('prepaCancel');
    const prepaSubmit = document.getElementById('prepaSubmit');
    const matieresContainer = document.getElementById('matieresContainer');
    const successPopup = document.getElementById('successPopup');
    const errorPopup = document.getElementById('errorPopup');
    const overlay = document.getElementById('overlay');
    
    let matieresSelectionnees = new Set();
    
    // Ouvrir le popup
    if (btnOuvrirPopup) {
        btnOuvrirPopup.addEventListener('click', function() {
            prepaPopup.classList.add('active');
            overlay.classList.add('active');
            chargerMatieres();
        });
    }
    
    // Charger les matières
    function chargerMatieres() {
        matieresContainer.innerHTML = `
            <div class="loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement des matières...</p>
            </div>
        `;
        
        fetch('?action=charger_matieres')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Données reçues:', data);
                if (data.success) {
                    afficherMatieres(data.matieres);
                } else {
                    matieresContainer.innerHTML = `
                        <p class="error-message">
                            <i class="fas fa-exclamation-triangle"></i> 
                            ${data.message || 'Erreur lors du chargement'}
                        </p>
                    `;
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                matieresContainer.innerHTML = `
                    <p class="error-message">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Erreur de connexion. Veuillez réessayer.
                    </p>
                `;
            });
    }
    
    // Afficher les matières par catégorie
    function afficherMatieres(matieresByCategorie) {
        matieresContainer.innerHTML = '';
        
        if (Object.keys(matieresByCategorie).length === 0) {
            matieresContainer.innerHTML = `
                <p class="error-message">Aucune matière disponible pour le moment.</p>
            `;
            return;
        }
        
        for (const [categorie, matieres] of Object.entries(matieresByCategorie)) {
            if (matieres.length === 0) continue;
            
            const section = document.createElement('div');
            section.className = 'prepa-section';
            
            const titre = document.createElement('h4');
            titre.innerHTML = `<i class="fas fa-book-open"></i> Matières ${categorie}`;
            section.appendChild(titre);
            
            const grid = document.createElement('div');
            grid.className = 'matieres-grid';
            
            matieres.forEach(matiere => {
                const item = document.createElement('div');
                item.className = 'matiere-item';
                item.dataset.matiereId = matiere.id_matiere;
                
                const description = matiere.description_matiere || '';
                const coefficient = matiere.coefficient ? ` (Coef: ${matiere.coefficient})` : '';
                
                item.innerHTML = `
                    <div class="matiere-checkbox">
                        <i class="fas fa-check"></i>
                    </div>
                    <span class="matiere-name" title="${htmlEscape(description)}">
                        ${htmlEscape(matiere.nom_matiere)}${coefficient}
                    </span>
                `;
                
                item.addEventListener('click', () => toggleMatiere(item, matiere.id_matiere));
                grid.appendChild(item);
            });
            
            section.appendChild(grid);
            matieresContainer.appendChild(section);
        }
    }
    
    // Toggle sélection matière
    function toggleMatiere(element, idMatiere) {
        element.classList.toggle('selected');
        
        if (element.classList.contains('selected')) {
            matieresSelectionnees.add(parseInt(idMatiere));
        } else {
            matieresSelectionnees.delete(parseInt(idMatiere));
        }
        
        // Activer/désactiver le bouton submit
        prepaSubmit.disabled = matieresSelectionnees.size === 0;
        
        console.log('Matières sélectionnées:', Array.from(matieresSelectionnees));
    }
    
    // Soumettre le formulaire d'inscription
    prepaSubmit.addEventListener('click', function() {
        if (matieresSelectionnees.size === 0) {
            afficherErreur('Veuillez sélectionner au moins une matière');
            return;
        }
        
        // Désactiver le bouton et afficher le loader
        prepaSubmit.disabled = true;
        prepaSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription en cours...';
        
        console.log('Envoi des matières:', Array.from(matieresSelectionnees));
        
        fetch('/application de prépas/application/config/inscription.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                matieres: Array.from(matieresSelectionnees)
            })
        })
        .then(response => {
            console.log('Status response:', response.status);
            if (!response.ok) {
                throw new Error('Erreur HTTP: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('Réponse brute:', text);
            try {
                const data = JSON.parse(text);
                console.log('Réponse JSON:', data);
                
                if (data.success) {
                    // Fermer le popup d'inscription
                    prepaPopup.classList.remove('active');
                    
                    // Afficher le popup de succès
                    afficherSucces(data.message);
                    
                } else {
                    // Afficher le popup d'erreur
                    afficherErreur(data.message || 'Erreur lors de l\'inscription');
                    prepaSubmit.disabled = false;
                    prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
                }
            } catch (e) {
                console.error('Erreur parsing JSON:', e);
                afficherErreur('Erreur: réponse invalide du serveur');
                prepaSubmit.disabled = false;
                prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
            }
        })
        .catch(error => {
            console.error('Erreur fetch:', error);
            afficherErreur('Erreur de connexion. Veuillez réessayer.');
            prepaSubmit.disabled = false;
            prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
        });
    });
    
    // Fonction pour afficher le popup de succès
    function afficherSucces(message) {
        if (successPopup) {
            document.getElementById('successMessage').textContent = message;
            successPopup.classList.add('active');
            overlay.classList.add('active');
            
            // Compte à rebours et redirection
            let secondes = 3;
            const countdownElement = document.getElementById('countdown');
            
            if (countdownElement) {
                const interval = setInterval(() => {
                    secondes--;
                    countdownElement.textContent = secondes;
                    
                    if (secondes <= 0) {
                        clearInterval(interval);
                        window.location.href = '/application de prépas/application/paiement.php';
                    }
                }, 1000);
            }
        }
    }
    
    // Fonction pour afficher le popup d'erreur
    function afficherErreur(message) {
        if (errorPopup) {
            document.getElementById('errorMessage').textContent = message;
            errorPopup.classList.add('active');
            overlay.classList.add('active');
        }
    }
    
    // Fermer le popup d'erreur
    const errorClose = document.getElementById('errorClose');
    const errorOk = document.getElementById('errorOk');
    
    if (errorClose) {
        errorClose.addEventListener('click', function() {
            errorPopup.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
    
    if (errorOk) {
        errorOk.addEventListener('click', function() {
            errorPopup.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
    
    // Fermer l'erreur en cliquant à l'extérieur
    if (errorPopup) {
        errorPopup.addEventListener('click', function(e) {
            if (e.target === errorPopup) {
                errorPopup.classList.remove('active');
                overlay.classList.remove('active');
            }
        });
    }
    
    // Fermer le popup d'inscription
    prepaClose.addEventListener('click', fermerPopup);
    prepaCancel.addEventListener('click', fermerPopup);
    
    // Fermer en cliquant à l'extérieur
    prepaPopup.addEventListener('click', function(e) {
        if (e.target === prepaPopup) {
            fermerPopup();
        }
    });
    
    function fermerPopup() {
        prepaPopup.classList.remove('active');
        overlay.classList.remove('active');
        matieresSelectionnees.clear();
        prepaSubmit.disabled = true;
        prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
        
        // Réinitialiser les sélections visuelles
        document.querySelectorAll('.matiere-item.selected').forEach(item => {
            item.classList.remove('selected');
        });
    }
    
    // Fonction helper pour échapper HTML
    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
    
    // ===== RESTE DU CODE (Theme, Hamburger, etc.) =====
    
    // Theme Toggle
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    if (currentTheme === 'dark') {
        body.classList.add('dark-mode');
        if (themeIcon) themeIcon.className = 'fas fa-sun';
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                if (themeIcon) themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            } else {
                if (themeIcon) themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            }
        });
    }
    
    // Hamburger Menu
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.getElementById('sidebar');
    
    if (hamburger && sidebar) {
        hamburger.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', () => {
            if (sidebar) sidebar.classList.remove('active');
            overlay.classList.remove('active');
            const notificationPopup = document.getElementById('notificationPopup');
            if (notificationPopup) notificationPopup.classList.remove('active');
            if (prepaPopup) prepaPopup.classList.remove('active');
            const deletePopup = document.getElementById('deletePopup');
            if (deletePopup) deletePopup.classList.remove('active');
        });
    }
    
    // Notification Popup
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
    
    // Mark notifications as read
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
    
    // Gestion de la suppression des cours
    const deletePopup = document.getElementById('deletePopup');
    const deleteClose = document.getElementById('deleteClose');
    const cancelDeleteBtn = document.getElementById('cancelDelete');
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    const courseToDeleteSpan = document.getElementById('courseToDelete');
    let currentCourseToDelete = null;
    
    const deleteButtons = document.querySelectorAll('.delete-btn');
    
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const courseName = btn.getAttribute('data-course-name');
            currentCourseToDelete = courseName;
            if (courseToDeleteSpan) courseToDeleteSpan.textContent = courseName;
            if (deletePopup) {
                deletePopup.classList.add('active');
                overlay.classList.add('active');
            }
        });
    });
    
    if (deleteClose) {
        deleteClose.addEventListener('click', () => {
            deletePopup.classList.remove('active');
            overlay.classList.remove('active');
            currentCourseToDelete = null;
        });
    }
    
    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', () => {
            deletePopup.classList.remove('active');
            overlay.classList.remove('active');
            currentCourseToDelete = null;
        });
    }
    
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', () => {
            if (currentCourseToDelete) {
                const courseCard = document.querySelector(`[data-course="${currentCourseToDelete}"]`);
                if (courseCard) {
                    courseCard.style.opacity = '0';
                    courseCard.style.transform = 'scale(0.9)';
                    courseCard.style.transition = 'all 0.3s ease';
                    
                    setTimeout(() => {
                        courseCard.remove();
                        
                        const remainingCourses = document.querySelectorAll('#coursesContainer > div').length;
                        const subtitle = document.querySelector('.section-subtitle');
                        if (subtitle) subtitle.textContent = `${remainingCourses} cours cette année`;
                        
                        afficherSucces(`Le cours "${currentCourseToDelete}" a été supprimé avec succès.`);
                    }, 300);
                }
                
                deletePopup.classList.remove('active');
                overlay.classList.remove('active');
                currentCourseToDelete = null;
            }
        });
    }
});
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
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
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        hamburger.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            notificationPopup.classList.remove('active');
            prepaPopup.classList.remove('active');
            deletePopup.classList.remove('active');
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
        
        // Inscription Prépa Popup
        const inscriptionPrepaBtn = document.getElementById('inscriptionPrepa');
        const prepaPopup = document.getElementById('prepaPopup');
        const prepaClose = document.getElementById('prepaClose');
        const prepaCancel = document.getElementById('prepaCancel');
        const prepaSubmit = document.getElementById('prepaSubmit');
        
        inscriptionPrepaBtn.addEventListener('click', () => {
            prepaPopup.classList.add('active');
            overlay.classList.add('active');
        });
        
        prepaClose.addEventListener('click', () => {
            prepaPopup.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        prepaCancel.addEventListener('click', () => {
            prepaPopup.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        // Gestion de la sélection des matières
        const matiereItems = document.querySelectorAll('.matiere-item');
        let selectedMatieres = [];
        
        matiereItems.forEach(item => {
            item.addEventListener('click', () => {
                const matiere = item.getAttribute('data-matiere');
                
                if (item.classList.contains('selected')) {
                    item.classList.remove('selected');
                    selectedMatieres = selectedMatieres.filter(m => m !== matiere);
                } else {
                    item.classList.add('selected');
                    selectedMatieres.push(matiere);
                }
                
                prepaSubmit.disabled = selectedMatieres.length === 0;
            });
        });
        
        // Validation de l'inscription
        prepaSubmit.addEventListener('click', () => {
            if (selectedMatieres.length > 0) {
                alert(`Inscription réussie aux matières suivantes : ${selectedMatieres.join(', ')}`);
                prepaPopup.classList.remove('active');
                overlay.classList.remove('active');
                
                matiereItems.forEach(item => {
                    item.classList.remove('selected');
                });
                selectedMatieres = [];
                prepaSubmit.disabled = true;
            }
        });
        
        // Mark notifications as read
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });
        
        // Gestion de la suppression des cours
        const deletePopup = document.getElementById('deletePopup');
        const deleteClose = document.getElementById('deleteClose');
        const cancelDeleteBtn = document.getElementById('cancelDelete');
        const confirmDeleteBtn = document.getElementById('confirmDelete');
        const courseToDeleteSpan = document.getElementById('courseToDelete');
        let currentCourseToDelete = null;
        
        // Ajouter des écouteurs sur tous les boutons supprimer
        const deleteButtons = document.querySelectorAll('.delete-btn');
        
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const courseName = btn.getAttribute('data-course-name');
                currentCourseToDelete = courseName;
                courseToDeleteSpan.textContent = courseName;
                deletePopup.classList.add('active');
                overlay.classList.add('active');
            });
        });
        
        // Fermer le popup de suppression
        deleteClose.addEventListener('click', () => {
            deletePopup.classList.remove('active');
            overlay.classList.remove('active');
            currentCourseToDelete = null;
        });
        
        cancelDeleteBtn.addEventListener('click', () => {
            deletePopup.classList.remove('active');
            overlay.classList.remove('active');
            currentCourseToDelete = null;
        });
        
        // Confirmer la suppression
        confirmDeleteBtn.addEventListener('click', () => {
            if (currentCourseToDelete) {
                // Trouver et supprimer la carte du cours
                const courseCard = document.querySelector(`[data-course="${currentCourseToDelete}"]`);
                if (courseCard) {
                    courseCard.style.opacity = '0';
                    courseCard.style.transform = 'scale(0.9)';
                    courseCard.style.transition = 'all 0.3s ease';
                    
                    setTimeout(() => {
                        courseCard.remove();
                        
                        // Mettre à jour le nombre de cours
                        const remainingCourses = document.querySelectorAll('#coursesContainer > div').length;
                        document.querySelector('.section-subtitle').textContent = `${remainingCourses} cours cette année`;
                        
                        // Afficher un message de succès
                        alert(`Le cours "${currentCourseToDelete}" a été supprimé avec succès.`);
                    }, 300);
                }
                
                deletePopup.classList.remove('active');
                overlay.classList.remove('active');
                currentCourseToDelete = null;
            }
        });
    </script>
</body>
</html>