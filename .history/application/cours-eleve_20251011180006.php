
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
  <link rel="stylesheet" href="assets/css/cours-eleve.css">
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
<?php require_once './comon/notification.php'; ?>
    
    <!-- Popup d'inscription aux classes préparatoires -->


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
                <p class="section-subtitle">Chargement...</p>
            </div>
            <button id="btnOuvrirPopup" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2">
                <i class="fas fa-graduation-cap"></i>
                S'inscrire au prépa
            </button>
        </div>
        
        <!-- Container pour les cours (sera rempli dynamiquement par JavaScript) -->
        <div class="row g-3" id="coursesContainer">
            <!-- Les cartes seront générées ici par JavaScript -->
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
    <script src="assets/javascript/logout.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // VARIABLES GLOBALES
    // ========================================
    const btnOuvrirPopup = document.getElementById('btnOuvrirPopup');
    const prepaPopup = document.getElementById('prepaPopup');
    const prepaClose = document.getElementById('prepaClose');
    const prepaCancel = document.getElementById('prepaCancel');
    const prepaSubmit = document.getElementById('prepaSubmit');
    const matieresContainer = document.getElementById('matieresContainer');
    const coursesContainer = document.getElementById('coursesContainer');
    const sectionSubtitle = document.querySelector('.section-subtitle');
    
    let matieresSelectionnees = new Set();
    
    // Couleurs pour les cards
    const cardColors = ['blue', 'purple', 'green', 'orange', 'cyan', 'red'];
    
    // Icônes par matière
    const matiereIcons = {
        'mathématiques': 'fa-calculator',
        'math': 'fa-calculator',
        'physique': 'fa-atom',
        'chimie': 'fa-flask',
        'français': 'fa-book',
        'anglais': 'fa-language',
        'espagnol': 'fa-globe-americas',
        'histoire': 'fa-landmark',
        'géographie': 'fa-map-marked-alt',
        'svt': 'fa-seedling',
        'biologie': 'fa-dna',
        'philosophie': 'fa-brain',
        'sport': 'fa-running',
        'informatique': 'fa-laptop-code',
        'économie': 'fa-chart-line',
        'default': 'fa-book-open'
    };
    
    // ========================================
    // INITIALISATION
    // ========================================
    creerPopups();
    chargerMatieresEleve();
    
    // ========================================
    // CHARGER LES MATIÈRES DE L'ÉLÈVE
    // ========================================
    function chargerMatieresEleve() {
        if (!coursesContainer) return;
        
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="loading-state" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #4F7CFF; margin-bottom: 20px;"></i>
                    <p style="font-size: 18px; color: var(--text-secondary);">Chargement de vos matières...</p>
                </div>
            </div>
        `;
        
        fetch('/application de prépas/application/config/charger_matiere_eleve.php')
            .then(response => response.json())
            .then(data => {
                console.log('Matières chargées:', data);
                
                if (data.success) {
                    if (data.matieres && data.matieres.length > 0) {
                        afficherMatieresEleve(data.matieres, data.total);
                    } else {
                        afficherEmptyState();
                    }
                } else {
                    afficherErreurChargement(data.message || 'Erreur lors du chargement');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                afficherErreurChargement('Erreur de connexion. Veuillez réessayer.');
            });
    }
    
    // ========================================
    // AFFICHER LES MATIÈRES DE L'ÉLÈVE
    // ========================================
    function afficherMatieresEleve(matieres, total) {
        if (sectionSubtitle) {
            sectionSubtitle.textContent = `${total} matière${total > 1 ? 's' : ''} cette année`;
        }
        
        coursesContainer.innerHTML = '';
        
        matieres.forEach((matiere, index) => {
            const color = cardColors[index % cardColors.length];
            const icon = getIconMatiere(matiere.nom_matiere);
            
            const cardHTML = `
                <div class="col-md-6 col-lg-4" data-course="${htmlEscape(matiere.nom_matiere)}">
                    <div class="course-card ${color}">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">${htmlEscape(matiere.nom_matiere)}</h4>
                                <p class="course-teacher">${htmlEscape(matiere.professeurs)}</p>
                            </div>
                            <div class="course-icon ${color}">
                                <i class="fas ${icon}"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-book-open"></i>
                                <span>${matiere.nombre_cours} cours</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-certificate"></i>
                                <span>Coef. ${matiere.coefficient}</span>
                            </div>
                        </div>
                        <div class="course-footer">
                            <span class="course-badge ${matiere.statut_class}">${matiere.statut_text}</span>
                            <div class="course-actions">
                                <button class="delete-btn" 
                                        data-inscription-id="${matiere.id_inscription}" 
                                        data-matiere-name="${htmlEscape(matiere.nom_matiere)}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            coursesContainer.insertAdjacentHTML('beforeend', cardHTML);
        });
        
        attacherEvenementsSupprimer();
    }
    
    function getIconMatiere(nomMatiere) {
        if (!nomMatiere) return matiereIcons.default;
        const nom = nomMatiere.toLowerCase();
        for (const [key, icon] of Object.entries(matiereIcons)) {
            if (nom.includes(key)) return icon;
        }
        return matiereIcons.default;
    }
    
    function afficherEmptyState() {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-book-open" style="font-size: 64px; color: #ddd; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3 style="font-size: 24px; color: var(--text-primary); margin-bottom: 10px;">Aucune matière inscrite</h3>
                    <p style="font-size: 16px; color: var(--text-secondary); margin-bottom: 30px;">Commencez par vous inscrire à des matières.</p>
                    <button id="btnInscriptionEmpty" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-plus"></i> S'inscrire maintenant
                    </button>
                </div>
            </div>
        `;
        if (sectionSubtitle) sectionSubtitle.textContent = 'Aucune matière';
        const btn = document.getElementById('btnInscriptionEmpty');
        if (btn && btnOuvrirPopup) btn.addEventListener('click', () => btnOuvrirPopup.click());
    }
    
    function afficherErreurChargement(message) {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 64px; color: #ff6b6b; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="font-size: 24px; color: var(--text-primary); margin-bottom: 10px;">Erreur de chargement</h3>
                    <p style="font-size: 16px; color: var(--text-secondary); margin-bottom: 30px;">${htmlEscape(message)}</p>
                    <button id="btnRetryLoad" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-redo"></i> Réessayer
                    </button>
                </div>
            </div>
        `;
        if (sectionSubtitle) sectionSubtitle.textContent = 'Erreur';
        const btn = document.getElementById('btnRetryLoad');
        if (btn) btn.addEventListener('click', chargerMatieresEleve);
    }
    
    // ========================================
    // GESTION SUPPRESSION DIRECTE (SANS CONFIRMATION)
    // ========================================
    function attacherEvenementsSupprimer() {
        const deleteButtons = document.querySelectorAll('.delete-btn');
        console.log('Boutons de suppression trouvés:', deleteButtons.length);
        
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const inscriptionId = this.getAttribute('data-inscription-id');
                const matiereNom = this.getAttribute('data-matiere-name');
                
                console.log('Suppression demandée:', { inscriptionId, matiereNom });
                
                // Désactiver le bouton pour éviter les doubles clics
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                // Suppression directe sans confirmation
                supprimerMatiere(inscriptionId, matiereNom, this);
            });
        });
    }
    
    function supprimerMatiere(inscriptionId, matiereNom, bouton) {
        if (!inscriptionId) {
            console.error('Aucun ID d\'inscription trouvé');
            afficherErreur('Erreur: ID d\'inscription manquant');
            if (bouton) {
                bouton.disabled = false;
                bouton.innerHTML = '<i class="fas fa-trash"></i>';
            }
            return;
        }
        
        console.log('Suppression en cours pour ID:', inscriptionId);
        
        fetch('/application de prépas/application/config/supprimer_matiere.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id_inscription: inscriptionId
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('Réponse suppression:', data);
            
            if (data.success) {
                afficherSuccesSupprimer(data.message || 'Matière supprimée avec succès');
            } else {
                afficherErreur(data.message || 'Erreur lors de la suppression');
                if (bouton) {
                    bouton.disabled = false;
                    bouton.innerHTML = '<i class="fas fa-trash"></i>';
                }
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            afficherErreur('Erreur de connexion. Veuillez réessayer.');
            if (bouton) {
                bouton.disabled = false;
                bouton.innerHTML = '<i class="fas fa-trash"></i>';
            }
        });
    }
    
    // ========================================
    // GESTION INSCRIPTION
    // ========================================
    if (btnOuvrirPopup) {
        btnOuvrirPopup.addEventListener('click', function() {
            if (prepaPopup) {
                prepaPopup.classList.add('active');
                chargerMatieres();
            }
        });
    }
    
    function chargerMatieres() {
        if (!matieresContainer) return;
        
        matieresContainer.innerHTML = `
            <div class="loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement des matières...</p>
            </div>
        `;
        
        fetch('?action=charger_matieres')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    afficherMatieres(data.matieres);
                } else {
                    matieresContainer.innerHTML = `<p class="error-message"><i class="fas fa-exclamation-triangle"></i> ${data.message || 'Erreur'}</p>`;
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                matieresContainer.innerHTML = `<p class="error-message"><i class="fas fa-exclamation-triangle"></i> Erreur de connexion</p>`;
            });
    }
    
    function afficherMatieres(matieresByCategorie) {
        matieresContainer.innerHTML = '';
        
        if (Object.keys(matieresByCategorie).length === 0) {
            matieresContainer.innerHTML = `<p class="error-message">Aucune matière disponible.</p>`;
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
                
                const coef = matiere.coefficient ? ` (Coef: ${matiere.coefficient})` : '';
                
                item.innerHTML = `
                    <div class="matiere-checkbox"><i class="fas fa-check"></i></div>
                    <span class="matiere-name" title="${htmlEscape(matiere.description_matiere || '')}">
                        ${htmlEscape(matiere.nom_matiere)}${coef}
                    </span>
                `;
                
                item.addEventListener('click', () => toggleMatiere(item, matiere.id_matiere));
                grid.appendChild(item);
            });
            
            section.appendChild(grid);
            matieresContainer.appendChild(section);
        }
    }
    
    function toggleMatiere(element, idMatiere) {
        element.classList.toggle('selected');
        
        if (element.classList.contains('selected')) {
            matieresSelectionnees.add(parseInt(idMatiere));
        } else {
            matieresSelectionnees.delete(parseInt(idMatiere));
        }
        
        if (prepaSubmit) {
            prepaSubmit.disabled = matieresSelectionnees.size === 0;
        }
    }
    
    if (prepaSubmit) {
        prepaSubmit.addEventListener('click', function() {
            if (matieresSelectionnees.size === 0) {
                afficherErreur('Veuillez sélectionner au moins une matière');
                return;
            }
            
            prepaSubmit.disabled = true;
            prepaSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription...';
            
            fetch('/application de prépas/application/config/inscription.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    matieres: Array.from(matieresSelectionnees)
                })
            })
            .then(response => response.text())
            .then(text => {
                const data = JSON.parse(text);
                
                if (data.success) {
                    if (prepaPopup) prepaPopup.classList.remove('active');
                    afficherSucces(data.message || 'Inscription réussie !');
                } else {
                    afficherErreur(data.message || 'Erreur lors de l\'inscription.');
                    prepaSubmit.disabled = false;
                    prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                afficherErreur('Erreur de connexion. Veuillez réessayer.');
                prepaSubmit.disabled = false;
                prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
            });
        });
    }
    
    if (prepaClose) prepaClose.addEventListener('click', fermerPopupInscription);
    if (prepaCancel) prepaCancel.addEventListener('click', fermerPopupInscription);
    
    if (prepaPopup) {
        prepaPopup.addEventListener('click', function(e) {
            if (e.target === prepaPopup) {
                fermerPopupInscription();
            }
        });
    }
    
    function fermerPopupInscription() {
        if (prepaPopup) prepaPopup.classList.remove('active');
        matieresSelectionnees.clear();
        if (prepaSubmit) {
            prepaSubmit.disabled = true;
            prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
        }
        document.querySelectorAll('.matiere-item.selected').forEach(item => {
            item.classList.remove('selected');
        });
    }
    
    // ========================================
    // CRÉER LES POPUPS DE RÉPONSE
    // ========================================
    function creerPopups() {
        const popupsHTML = `
            <div id="responsePopup" class="response-popup">
                <div class="response-popup-content success">
                    <div class="response-icon"><i class="fas fa-check-circle"></i></div>
                    <h3 class="response-title">Inscription réussie !</h3>
                    <p id="responseMessage" class="response-message"></p>
                    <div class="response-countdown">
                        <i class="fas fa-clock"></i>
                        Redirection dans <span id="responseCountdown">2</span>s...
                    </div>
                </div>
            </div>
            
            <div id="successDeletePopup" class="response-popup">
                <div class="response-popup-content success">
                    <div class="response-icon"><i class="fas fa-check-circle"></i></div>
                    <h3 class="response-title">Suppression réussie !</h3>
                    <p id="successDeleteMessage" class="response-message"></p>
                    <div class="response-countdown">
                        <i class="fas fa-sync-alt"></i>
                        Actualisation dans <span id="deleteCountdown">2</span>s...
                    </div>
                </div>
            </div>
            
            <div id="errorPopup" class="response-popup">
                <div class="response-popup-content error">
                    <div class="response-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <h3 class="response-title">Erreur</h3>
                    <p id="errorMessage" class="response-message"></p>
                    <button id="retryBtn" class="retry-btn">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', popupsHTML);
        
        document.getElementById('retryBtn').addEventListener('click', function() {
            document.getElementById('errorPopup').classList.remove('active');
        });
    }
    
    function afficherSucces(message) {
        const popup = document.getElementById('responsePopup');
        const messageElement = document.getElementById('responseMessage');
        const countdownElement = document.getElementById('responseCountdown');
        
        messageElement.textContent = message;
        popup.classList.add('active');
        
        let secondes = 2;
        countdownElement.textContent = secondes;
        
        const interval = setInterval(() => {
            secondes--;
            countdownElement.textContent = secondes;
            if (secondes <= 0) {
                clearInterval(interval);
                window.location.href = '/application de prépas/application/paiement.php';
            }
        }, 1000);
    }
    
    function afficherSuccesSupprimer(message) {
        const popup = document.getElementById('successDeletePopup');
        const messageElement = document.getElementById('successDeleteMessage');
        const countdownElement = document.getElementById('deleteCountdown');
        
        messageElement.textContent = message;
        popup.classList.add('active');
        
        let secondes = 2;
        countdownElement.textContent = secondes;
        
        const interval = setInterval(() => {
            secondes--;
            countdownElement.textContent = secondes;
            if (secondes <= 0) {
                clearInterval(interval);
                window.location.reload();
            }
        }, 1000);
    }
    
    function afficherErreur(message) {
        const popup = document.getElementById('errorPopup');
        const messageElement = document.getElementById('errorMessage');
        messageElement.textContent = message;
        popup.classList.add('active');
    }
    
    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});

// ========================================
// GESTION DU THÈME
// ========================================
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

// ========================================
// MENU HAMBURGER
// ========================================
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

if (hamburger && sidebar && overlay) {
    hamburger.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });
    
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        
        // Fermer tous les popups ouverts
        const notificationPopup = document.getElementById('notificationPopup');
        const prepaPopup = document.getElementById('prepaPopup');
        
        if (notificationPopup) notificationPopup.classList.remove('active');
        if (prepaPopup) prepaPopup.classList.remove('active');
        
        // Réactiver le scroll
        document.body.style.overflow = '';
    });
}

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

// Marquer les notifications comme lues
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
    </div><div id="deletePopup" class="delete-popup">
    <div class="delete-popup-content">
        <button class="delete-popup-close" id="deleteClose">
            <i class="fas fa-times"></i>
        </button>
        <div class="delete-icon-container">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h3 class="delete-popup-title">Confirmer la suppression</h3>
        <p class="delete-popup-message">
            Êtes-vous sûr de vouloir supprimer la matière 
            <strong id="courseToDelete"></strong> ?
        </p>
        <p class="delete-popup-warning">
            <i class="fas fa-info-circle"></i>
            Cette action est irréversible.
        </p>
        <div class="delete-popup-actions">
            <button class="delete-btn-cancel" id="cancelDelete">
                <i class="fas fa-times"></i>
                Annuler
            </button>
            <button class="delete-btn-confirm" id="confirmDelete">
                <i class="fas fa-trash"></i>
                Supprimer
            </button>
        </div>
    </div>
</div>    
</body>
</html>