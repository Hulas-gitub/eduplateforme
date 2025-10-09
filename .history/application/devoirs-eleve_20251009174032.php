<?php
require_once './config/cheksession.php';

checkUserType('eleve');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Devoirs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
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
        }
        @media (min-width: 992px) {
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
            display: block;
            font-size: 26px;
            cursor: pointer;
            color: var(--text-primary);
            z-index: 1001;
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
            margin-top: 80px;
            padding: 20px;
            flex: 1;
            transition: all 0.3s ease;
            width: 100%;
        }
        @media (min-width: 992px) {
            .main-content {
                margin-left: 280px;
                width: calc(100% - 280px);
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
        .rendre-devoir-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            z-index: 1002;
        }
        .rendre-devoir-popup.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        .rendre-devoir-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .rendre-devoir-header h3 {
            font-size: 17px;
            font-weight: 700;
        }
        .rendre-devoir-close {
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
        }
        .rendre-devoir-content {
            padding: 20px;
            max-height: 60vh;
            overflow-y: auto;
        }
        .rendre-devoir-section {
            margin-bottom: 24px;
        }
        .rendre-devoir-section h4 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--accent-color);
        }
        .upload-zone {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .upload-zone:hover {
            border-color: var(--accent-color);
            background: rgba(79, 124, 255, 0.05);
        }
        .upload-zone.dragover {
            border-color: var(--accent-color);
            background: rgba(79, 124, 255, 0.1);
        }
        .upload-icon {
            font-size: 40px;
            color: var(--accent-color);
            margin-bottom: 10px;
        }
        .upload-text {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 5px;
        }
        .upload-subtext {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .file-list {
            margin-top: 15px;
        }
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px;
            background: var(--bg-primary);
            border-radius: 6px;
            margin-bottom: 8px;
        }
        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .file-icon {
            color: var(--accent-color);
        }
        .file-name {
            font-size: 14px;
            font-weight: 500;
        }
        .file-remove {
            color: var(--danger-color);
            cursor: pointer;
        }
        .rendre-devoir-footer {
            padding: 18px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        .rendre-devoir-btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .rendre-devoir-btn-cancel {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
        }
        .rendre-devoir-btn-cancel:hover {
            background: var(--border-color);
        }
        .rendre-devoir-btn-submit {
            background: var(--accent-color);
            border: 1px solid var(--accent-color);
            color: white;
        }
        .rendre-devoir-btn-submit:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
            flex-wrap: wrap;
        }
        .filter-tab {
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: 600;
            font-size: 14px;
        }
        .filter-tab.active {
            background: var(--accent-color);
            color: white;
        }
        .filter-tab:hover:not(.active) {
            background: var(--bg-primary);
        }
        .filter-content {
            display: none;
        }
        .filter-content.active {
            display: block;
        }
        .devoir-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .devoir-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .devoir-header-main {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .devoir-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .devoir-matiere {
            font-size: 14px;
            color: var(--text-secondary);
        }
        .devoir-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-en-cours {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }
        .status-rendu {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        .status-corrige {
            background: rgba(79, 124, 255, 0.1);
            color: #4F7CFF;
        }
        .devoir-description {
            margin-bottom: 15px;
            font-size: 14px;
            line-height: 1.6;
        }
        .devoir-attachments {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 15px;
        }
        .attachment-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .attachment-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .attachment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 10px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .attachment-item:hover {
            background: var(--bg-primary);
        }
        .attachment-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }
        .attachment-icon {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        .attachment-icon.pdf {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        .attachment-icon.image {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        .attachment-icon.doc {
            background: rgba(79, 124, 255, 0.1);
            color: #4F7CFF;
        }
        .attachment-details {
            flex: 1;
        }
        .attachment-name {
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 2px;
        }
        .attachment-size {
            font-size: 11px;
            color: var(--text-secondary);
        }
        .attachment-download {
            padding: 6px 12px;
            background: var(--accent-color);
            color: white;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .attachment-download:hover {
            background: var(--accent-hover);
        }
        .devoir-info {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .devoir-info-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            color: var(--text-secondary);
        }
        .devoir-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .devoir-action-btn {
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .action-rendre {
            background: var(--accent-color);
            color: white;
            border: none;
        }
        .action-rendre:hover {
            background: var(--accent-hover);
        }
        .action-voir {
            background: var(--bg-primary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .action-voir:hover {
            background: var(--border-color);
        }
        @media (max-width: 768px) {
            .header {
                padding: 0 15px;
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
            .devoir-info {
                flex-direction: column;
                gap: 10px;
            }
            .devoir-actions {
                flex-direction: column;
            }
        }
        @media (max-width: 576px) {
            .main-content {
                padding: 15px;
            }
            .filter-tabs {
                flex-direction: column;
            }
            .filter-tab {
                text-align: center;
            }
            .attachment-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .attachment-download {
                width: 100%;
                justify-content: center;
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
            <a href="#" class="menu-item active">
                <i class="fas fa-pencil"></i>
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
    </aside><header class="header" id="header">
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
                    <div class="user-role">Terminale S</div>
                </div>
            </div>
        </div>
    </header>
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
                    <h4>Nouveau devoir disponible</h4>
                    <p>Mathématiques - Exercices sur les dérivées</p>
                    <span class="notification-time">Il y a 2 jours</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir à rendre</h4>
                    <p>Votre devoir de Français est à rendre demain</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Rappel de devoir</h4>
                    <p>Vous avez un devoir de Physique à rendre dans 3 jours</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir corrigé</h4>
                    <p>Votre devoir d'Histoire a été corrigé</p>
                    <span class="notification-time">Il y a 5 jours</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Popup pour rendre un devoir -->
    <div class="rendre-devoir-popup" id="rendreDevoirPopup">
        <div class="rendre-devoir-header">
            <h3>Rendre le devoir</h3>
            <i class="fas fa-times rendre-devoir-close" id="rendreDevoirClose"></i>
        </div>
        <div class="rendre-devoir-content">
            <div class="rendre-devoir-section">
                <h4 id="devoirPopupTitle">Dissertation sur Voltaire</h4>
                <p class="text-gray-600 mb-4">Français - Devoir maison</p>
            </div>
            
            <div class="rendre-devoir-section">
                <h4>Commentaire (optionnel)</h4>
                <textarea id="commentaireDevoir" rows="3" placeholder="Ajoutez un commentaire..." class="w-100 p-3 border rounded" style="background: var(--bg-primary); color: var(--text-primary); border-color: var(--border-color);"></textarea>
            </div>
            
            <div class="rendre-devoir-section">
                <h4>Fichiers</h4>
                <div class="upload-zone" id="uploadZone">
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="upload-text">Glissez vos fichiers ici</div>
                    <div class="upload-subtext">ou cliquez pour parcourir</div>
                    <input type="file" id="fileInput" class="d-none" multiple>
                </div>
                <div class="file-list" id="fileList"></div>
            </div>
        </div>
        <div class="rendre-devoir-footer">
            <button class="rendre-devoir-btn rendre-devoir-btn-cancel" id="rendreDevoirCancel">Annuler</button>
            <button class="rendre-devoir-btn rendre-devoir-btn-submit" id="rendreDevoirSubmit">Soumettre</button>
        </div>
    </div>
    
    <main class="main-content" id="mainContent">
       <div class="page-header">
            <h1>📚 Mes Devoirs</h1>
            <p>Gérez vos devoirs et travaux à rendre</p>
        </div>
        
        <!-- Statistiques des devoirs -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card card-blue">
                    <div class="stat-header">
                        <div class="stat-title">Devoirs en cours</div>
                        <div class="stat-icon" style="background: rgba(79, 124, 255, 0.1); color: #4F7CFF;">
                            <i class="fas fa-pencil-alt"></i>
                        </div>
                    </div>
                    <div class="stat-value">3</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>1 nouveau cette semaine</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-green">
                    <div class="stat-header">
                        <div class="stat-title">Devoirs rendus</div>
                        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="stat-value">1</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>1 rendu cette semaine</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-purple">
                    <div class="stat-header">
                        <div class="stat-title">Devoirs corrigés</div>
                        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="stat-value">1</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>1 corrigé cette semaine</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-yellow">
                    <div class="stat-header">
                        <div class="stat-title">Moyenne générale</div>
                        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-value">15.8</div>
                    <div class="stat-trend trend-up">
                        <i class="fas fa-arrow-up"></i>
                        <span>+0.5 depuis le mois dernier</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filtres des devoirs -->
        <div class="filter-tabs">
            <div class="filter-tab active" data-filter="en-cours">En cours (3)</div>
            <div class="filter-tab" data-filter="rendus">Rendus (1)</div>
            <div class="filter-tab" data-filter="corriges">Corrigés (1)</div>
        </div>
        
        <!-- Section Devoirs en cours -->
        <div class="filter-content active" id="devoirs-en-cours">
            <!-- Devoir 1 -->
            <div class="devoir-card">
                <div class="devoir-header-main">
                    <div>
                        <div class="devoir-title">Dissertation sur Voltaire</div>
                        <div class="devoir-matiere">Français - Devoir maison</div>
                    </div>
                    <div class="devoir-status status-en-cours">À rendre</div>
                </div>
                <div class="devoir-description">
                    <p>Rédiger une dissertation sur l'œuvre de Voltaire en explorant son engagement philosophique et littéraire au siècle des Lumières.</p>
                </div>
                
                <!-- Fichiers joints du professeur -->
                <div class="devoir-attachments">
                    <div class="attachment-title">
                        <i class="fas fa-paperclip"></i>
                        Fichiers joints
                    </div>
                    <div class="attachment-list">
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <div class="attachment-icon pdf">
                                    <i class="fas fa-file-pdf"></i>
                                </div>
                                <div class="attachment-details">
                                    <div class="attachment-name">Consignes_Dissertation_Voltaire.pdf</div>
                                    <div class="attachment-size">1.2 MB</div>
                                </div>
                            </div>
                            <button class="attachment-download" onclick="downloadFile('Consignes_Dissertation_Voltaire.pdf')">
                                <i class="fas fa-download"></i>
                                Télécharger
                            </button>
                        </div>
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <div class="attachment-icon doc">
                                    <i class="fas fa-file-word"></i>
                                </div>
                                <div class="attachment-details">
                                    <div class="attachment-name">Plan_Dissertation.docx</div>
                                    <div class="attachment-size">850 KB</div>
                                </div>
                            </div>
                            <button class="attachment-download" onclick="downloadFile('Plan_Dissertation.docx')">
                                <i class="fas fa-download"></i>
                                Télécharger
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-day" style="color: #f59e0b;"></i>
                        <span>À rendre le 15/02/2024</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-clock" style="color: #06b6d4;"></i>
                        <span>Il reste 5 jours</span>
                    </div>
                </div>
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-rendre" data-devoir="Dissertation sur Voltaire">
                        <i class="fas fa-upload"></i> Rendre le devoir
                    </button>
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            </div>
            
            <!-- Devoir 2 -->
            <div class="devoir-card">
                <div class="devoir-header-main">
                    <div>
                        <div class="devoir-title">Exercices équations</div>
                        <div class="devoir-matiere">Mathématiques - Exercice</div>
                    </div>
                    <div class="devoir-status status-en-cours">À rendre</div>
                </div>
                <div class="devoir-description">
                    <p>Résoudre les exercices 1 à 10 page 45 du manuel. Montrer toutes les étapes de calcul.</p>
                </div>
                
                <!-- Fichiers joints -->
                <div class="devoir-attachments">
                    <div class="attachment-title">
                        <i class="fas fa-paperclip"></i>
                        Fichiers joints
                    </div>
                    <div class="attachment-list">
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <div class="attachment-icon image">
                                    <i class="fas fa-file-image"></i>
                                </div>
                                <div class="attachment-details">
                                    <div class="attachment-name">Exercices_Page45.jpg</div>
                                    <div class="attachment-size">2.4 MB</div>
                                </div>
                            </div>
                            <button class="attachment-download" onclick="downloadFile('Exercices_Page45.jpg')">
                                <i class="fas fa-download"></i>
                                Télécharger
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-day" style="color: #f59e0b;"></i>
                        <span>À rendre le 16/02/2024</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-clock" style="color: #06b6d4;"></i>
                        <span>Il reste 6 jours</span>
                    </div>
                </div>
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-rendre" data-devoir="Exercices équations">
                        <i class="fas fa-upload"></i> Rendre le devoir
                    </button>
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            </div>
            
            <!-- Devoir 3 -->
            <div class="devoir-card">
                <div class="devoir-header-main">
                    <div>
                        <div class="devoir-title">Analyse de texte</div>
                        <div class="devoir-matiere">Français - Analyse</div>
                    </div>
                    <div class="devoir-status status-en-cours">À rendre</div>
                </div>
                <div class="devoir-description">
                    <p>Analyser le texte de Victor Hugo "Les Misérables" en vous concentrant sur les thèmes sociaux et la critique de la société.</p>
                </div>
                
                <!-- Fichiers joints -->
                <div class="devoir-attachments">
                    <div class="attachment-title">
                        <i class="fas fa-paperclip"></i>
                        Fichiers joints
                    </div>
                    <div class="attachment-list">
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <div class="attachment-icon pdf">
                                    <i class="fas fa-file-pdf"></i>
                                </div>
                                <div class="attachment-details">
                                    <div class="attachment-name">Extrait_LesMiserables.pdf</div>
                                    <div class="attachment-size">980 KB</div>
                                </div>
                            </div>
                            <button class="attachment-download" onclick="downloadFile('Extrait_LesMiserables.pdf')">
                                <i class="fas fa-download"></i>
                                Télécharger
                            </button>
                        </div>
                        <div class="attachment-item">
                            <div class="attachment-info">
                                <div class="attachment-icon doc">
                                    <i class="fas fa-file-word"></i>
                                </div>
                                <div class="attachment-details">
                                    <div class="attachment-name">Guide_Analyse.docx</div>
                                    <div class="attachment-size">650 KB</div>
                                </div>
                            </div>
                            <button class="attachment-download" onclick="downloadFile('Guide_Analyse.docx')">
                                <i class="fas fa-download"></i>
                                Télécharger
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-day" style="color: #f59e0b;"></i>
                        <span>À rendre le 18/02/2024</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-clock" style="color: #06b6d4;"></i>
                        <span>Il reste 8 jours</span>
                    </div>
                </div>
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-rendre" data-devoir="Analyse de texte">
                        <i class="fas fa-upload"></i> Rendre le devoir
                    </button>
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Section Devoirs rendus -->
        <div class="filter-content" id="devoirs-rendus">
            <div class="devoir-card">
                <div class="devoir-header-main">
                    <div>
                        <div class="devoir-title">Problèmes de physique</div>
                        <div class="devoir-matiere">Physique - Problèmes</div>
                    </div>
                    <div class="devoir-status status-rendu">Rendu</div>
                </div>
                <div class="devoir-description">
                    <p>Résoudre les problèmes de mécanique page 78-80</p>
                </div>
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Rendu le 10/02/2024</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-hourglass-half" style="color: #f59e0b;"></i>
                        <span>En attente de correction</span>
                    </div>
                </div>
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Section Devoirs corrigés -->
        <div class="filter-content" id="devoirs-corriges">
            <div class="devoir-card">
                <div class="devoir-header-main">
                    <div>
                        <div class="devoir-title">Commentaire de texte</div>
                        <div class="devoir-matiere">Français - Commentaire</div>
                    </div>
                    <div class="devoir-status status-corrige">Corrigé</div>
                </div>
                <div class="devoir-description">
                    <p>Commentaire sur un extrait de "Madame Bovary"</p>
                </div>
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Corrigé le 08/02/2024</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-star" style="color: #f59e0b;"></i>
                        <span>Note: 16/20</span>
                    </div>
                </div>
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir la correction
                    </button>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du menu hamburger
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
            notificationPopup.classList.remove('active');
            rendreDevoirPopup.classList.remove('active');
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
        
        // Gestion des filtres de devoirs
        const filterTabs = document.querySelectorAll('.filter-tab');
        const filterContents = document.querySelectorAll('.filter-content');
        
        filterTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                filterTabs.forEach(t => t.classList.remove('active'));
                filterContents.forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                const filterId = tab.getAttribute('data-filter');
                document.getElementById(`devoirs-${filterId}`).classList.add('active');
            });
        });
        
        // Fonction de téléchargement simulée
        function downloadFile(filename) {
            alert(`Téléchargement de ${filename} en cours...`);
            // En production, vous ajouteriez ici la logique réelle de téléchargement
        }
        
        // Gestion du popup pour rendre un devoir
        const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
        const rendreDevoirClose = document.getElementById('rendreDevoirClose');
        const rendreDevoirCancel = document.getElementById('rendreDevoirCancel');
        const rendreDevoirSubmit = document.getElementById('rendreDevoirSubmit');
        const devoirPopupTitle = document.getElementById('devoirPopupTitle');
        const uploadZone = document.getElementById('uploadZone');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        
        let selectedFiles = [];
        
        // Ouvrir le popup
        document.querySelectorAll('.action-rendre').forEach(button => {
            button.addEventListener('click', function() {
                const devoirName = this.getAttribute('data-devoir');
                devoirPopupTitle.textContent = devoirName;
                rendreDevoirPopup.classList.add('active');
                overlay.classList.add('active');
            });
        });
        
        // Fermer le popup
        rendreDevoirClose.addEventListener('click', () => {
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        
        rendreDevoirCancel.addEventListener('click', () => {
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        
        // Gestion du téléversement
        uploadZone.addEventListener('click', () => {
            fileInput.click();
        });
        
        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });
        
        uploadZone.addEventListener('dragleave', () => {
            uploadZone.classList.remove('dragover');
        });
        
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelection(files);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelection(e.target.files);
            }
        });
        
        function handleFileSelection(files) {
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.size > 10 * 1024 * 1024) {
                    alert(`Le fichier "${file.name}" est trop volumineux. Taille maximale : 10MB`);
                    continue;
                }
                const allowedTypes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'image/jpeg',
                    'image/jpg',
                    'image/png'
                ];
                if (!allowedTypes.includes(file.type)) {
                    alert(`Type de fichier non autorisé pour "${file.name}". Formats acceptés : PDF, DOC, DOCX, JPG, PNG`);
                    continue;
                }
                selectedFiles.push(file);
                updateFileList();
            }
        }
        
        function updateFileList() {
            fileList.innerHTML = '';
            selectedFiles.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                const fileInfo = document.createElement('div');
                fileInfo.className = 'file-info';
                const fileIcon = document.createElement('div');
                fileIcon.className = 'file-icon';
                let iconClass = 'fas fa-file-alt';
                if (file.type.includes('pdf')) iconClass = 'fas fa-file-pdf';
                else if (file.type.includes('word') || file.type.includes('document')) iconClass = 'fas fa-file-word';
                else if (file.type.includes('image')) iconClass = 'fas fa-file-image';
                fileIcon.innerHTML = `<i class="${iconClass}"></i>`;
                const fileName = document.createElement('div');
                fileName.className = 'file-name';
                fileName.textContent = file.name;
                const fileRemove = document.createElement('div');
                fileRemove.className = 'file-remove';
                fileRemove.innerHTML = '<i class="fas fa-times"></i>';
                fileRemove.addEventListener('click', () => {
                    selectedFiles.splice(index, 1);
                    updateFileList();
                });
                fileInfo.appendChild(fileIcon);
                fileInfo.appendChild(fileName);
                fileItem.appendChild(fileInfo);
                fileItem.appendChild(fileRemove);
                fileList.appendChild(fileItem);
            });
            if (selectedFiles.length > 0) {
                fileList.style.display = 'block';
            } else {
                fileList.style.display = 'none';
            }
        }
        
        function resetFileUpload() {
            selectedFiles = [];
            fileInput.value = '';
            updateFileList();
            document.getElementById('commentaireDevoir').value = '';
        }
        
        // Soumission
        rendreDevoirSubmit.addEventListener('click', () => {
            if (selectedFiles.length === 0) {
                alert('Veuillez sélectionner au moins un fichier à soumettre.');
                return;
            }
            alert('Devoir soumis avec succès !');
            rendreDevoirPopup.classList.remove('active');
            overlay.classList.remove('active');
            resetFileUpload();
        });
        // Mark notifications as read
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });
    </script>
</body>
</html>