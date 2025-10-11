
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

// Gérer les actions AJAX
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Vous devez être connecté pour accéder à cette fonctionnalité'
        ]);
        exit;
    }
    
    $id_eleve = $_SESSION['user_id'];
    
    try {
        // ACTION: Charger les matières inscrites de l'élève
        if ($_GET['action'] === 'charger_matieres_inscrites') {
            $query = "SELECT 
                        i.id_inscription,
                        i.id_matiere,
                        m.nom_matiere,
                        m.description_matiere,
                        m.coefficient,
                        i.date_inscription,
                        i.statut_inscription,
                        i.frais_inscription,
                        i.annee_scolaire,
                        COUNT(DISTINCT c.id_cours) as nombre_cours,
                        GROUP_CONCAT(DISTINCT CONCAT(p.prenom, ' ', p.nom) SEPARATOR ', ') as professeurs
                      FROM inscription i
                      INNER JOIN matiere m ON i.id_matiere = m.id_matiere
                      LEFT JOIN cours c ON c.id_matiere = m.id_matiere 
                          AND c.niveau_etude = (SELECT niveau_etude FROM eleve WHERE id_eleve = ?)
                          AND c.statut = 'publié'
                      LEFT JOIN professeur p ON c.id_professeur = p.id_professeur
                      WHERE i.id_eleve = ?
                        AND i.statut_inscription != 'annulée'
                      GROUP BY i.id_inscription, i.id_matiere, m.nom_matiere, m.description_matiere, 
                               m.coefficient, i.date_inscription, i.statut_inscription, 
                               i.frais_inscription, i.annee_scolaire
                      ORDER BY i.date_inscription DESC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$id_eleve, $id_eleve]);
            $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les données
            $matieres_formatees = [];
            foreach ($matieres as $matiere) {
                $matieres_formatees[] = [
                    'id_inscription' => $matiere['id_inscription'],
                    'id_matiere' => $matiere['id_matiere'],
                    'nom_matiere' => $matiere['nom_matiere'],
                    'description_matiere' => $matiere['description_matiere'],
                    'coefficient' => $matiere['coefficient'],
                    'nombre_cours' => $matiere['nombre_cours'] ?? 0,
                    'professeurs' => $matiere['professeurs'] ?? 'Non assigné',
                    'date_inscription' => date('d/m/Y', strtotime($matiere['date_inscription'])),
                    'statut_inscription' => $matiere['statut_inscription'],
                    'frais_inscription' => number_format($matiere['frais_inscription'], 0, ',', ' '),
                    'annee_scolaire' => $matiere['annee_scolaire']
                ];
            }
            
            echo json_encode([
                'success' => true,
                'matieres' => $matieres_formatees,
                'total' => count($matieres_formatees)
            ]);
            exit;
        }
        
        // ACTION: Supprimer une inscription
        if ($_GET['action'] === 'supprimer_inscription') {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode([
                    'success' => false,
                    'message' => 'Méthode non autorisée'
                ]);
                exit;
            }
            
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            
            if (!isset($data['id_inscription'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID d\'inscription manquant'
                ]);
                exit;
            }
            
            $id_inscription = $data['id_inscription'];
            
            // Vérifier que l'inscription appartient bien à cet élève
            $query_check = "SELECT i.id_inscription, m.nom_matiere, i.statut_inscription
                            FROM inscription i
                            INNER JOIN matiere m ON i.id_matiere = m.id_matiere
                            WHERE i.id_inscription = ? AND i.id_eleve = ?";
            
            $stmt_check = $pdo->prepare($query_check);
            $stmt_check->execute([$id_inscription, $id_eleve]);
            $inscription = $stmt_check->fetch(PDO::FETCH_ASSOC);
            
            if (!$inscription) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Inscription introuvable ou accès non autorisé'
                ]);
                exit;
            }
            
            // Vérifier si l'inscription est validée
            if ($inscription['statut_inscription'] === 'validée') {
                echo json_encode([
                    'success' => false,
                    'message' => 'Impossible de supprimer une inscription validée. Veuillez contacter l\'administration.'
                ]);
                exit;
            }
            
            // Marquer comme annulée (pour garder l'historique)
            $query_delete = "UPDATE inscription 
                             SET statut_inscription = 'annulée' 
                             WHERE id_inscription = ? AND id_eleve = ?";
            
            $stmt_delete = $pdo->prepare($query_delete);
            $result = $stmt_delete->execute([$id_inscription, $id_eleve]);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => "La matière \"{$inscription['nom_matiere']}\" a été supprimée avec succès"
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression de l\'inscription'
                ]);
            }
            exit;
        }
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur serveur',
            'error' => $e->getMessage()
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
    // ========================================
    // VARIABLES GLOBALES
    // ========================================
    const coursesContainer = document.getElementById('coursesContainer');
    const coursesCount = document.getElementById('coursesCount');
    const deleteConfirmPopup = document.getElementById('deleteConfirmPopup');
    const deleteCourseName = document.getElementById('deleteCourseName');
    const cancelDelete = document.getElementById('cancelDelete');
    const confirmDelete = document.getElementById('confirmDelete');
    const successPopup = document.getElementById('successPopup');
    const errorPopup = document.getElementById('errorPopup');
    const closeErrorBtn = document.getElementById('closeErrorBtn');
    
    let currentDeleteId = null;
    let currentDeleteName = null;
    
    // Couleurs pour les matières
    const matiereColors = [
        'blue', 'purple', 'green', 'orange', 'cyan', 'red', 
        'pink', 'indigo', 'teal', 'amber'
    ];
    
    // Icônes pour les matières
    const matiereIcons = {
        'Mathématiques': 'fa-calculator',
        'Physique': 'fa-atom',
        'Chimie': 'fa-flask',
        'Français': 'fa-book',
        'Anglais': 'fa-language',
        'Espagnol': 'fa-globe',
        'Histoire': 'fa-landmark',
        'Géographie': 'fa-map',
        'SVT': 'fa-seedling',
        'Philosophie': 'fa-brain',
        'Sport': 'fa-running',
        'Informatique': 'fa-laptop-code',
        'Économie': 'fa-chart-line',
        'default': 'fa-book-open'
    };
    
    // ========================================
    // CHARGER LES MATIÈRES AU DÉMARRAGE
    // ========================================
    chargerMatieresInscrites();
    
    // ========================================
    // FONCTION: CHARGER LES MATIÈRES INSCRITES
    // ========================================
    function chargerMatieresInscrites() {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="loading-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Chargement de vos matières...</p>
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
                        afficherMatieres(data.matieres);
                        coursesCount.textContent = `${data.total} matière${data.total > 1 ? 's' : ''} cette année`;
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
    // FONCTION: AFFICHER LES MATIÈRES
    // ========================================
    function afficherMatieres(matieres) {
        coursesContainer.innerHTML = '';
        
        matieres.forEach((matiere, index) => {
            const color = matiereColors[index % matiereColors.length];
            const icon = getIconForMatiere(matiere.nom_matiere);
            const statutBadge = getStatutBadge(matiere.statut_inscription);
            
            const courseCard = `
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
                                <i class="fas fa-calendar"></i>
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
            
            coursesContainer.insertAdjacentHTML('beforeend', courseCard);
        });
        
        // Attacher les événements de suppression
        attacherEvenementsSuppression();
    }
    
    // ========================================
    // FONCTION: OBTENIR L'ICÔNE POUR UNE MATIÈRE
    // ========================================
    function getIconForMatiere(nomMatiere) {
        for (const [key, icon] of Object.entries(matiereIcons)) {
            if (nomMatiere.toLowerCase().includes(key.toLowerCase())) {
                return icon;
            }
        }
        return matiereIcons.default;
    }
    
    // ========================================
    // FONCTION: OBTENIR LE BADGE DE STATUT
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
    // FONCTION: AFFICHER L'ÉTAT VIDE
    // ========================================
    function afficherEmptyState() {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>Aucune matière inscrite</h3>
                    <p>Vous n'êtes inscrit à aucune matière pour le moment.</p>
                    <button id="btnInscriptionEmpty" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-plus"></i>
                        S'inscrire maintenant
                    </button>
                </div>
            </div>
        `;
        
        coursesCount.textContent = 'Aucune matière';
        
        // Bouton d'inscription dans l'état vide
        const btnInscriptionEmpty = document.getElementById('btnInscriptionEmpty');
        if (btnInscriptionEmpty) {
            btnInscriptionEmpty.addEventListener('click', () => {
                document.getElementById('btnOuvrirPopup').click();
            });
        }
    }
    
    // ========================================
    // FONCTION: AFFICHER ERREUR DE CHARGEMENT
    // ========================================
    function afficherErreurChargement(message) {
        coursesContainer.innerHTML = `
            <div class="col-12">
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle" style="color: #ff6b6b;"></i>
                    <h3>Erreur de chargement</h3>
                    <p>${htmlEscape(message)}</p>
                    <button id="btnRetryLoad" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2" style="margin: 0 auto;">
                        <i class="fas fa-redo"></i>
                        Réessayer
                    </button>
                </div>
            </div>
        `;
        
        coursesCount.textContent = 'Erreur';
        
        const btnRetryLoad = document.getElementById('btnRetryLoad');
        if (btnRetryLoad) {
            btnRetryLoad.addEventListener('click', chargerMatieresInscrites);
        }
    }
    
    // ========================================
    // FONCTION: ATTACHER ÉVÉNEMENTS DE SUPPRESSION
    // ========================================
    function attacherEvenementsSuppression() {
        const deleteButtons = document.querySelectorAll('.delete-btn');
        
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                
                const id = this.dataset.id;
                const name = this.dataset.name;
                const statut = this.dataset.statut;
                
                // Vérifier si la matière est validée
                if (statut === 'validée') {
                    afficherErreur('Impossible de supprimer une inscription validée. Veuillez contacter l\'administration.');
                    return;
                }
                
                currentDeleteId = id;
                currentDeleteName = name;
                
                deleteCourseName.textContent = name;
                deleteConfirmPopup.classList.add('active');
            });
        });
    }
    
    // ========================================
    // ÉVÉNEMENT: ANNULER LA SUPPRESSION
    // ========================================
    cancelDelete.addEventListener('click', () => {
        deleteConfirmPopup.classList.remove('active');
        currentDeleteId = null;
        currentDeleteName = null;
    });
    
    // Fermer en cliquant sur le fond
    deleteConfirmPopup.addEventListener('click', (e) => {
        if (e.target === deleteConfirmPopup) {
            deleteConfirmPopup.classList.remove('active');
            currentDeleteId = null;
            currentDeleteName = null;
        }
    });
    
    // ========================================
    // ÉVÉNEMENT: CONFIRMER LA SUPPRESSION
    // ========================================
    confirmDelete.addEventListener('click', function() {
        if (!currentDeleteId) return;
        
        // Désactiver le bouton pendant la requête
        confirmDelete.disabled = true;
        confirmDelete.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Suppression...';
        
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
                deleteConfirmPopup.classList.remove('active');
                afficherSucces(data.message || 'La matière a été supprimée avec succès');
            } else {
                deleteConfirmPopup.classList.remove('active');
                afficherErreur(data.message || 'Erreur lors de la suppression');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            deleteConfirmPopup.classList.remove('active');
            afficherErreur('Erreur de connexion. Veuillez réessayer.');
        })
        .finally(() => {
            confirmDelete.disabled = false;
            confirmDelete.innerHTML = '<i class="fas fa-trash"></i> Supprimer';
            currentDeleteId = null;
            currentDeleteName = null;
        });
    });
    
    // ========================================
    // FONCTION: AFFICHER POPUP DE SUCCÈS
    // ========================================
    function afficherSucces(message) {
        const successMessage = document.getElementById('successMessage');
        const successCountdown = document.getElementById('successCountdown');
        
        successMessage.textContent = message;
        successPopup.classList.add('active');
        
        let secondes = 2;
        successCountdown.textContent = secondes;
        
        const interval = setInterval(() => {
            secondes--;
            successCountdown.textContent = secondes;
            
            if (secondes <= 0) {
                clearInterval(interval);
                successPopup.classList.remove('active');
                // Recharger les matières
                chargerMatieresInscrites();
            }
        }, 1000);
    }
    
    // ========================================
    // FONCTION: AFFICHER POPUP D'ERREUR
    // ========================================
    function afficherErreur(message) {
        const errorMessage = document.getElementById('errorMessage');
        errorMessage.textContent = message;
        errorPopup.classList.add('active');
    }
    
    // Fermer le popup d'erreur
    closeErrorBtn.addEventListener('click', () => {
        errorPopup.classList.remove('active');
    });
    
    errorPopup.addEventListener('click', (e) => {
        if (e.target === errorPopup) {
            errorPopup.classList.remove('active');
        }
    });
    
    // ========================================
    // FONCTION: ÉCHAPPER HTML
    // ========================================
    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
    
    // ========================================
    // GESTION DU POPUP D'INSCRIPTION (code existant)
    // ========================================
    const btnOuvrirPopup = document.getElementById('btnOuvrirPopup');
    const prepaPopup = document.getElementById('prepaPopup');
    
    if (btnOuvrirPopup && prepaPopup) {
        const prepaClose = document.getElementById('prepaClose');
        const prepaCancel = document.getElementById('prepaCancel');
        const prepaSubmit = document.getElementById('prepaSubmit');
        const matieresContainer = document.getElementById('matieresContainer');
        
        let matieresSelectionnees = new Set();
        
        // Créer les popups d'inscription
        creerPopupsInscription();
        
        // Ouvrir le popup
        btnOuvrirPopup.addEventListener('click', function() {
            prepaPopup.classList.add('active');
            chargerMatieres();
        });
        
        // Charger les matières disponibles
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
                        afficherMatieresDisponibles(data.matieres);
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
        
        // Afficher les matières disponibles par catégorie
        function afficherMatieresDisponibles(matieresByCategorie) {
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
            
            prepaSubmit.disabled = matieresSelectionnees.size === 0;
            console.log('Matières sélectionnées:', Array.from(matieresSelectionnees));
        }
        
        // Créer les popups d'inscription
        function creerPopupsInscription() {
            // Popup de succès inscription
            const successInscriptionHTML = `
                <div id="responseInscriptionPopup" class="response-popup">
                    <div class="response-popup-content success">
                        <div class="response-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="response-title">Inscription réussie !</h3>
                        <p id="responseInscriptionMessage" class="response-message"></p>
                        <div class="response-countdown">
                            <i class="fas fa-clock"></i>
                            Redirection dans <span id="responseInscriptionCountdown">2</span>s...
                        </div>
                    </div>
                </div>
            `;
            
            // Popup d'erreur inscription
            const errorInscriptionHTML = `
                <div id="errorInscriptionPopup" class="response-popup">
                    <div class="response-popup-content error">
                        <div class="response-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <h3 class="response-title">Erreur d'inscription</h3>
                        <p id="errorInscriptionMessage" class="response-message"></p>
                        <button id="retryInscriptionBtn" class="retry-btn">
                            <i class="fas fa-redo"></i> Réessayer
                        </button>
                    </div>
                </div>
            `;
            
            // Ajouter au DOM
            document.body.insertAdjacentHTML('beforeend', successInscriptionHTML);
            document.body.insertAdjacentHTML('beforeend', errorInscriptionHTML);
            
            // Gérer le bouton réessayer
            document.getElementById('retryInscriptionBtn').addEventListener('click', function() {
                document.getElementById('errorInscriptionPopup').classList.remove('active');
                prepaSubmit.disabled = false;
                prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
            });
        }
        
        // Afficher popup de succès inscription
        function afficherSuccesInscription(message) {
            const popup = document.getElementById('responseInscriptionPopup');
            const messageElement = document.getElementById('responseInscriptionMessage');
            const countdownElement = document.getElementById('responseInscriptionCountdown');
            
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
        
        // Afficher popup d'erreur inscription
        function afficherErreurInscription(message) {
            const popup = document.getElementById('errorInscriptionPopup');
            const messageElement = document.getElementById('errorInscriptionMessage');
            
            messageElement.textContent = message;
            popup.classList.add('active');
        }
        
        // Soumettre le formulaire d'inscription
        prepaSubmit.addEventListener('click', function() {
            if (matieresSelectionnees.size === 0) {
                afficherErreurInscription('Veuillez sélectionner au moins une matière');
                return;
            }
            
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
                        prepaPopup.classList.remove('active');
                        afficherSuccesInscription(data.message || 'Votre inscription a été enregistrée avec succès !');
                    } else {
                        afficherErreurInscription(data.message || 'Erreur lors de l\'inscription. Veuillez réessayer.');
                    }
                } catch (e) {
                    console.error('Erreur parsing JSON:', e);
                    afficherErreurInscription('Erreur: réponse invalide du serveur. Veuillez réessayer.');
                }
            })
            .catch(error => {
                console.error('Erreur fetch:', error);
                afficherErreurInscription('Erreur de connexion. Veuillez vérifier votre connexion internet et réessayer.');
            });
        });
        
        // Fermer le popup d'inscription
        prepaClose.addEventListener('click', fermerPopupInscription);
        prepaCancel.addEventListener('click', fermerPopupInscription);
        
        prepaPopup.addEventListener('click', function(e) {
            if (e.target === prepaPopup) {
                fermerPopupInscription();
            }
        });
        
        function fermerPopupInscription() {
            prepaPopup.classList.remove('active');
            matieresSelectionnees.clear();
            prepaSubmit.disabled = true;
            prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
            
            document.querySelectorAll('.matiere-item.selected').forEach(item => {
                item.classList.remove('selected');
            });
        }
    }
});

// ========================================
// GESTION DU THÈME (DARK/LIGHT MODE)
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
// MENU HAMBURGER (MOBILE)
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
        if (notificationPopup) {
            notificationPopup.classList.remove('active');
        }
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

// Marquer toutes les notifications comme lues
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

// ========================================
// GESTION RESPONSIVE
// ========================================
function checkScreenSize() {
    if (window.innerWidth <= 992) {
        if (sidebar) sidebar.classList.add('hidden');
    } else {
        if (sidebar) sidebar.classList.remove('hidden');
        if (sidebar) sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
    }
}

checkScreenSize();
window.addEventListener('resize', checkScreenSize);
    </script>
</body>
</html>