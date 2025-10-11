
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

<?php
require_once './config/cheksession.php';
checkUserType('eleve');

// Traitement AJAX pour charger les matières disponibles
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

// Traitement AJAX pour charger les matières de l'élève
if (isset($_GET['action']) && $_GET['action'] === 'charger_matieres_eleve') {
    header('Content-Type: application/json');
    
    try {
        $user_id = $_SESSION['user_id'];
        
        // Récupérer les matières de l'élève depuis la table inscription
        $stmt = $pdo->prepare("
            SELECT DISTINCT 
                m.id_matiere,
                m.nom_matiere,
                m.description_matiere,
                m.coefficient,
                i.date_inscription,
                i.statut_inscription,
                pm.id_professeur,
                p.nom as nom_professeur,
                p.prenom as prenom_professeur
            FROM inscription i
            JOIN matiere m ON i.id_matiere = m.id_matiere
            LEFT JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere AND pm.annee_scolaire = i.annee_scolaire AND pm.statut = 'actif'
            LEFT JOIN professeur p ON pm.id_professeur = p.id_professeur
            WHERE i.id_eleve = ? 
            AND i.annee_scolaire = '2024-2025'
            AND i.statut_inscription = 'validée'
            AND m.statut = 'active'
            ORDER BY m.nom_matiere ASC
        ");
        $stmt->execute([$user_id]);
        $matieresEleve = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'matieres' => $matieresEleve
        ]);
        exit;
        
    } catch (PDOException $e) {
        error_log("Erreur charger_matieres_eleve: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors du chargement de vos matières'
        ]);
        exit;
    }
}

// Traitement pour supprimer une matière
if (isset($_POST['action']) && $_POST['action'] === 'supprimer_matiere') {
    header('Content-Type: application/json');
    
    try {
        $user_id = $_SESSION['user_id'];
        $id_matiere = $_POST['id_matiere'];
        
        // Vérifier que l'élève est bien inscrit à cette matière
        $stmt = $pdo->prepare("
            SELECT id_inscription FROM inscription 
            WHERE id_eleve = ? AND id_matiere = ? AND statut_inscription = 'validée'
        ");
        $stmt->execute([$user_id, $id_matiere]);
        $inscription = $stmt->fetch();
        
        if (!$inscription) {
            echo json_encode([
                'success' => false,
                'message' => 'Vous n\'êtes pas inscrit à cette matière'
            ]);
            exit;
        }
        
        // Supprimer l'inscription
        $stmt = $pdo->prepare("
            DELETE FROM inscription 
            WHERE id_eleve = ? AND id_matiere = ?
        ");
        $stmt->execute([$user_id, $id_matiere]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Matière supprimée avec succès. Rafraîchissement dans 2 secondes...'
        ]);
        exit;
        
    } catch (PDOException $e) {
        error_log("Erreur supprimer_matiere: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la suppression'
        ]);
        exit;
    }
}

$user = getUserInfo();
?>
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
            <p class="section-subtitle">Chargement...</p>
        </div>
        <button id="btnOuvrirPopup" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-2 px-4 rounded-lg transition duration-200 flex items-center gap-2">
            <i class="fas fa-graduation-cap"></i>
            S'inscrire au prépa
        </button>
    </div>
    <div class="row g-3" id="coursesContainer">
        <!-- Les matières seront chargées dynamiquement ici -->
    </div>
</div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
    <script>document.addEventListener('DOMContentLoaded', function() {
    const btnOuvrirPopup = document.getElementById('btnOuvrirPopup');
    const prepaPopup = document.getElementById('prepaPopup');
    const prepaClose = document.getElementById('prepaClose');
    const prepaCancel = document.getElementById('prepaCancel');
    const prepaSubmit = document.getElementById('prepaSubmit');
    const matieresContainer = document.getElementById('matieresContainer');
    
    let matieresSelectionnees = new Set();

    // Créer les popups de succès et d'erreur
    creerPopups();

    // Ouvrir le popup
    btnOuvrirPopup.addEventListener('click', function() {
        prepaPopup.classList.add('active');
        chargerMatieres();
    });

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

        prepaSubmit.disabled = matieresSelectionnees.size === 0;
        console.log('Matières sélectionnées:', Array.from(matieresSelectionnees));
    }

    // Créer les popups de succès et d'erreur
    function creerPopups() {
        // Popup de succès
        const successPopupHTML = `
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
        `;

        // Popup d'erreur
        const errorPopupHTML = `
            <div id="errorPopup" class="response-popup">
                <div class="response-popup-content error">
                    <div class="response-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h3 class="response-title">Erreur d'inscription</h3>
                    <p id="errorMessage" class="response-message"></p>
                    <button id="retryBtn" class="retry-btn">
                        <i class="fas fa-redo"></i> Réessayer
                    </button>
                </div>
            </div>
        `;

        // Styles CSS
        const styleHTML = `
            <style>
                .response-popup {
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

                .response-popup.active {
                    opacity: 1;
                    visibility: visible;
                }

                .response-popup-content {
                    background: white;
                    padding: 40px;
                    border-radius: 20px;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                    text-align: center;
                    max-width: 450px;
                    width: 90%;
                    transform: translateY(-20px);
                    transition: transform 0.3s ease;
                }

                .response-popup.active .response-popup-content {
                    transform: translateY(0);
                }

                body.dark-mode .response-popup-content {
                    background: #2a2a2a;
                    color: #e0e0e0;
                }

                .response-icon {
                    width: 80px;
                    height: 80px;
                    margin: 0 auto 20px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 40px;
                }

                .response-popup-content.success .response-icon {
                    background: linear-gradient(135deg, #11998e, #38ef7d);
                    color: white;
                    animation: successPulse 0.6s ease;
                }

                .response-popup-content.error .response-icon {
                    background: linear-gradient(135deg, #eb3349, #f45c43);
                    color: white;
                    animation: errorShake 0.5s ease;
                }

                @keyframes successPulse {
                    0%, 100% { transform: scale(1); }
                    50% { transform: scale(1.1); }
                }

                @keyframes errorShake {
                    0%, 100% { transform: translateX(0); }
                    25% { transform: translateX(-10px); }
                    75% { transform: translateX(10px); }
                }

                .response-title {
                    font-size: 24px;
                    font-weight: 700;
                    margin-bottom: 15px;
                    color: #333;
                }

                body.dark-mode .response-title {
                    color: #e0e0e0;
                }

                .response-message {
                    font-size: 16px;
                    color: #666;
                    margin-bottom: 20px;
                    line-height: 1.6;
                }

                body.dark-mode .response-message {
                    color: #b0b0b0;
                }

                .response-countdown {
                    font-size: 14px;
                    color: #11998e;
                    font-weight: 600;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                }

                body.dark-mode .response-countdown {
                    color: #38ef7d;
                }

                #responseCountdown {
                    font-size: 20px;
                    font-weight: 700;
                }

                .retry-btn {
                    background: linear-gradient(135deg, #667eea, #764ba2);
                    color: white;
                    border: none;
                    padding: 12px 30px;
                    border-radius: 25px;
                    font-size: 16px;
                    font-weight: 600;
                    cursor: pointer;
                    display: inline-flex;
                    align-items: center;
                    gap: 10px;
                    transition: all 0.3s ease;
                }

                .retry-btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
                }

                .retry-btn:active {
                    transform: translateY(0);
                }

                body.dark-mode .retry-btn {
                    background: linear-gradient(135deg, #764ba2, #667eea);
                }
            </style>
        `;

        // Ajouter au DOM
        document.body.insertAdjacentHTML('beforeend', styleHTML);
        document.body.insertAdjacentHTML('beforeend', successPopupHTML);
        document.body.insertAdjacentHTML('beforeend', errorPopupHTML);

        // Gérer le bouton réessayer
        document.getElementById('retryBtn').addEventListener('click', function() {
            document.getElementById('errorPopup').classList.remove('active');
            prepaSubmit.disabled = false;
            prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';
        });
    }

    // Afficher popup de succès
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

    // Afficher popup d'erreur
    function afficherErreur(message) {
        const popup = document.getElementById('errorPopup');
        const messageElement = document.getElementById('errorMessage');

        messageElement.textContent = message;
        popup.classList.add('active');
    }

    // Soumettre le formulaire d'inscription
    prepaSubmit.addEventListener('click', function() {
        if (matieresSelectionnees.size === 0) {
            afficherErreur('Veuillez sélectionner au moins une matière');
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
                    afficherSucces(data.message || 'Votre inscription a été enregistrée avec succès !');
                } else {
                    afficherErreur(data.message || 'Erreur lors de l\'inscription. Veuillez réessayer.');
                }
            } catch (e) {
                console.error('Erreur parsing JSON:', e);
                afficherErreur('Erreur: réponse invalide du serveur. Veuillez réessayer.');
            }
        })
        .catch(error => {
            console.error('Erreur fetch:', error);
            afficherErreur('Erreur de connexion. Veuillez vérifier votre connexion internet et réessayer.');
        });
    });

    // Fermer le popup
    prepaClose.addEventListener('click', fermerPopup);
    prepaCancel.addEventListener('click', fermerPopup);

    prepaPopup.addEventListener('click', function(e) {
        if (e.target === prepaPopup) {
            fermerPopup();
        }
    });

    function fermerPopup() {
        prepaPopup.classList.remove('active');
        matieresSelectionnees.clear();
        prepaSubmit.disabled = true;
        prepaSubmit.innerHTML = '<i class="fas fa-check"></i> Valider l\'inscription';

        document.querySelectorAll('.matiere-item.selected').forEach(item => {
            item.classList.remove('selected');
        });
    }

    function htmlEscape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Charger les matières de l'élève au chargement de la page
    chargerMatieresEleve();

    function chargerMatieresEleve() {
        const coursesContainer = document.getElementById('coursesContainer');
        coursesContainer.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="loading">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p class="mt-3">Chargement de vos matières...</p>
                </div>
            </div>
        `;

        fetch('?action=charger_matieres_eleve')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    afficherMatieresEleve(data.matieres);
                    // Mettre à jour le compteur
                    const sectionSubtitle = document.querySelector('.section-subtitle');
                    if (sectionSubtitle) {
                        sectionSubtitle.textContent = `${data.matieres.length} cours cette année`;
                    }
                } else {
                    coursesContainer.innerHTML = `
                        <div class="col-12">
                            <div class="alert alert-warning text-center">
                                <i class="fas fa-exclamation-triangle"></i>
                                ${data.message || 'Aucune matière trouvée'}
                            </div>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                coursesContainer.innerHTML = `
                    <div class="col-12">
                        <div class="alert alert-danger text-center">
                            <i class="fas fa-exclamation-circle"></i>
                            Erreur lors du chargement de vos matières
                        </div>
                    </div>
                `;
            });
    }

    function afficherMatieresEleve(matieres) {
        const coursesContainer = document.getElementById('coursesContainer');
        
        if (matieres.length === 0) {
            coursesContainer.innerHTML = `
                <div class="col-12">
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h4>Aucune matière inscrite</h4>
                        <p class="text-muted">Inscrivez-vous à des matières pour commencer</p>
                        <button id="btnOuvrirPopup" class="btn btn-primary mt-3">
                            <i class="fas fa-graduation-cap"></i>
                            S'inscrire au prépa
                        </button>
                    </div>
                </div>
            `;
            return;
        }

        coursesContainer.innerHTML = '';

        // Couleurs et icônes pour les matières
        const matiereStyles = {
            'Mathématiques': { color: 'blue', icon: 'fa-calculator' },
            'Physique-Chimie': { color: 'red', icon: 'fa-atom' },
            'SVT': { color: 'cyan', icon: 'fa-seedling' },
            'Français': { color: 'purple', icon: 'fa-book' },
            'Anglais': { color: 'green', icon: 'fa-language' },
            'Histoire-Géographie': { color: 'orange', icon: 'fa-globe' },
            'Philosophie': { color: 'pink', icon: 'fa-brain' },
            'Informatique': { color: 'indigo', icon: 'fa-laptop-code' },
            'Économie': { color: 'teal', icon: 'fa-chart-line' },
            'Sport': { color: 'amber', icon: 'fa-running' }
        };

        matieres.forEach(matiere => {
            const style = matiereStyles[matiere.nom_matiere] || { color: 'gray', icon: 'fa-book' };
            const professeur = matiere.nom_professeur ? `M. ${matiere.nom_professeur}` : 'Professeur non assigné';

            const courseCard = `
                <div class="col-md-6 col-lg-4" data-course-id="${matiere.id_matiere}">
                    <div class="course-card ${style.color}">
                        <div class="course-header">
                            <div>
                                <h4 class="course-title">${matiere.nom_matiere}</h4>
                                <p class="course-teacher">${professeur}</p>
                            </div>
                            <div class="course-icon ${style.color}">
                                <i class="fas ${style.icon}"></i>
                            </div>
                        </div>
                        <div class="course-info">
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Inscrit le ${new Date(matiere.date_inscription).toLocaleDateString('fr-FR')}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-weight-hanging"></i>
                                <span>Coefficient: ${matiere.coefficient}</span>
                            </div>
                        </div>
                        <div class="course-footer">
                            <div class="course-actions">
                                <button class="delete-btn" data-matiere-id="${matiere.id_matiere}" data-matiere-name="${matiere.nom_matiere}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            coursesContainer.insertAdjacentHTML('beforeend', courseCard);
        });

        // Réattacher les événements de suppression
        attacherEvenementsSuppression();
    }

    function attacherEvenementsSuppression() {
        const deleteButtons = document.querySelectorAll('.delete-btn');
        
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const matiereId = btn.getAttribute('data-matiere-id');
                const matiereName = btn.getAttribute('data-matiere-name');
                
                currentCourseToDelete = { id: matiereId, name: matiereName };
                courseToDeleteSpan.textContent = matiereName;
                deletePopup.classList.add('active');
                overlay.classList.add('active');
            });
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
    const notificationPopup = document.getElementById('notificationPopup');
    const prepaPopup = document.getElementById('prepaPopup');
    const deletePopup = document.getElementById('deletePopup');
    if (notificationPopup) notificationPopup.classList.remove('active');
    if (prepaPopup) prepaPopup.classList.remove('active');
    if (deletePopup) deletePopup.classList.remove('active');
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

// Gestion de la suppression des cours
const deletePopup = document.getElementById('deletePopup');
const deleteClose = document.getElementById('deleteClose');
const cancelDeleteBtn = document.getElementById('cancelDelete');
const confirmDeleteBtn = document.getElementById('confirmDelete');
const courseToDeleteSpan = document.getElementById('courseToDelete');
let currentCourseToDelete = null;

// Fermeture du popup de suppression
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

// Confirmation de suppression avec rafraîchissement
if (confirmDeleteBtn) {
    confirmDeleteBtn.addEventListener('click', () => {
        if (currentCourseToDelete) {
            supprimerMatiere(currentCourseToDelete.id, currentCourseToDelete.name);
        }
    });
}

function supprimerMatiere(matiereId, matiereName) {
    const courseCard = document.querySelector(`[data-course-id="${matiereId}"]`);
    
    // Animation de suppression
    if (courseCard) {
        courseCard.style.opacity = '0';
        courseCard.style.transform = 'scale(0.9)';
        courseCard.style.transition = 'all 0.3s ease';
    }

    // Envoyer la requête de suppression au serveur
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=supprimer_matiere&id_matiere=${matiereId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Afficher le popup de succès
            afficherSuccesSuppression(data.message || 'Matière supprimée avec succès');
        } else {
            // Annuler l'animation en cas d'erreur
            if (courseCard) {
                courseCard.style.opacity = '1';
                courseCard.style.transform = 'scale(1)';
            }
            alert(`Erreur: ${data.message}`);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        // Annuler l'animation en cas d'erreur
        if (courseCard) {
            courseCard.style.opacity = '1';
            courseCard.style.transform = 'scale(1)';
        }
        alert('Erreur lors de la suppression. Veuillez réessayer.');
    });

    deletePopup.classList.remove('active');
    overlay.classList.remove('active');
    currentCourseToDelete = null;
}

function afficherSuccesSuppression(message) {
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
            // Rafraîchir la page
            window.location.reload();
        }
    }, 1000);
}
    </script>
</body>
</html>