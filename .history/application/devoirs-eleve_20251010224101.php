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
                <span>Mes matières</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-pencil"></i>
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
 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>   
  <!-- Popup pour rendre un devoir -->
<div class="rendre-devoir-popup" id="rendreDevoirPopup">
    <div class="rendre-devoir-header">
        <h3>Rendre le devoir</h3>
        <i class="fas fa-times rendre-devoir-close" id="rendreDevoirClose"></i>
    </div>
    <div class="rendre-devoir-content">
        <div class="rendre-devoir-section">
            <h4 id="devoirPopupTitle">Titre du devoir</h4>
            <p class="text-gray-600 mb-4" id="devoirPopupMatiere">Matière - Type</p>
        </div>
        
        <div class="rendre-devoir-section">
            <h4>Commentaire (optionnel)</h4>
            <textarea id="commentaireDevoir" rows="3" placeholder="Ajoutez un commentaire..." class="w-100 p-3 border rounded" style="background: var(--bg-primary); color: var(--text-primary); border-color: var(--border-color);"></textarea>
        </div>
        
        <div class="rendre-devoir-section">
            <h4>Fichier à rendre</h4>
            <div class="upload-zone" id="uploadZone">
                <div class="upload-icon">
                    <i class="fas fa-cloud-upload-alt"></i>
                </div>
                <div class="upload-text">Glissez votre fichier ici</div>
                <div class="upload-subtext">ou cliquez pour parcourir (Max: 10MB)</div>
                <input type="file" id="fileInput" class="d-none" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            </div>
            <div class="file-list" id="fileList" style="display: none;"></div>
        </div>
    </div>
    <div class="rendre-devoir-footer">
        <button class="rendre-devoir-btn rendre-devoir-btn-cancel" id="rendreDevoirCancel">Annuler</button>
        <button class="rendre-devoir-btn rendre-devoir-btn-submit" id="rendreDevoirSubmit">
            <i class="fas fa-check"></i> Soumettre
        </button>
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
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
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
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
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
                <div class="stat-value">0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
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
                <div class="stat-value">0.0</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i>
                    <span>Chargement...</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtres des devoirs -->
    <div class="filter-tabs">
        <div class="filter-tab active" data-filter="en-cours">En cours (0)</div>
        <div class="filter-tab" data-filter="rendus">Rendus (0)</div>
        <div class="filter-tab" data-filter="corriges">Corrigés (0)</div>
    </div>
    
    <!-- Section Devoirs en cours -->
    <div class="filter-content active" id="devoirs-en-cours">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
    
    <!-- Section Devoirs rendus -->
    <div class="filter-content" id="devoirs-rendus">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
    
    <!-- Section Devoirs corrigés -->
    <div class="filter-content" id="devoirs-corriges">
        <div class="loading-container" style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #667eea; margin-bottom: 20px;"></i>
            <p style="color: #666; font-size: 18px;">Chargement de vos devoirs...</p>
        </div>
    </div>
</main>

<style>
/* Styles pour le popup de soumission */
.rendre-devoir-popup {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(5px);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 10000;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.rendre-devoir-popup.active {
    opacity: 1;
    visibility: visible;
}

.rendre-devoir-popup .rendre-devoir-header,
.rendre-devoir-popup .rendre-devoir-content,
.rendre-devoir-popup .rendre-devoir-footer {
    background: white;
}

body.dark-mode .rendre-devoir-popup .rendre-devoir-header,
body.dark-mode .rendre-devoir-popup .rendre-devoir-content,
body.dark-mode .rendre-devoir-popup .rendre-devoir-footer {
    background: #2a2a2a;
    color: #e0e0e0;
}

/* Styles pour l'upload zone */
.upload-zone {
    border: 2px dashed #ddd;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #f9fafb;
}

body.dark-mode .upload-zone {
    background: #1a1a1a;
    border-color: #444;
}

.upload-zone:hover,
.upload-zone.dragover {
    border-color: #667eea;
    background: rgba(102, 126, 234, 0.05);
}

.upload-icon {
    font-size: 48px;
    color: #667eea;
    margin-bottom: 15px;
}

.upload-text {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

body.dark-mode .upload-text {
    color: #e0e0e0;
}

.upload-subtext {
    font-size: 14px;
    color: #666;
}

body.dark-mode .upload-subtext {
    color: #999;
}

/* Styles pour la liste des fichiers */
.file-list {
    margin-top: 20px;
}

.file-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    background: #f3f4f6;
    border-radius: 8px;
    margin-bottom: 10px;
}

body.dark-mode .file-item {
    background: #1a1a1a;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}

.file-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
}

.file-name {
    font-size: 14px;
    font-weight: 500;
    color: #333;
}

body.dark-mode .file-name {
    color: #e0e0e0;
}

.file-remove {
    width: 32px;
    height: 32px;
    background: #ef4444;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-remove:hover {
    background: #dc2626;
    transform: scale(1.1);
}

/* Styles pour les cartes de devoirs */
.devoir-card {
    background: white;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

body.dark-mode .devoir-card {
    background: #2a2a2a;
}

.devoir-card:hover {
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    transform: translateY(-4px);
}

.devoir-header-main {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
}

.devoir-title {
    font-size: 20px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
}

body.dark-mode .devoir-title {
    color: #e0e0e0;
}

.devoir-matiere {
    font-size: 14px;
    color: #6b7280;
}

body.dark-mode .devoir-matiere {
    color: #9ca3af;
}

.devoir-status {
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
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
    background: rgba(139, 92, 246, 0.1);
    color: #8b5cf6;
}

.devoir-description {
    color: #4b5563;
    margin-bottom: 20px;
    line-height: 1.6;
}

body.dark-mode .devoir-description {
    color: #9ca3af;
}

.devoir-attachments {
    background: #f9fafb;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 20px;
}

body.dark-mode .devoir-attachments {
    background: #1a1a1a;
}

.attachment-title {
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

body.dark-mode .attachment-title {
    color: #e0e0e0;
}

.attachment-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.attachment-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px;
    background: white;
    border-radius: 8px;
    transition: all 0.3s ease;
}

body.dark-mode .attachment-item {
    background: #2a2a2a;
}

.attachment-item:hover {
    transform: translateX(4px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.attachment-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.attachment-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
}

.attachment-icon.pdf {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.attachment-icon.doc {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
}

.attachment-icon.image {
    background: linear-gradient(135deg, #10b981, #059669);
}

.attachment-name {
    font-size: 14px;
    font-weight: 500;
    color: #1f2937;
}

body.dark-mode .attachment-name {
    color: #e0e0e0;
}

.attachment-download {
    padding: 8px 16px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 6px;
}

.attachment-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.devoir-info {
    display: flex;
    gap: 24px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.devoir-info-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #6b7280;
}

body.dark-mode .devoir-info-item {
    color: #9ca3af;
}

.devoir-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.devoir-action-btn {
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.action-rendre,
.action-modifier {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
}

.action-rendre:hover,
.action-modifier:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
}

.action-voir {
    background: #f3f4f6;
    color: #374151;
}

body.dark-mode .action-voir {
    background: #1a1a1a;
    color: #e0e0e0;
}

.action-voir:hover {
    background: #e5e7eb;
}

body.dark-mode .action-voir:hover {
    background: #333;
}

/* Loading container */
.loading-container {
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
   <script>
    document.addEventListener('DOMContentLoaded', function() {
    // Variables globales
    let devoirsData = {
        en_cours: [],
        rendus: [],
        corriges: []
    };
    let devoirActuel = null;
    let selectedFiles = [];
    
    // Éléments DOM
    const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
    const rendreDevoirClose = document.getElementById('rendreDevoirClose');
    const rendreDevoirCancel = document.getElementById('rendreDevoirCancel');
    const rendreDevoirSubmit = document.getElementById('rendreDevoirSubmit');
    const devoirPopupTitle = document.getElementById('devoirPopupTitle');
    const uploadZone = document.getElementById('uploadZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const commentaireDevoir = document.getElementById('commentaireDevoir');
    const overlay = document.getElementById('overlay');
    
    // Charger les devoirs au démarrage
    chargerDevoirs();
    
    // Fonction pour charger les devoirs
    function chargerDevoirs() {
        fetch('?action=charger_devoirs')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    classifierDevoirs(data.devoirs);
                    afficherStatistiques(data.stats);
                    afficherDevoirs();
                } else {
                    console.error('Erreur:', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
            });
    }
    
    // Classifier les devoirs par statut
    function classifierDevoirs(devoirs) {
        devoirsData.en_cours = [];
        devoirsData.rendus = [];
        devoirsData.corriges = [];
        
        devoirs.forEach(devoir => {
            if (devoir.statut_global === 'en_cours') {
                devoirsData.en_cours.push(devoir);
            } else if (devoir.statut_global === 'rendu') {
                devoirsData.rendus.push(devoir);
            } else if (devoir.statut_global === 'corrige') {
                devoirsData.corriges.push(devoir);
            }
        });
    }
    
    // Afficher les statistiques
    function afficherStatistiques(stats) {
        document.querySelector('.stat-card.card-blue .stat-value').textContent = stats.en_cours;
        document.querySelector('.stat-card.card-green .stat-value').textContent = stats.rendus;
        document.querySelector('.stat-card.card-purple .stat-value').textContent = stats.corriges;
        document.querySelector('.stat-card.card-yellow .stat-value').textContent = stats.moyenne.toFixed(1);
        
        // Mettre à jour les compteurs dans les onglets
        document.querySelector('[data-filter="en-cours"]').textContent = `En cours (${stats.en_cours})`;
        document.querySelector('[data-filter="rendus"]').textContent = `Rendus (${stats.rendus})`;
        document.querySelector('[data-filter="corriges"]').textContent = `Corrigés (${stats.corriges})`;
    }
    
    // Afficher les devoirs dans les containers
    function afficherDevoirs() {
        afficherDevoirsEnCours();
        afficherDevoirsRendus();
        afficherDevoirsCorriges();
    }
    
    // Afficher les devoirs en cours
    function afficherDevoirsEnCours() {
        const container = document.getElementById('devoirs-en-cours');
        container.innerHTML = '';
        
        if (devoirsData.en_cours.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir en cours</p>';
            return;
        }
        
        devoirsData.en_cours.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'en_cours');
            container.appendChild(card);
        });
    }
    
    // Afficher les devoirs rendus
    function afficherDevoirsRendus() {
        const container = document.getElementById('devoirs-rendus');
        container.innerHTML = '';
        
        if (devoirsData.rendus.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir rendu</p>';
            return;
        }
        
        devoirsData.rendus.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'rendu');
            container.appendChild(card);
        });
    }
    
    // Afficher les devoirs corrigés
    function afficherDevoirsCorriges() {
        const container = document.getElementById('devoirs-corriges');
        container.innerHTML = '';
        
        if (devoirsData.corriges.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">Aucun devoir corrigé</p>';
            return;
        }
        
        devoirsData.corriges.forEach(devoir => {
            const card = creerCardDevoir(devoir, 'corrige');
            container.appendChild(card);
        });
    }
    
    // Créer une card de devoir
    function creerCardDevoir(devoir, type) {
        const card = document.createElement('div');
        card.className = 'devoir-card';
        
        let statutBadge = '';
        let actions = '';
        let infoSupp = '';
        
        if (type === 'en_cours') {
            statutBadge = '<div class="devoir-status status-en-cours">À rendre</div>';
            
            const jourTexte = devoir.jours_restants > 1 ? 'jours' : 'jour';
            const jourCouleur = devoir.jours_restants <= 2 ? '#ef4444' : '#06b6d4';
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-day" style="color: #f59e0b;"></i>
                        <span>À rendre le ${devoir.date_limite}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-clock" style="color: ${jourCouleur};"></i>
                        <span>${devoir.est_en_retard ? 'En retard' : `Il reste ${devoir.jours_restants} ${jourTexte}`}</span>
                    </div>
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-rendre" data-devoir-id="${devoir.id_devoir}">
                        <i class="fas fa-upload"></i> Rendre le devoir
                    </button>
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            `;
        } else if (type === 'rendu') {
            statutBadge = '<div class="devoir-status status-rendu">Rendu</div>';
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Rendu le ${devoir.date_rendu}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-hourglass-half" style="color: #f59e0b;"></i>
                        <span>En attente de correction</span>
                    </div>
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-modifier" data-devoir-id="${devoir.id_devoir}">
                        <i class="fas fa-edit"></i> Modifier
                    </button>
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir les détails
                    </button>
                </div>
            `;
        } else if (type === 'corrige') {
            statutBadge = '<div class="devoir-status status-corrige">Corrigé</div>';
            
            infoSupp = `
                <div class="devoir-info">
                    <div class="devoir-info-item">
                        <i class="fas fa-calendar-check" style="color: #10b981;"></i>
                        <span>Corrigé le ${devoir.date_rendu}</span>
                    </div>
                    <div class="devoir-info-item">
                        <i class="fas fa-star" style="color: #f59e0b;"></i>
                        <span>Note: ${devoir.note_obtenue}/${devoir.note_max}</span>
                    </div>
                </div>
            `;
            
            actions = `
                <div class="devoir-actions">
                    <button class="devoir-action-btn action-voir">
                        <i class="fas fa-eye"></i> Voir la correction
                    </button>
                </div>
            `;
        }
        
        // Section fichiers joints
        let fichierSection = '';
        if (devoir.fichier_enonce) {
            const fichiers = devoir.fichier_enonce.split(',');
            fichierSection = `
                <div class="devoir-attachments">
                    <div class="attachment-title">
                        <i class="fas fa-paperclip"></i>
                        Fichiers joints
                    </div>
                    <div class="attachment-list">
                        ${fichiers.map(fichier => creerFichierJoint(fichier.trim())).join('')}
                    </div>
                </div>
            `;
        }
        
        card.innerHTML = `
            <div class="devoir-header-main">
                <div>
                    <div class="devoir-title">${htmlEscape(devoir.titre_devoir)}</div>
                    <div class="devoir-matiere">${htmlEscape(devoir.nom_matiere)} - ${devoir.type_devoir_text}</div>
                </div>
                ${statutBadge}
            </div>
            <div class="devoir-description">
                <p>${htmlEscape(devoir.description_devoir || 'Aucune description')}</p>
            </div>
            ${fichierSection}
            ${infoSupp}
            ${actions}
        `;
        
        // Attacher les événements
        const btnRendre = card.querySelector('.action-rendre');
        const btnModifier = card.querySelector('.action-modifier');
        
        if (btnRendre) {
            btnRendre.addEventListener('click', () => ouvrirPopupRendre(devoir));
        }
        
        if (btnModifier) {
            btnModifier.addEventListener('click', () => ouvrirPopupRendre(devoir, true));
        }
        
        return card;
    }
    
    // Créer un élément fichier joint
    function creerFichierJoint(fichier) {
        const extension = fichier.split('.').pop().toLowerCase();
        let iconClass = 'fas fa-file-alt';
        let iconType = 'pdf';
        
        if (['pdf'].includes(extension)) {
            iconClass = 'fas fa-file-pdf';
            iconType = 'pdf';
        } else if (['doc', 'docx'].includes(extension)) {
            iconClass = 'fas fa-file-word';
            iconType = 'doc';
        } else if (['jpg', 'jpeg', 'png', 'gif'].includes(extension)) {
            iconClass = 'fas fa-file-image';
            iconType = 'image';
        }
        
        const fileName = fichier.split('/').pop();
        
        return `
            <div class="attachment-item">
                <div class="attachment-info">
                    <div class="attachment-icon ${iconType}">
                        <i class="${iconClass}"></i>
                    </div>
                    <div class="attachment-details">
                        <div class="attachment-name">${htmlEscape(fileName)}</div>
                    </div>
                </div>
                <button class="attachment-download" onclick="telechargerFichier('${fichier}')">
                    <i class="fas fa-download"></i>
                    Télécharger
                </button>
            </div>
        `;
    }
    
    // Ouvrir le popup pour rendre un devoir
    function ouvrirPopupRendre(devoir, estModification = false) {
        devoirActuel = devoir;
        devoirPopupTitle.textContent = devoir.titre_devoir;
        
        rendreDevoirSubmit.textContent = estModification ? 'Modifier' : 'Soumettre';
        rendreDevoirSubmit.dataset.modification = estModification;
        
        rendreDevoirPopup.classList.add('active');
        overlay.classList.add('active');
    }
    
    // Fermer le popup
    function fermerPopupRendre() {
        rendreDevoirPopup.classList.remove('active');
        overlay.classList.remove('active');
        resetFileUpload();
        devoirActuel = null;
    }
    
    rendreDevoirClose.addEventListener('click', fermerPopupRendre);
    rendreDevoirCancel.addEventListener('click', fermerPopupRendre);
    
    // Gestion de l'upload
    uploadZone.addEventListener('click', () => fileInput.click());
    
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
    
    // Gérer la sélection de fichiers
    function handleFileSelection(files) {
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            // Vérifier la taille (max 10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert(`Le fichier "${file.name}" est trop volumineux. Taille maximale : 10MB`);
                continue;
            }
            
            // Vérifier le type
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
    
    // Mettre à jour la liste des fichiers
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
    
    // Réinitialiser l'upload
    function resetFileUpload() {
        selectedFiles = [];
        fileInput.value = '';
        updateFileList();
        commentaireDevoir.value = '';
    }
    
    // Soumettre le devoir
    rendreDevoirSubmit.addEventListener('click', function() {
        if (!devoirActuel) return;
        
        if (selectedFiles.length === 0) {
            alert('Veuillez sélectionner au moins un fichier à soumettre.');
            return;
        }
        
        // Désactiver le bouton
        rendreDevoirSubmit.disabled = true;
        rendreDevoirSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
        
        // Créer le FormData
        const formData = new FormData();
        formData.append('action', 'soumettre_devoir');
        formData.append('id_devoir', devoirActuel.id_devoir);
        formData.append('commentaire', commentaireDevoir.value);
        
        // Ajouter le fichier (on prend le premier)
        if (selectedFiles.length > 0) {
            formData.append('fichier', selectedFiles[0]);
        }
        
        // Envoyer via AJAX
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Afficher le message de succès
                afficherSuccesDevoir(data.message);
                
                // Fermer le popup
                fermerPopupRendre();
                
                // Recharger les devoirs après 2 secondes
                setTimeout(() => {
                    chargerDevoirs();
                }, 2000);
            } else {
                alert(data.message || 'Erreur lors de la soumission');
                rendreDevoirSubmit.disabled = false;
                rendreDevoirSubmit.innerHTML = '<i class="fas fa-check"></i> Soumettre';
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur de connexion. Veuillez réessayer.');
            rendreDevoirSubmit.disabled = false;
            rendreDevoirSubmit.innerHTML = '<i class="fas fa-check"></i> Soumettre';
        });
    });
    
    // Afficher le popup de succès
    function afficherSuccesDevoir(message) {
        // Créer le popup s'il n'existe pas
        let popup = document.getElementById('successDevoirPopup');
        
        if (!popup) {
            const popupHTML = `
                <div id="successDevoirPopup" class="response-popup">
                    <div class="response-popup-content success">
                        <div class="response-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="response-title">Devoir soumis !</h3>
                        <p id="successDevoirMessage" class="response-message"></p>
                        <div class="response-countdown">
                            <i class="fas fa-sync-alt"></i>
                            Actualisation dans <span id="devoirCountdown">2</span>s...
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', popupHTML);
            popup = document.getElementById('successDevoirPopup');
        }
        
        const messageElement = document.getElementById('successDevoirMessage');
        const countdownElement = document.getElementById('devoirCountdown');
        
        messageElement.textContent = message;
        popup.classList.add('active');
        
        let secondes = 2;
        countdownElement.textContent = secondes;
        
        const interval = setInterval(() => {
            secondes--;
            countdownElement.textContent = secondes;
            
            if (secondes <= 0) {
                clearInterval(interval);
                popup.classList.remove('active');
            }
        }, 1000);
    }
    
    // Fonction helper pour échapper HTML
    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
    
    // Gestion des filtres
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
});

// Fonction globale pour télécharger un fichier
function telechargerFichier(fichier) {
    // Créer un lien temporaire pour télécharger
    const link = document.createElement('a');
    link.href = fichier;
    link.download = fichier.split('/').pop();
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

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
    const notificationPopup = document.getElementById('notificationPopup');
    const rendreDevoirPopup = document.getElementById('rendreDevoirPopup');
    if (notificationPopup) notificationPopup.classList.remove('active');
    if (rendreDevoirPopup) rendreDevoirPopup.classList.remove('active');
});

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
        const notificationBadge = document.querySelector('.notification-badge');
        if (notificationBadge) {
            notificationBadge.textContent = '0';
        }
    });
}
   </script>
</body>
</html>