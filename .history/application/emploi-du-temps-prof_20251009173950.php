<?php
require_once './config/cheksession.php';

checkUserType('professeur');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Emploi du Temps</title>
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
            --break-color: #fef3c7;

            --math-color: #4F7CFF;
            --physique-color: #ef4444;
            --francais-color: #8b5cf6;
            --chimie-color: #06b6d4;
            --philo-color: #ec4899;
            --histoire-color: #f59e0b;
            --anglais-color: #10b981;
            --svt-color: #7c3aed;
            --informatique-color: #f97316;
            --espagnol-color: #ea580c;
        }

        body.dark-mode {
            --bg-primary: #0f0f0f;
            --bg-secondary: #1a1a1a;
            --bg-sidebar: #1a1a1a;
            --text-primary: #ffffff;
            --text-secondary: rgba(255, 255, 255, 0.7);
            --border-color: #2a2a2a;
            --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            --break-color: #422006;

            --math-color: #60a5fa;
            --physique-color: #f87171;
            --francais-color: #a78bfa;
            --chimie-color: #34d399;
            --philo-color: #f472b6;
            --histoire-color: #fbbf24;
            --anglais-color: #34d399;
            --svt-color: #a855f7;
            --informatique-color: #fb923c;
            --espagnol-color: #f97316;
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
        }

        @media (min-width: 992px) {
            .sidebar {
                transform: translateX(0);
            }
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .logo {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--accent-color), var(--accent-hover));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .logo-text h2 {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
            color: var(--text-primary);
        }

        .logo-text p {
            font-size: 12px;
            margin: 0;
            color: var(--text-secondary);
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            margin-bottom: 8px;
            border-radius: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .menu-item:hover {
            background: var(--bg-primary);
            color: var(--accent-color);
        }

        .menu-item.active {
            background: var(--accent-color);
            color: white;
        }

        .menu-item i {
            width: 20px;
            text-align: center;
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

        @media (min-width: 992px) {
            .header {
                left: 280px;
                width: calc(100% - 280px);
            }
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .hamburger {
            font-size: 24px;
            cursor: pointer;
            color: var(--text-primary);
        }

        @media (min-width: 992px) {
            .hamburger {
                display: none;
            }
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .theme-toggle, .notification-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-primary);
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .theme-toggle:hover, .notification-btn:hover {
            background: var(--accent-color);
            color: white;
        }

        .notification-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: var(--danger-color);
            color: white;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
            color: var(--text-primary);
        }

        .user-role {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .main-content {
            margin-top: 80px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        @media (min-width: 992px) {
            .main-content {
                margin-left: 280px;
            }
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .calendar-container {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            overflow-x: auto;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .calendar-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .calendar-nav {
            display: flex;
            gap: 10px;
        }

        .calendar-nav-btn {
            padding: 8px 16px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .calendar-nav-btn:hover {
            background: var(--accent-color);
            color: white;
            border-color: var(--accent-color);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: 80px repeat(7, 1fr);
            gap: 0;
            background: var(--border-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
            min-width: 1100px;
        }

        .calendar-cell {
            background: var(--bg-secondary);
            padding: 0;
            min-height: 60px;
            position: relative;
            border-right: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
        }

        .calendar-cell:nth-child(8n) {
            border-right: none;
        }

        .calendar-header-cell {
            background: var(--bg-primary);
            font-weight: 700;
            text-align: center;
            padding: 15px 10px;
            color: var(--text-primary);
            border-right: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
        }

        .calendar-header-cell:nth-child(8n) {
            border-right: none;
        }

        .calendar-time-cell {
            background: var(--bg-primary);
            font-weight: 600;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: var(--text-secondary);
            min-height: 60px;
        }

        .weekend-cell {
            background: rgba(0, 0, 0, 0.03);
        }

        body.dark-mode .weekend-cell {
            background: rgba(255, 255, 255, 0.03);
        }

        .lunch-break-cell {
            background: var(--break-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: var(--warning-color);
            font-style: italic;
            grid-column: span 1;
        }

        .day-name {
            font-size: 16px;
            margin-bottom: 4px;
            color: var(--text-primary);
        }

        .day-date {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .course-block {
            position: absolute;
            left: 4px;
            right: 4px;
            top: 4px;
            border-radius: 6px;
            padding: 8px;
            color: white;
            font-size: 13px;
            font-weight: 600;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .course-block:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 20;
        }

        .course-name {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .course-level {
            font-size: 11px;
            opacity: 0.95;
            display: flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 2px;
            background: rgba(255, 255, 255, 0.2);
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
        }

        .course-room {
            font-size: 11px;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 4px;
        }

        .course-math { background: var(--math-color); }
        .course-physique { background: var(--physique-color); }
        .course-francais { background: var(--francais-color); }
        .course-chimie { background: var(--chimie-color); }

        .mobile-schedule {
            display: none;
        }

        .mobile-day-card {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 18px;
            box-shadow: var(--card-shadow);
        }

        .mobile-day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 2px solid var(--border-color);
        }

        .mobile-day-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .mobile-day-date {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .mobile-period-section {
            margin-bottom: 20px;
        }

        .mobile-period-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 12px;
            padding: 8px 12px;
            background: var(--bg-secondary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .mobile-course-item {
            background: var(--bg-secondary);
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            border-left: 4px solid;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .mobile-course-item:last-child {
            margin-bottom: 0;
        }

        .mobile-course-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .mobile-course-time {
            background: var(--bg-primary);
            padding: 8px 12px;
            border-radius: 8px;
            min-width: 100px;
            text-align: center;
        }

        .mobile-time-range {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .mobile-course-subject {
            flex: 1;
        }

        .mobile-subject-name {
            font-size: 17px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 2px;
        }

        .mobile-course-details {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding-left: 12px;
        }

        .mobile-detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .mobile-detail-item i {
            width: 16px;
            font-size: 14px;
        }

        .mobile-level-badge {
            display: inline-block;
            background: var(--accent-color);
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        .mobile-no-courses {
            text-align: center;
            padding: 30px 20px;
            color: var(--text-secondary);
        }

        .mobile-no-courses i {
            font-size: 40px;
            margin-bottom: 12px;
            opacity: 0.3;
        }

        .mobile-course-item.course-math { border-left-color: var(--math-color); }
        .mobile-course-item.course-physique { border-left-color: var(--physique-color); }
        .mobile-course-item.course-francais { border-left-color: var(--francais-color); }
        .mobile-course-item.course-chimie { border-left-color: var(--chimie-color); }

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

        .course-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            z-index: 1002;
            width: 90%;
            max-width: 400px;
            animation: slideIn 0.3s ease;
            color: var(--text-primary);
        }

        .course-popup.active {
            display: block;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .course-popup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .course-popup-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .course-popup-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
        }

        .course-popup-content {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .course-popup-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .course-popup-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
        }

        .course-popup-info {
            flex: 1;
        }

        .course-popup-label {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 2px;
        }

        .course-popup-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .footer {
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
            padding: 40px 30px 20px;
            margin-top: 60px;
        }

        @media (min-width: 992px) {
            .footer {
                margin-left: 280px;
            }
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .footer-section h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-primary);
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 8px;
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .footer-links a:hover {
            color: var(--accent-color);
        }

        .social-links {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .social-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .social-icon:hover {
            background: var(--accent-color);
            color: white;
        }

        .footer-bottom {
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .footer-bottom-links {
            display: flex;
            gap: 20px;
        }

        .footer-bottom-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .footer-bottom-links a:hover {
            color: var(--accent-color);
        }

        @media (max-width: 991px) {
            .calendar-grid {
                display: none !important;
            }
            .mobile-schedule {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .calendar-nav {
                width: 100%;
            }
            .calendar-nav-btn {
                flex: 1;
                font-size: 13px;
                padding: 10px 8px;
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
            <a href="tableau-de-bord-prof.html" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="cours-prof.html" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes matières</span>
            </a>
            <a href="devoir-prof.html" class="menu-item">
                <i class="fas fa-pencil"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-calendar-alt"></i>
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
    <header class="header" id="header">
        <div class="header-left">
            <i class="fas fa-bars hamburger" id="hamburger"></i>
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
                    <div class="user-role">Professeur</div>
                </div>
            </div>
        </div>
    </header>

    <div class="course-popup" id="coursePopup">
        <div class="course-popup-header">
            <div class="course-popup-title" id="popupCourseTitle">Détails du cours</div>
            <button class="course-popup-close" id="popupClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="course-popup-content">
            <div class="course-popup-item">
                <div class="course-popup-icon" id="popupCourseIcon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Matière</div>
                    <div class="course-popup-value" id="popupCourseName">Mathématiques</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #8b5cf6;">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Niveau</div>
                    <div class="course-popup-value" id="popupCourseLevel">Terminale S</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #10b981;">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Salle</div>
                    <div class="course-popup-value" id="popupCourseRoom">B204</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #f59e0b;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Durée</div>
                    <div class="course-popup-value" id="popupCourseDuration">2 heures</div>
                </div>
            </div>
            <div class="course-popup-item">
                <div class="course-popup-icon" style="background: #ef4444;">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="course-popup-info">
                    <div class="course-popup-label">Heure</div>
                    <div class="course-popup-value" id="popupCourseTime">8h00 - 10h00</div>
                </div>
            </div>
        </div>
    </div>

    <main class="main-content" id="mainContent">
        <div class="page-header">
            <h1>📅 Mon Emploi du Temps</h1>
            <p>Consultez votre emploi du temps de la semaine</p>
        </div>

        <div class="calendar-container">
            <div class="calendar-header">
                <div class="calendar-title" id="weekTitle">Semaine du 29 sept. - 5 oct. 2025</div>
                <div class="calendar-nav">
                    <button class="calendar-nav-btn" id="prevWeek">
                        <i class="fas fa-chevron-left"></i> Précédent
                    </button>
                    <button class="calendar-nav-btn" id="currentWeek">Aujourd'hui</button>
                    <button class="calendar-nav-btn" id="nextWeek">
                        Suivant <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="calendar-grid" id="calendarGrid"></div>
            <div class="mobile-schedule" id="mobileSchedule"></div>
        </div>
    </main>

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
        const coursesData = [
            { id: 1, name: 'Mathématiques', level: 'Terminale S', room: 'B204', day: 0, startHour: 8, duration: 2, color: 'math' },
            { id: 2, name: 'Physique', level: 'Première S', room: 'D201', day: 0, startHour: 10, duration: 2, color: 'physique' },
            { id: 3, name: 'Mathématiques', level: 'Seconde', room: 'B105', day: 0, startHour: 14, duration: 2, color: 'math' },
            { id: 4, name: 'Chimie', level: 'Terminale S', room: 'C301', day: 0, startHour: 16, duration: 2, color: 'chimie' },
            { id: 5, name: 'Physique', level: 'Terminale S', room: 'D201', day: 1, startHour: 8, duration: 2, color: 'physique' },
            { id: 6, name: 'Chimie', level: 'Première S', room: 'C301', day: 1, startHour: 10, duration: 2, color: 'chimie' },
            { id: 7, name: 'Mathématiques', level: 'Première S', room: 'B204', day: 1, startHour: 14, duration: 2, color: 'math' },
            { id: 8, name: 'Physique', level: 'Seconde', room: 'D201', day: 2, startHour: 8, duration: 2, color: 'physique' },
            { id: 9, name: 'Mathématiques', level: 'Terminale S', room: 'B204', day: 2, startHour: 10, duration: 2, color: 'math' },
            { id: 10, name: 'Chimie', level: 'Seconde', room: 'C301', day: 2, startHour: 14, duration: 2, color: 'chimie' },
            { id: 11, name: 'Mathématiques', level: 'Terminale S', room: 'B204', day: 3, startHour: 8, duration: 2, color: 'math' },
            { id: 12, name: 'Physique', level: 'Première S', room: 'D201', day: 3, startHour: 10, duration: 2, color: 'physique' },
            { id: 13, name: 'Chimie', level: 'Terminale S', room: 'C301', day: 3, startHour: 14, duration: 2, color: 'chimie' },
            { id: 14, name: 'Physique', level: 'Terminale S', room: 'D201', day: 4, startHour: 8, duration: 2, color: 'physique' },
            { id: 15, name: 'Mathématiques', level: 'Première S', room: 'B204', day: 4, startHour: 10, duration: 2, color: 'math' },
            { id: 16, name: 'Chimie', level: 'Seconde', room: 'C301', day: 4, startHour: 14, duration: 2, color: 'chimie' },
            { id: 17, name: 'Mathématiques', level: 'Seconde', room: 'B204', day: 4, startHour: 16, duration: 2, color: 'math' }
        ];

        const CALENDAR_CONFIG = {
            days: ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'],
            hours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18],
            months: ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
            cellHeight: 60
        };

        let currentWeekOffset = 0;

        function getWeekDates(offset = 0) {
            const today = new Date();
            const currentDay = today.getDay();
            const diff = currentDay === 0 ? -6 : 1 - currentDay;
            const monday = new Date(today);
            monday.setDate(today.getDate() + diff + (offset * 7));
            const weekDates = [];
            for (let i = 0; i < 7; i++) {
                const date = new Date(monday);
                date.setDate(monday.getDate() + i);
                weekDates.push(date);
            }
            return weekDates;
        }

        function formatDate(date) {
            const day = date.getDate();
            const month = CALENDAR_CONFIG.months[date.getMonth()];
            return `${day} ${month}`;
        }

        function createCourseBlock(course) {
            const courseBlock = document.createElement('div');
            courseBlock.className = `course-block course-${course.color}`;
            const height = course.duration * CALENDAR_CONFIG.cellHeight - 8;
            courseBlock.style.height = `${height}px`;
            courseBlock.innerHTML = `
                <div class="course-name">${course.name}</div>
                <div class="course-level"><i class="fas fa-graduation-cap"></i> ${course.level}</div>
                <div class="course-room"><i class="fas fa-map-marker-alt"></i> ${course.room}</div>
            `;
            courseBlock.addEventListener('click', () => showCourseDetails(course));
            return courseBlock;
        }

        function showCourseDetails(course) {
            const endHour = course.startHour + course.duration;
            const popup = document.getElementById('coursePopup');
            const colorMap = {
                'math': 'var(--math-color)', 'physique': 'var(--physique-color)',
                'francais': 'var(--francais-color)', 'chimie': 'var(--chimie-color)',
                'philo': 'var(--philo-color)', 'histoire': 'var(--histoire-color)',
                'anglais': 'var(--anglais-color)', 'svt': 'var(--svt-color)',
                'informatique': 'var(--informatique-color)', 'espagnol': 'var(--espagnol-color)'
            };
            document.getElementById('popupCourseIcon').style.background = colorMap[course.color];
            document.getElementById('popupCourseTitle').textContent = course.name;
            document.getElementById('popupCourseName').textContent = course.name;
            document.getElementById('popupCourseLevel').textContent = course.level;
            document.getElementById('popupCourseRoom').textContent = course.room;
            document.getElementById('popupCourseDuration').textContent = `${course.duration} heure${course.duration > 1 ? 's' : ''}`;
            document.getElementById('popupCourseTime').textContent = `${course.startHour}h00 - ${endHour}h00`;
            popup.classList.add('active');
            document.getElementById('overlay').classList.add('active');
        }

        function generateCalendar() {
            const calendarGrid = document.getElementById('calendarGrid');
            const weekDates = getWeekDates(currentWeekOffset);
            updateWeekTitle(weekDates);
            calendarGrid.innerHTML = '';

            const emptyCell = document.createElement('div');
            emptyCell.className = 'calendar-header-cell';
            calendarGrid.appendChild(emptyCell);

            CALENDAR_CONFIG.days.forEach((day, index) => {
                const headerCell = document.createElement('div');
                headerCell.className = 'calendar-header-cell';
                headerCell.innerHTML = `<div class="day-name">${day}</div><div class="day-date">${formatDate(weekDates[index])}</div>`;
                calendarGrid.appendChild(headerCell);
            });

            CALENDAR_CONFIG.hours.forEach(hour => {
                const isLunchBreak = (hour === 12 || hour === 13);
                
                const timeCell = document.createElement('div');
                if (hour === 12) {
                    timeCell.className = 'lunch-break-cell';
                    timeCell.innerHTML = '<i class="fas fa-utensils"></i> Pause';
                    timeCell.style.gridRow = 'span 2';
                    calendarGrid.appendChild(timeCell);
                } else if (hour !== 13) {
                    timeCell.className = 'calendar-time-cell';
                    timeCell.textContent = `${hour}h`;
                    calendarGrid.appendChild(timeCell);
                }

                CALENDAR_CONFIG.days.forEach((day, dayIndex) => {
                    if (hour === 12) {
                        const lunchCell = document.createElement('div');
                        lunchCell.className = 'lunch-break-cell';
                        lunchCell.style.gridRow = 'span 2';
                        calendarGrid.appendChild(lunchCell);
                    } else if (hour !== 13) {
                        const cell = document.createElement('div');
                        cell.className = 'calendar-cell';
                        
                        // Ajouter la classe weekend-cell pour Samedi et Dimanche
                        if (dayIndex >= 5) {
                            cell.classList.add('weekend-cell');
                        }
                        
                        const course = coursesData.find(c => c.day === dayIndex && c.startHour === hour);
                        if (course) {
                            cell.appendChild(createCourseBlock(course));
                        }
                        
                        calendarGrid.appendChild(cell);
                    }
                });
            });

            generateMobileSchedule(weekDates);
        }

        function generateMobileSchedule(weekDates) {
            const mobileSchedule = document.getElementById('mobileSchedule');
            mobileSchedule.innerHTML = '';

            CALENDAR_CONFIG.days.forEach((dayName, dayIndex) => {
                const dayCard = document.createElement('div');
                dayCard.className = 'mobile-day-card';
                dayCard.innerHTML = `
                    <div class="mobile-day-header">
                        <div class="mobile-day-name">${dayName}</div>
                        <div class="mobile-day-date">${formatDate(weekDates[dayIndex])}</div>
                    </div>
                `;

                const dayCourses = coursesData.filter(c => c.day === dayIndex).sort((a, b) => a.startHour - b.startHour);
                
                if (dayCourses.length === 0) {
                    dayCard.innerHTML += '<div class="mobile-no-courses"><i class="fas fa-calendar-times"></i><br>Aucun cours prévu</div>';
                } else {
                    const morningCourses = dayCourses.filter(c => c.startHour < 12);
                    const afternoonCourses = dayCourses.filter(c => c.startHour >= 14);

                    if (morningCourses.length > 0) {
                        const morningSection = document.createElement('div');
                        morningSection.className = 'mobile-period-section';
                        morningSection.innerHTML = '<div class="mobile-period-title"><i class="fas fa-sun"></i> Matinée</div>';
                        morningCourses.forEach(course => {
                            const endHour = course.startHour + course.duration;
                            const courseItem = document.createElement('div');
                            courseItem.className = `mobile-course-item course-${course.color}`;
                            courseItem.innerHTML = `
                                <div class="mobile-course-header">
                                    <div class="mobile-course-time">
                                        <div class="mobile-time-range">${course.startHour}h00 - ${endHour}h00</div>
                                    </div>
                                    <div class="mobile-course-subject">
                                        <div class="mobile-subject-name">${course.name}</div>
                                    </div>
                                </div>
                                <div class="mobile-course-details">
                                    <div class="mobile-detail-item"><i class="fas fa-graduation-cap"></i><span class="mobile-level-badge">${course.level}</span></div>
                                    <div class="mobile-detail-item"><i class="fas fa-map-marker-alt"></i><span>Salle ${course.room}</span></div>
                                </div>
                            `;
                            courseItem.addEventListener('click', () => showCourseDetails(course));
                            morningSection.appendChild(courseItem);
                        });
                        dayCard.appendChild(morningSection);
                    }

                    if (afternoonCourses.length > 0) {
                        const afternoonSection = document.createElement('div');
                        afternoonSection.className = 'mobile-period-section';
                        afternoonSection.innerHTML = '<div class="mobile-period-title"><i class="fas fa-cloud-sun"></i> Après-midi</div>';
                        afternoonCourses.forEach(course => {
                            const endHour = course.startHour + course.duration;
                            const courseItem = document.createElement('div');
                            courseItem.className = `mobile-course-item course-${course.color}`;
                            courseItem.innerHTML = `
                                <div class="mobile-course-header">
                                    <div class="mobile-course-time">
                                        <div class="mobile-time-range">${course.startHour}h00 - ${endHour}h00</div>
                                    </div>
                                    <div class="mobile-course-subject">
                                        <div class="mobile-subject-name">${course.name}</div>
                                    </div>
                                </div>
                                <div class="mobile-course-details">
                                    <div class="mobile-detail-item"><i class="fas fa-graduation-cap"></i><span class="mobile-level-badge">${course.level}</span></div>
                                    <div class="mobile-detail-item"><i class="fas fa-map-marker-alt"></i><span>Salle ${course.room}</span></div>
                                </div>
                            `;
                            courseItem.addEventListener('click', () => showCourseDetails(course));
                            afternoonSection.appendChild(courseItem);
                        });
                        dayCard.appendChild(afternoonSection);
                    }
                }

                mobileSchedule.appendChild(dayCard);
            });
        }

        function updateWeekTitle(weekDates) {
            const weekTitle = document.getElementById('weekTitle');
            weekTitle.textContent = `Semaine du ${formatDate(weekDates[0])} - ${formatDate(weekDates[6])} ${weekDates[6].getFullYear()}`;
        }

        function initializeApp() {
            const hamburger = document.getElementById('hamburger');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });

            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.getElementById('coursePopup').classList.remove('active');
            });

            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const savedTheme = window.themePreference || 'light';
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                themeIcon.className = 'fas fa-sun';
            }

            themeToggle.addEventListener('click', () => {
                document.body.classList.toggle('dark-mode');
                if (document.body.classList.contains('dark-mode')) {
                    themeIcon.className = 'fas fa-sun';
                    window.themePreference = 'dark';
                } else {
                    themeIcon.className = 'fas fa-moon';
                    window.themePreference = 'light';
                }
            });

            document.getElementById('popupClose').addEventListener('click', () => {
                document.getElementById('coursePopup').classList.remove('active');
                overlay.classList.remove('active');
            });

            document.getElementById('prevWeek').addEventListener('click', () => {
                currentWeekOffset--;
                generateCalendar();
            });

            document.getElementById('nextWeek').addEventListener('click', () => {
                currentWeekOffset++;
                generateCalendar();
            });

            document.getElementById('currentWeek').addEventListener('click', () => {
                currentWeekOffset = 0;
                generateCalendar();
            });

            generateCalendar();
        }

        document.addEventListener('DOMContentLoaded', initializeApp);
    </script>
</body>
</html>