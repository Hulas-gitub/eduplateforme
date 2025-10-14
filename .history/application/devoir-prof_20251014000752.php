<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Devoirs</title>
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
        .filter-controls {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .filter-select {
            padding: 10px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 180px;
        }
        .filter-select:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        .view-toggle {
            margin-left: auto;
            display: flex;
            gap: 8px;
        }
        .view-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        .view-btn.active {
            background: var(--accent-color);
            color: white;
            border-color: var(--accent-color);
        }
        .page-header {
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .section-divider {
            margin: 40px 0;
            border-top: 2px solid var(--border-color);
            position: relative;
        }
        .section-divider-label {
            position: absolute;
            top: -12px;
            left: 20px;
            background: var(--bg-primary);
            padding: 0 12px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .page-header-left h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .page-header-left p {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .new-course-btn {
            padding: 12px 24px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .new-course-btn:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 124, 255, 0.3);
        }
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .courses-grid.list-view {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        .course-card.list-view-card {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 0;
        }
        .course-card.list-view-card:hover {
            transform: translateY(0);
        }
        .course-card.list-view-card .course-header {
            padding: 20px;
            border-right: 1px solid var(--border-color);
            min-width: 280px;
        }
        .course-card.list-view-card .course-icon {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }
        .course-card.list-view-card .course-body {
            padding: 20px 24px;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: center;
        }
        .course-card.list-view-card .course-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }
        .course-card.list-view-card .progress-section {
            min-width: 250px;
            margin: 0;
            padding: 0;
            background: transparent;
        }
        .course-card.list-view-card .course-actions {
            padding: 20px;
            border-left: 1px solid var(--border-color);
            display: flex;
            flex-direction: row;
            gap: 8px;
        }
        @media (max-width: 1200px) {
            .course-card.list-view-card {
                grid-template-columns: 1fr;
            }
            .course-card.list-view-card .course-header {
                border-right: none;
                border-bottom: 1px solid var(--border-color);
            }
            .course-card.list-view-card .course-body {
                grid-template-columns: 1fr;
            }
            .course-card.list-view-card .course-actions {
                border-left: none;
                border-top: 1px solid var(--border-color);
                justify-content: flex-end;
            }
        }
        .course-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }
        .course-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            opacity: 1;
        }
        .course-card.blue::before {
            background: #4F7CFF;
        }
        .course-card.purple::before {
            background: #8b5cf6;
        }
        .course-card.green::before {
            background: #10b981;
        }
        .course-card.yellow::before {
            background: #f59e0b;
        }
        .course-card.cyan::before {
            background: #06b6d4;
        }
        .course-card.red::before {
            background: #ef4444;
        }
        .course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }
        .course-header {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .course-title-section {
            flex: 1;
        }
        .course-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .course-teacher {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .course-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            flex-shrink: 0;
        }
        .course-icon.blue {
            background: #4F7CFF;
        }
        .course-icon.purple {
            background: #8b5cf6;
        }
        .course-icon.green {
            background: #10b981;
        }
        .course-icon.yellow {
            background: #f59e0b;
        }
        .course-icon.cyan {
            background: #06b6d4;
        }
        .course-icon.red {
            background: #ef4444;
        }
        .course-body {
            padding: 0 20px 20px;
        }
        .course-info {
            display: flex;
            flex-direction: column;
            gap: 12px;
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
            color: var(--accent-color);
        }
        .progress-section {
            margin-top: 16px;
            padding: 16px;
            background: var(--bg-primary);
            border-radius: 8px;
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .progress-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
        }
        .progress-count {
            font-size: 13px;
            font-weight: 700;
            color: var(--accent-color);
        }
        .progress-bar-container {
            width: 100%;
            height: 8px;
            background: var(--border-color);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent-color), var(--purple-color));
            border-radius: 10px;
            transition: width 0.5s ease;
            position: relative;
        }
        .progress-bar-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        .course-actions {
            display: flex;
            gap: 8px;
            padding: 0 20px 20px;
            justify-content: flex-end;
        }
        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit {
            background: var(--info-color);
            color: white;
        }
        .btn-edit:hover {
            background: #0891b2;
            transform: translateY(-2px);
        }
        .btn-delete {
            background: var(--danger-color);
            color: white;
        }
        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-publie {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        .status-brouillon {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        .status-ferme {
            background: rgba(107, 114, 128, 0.1);
            color: var(--text-secondary);
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: var(--bg-secondary);
            border-radius: 12px;
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease;
        }
        .confirm-modal-content {
            background: var(--bg-secondary);
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            padding: 24px;
            text-align: center;
            animation: modalSlideIn 0.3s ease;
        }
        .confirm-modal-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            background: rgba(239, 68, 68, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: var(--danger-color);
        }
        .confirm-modal-content h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .confirm-modal-content p {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .confirm-modal-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .toast {
            position: fixed;
            top: 100px;
            right: 30px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            z-index: 3000;
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 320px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }
        .toast.show {
            transform: translateX(0);
        }
        .toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .toast-success .toast-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        .toast-error .toast-icon {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        .toast-content h4 {
            font-size: 14px;
            font-weight: 600;
            margin: 0 0 4px 0;
        }
        .toast-content p {
            font-size: 13px;
            color: var(--text-secondary);
            margin: 0;
        }
        .toast-close {
            margin-left: auto;
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 18px;
            padding: 4px;
            transition: color 0.2s ease;
        }
        .toast-close:hover {
            color: var(--text-primary);
        }
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
        }
        .modal-header h2 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }
        .modal-body {
            padding: 24px;
        }
        .form-section {
            margin-bottom: 24px;
        }
        .form-section-header {
            margin-bottom: 16px;
        }
        .form-section-header h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .form-section-header p {
            font-size: 13px;
            color: var(--text-secondary);
            margin: 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 124, 255, 0.1);
        }
        .form-control::placeholder {
            color: var(--text-secondary);
        }
        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236c757d' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 40px;
        }
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .file-upload-area {
            width: 100%;
            padding: 32px 24px;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            background: var(--bg-primary);
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .file-upload-area:hover {
            border-color: var(--accent-color);
            background: rgba(79, 124, 255, 0.05);
        }
        .file-upload-area i {
            font-size: 32px;
            color: var(--accent-color);
            margin-bottom: 12px;
        }
        .file-upload-area p {
            margin: 0;
            font-size: 14px;
            color: var(--text-primary);
            font-weight: 600;
        }
        .file-upload-area small {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            color: var(--text-secondary);
        }
        .file-input {
            display: none;
        }
        .uploaded-file {
            margin-top: 12px;
            padding: 12px 16px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .uploaded-file-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .uploaded-file-icon {
            width: 40px;
            height: 40px;
            background: rgba(79, 124, 255, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-color);
            font-size: 18px;
        }
        .uploaded-file-details h4 {
            font-size: 14px;
            font-weight: 600;
            margin: 0 0 4px 0;
        }
        .uploaded-file-details p {
            font-size: 12px;
            color: var(--text-secondary);
            margin: 0;
        }
        .remove-file-btn {
            background: none;
            border: none;
            color: var(--danger-color);
            cursor: pointer;
            padding: 8px;
            font-size: 18px;
            transition: opacity 0.2s ease;
        }
        .remove-file-btn:hover {
            opacity: 0.7;
        }
        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-secondary {
            background: var(--bg-primary);
            color: var(--text-primary);
        }
        .btn-secondary:hover {
            background: var(--border-color);
        }
        .btn-primary {
            background: var(--accent-color);
            color: white;
        }
        .btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 124, 255, 0.3);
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
            .courses-grid {
                grid-template-columns: 1fr;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 576px) {
            .header {
                padding: 0 12px;
            }
            .page-header-left h1 {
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
            .new-course-btn {
                width: 100%;
                justify-content: center;
            }
            .modal-content {
                max-width: 100%;
            }
            .modal-footer {
                flex-direction: column;
            }
            .btn {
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
            <a href="tableau-de-bord-prof.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="cours-prof.php" class="menu-item">
                <i class="fas fa-book-open"></i>
                <span>Mes Cours</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes Devoirs</span>
            </a>
           <a href="devoir_rendu.php" class="menu-item">
                <i class="fas fa-book-open"                        ></i>
                <span>Devoirs rendus</span>
            </a>
            <a href="emploi-du-temps-prof.php" class="menu-item">
                <i class="fas fa-calendar"></i>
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
                    <h4>Nouveau devoir rendu</h4>
                    <p>3 élèves ont rendu leur devoir de mathématiques</p>
                    <span class="notification-time">Il y a 2 heures</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir complété</h4>
                    <p>Tous les élèves ont rendu leur devoir de physique</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Date limite approche</h4>
                    <p>Le devoir de chimie expire dans 2 jours</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
        </div>
    </div>
    
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-pencil-alt"></i> Gestion des Devoirs</h1>
                <p><span id="devoirsCount">6</span> devoirs créés</p>
            </div>
            <button class="new-course-btn" id="newCourseBtn">
                <i class="fas fa-plus"></i>
                Ajouter un devoir
            </button>
        </div>

        <div class="filter-controls">
            <select class="filter-select" id="filterType">
                <option value="">Tous les types</option>
                <option value="maison">Devoir de maison</option>
                <option value="recherche">Devoir de recherche</option>
                <option value="application">Exercice d'application</option>
                <option value="exercice">Exercice de maison</option>
            </select>
            <select class="filter-select" id="filterClass">
                <option value="">Toutes les classes</option>
                <option value="seconde">Seconde</option>
                <option value="premiere">Première</option>
                <option value="terminale">Terminale</option>
            </select>
            <select class="filter-select" id="filterStatus">
                <option value="">Tous les statuts</option>
                <option value="publie">Publié</option>
                <option value="brouillon">Brouillon</option>
                <option value="ferme">Fermé</option>
            </select>
            <div class="view-toggle">
                <button class="view-btn active" id="gridViewBtn">
                    <i class="fas fa-th-large"></i>
                </button>
                <button class="view-btn" id="listViewBtn">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </div>
       
        <div class="courses-grid" id="customCoursesGrid">
            <!-- Les devoirs seront ajoutés dynamiquement ici -->
        </div>
    </main>

    <!-- Modal Nouveau/Modifier Devoir -->
    <div class="modal" id="courseModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Créer un nouveau devoir</h2>
            </div>
            <div class="modal-body">
                <form id="courseForm">
                    <input type="hidden" id="courseId">
                    <div class="form-section">
                        <div class="form-section-header">
                            <h3>Informations du devoir</h3>
                            <p>Remplissez les détails du devoir</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Titre du devoir</label>
                            <input type="text" id="courseTitle" class="form-control" placeholder="Ex: Devoir de mathématiques - Chapitre 5" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Type de devoir</label>
                            <select class="form-control" id="courseType" required>
                                <option value="">Sélectionner un type</option>
                                <option value="maison">Devoir de maison</option>
                                <option value="recherche">Devoir de recherche</option>
                                <option value="application">Exercice d'application</option>
                                <option value="exercice">Exercice de maison</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Matière</label>
                                <select class="form-control" id="courseSubject" required>
                                    <option value="">Sélectionner une matière</option>
                                    <option value="maths">Mathématiques</option>
                                    <option value="physique">Physique</option>
                                    <option value="chimie">Chimie</option>
                                    <option value="svt">SVT</option>
                                    <option value="francais">Français</option>
                                    <option value="anglais">Anglais</option>
                                    <option value="histoire">Histoire-Géographie</option>
                                    <option value="philo">Philosophie</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Classe</label>
                                <select class="form-control" id="courseClass" required>
                                    <option value="">Sélectionner une classe</option>
                                    <option value="seconde">Seconde</option>
                                    <option value="premiere">Première</option>
                                    <option value="terminale">Terminale</option>
                                    <option value="premiere-s">Première S</option>
                                    <option value="premiere-l">Première L</option>
                                    <option value="premiere-es">Première ES</option>
                                    <option value="terminale-s">Terminale S</option>
                                    <option value="terminale-l">Terminale L</option>
                                    <option value="terminale-es">Terminale ES</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date limite</label>
                                <input type="date" id="courseDate" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nombre d'élèves</label>
                                <input type="number" id="totalStudents" class="form-control" min="1" value="25" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Barème (points)</label>
                            <input type="number" id="courseBareme" class="form-control" min="1" value="20" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="courseDescription" placeholder="Description du devoir..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Support de devoir (optionnel)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Télécharger un fichier PDF</p>
                                <small>Format accepté: PDF, Image (max 50 Mo)</small>
                            </div>
                            <input type="file" class="file-input" id="fileInput" accept=".pdf,image/*">
                            <div id="uploadedFileDisplay"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Statut</label>
                            <select class="form-control" id="courseStatus" required>
                                <option value="brouillon">Brouillon</option>
                                <option value="publie">Publié</option>
                                <option value="ferme">Fermé</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="submit" form="courseForm" class="btn btn-primary" id="submitBtn">Enregistrer le devoir</button>
            </div>
        </div>
    </div>

    <!-- Modal Confirmation Suppression -->
    <div class="modal" id="confirmModal">
        <div class="confirm-modal-content">
            <div class="confirm-modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Confirmer la suppression</h3>
            <p>Êtes-vous sûr de vouloir supprimer ce devoir ? Cette action est irréversible et toutes les données associées seront définitivement perdues.</p>
            <div class="confirm-modal-actions">
                <button type="button" class="btn btn-secondary" id="confirmCancelBtn">Annuler</button>
                <button type="button" class="btn btn-primary" style="background: var(--danger-color);" id="confirmDeleteBtn">Supprimer</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-content">
            <h4 id="toastTitle">Succès</h4>
            <p id="toastMessage">L'opération a été effectuée avec succès</p>
        </div>
        <button class="toast-close" id="toastClose">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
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
        // Données des devoirs créés
        let devoirs = [
            {
                id: 1,
                title: "Devoir de mathématiques - Chapitre 5",
                type: "maison",
                typeLabel: "Devoir maison",
                subject: "Mathématiques",
                subjectKey: "maths",
                class: "Terminale S",
                date: "2025-01-16",
                description: "Exercices sur les équations différentielles",
                status: "publie",
                bareme: 20,
                totalStudents: 25,
                submittedCount: 18,
                file: null
            },
            {
                id: 2,
                title: "Exercices de physique quantique",
                type: "application",
                typeLabel: "Exercice",
                subject: "Physique",
                subjectKey: "physique",
                class: "Terminale S",
                date: "2025-01-17",
                description: "Applications sur la mécanique quantique",
                status: "publie",
                bareme: 20,
                totalStudents: 25,
                submittedCount: 22,
                file: null
            },
            {
                id: 3,
                title: "Contrôle sur les équations différentielles",
                type: "application",
                typeLabel: "Contrôle",
                subject: "Mathématiques",
                subjectKey: "maths",
                class: "Première S",
                date: "2025-01-18",
                description: "Évaluation sur les équations différentielles",
                status: "publie",
                bareme: 20,
                totalStudents: 28,
                submittedCount: 15,
                file: null
            },
            {
                id: 4,
                title: "Dissertation sur la révolution française",
                type: "maison",
                typeLabel: "Devoir maison",
                subject: "Histoire-Géographie",
                subjectKey: "histoire",
                class: "Seconde A",
                date: "2025-01-20",
                description: "Analyse des causes et conséquences",
                status: "brouillon",
                bareme: 20,
                totalStudents: 30,
                submittedCount: 0,
                file: null
            },
            {
                id: 5,
                title: "Projet de recherche en biologie",
                type: "recherche",
                typeLabel: "Projet",
                subject: "Biologie",
                subjectKey: "svt",
                class: "Première S",
                date: "2025-01-25",
                description: "Recherche sur l'ADN et la génétique",
                status: "publie",
                bareme: 40,
                totalStudents: 28,
                submittedCount: 8,
                file: null
            },
            {
                id: 6,
                title: "TP Chimie - Réactions acido-basiques",
                type: "exercice",
                typeLabel: "Exercice",
                subject: "Chimie",
                subjectKey: "chimie",
                class: "Terminale S",
                date: "2025-01-12",
                description: "Travaux pratiques sur les réactions",
                status: "ferme",
                bareme: 20,
                totalStudents: 25,
                submittedCount: 25,
                file: null
            }
        ];

        let editingCourseId = null;
        let courseToDelete = null;
        let currentFilters = {
            type: '',
            class: '',
            status: ''
        };

        // Mapping des matières vers les couleurs et icônes
        const subjectStyles = {
            maths: { color: 'blue', icon: 'fa-calculator' },
            physique: { color: 'blue', icon: 'fa-atom' },
            chimie: { color: 'red', icon: 'fa-flask' },
            svt: { color: 'cyan', icon: 'fa-microscope' },
            francais: { color: 'purple', icon: 'fa-book' },
            anglais: { color: 'green', icon: 'fa-language' },
            histoire: { color: 'yellow', icon: 'fa-globe' },
            philo: { color: 'purple', icon: 'fa-brain' }
        };

        // Éléments DOM
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
        const sidebar = document.getElementById('sidebar');
        const header = document.getElementById('header');
        const mainContent = document.getElementById('mainContent');
        const footer = document.getElementById('footer');
        const customCoursesGrid = document.getElementById('customCoursesGrid');
        const newCourseBtn = document.getElementById('newCourseBtn');
        const courseModal = document.getElementById('courseModal');
        const confirmModal = document.getElementById('confirmModal');
        const cancelBtn = document.getElementById('cancelBtn');
        const confirmCancelBtn = document.getElementById('confirmCancelBtn');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        const courseForm = document.getElementById('courseForm');
        const toast = document.getElementById('toast');
        const toastClose = document.getElementById('toastClose');
        const gridViewBtn = document.getElementById('gridViewBtn');
        const listViewBtn = document.getElementById('listViewBtn');
        
        let isListView = false;
        
        // Filtres
        const filterType = document.getElementById('filterType');
        const filterClass = document.getElementById('filterClass');
        const filterStatus = document.getElementById('filterStatus');

        // Thème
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
        
        // Menu hamburger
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
            courseModal.classList.remove('active');
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });
        
        // Notifications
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
        
        document.querySelector('.mark-read-btn').addEventListener('click', () => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.notification-badge').textContent = '0';
        });

        // Fonctions Toast
        function showToast(title, message, type = 'success') {
            const toastIcon = toast.querySelector('.toast-icon i');
            toast.className = `toast toast-${type}`;
            
            if (type === 'success') {
                toastIcon.className = 'fas fa-check-circle';
            } else {
                toastIcon.className = 'fas fa-exclamation-circle';
            }
            
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastMessage').textContent = message;
            
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 4000);
        }

        toastClose.addEventListener('click', () => {
            toast.classList.remove('show');
        });

        // Basculer entre vue grille et liste
        gridViewBtn.addEventListener('click', () => {
            isListView = false;
            gridViewBtn.classList.add('active');
            listViewBtn.classList.remove('active');
            renderCourses();
        });

        listViewBtn.addEventListener('click', () => {
            isListView = true;
            listViewBtn.classList.add('active');
            gridViewBtn.classList.remove('active');
            renderCourses();
        });

        // Filtres
        filterType.addEventListener('change', (e) => {
            currentFilters.type = e.target.value;
            renderCourses();
        });

        filterClass.addEventListener('change', (e) => {
            currentFilters.class = e.target.value;
            renderCourses();
        });

        filterStatus.addEventListener('change', (e) => {
            currentFilters.status = e.target.value;
            renderCourses();
        });

        // Afficher les devoirs
        function renderCourses() {
            customCoursesGrid.innerHTML = '';
            
            // Appliquer la classe de vue
            if (isListView) {
                customCoursesGrid.classList.add('list-view');
            } else {
                customCoursesGrid.classList.remove('list-view');
            }
            
            // Appliquer les filtres
            let filteredDevoirs = devoirs.filter(devoir => {
                if (currentFilters.type && devoir.type !== currentFilters.type) return false;
                if (currentFilters.class && !devoir.class.toLowerCase().includes(currentFilters.class)) return false;
                if (currentFilters.status && devoir.status !== currentFilters.status) return false;
                return true;
            });

            filteredDevoirs.forEach(devoir => {
                const style = subjectStyles[devoir.subjectKey] || subjectStyles.maths;
                const statusClass = devoir.status === 'publie' ? 'status-publie' : 
                                  devoir.status === 'brouillon' ? 'status-brouillon' : 'status-ferme';
                const statusText = devoir.status === 'publie' ? 'Publié' : 
                                 devoir.status === 'brouillon' ? 'Brouillon' : 'Fermé';
                
                const progressPercent = Math.round((devoir.submittedCount / devoir.totalStudents) * 100);
                
                const courseCard = document.createElement('div');
                courseCard.className = `course-card ${style.color}`;
                if (isListView) {
                    courseCard.classList.add('list-view-card');
                }
                
                courseCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${devoir.title}</div>
                            <div class="course-teacher">${devoir.subject} - ${devoir.class}</div>
                        </div>
                        <div class="course-icon ${style.color}">
                            <i class="fas ${style.icon}"></i>
                        </div>
                    </div>
                    <div class="course-body">
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-tag"></i>
                                <span>${devoir.typeLabel}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Date limite: ${formatDate(devoir.date)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-star"></i>
                                <span>Barème: ${devoir.bareme} points</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-info-circle"></i>
                                <span class="status-badge ${statusClass}">${statusText}</span>
                            </div>
                        </div>
                        <div class="progress-section">
                            <div class="progress-header">
                                <span class="progress-label">Rendus</span>
                                <span class="progress-count">${devoir.submittedCount}/${devoir.totalStudents} (${progressPercent}%)</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: ${progressPercent}%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="course-actions">
                        <button class="action-btn btn-edit" onclick="editCourse(${devoir.id})">
                            <i class="fas fa-edit"></i>
                            Modifier
                        </button>
                        <button class="action-btn btn-delete" onclick="deleteCourse(${devoir.id})">
                            <i class="fas fa-trash-alt"></i>
                            Supprimer
                        </button>
                    </div>
                `;
                
                customCoursesGrid.appendChild(courseCard);
            });
            
            updateCoursesCount();
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { day: 'numeric', month: 'long', year: 'numeric' };
            return date.toLocaleDateString('fr-FR', options);
        }

        function updateCoursesCount() {
            document.getElementById('devoirsCount').textContent = devoirs.length;
        }

        // Ouvrir modal pour nouveau devoir
        newCourseBtn.addEventListener('click', () => {
            editingCourseId = null;
            document.getElementById('modalTitle').textContent = 'Créer un nouveau devoir';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        // Éditer un devoir
        window.editCourse = function(id) {
            const devoir = devoirs.find(d => d.id === id);
            if (!devoir) return;
            
            editingCourseId = id;
            document.getElementById('modalTitle').textContent = 'Modifier le devoir';
            
            // Remplir le formulaire
            document.getElementById('courseTitle').value = devoir.title;
            document.getElementById('courseType').value = devoir.type;
            document.getElementById('courseSubject').value = devoir.subjectKey;
            document.getElementById('courseClass').value = devoir.class.toLowerCase().replace(' ', '-');
            document.getElementById('courseDate').value = devoir.date;
            document.getElementById('totalStudents').value = devoir.totalStudents;
            document.getElementById('courseBareme').value = devoir.bareme;
            document.getElementById('courseDescription').value = devoir.description;
            document.getElementById('courseStatus').value = devoir.status;
            
            courseModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        // Supprimer un devoir
        window.deleteCourse = function(id) {
            courseToDelete = id;
            confirmModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        // Confirmer suppression
        confirmDeleteBtn.addEventListener('click', () => {
            if (courseToDelete) {
                const devoirIndex = devoirs.findIndex(d => d.id === courseToDelete);
                if (devoirIndex !== -1) {
                    const devoirName = devoirs[devoirIndex].title;
                    devoirs.splice(devoirIndex, 1);
                    renderCourses();
                    showToast('Devoir supprimé', `Le devoir "${devoirName}" a été supprimé avec succès`, 'success');
                }
                courseToDelete = null;
            }
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Annuler suppression
        confirmCancelBtn.addEventListener('click', () => {
            courseToDelete = null;
            confirmModal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        // Annuler modal devoir
        cancelBtn.addEventListener('click', () => {
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
        });

        // Soumettre formulaire
        courseForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const typeValue = document.getElementById('courseType').value;
            const typeLabelMap = {
                'maison': 'Devoir maison',
                'recherche': 'Devoir de recherche',
                'application': 'Exercice',
                'exercice': 'Exercice'
            };

            const formData = {
                title: document.getElementById('courseTitle').value,
                type: typeValue,
                typeLabel: typeLabelMap[typeValue] || 'Devoir',
                subjectKey: document.getElementById('courseSubject').value,
                subject: document.getElementById('courseSubject').selectedOptions[0].text,
                class: document.getElementById('courseClass').selectedOptions[0].text,
                date: document.getElementById('courseDate').value,
                totalStudents: parseInt(document.getElementById('totalStudents').value),
                bareme: parseInt(document.getElementById('courseBareme').value),
                description: document.getElementById('courseDescription').value,
                status: document.getElementById('courseStatus').value,
                file: uploadedFile
            };
            
            if (editingCourseId) {
                // Modifier
                const devoirIndex = devoirs.findIndex(d => d.id === editingCourseId);
                if (devoirIndex !== -1) {
                    devoirs[devoirIndex] = { ...devoirs[devoirIndex], ...formData };
                    showToast('Devoir modifié', 'Le devoir a été modifié avec succès', 'success');
                }
            } else {
                // Créer
                const newDevoir = {
                    id: Date.now(),
                    submittedCount: 0,
                    ...formData
                };
                devoirs.push(newDevoir);
                showToast('Devoir créé', 'Le devoir a été créé avec succès', 'success');
            }
            
            renderCourses();
            courseModal.classList.remove('active');
            document.body.style.overflow = 'auto';
            courseForm.reset();
            document.getElementById('uploadedFileDisplay').innerHTML = '';
            uploadedFile = null;
        });

        // File Upload
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        const uploadedFileDisplay = document.getElementById('uploadedFileDisplay');
        
        let uploadedFile = null;
        
        fileUploadArea.addEventListener('click', () => {
            fileInput.click();
        });
        
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 50 * 1024 * 1024) {
                    alert('Le fichier est trop volumineux. Taille maximale: 50 Mo');
                    return;
                }
                
                uploadedFile = file;
                displayUploadedFile(file);
            }
        });
        
        function displayUploadedFile(file) {
            const fileSize = (file.size / 1024 / 1024).toFixed(2);
            const fileType = file.type.includes('pdf') ? 'PDF' : 'Image';
            const icon = file.type.includes('pdf') ? 'fa-file-pdf' : 'fa-file-image';
            
            uploadedFileDisplay.innerHTML = `
                <div class="uploaded-file">
                    <div class="uploaded-file-info">
                        <div class="uploaded-file-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="uploaded-file-details">
                            <h4>${file.name}</h4>
                            <p>${fileType} • ${fileSize} Mo</p>
                        </div>
                    </div>
                    <button type="button" class="remove-file-btn" onclick="removeFile()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }
        
        window.removeFile = function() {
            uploadedFile = null;
            fileInput.value = '';
            uploadedFileDisplay.innerHTML = '';
        };

        // La simulation automatique a été supprimée
        // Les rendus seront mis à jour manuellement par les actions réelles des élèves

        // Responsive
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

        // Initialiser
        renderCourses();
    </script>
</body>
</html>