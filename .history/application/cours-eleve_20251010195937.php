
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
    
    // Couleurs pour les cards (rotation)
    const cardColors = ['blue', 'purple', 'green', 'orange', 'cyan', 'red', 'pink', 'indigo'];
    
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
        
        fetch('?action=charger_matieres_inscrites')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau: ' + response.status);
                }
                return response.json();
            })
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
        // Mettre à jour le compteur
        if (sectionSubtitle) {
            sectionSubtitle.textContent = `${total} matière${total > 1 ? 's' : ''} cette année`;
        }
        
        coursesContainer.innerHTML = '';
        
        matieres.forEach((matiere, index) => {
            const color = cardColors[index % cardColors.length];
            const icon = getIconMatiere(matiere.nom_matiere);
            const statutBadge = getStatutBadge(matiere.statut_inscription);
            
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
                            <div class="course-info-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>${matiere.date_inscription}</span>
                            </div>
                        </div>
                        <div class="course-footer">
                            ${statutBadge}
                            <div class="course-actions">
                                <button class="delete-btn" 
                                        data-id="${matiere.id_inscription}" 
                                        data-name="${htmlEscape(matiere.nom_matiere)}"
                                        data-statut="${matiere.statut_inscription}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            coursesContainer.insertAdjacentHTML('beforeend', cardHTML);
        });
        
        // Attacher les événements de suppression
        attacherEvenementsSuppression();
    }
    
    // ========================================
    // OBTENIR L'ICÔNE POUR UNE MATIÈRE
    // ========================================
    function getIconMatiere(nomMatiere) {
        if (!nomMatiere) return matiereIcons.default;
        
        const nom = nomMatiere.toLowerCase();
        
        for (const [key, icon] of Object.entries(matiereIcons)) {
            if (nom.includes(key)) {
                return icon;
            }
        }
        
        return matiereIcons.default;
    }
    
    // ========================================
    // OBTENIR LE BADGE DE STATUT
    // ========================================
    function getStatutBadge(statut) {
        const badges = {
            'validée': '<span class="status-badge success"><i class="fas fa-check-circle"></i> Validée</span>',
            'en_attente': '<span class="status-badge warning"><i class="fas fa-clock"></i> En attente</span>',
            'annulée': '<span class="status-badge danger"><i class="fas fa-times-circle"></i> Annulée</span>'
        };
        return badges[statut] || '';
    }
    
    // ========================================
    // AFFICHER L'ÉTAT VIDE
    // ========================================
    function afficherEmptyState() {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-book-open" style="font-size: 64px; color: #ddd; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3 style="font-size: 24px; color: var(--text-primary); margin-bottom: 10px;">Aucune matière inscrite</h3>
                    <p style="font-size: 16px; color: var(--text-secondary); margin-bottom: 30px;">Vous n'êtes inscrit à aucune matière pour le moment.</p>
                    <button id="btnInscriptionEmpty" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-plus"></i>
                        S'inscrire maintenant
                    </button>
                </div>
            </div>
        `;
        
        if (sectionSubtitle) {
            sectionSubtitle.textContent = 'Aucune matière';
        }
        
        const btnInscriptionEmpty = document.getElementById('btnInscriptionEmpty');
        if (btnInscriptionEmpty && btnOuvrirPopup) {
            btnInscriptionEmpty.addEventListener('click', () => {
                btnOuvrirPopup.click();
            });
        }
    }
    
    // ========================================
    // AFFICHER ERREUR DE CHARGEMENT
    // ========================================
    function afficherErreurChargement(message) {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 64px; color: #ff6b6b; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="font-size: 24px; color: var(--text-primary); margin-bottom: 10px;">Erreur de chargement</h3>
                    <p style="font-size: 16px; color: var(--text-secondary); margin-bottom: 30px;">${htmlEscape(message)}</p>
                    <button id="btnRetryLoad" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-redo"></i>
                        Réessayer
                    </button>
                </div>
            </div>
        `;
        
        if (sectionSubtitle) {
            sectionSubtitle.textContent = 'Erreur';
        }
        
        const btnRetryLoad = document.getElementById('btnRetryLoad');
        if (btnRetryLoad) {
            btnRetryLoad.addEventListener('click', chargerMatieresEleve);
        }
    }
    
    // ========================================
    // ATTACHER ÉVÉNEMENTS DE SUPPRESSION
    // ========================================
    function attacherEvenementsSuppression() {
        const deleteButtons = document.querySelectorAll('.delete-btn');
        
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                
                const id = this.dataset.id;
                const name = this.dataset.name;
                const statut = this.dataset.statut;
                
                if (statut === 'validée') {
                    afficherErreur('Impossible de supprimer une inscription validée. Veuillez contacter l\'administration.');
                    return;
                }
                
                ouvrirPopupSuppression(id, name);
            });
        });
    }
    
    // ========================================
    // POPUP DE SUPPRESSION
    // ========================================
    let currentDeleteId = null;
    let currentDeleteName = null;
    
    function ouvrirPopupSuppression(id, name) {
        currentDeleteId = id;
        currentDeleteName = name;
        
        const deletePopup = document.getElementById('deleteConfirmPopup');
        const deleteCourseName = document.getElementById('deleteCourseName');
        
        if (!deletePopup || !deleteCourseName) {
            // Créer le popup s'il n'existe pas
            creerPopupSuppression();
            return ouvrirPopupSuppression(id, name);
        }
        
        deleteCourseName.textContent = name;
        deletePopup.classList.add('active');
    }
    
    function creerPopupSuppression() {
        const popupHTML = `
            <div id="deleteConfirmPopup" class="delete-confirm-popup">
                <div class="delete-confirm-content">
                    <div class="delete-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="delete-title">Confirmer la suppression</h3>
                    <p class="delete-message">
                        Êtes-vous sûr de vouloir supprimer la matière 
                        <strong id="deleteCourseName"></strong> ?
                    </p>
                    <p class="delete-warning">
                        <i class="fas fa-info-circle"></i>
                        Cette action ne peut être annulée.
                    </p>
                    <div class="delete-actions">
                        <button id="cancelDelete" class="btn-cancel">
                            <i class="fas fa-times"></i> Annuler
                        </button>
                        <button id="confirmDelete" class="btn-confirm-delete">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', popupHTML);
        
        // Événements
        document.getElementById('cancelDelete').addEventListener('click', fermerPopupSuppression);
        document.getElementById('confirmDelete').addEventListener('click', confirmerSuppression);
        
        document.getElementById('deleteConfirmPopup').addEventListener('click', function(e) {
            if (e.target === this) {
                fermerPopupSuppression();
            }
        });
    }
    
    function fermerPopupSuppression() {
        const deletePopup = document.getElementById('deleteConfirmPopup');
        if (deletePopup) {
            deletePopup.classList.remove('active');
        }
        currentDeleteId = null;
        currentDeleteName = null;
    }
    
    function confirmerSuppression() {
        if (!currentDeleteId) return;
        
        const confirmBtn = document.getElementById('confirmDelete');
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Suppression...';
        
        fetch('?action=supprimer_inscription', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id_inscription: currentDeleteId
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur HTTP: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Réponse suppression:', data);
            
            if (data.success) {
                fermerPopupSuppression();
                afficherSuccesSupprimer(data.message || 'La matière a été supprimée avec succès');
            } else {
                fermerPopupSuppression();
                afficherErreur(data.message || 'Erreur lors de la suppression');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            fermerPopupSuppression();
            afficherErreur('Erreur de connexion. Veuillez réessayer.');
        })
        .finally(() => {
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Supprimer';
            }
        });
    }
    
    // ========================================
    // GESTION DU POPUP D'INSCRIPTION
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
        console.log('Matières sélectionnées:', Array.from(matieresSelectionnees));
    }
    
    // Soumettre l'inscription
    if (prepaSubmit) {
        prepaSubmit.addEventListener('click', function() {
            if (matieresSelectionnees.size === 0) {
                afficherErreur('Veuillez sélectionner au moins une matière');
                return;
            }
            
            prepaSubmit.disabled = true;
            prepaSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription en cours...';
            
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
                    afficherSucces(data.message || 'Votre inscription a été enregistrée avec succès !');
                } else {
                    afficherErreur(data.message || 'Erreur lors de l\'inscription.');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                afficherErreur('Erreur de connexion. Veuillez réessayer.');
            });
        });
    }
    
    // Fermer le popup d'inscription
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
    // CRÉER LES POPUPS
    // ========================================
    function creerPopups() {
        const popupsHTML = `
            <!-- Popup succès inscription -->
            <div id="responsePopup" class="response-popup">
                <div class="response-popup-content success">
                    <div class="response-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 class="response-title">Inscription réussie !</h3>
                    <p id="responseMessage" class="response-message"></p>
                    <div class="response-countdown">
                        <i class="fas fa-clock"></i>
                        Redirection dans <span id="responseCountdown">2</span>s...
                    </div>
                </div>
            </div>
            
            <!-- Popup succès suppression -->
            <div id="successDeletePopup" class="response-popup">
                <div class="response-popup-content success">
                    <div class="response-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 class="response-title">Suppression réussie !</h3>
                    <p id="successDeleteMessage" class="response-message"></p>
                    <div class="response-countdown">
                        <i class="fas fa-sync-alt"></i>
                        Actualisation dans <span id="deleteCountdown">2</span>s...
                    </div>
                </div>
            </div>
            
            <!-- Popup erreur -->
            <div id="errorPopup" class="response-popup">
                <div class="response-popup-content error">
                    <div class="response-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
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
        const notificationPopup = document.getElementById('notificationPopup');
        if (notificationPopup) notificationPopup.classList.remove('active');
    });
}

// ========================================
// NOTIFICATIONS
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