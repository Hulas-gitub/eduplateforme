<?php
require_once './config/cheksession.php';

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Tableau de bord Analytique</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
            transform: translateX(0);
        }
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        .sidebar.active {
            transform: translateX(0);
        }
        @media (max-width: 992px) {
            .sidebar {
                left: 0;
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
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
        .header.full-width {
            left: 0;
            width: 100%;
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
        .search-bar {
            width: 450px;
            position: relative;
        }
        .search-bar input {
            width: 100%;
            padding: 12px 18px 12px 45px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 15px;
        }
        .search-bar i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 16px;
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
        @media (max-width: 768px) {
            .notification-popup {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                right: auto;
                width: 90%;
                max-width: 380px;
                max-height: 70vh;
            }
        }
        @media (max-width: 576px) {
            .notification-popup {
                width: 95%;
                max-height: 80vh;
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
            margin-left: 280px;
            margin-top: 80px;
            padding: 20px;
            flex: 1;
            transition: margin-left 0.3s ease;
        }
        .main-content.full-width {
            margin-left: 0;
            width: 100%;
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
        .stat-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card.card-blue {
            background: linear-gradient(135deg, rgba(79, 124, 255, 0.1), rgba(79, 124, 255, 0.05));
            border-color: rgba(79, 124, 255, 0.2);
        }
        .stat-card.card-purple {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.1), rgba(139, 92, 246, 0.05));
            border-color: rgba(139, 92, 246, 0.2);
        }
        .stat-card.card-green {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
            border-color: rgba(16, 185, 129, 0.2);
        }
        .stat-card.card-yellow {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.05));
            border-color: rgba(245, 158, 11, 0.2);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .stat-card.card-blue::before {
            background: #4F7CFF;
        }
        .stat-card.card-purple::before {
            background: #8b5cf6;
        }
        .stat-card.card-green::before {
            background: #10b981;
        }
        .stat-card.card-yellow::before {
            background: #f59e0b;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }
        .stat-card:hover::before {
            opacity: 1;
        }
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .stat-title {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 600;
        }
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }
        .stat-trend {
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }
        .trend-up {
            color: var(--success-color);
        }
        .trend-down {
            color: var(--danger-color);
        }
        .chart-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
        }
        .chart-header {
            margin-bottom: 20px;
        }
        .chart-header h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .chart-header p {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .chart-canvas {
            height: 240px;
            position: relative;
        }
        .table-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .table {
            width: 100%;
            margin-bottom: 0;
        }
        .table thead th {
            border-bottom: 2px solid var(--border-color);
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .table tbody td {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
            vertical-align: middle;
        }
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        .table tbody tr:hover {
            background: var(--bg-primary);
        }
        .footer {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
            padding: 30px 20px 20px;
            margin-left: 280px;
            margin-top: auto;
            transition: margin-left 0.3s ease;
        }
        .footer.full-width {
            margin-left: 0;
            width: 100%;
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 20px;
        }
        .footer-section h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 14px;
        }
        .footer-links {
            list-style: none;
            padding: 0;
        }
        .footer-links li {
            margin-bottom: 10px;
        }
        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 13px;
            transition: color 0.2s ease;
        }
        .footer-links a:hover {
            color: var(--accent-color);
        }
        .social-links {
            display: flex;
            gap: 10px;
            margin-top: 12px;
        }
        .social-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
            transition: all 0.2s ease;
            font-size: 15px;
        }
        .social-icon:hover {
            background: var(--accent-color);
            color: white;
            transform: translateY(-2px);
        }
        .footer-bottom {
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: var(--text-secondary);
        }
        .footer-bottom-links {
            display: flex;
            gap: 16px;
        }
        .footer-bottom-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .footer-bottom-links a:hover {
            color: var(--accent-color);
        }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }
        .overlay.active {
            display: block;
        }
        @media (max-width: 992px) {
            .hamburger {
                display: block;
            }
            .search-bar {
                width: 100%;
                max-width: 250px;
            }
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }
            .footer {
                margin-left: 0;
                padding: 25px 15px 20px;
            }
            .footer-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .footer-bottom {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }
            .footer-bottom-links {
                flex-direction: column;
                gap: 10px;
            }
        }
        @media (max-width: 576px) {
            .header {
                padding: 0 12px;
            }
            .search-bar {
                display: none;
            }
            .page-header h1 {
                font-size: 22px;
            }
            .stat-value {
                font-size: 28px;
            }
            .header-right {
                gap: 8px;
            }
            .theme-toggle, .notification-btn {
                width: 36px;
                height: 36px;
                font-size: 15px;
            }
        }
   
   </style>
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
            <a href="cours-prof.html" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes Matières</span>
            </a>
            <a href="devoir-prof.html" class="menu-item">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes devoirs</span>
            </a>
              <a href="emploi-du-temps-prof.html" class="menu-item">
                <i class="fas fa-credit-card"></i>
                <span>Emploi du temps</span>
            </a>
            <a href="profile.html" class="menu-item">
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
    <header class="header" id="header">
        <div class="header-left">
            <i class="fas fa-bars hamburger d-md-none" id="hamburger"></i>
            
        </div>
        <div class="header-right">
            <div class="theme-toggle" id="themeToggle">
                <i class="fas fa-moon" id="themeIcon"></i>
            </div>
            <div class="notification-btn" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">5</span>
            </div>
            <div class="user-profile">
                <div class="user-avatar">JD</div>
                <div class="user-info d-none d-md-block">
                    <div class="user-name">Jean Dupont</div>
                    <div class="user-role">Terminale S</div>
                </div>
            </div>
        </div>
    </header>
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