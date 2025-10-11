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