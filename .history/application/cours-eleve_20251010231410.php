
<?php
require_once './config/cheksession.php';

checkUserType('eleve');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['action']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Vous devez être connecté'
        ]);
        exit;
    }
}


// Gérer les requêtes AJAX
if (isset($_GET['action']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // ACTION: Charger les devoirs de l'élève
    if (isset($_GET['action']) && $_GET['action'] === 'charger_devoirs') {
        try {
            $id_eleve = $_SESSION['user_id'];
            
            // Récupérer le niveau de l'élève
            $query_niveau = "SELECT niveau_etude FROM eleve WHERE id_eleve = ?";
            $stmt_niveau = $pdo->prepare($query_niveau);
            $stmt_niveau->execute([$id_eleve]);
            $eleve = $stmt_niveau->fetch(PDO::FETCH_ASSOC);
            
            if (!$eleve) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Élève introuvable'
                ]);
                exit;
            }
            
            $niveau_etude = $eleve['niveau_etude'];
            
            // Récupérer les devoirs avec leur statut de rendu
            $query = "SELECT 
                        d.id_devoir,
                        d.titre_devoir,
                        d.description_devoir,
                        d.enonce_devoir,
                        d.fichier_enonce,
                        d.date_creation,
                        d.date_limite,
                        d.note_max,
                        d.type_devoir,
                        m.nom_matiere,
                        m.id_matiere,
                        CONCAT(p.prenom, ' ', p.nom) as professeur,
                        dr.id_devoir_rendre,
                        dr.date_rendu,
                        dr.note_obtenue,
                        dr.statut as statut_rendu,
                        dr.commentaire_professeur,
                        CASE 
                            WHEN dr.id_devoir_rendre IS NULL THEN 'en_cours'
                            WHEN dr.statut = 'noté' THEN 'corrige'
                            WHEN dr.statut IN ('rendu', 'en_attente') THEN 'rendu'
                            ELSE 'en_cours'
                        END as statut_global
                      FROM devoir d
                      INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                      INNER JOIN professeur p ON d.id_professeur = p.id_professeur
                      INNER JOIN inscription i ON i.id_matiere = m.id_matiere 
                          AND i.id_eleve = ? 
                          AND i.statut_inscription != 'annulée'
                      LEFT JOIN devoirs_rendre dr ON dr.id_devoir = d.id_devoir 
                          AND dr.id_eleve = ?
                      WHERE d.niveau_etude = ?
                        AND d.statut = 'publié'
                      ORDER BY 
                        CASE 
                            WHEN dr.id_devoir_rendre IS NULL THEN 1
                            WHEN dr.statut = 'rendu' THEN 2
                            WHEN dr.statut = 'noté' THEN 3
                            ELSE 4
                        END,
                        d.date_limite ASC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$id_eleve, $id_eleve, $niveau_etude]);
            $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $devoirs_formates = [];
            foreach ($devoirs as $devoir) {
                // Calculer les jours restants
                $date_limite = new DateTime($devoir['date_limite']);
                $date_actuelle = new DateTime();
                $jours_restants = $date_actuelle->diff($date_limite)->days;
                $est_en_retard = $date_actuelle > $date_limite;
                
                $devoirs_formates[] = [
                    'id_devoir' => $devoir['id_devoir'],
                    'titre_devoir' => $devoir['titre_devoir'],
                    'description_devoir' => $devoir['description_devoir'],
                    'enonce_devoir' => $devoir['enonce_devoir'],
                    'fichier_enonce' => $devoir['fichier_enonce'],
                    'date_limite' => date('d/m/Y', strtotime($devoir['date_limite'])),
                    'date_limite_raw' => $devoir['date_limite'],
                    'jours_restants' => $est_en_retard ? 0 : $jours_restants,
                    'est_en_retard' => $est_en_retard,
                    'note_max' => $devoir['note_max'],
                    'type_devoir' => $devoir['type_devoir'],
                    'nom_matiere' => $devoir['nom_matiere'],
                    'id_matiere' => $devoir['id_matiere'],
                    'professeur' => $devoir['professeur'],
                    'statut_global' => $devoir['statut_global'],
                    'id_devoir_rendre' => $devoir['id_devoir_rendre'],
                    'date_rendu' => $devoir['date_rendu'] ? date('d/m/Y', strtotime($devoir['date_rendu'])) : null,
                    'note_obtenue' => $devoir['note_obtenue'],
                    'statut_rendu' => $devoir['statut_rendu'],
                    'commentaire_professeur' => $devoir['commentaire_professeur'],
                    'type_devoir_text' => match($devoir['type_devoir']) {
                        'contrôle' => 'Contrôle',
                        'devoir_maison' => 'Devoir maison',
                        'exercice' => 'Exercice',
                        'projet' => 'Projet',
                        default => 'Devoir'
                    }
                ];
            }
            
            // Compter les devoirs par statut
            $stats = [
                'en_cours' => 0,
                'rendus' => 0,
                'corriges' => 0,
                'moyenne' => 0
            ];
            
            $total_notes = 0;
            $nb_notes = 0;
            
            foreach ($devoirs_formates as $devoir) {
                if ($devoir['statut_global'] === 'en_cours') {
                    $stats['en_cours']++;
                } elseif ($devoir['statut_global'] === 'rendu') {
                    $stats['rendus']++;
                } elseif ($devoir['statut_global'] === 'corrige') {
                    $stats['corriges']++;
                    if ($devoir['note_obtenue']) {
                        $total_notes += $devoir['note_obtenue'];
                        $nb_notes++;
                    }
                }
            }
            
            if ($nb_notes > 0) {
                $stats['moyenne'] = round($total_notes / $nb_notes, 2);
            }
            
            echo json_encode([
                'success' => true,
                'devoirs' => $devoirs_formates,
                'stats' => $stats
            ]);
            exit;
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la récupération des devoirs',
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    // ACTION: Soumettre un devoir
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'soumettre_devoir') {
        try {
            $id_eleve = $_SESSION['user_id'];
            $id_devoir = $_POST['id_devoir'] ?? null;
            $commentaire = $_POST['commentaire'] ?? '';
            $est_modification = isset($_POST['est_modification']) && $_POST['est_modification'] === '1';
            $id_devoir_rendre = $_POST['id_devoir_rendre'] ?? null;
            
            if (!$id_devoir) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID du devoir manquant'
                ]);
                exit;
            }
            
            // Récupérer les informations du devoir
            $query_devoir = "SELECT d.*, e.niveau_etude 
                            FROM devoir d, eleve e
                            WHERE d.id_devoir = ? AND e.id_eleve = ?";
            $stmt_devoir = $pdo->prepare($query_devoir);
            $stmt_devoir->execute([$id_devoir, $id_eleve]);
            $devoir = $stmt_devoir->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Devoir introuvable'
                ]);
                exit;
            }
            
            // Gérer l'upload du fichier
            $fichier_rendu = null;
            if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/devoirs_rendus/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
                $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                
                if (!in_array(strtolower($file_extension), $allowed_extensions)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Type de fichier non autorisé. Formats acceptés : PDF, DOC, DOCX, JPG, PNG'
                    ]);
                    exit;
                }
                
                // Vérifier la taille (max 10MB)
                if ($_FILES['fichier']['size'] > 10 * 1024 * 1024) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Fichier trop volumineux. Taille maximale : 10MB'
                    ]);
                    exit;
                }
                
                $file_name = $id_eleve . '_' . $id_devoir . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['fichier']['tmp_name'], $file_path)) {
                    $fichier_rendu = $file_path;
                }
            }
            
            if (!$fichier_rendu) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Erreur lors de l\'upload du fichier'
                ]);
                exit;
            }
            
            $date_actuelle = date('Y-m-d H:i:s');
            $date_limite = new DateTime($devoir['date_limite']);
            $date_rendu = new DateTime($date_actuelle);
            $est_en_retard = $date_rendu > $date_limite;
            $statut = $est_en_retard ? 'en_retard' : 'rendu';
            
            // Si c'est une modification
            if ($est_modification && $id_devoir_rendre) {
                // Vérifier que le devoir rendu appartient bien à cet élève
                $query_check = "SELECT fichier_rendu FROM devoirs_rendre 
                               WHERE id_devoir_rendre = ? AND id_eleve = ?";
                $stmt_check = $pdo->prepare($query_check);
                $stmt_check->execute([$id_devoir_rendre, $id_eleve]);
                $devoir_existant = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$devoir_existant) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Devoir rendu introuvable'
                    ]);
                    exit;
                }
                
                // Supprimer l'ancien fichier
                if ($devoir_existant['fichier_rendu'] && file_exists($devoir_existant['fichier_rendu'])) {
                    unlink($devoir_existant['fichier_rendu']);
                }
                
                // Mise à jour du devoir existant
                $query_update = "UPDATE devoirs_rendre 
                                SET fichier_rendu = ?,
                                    date_rendu = ?,
                                    statut = ?
                                WHERE id_devoir_rendre = ? AND id_eleve = ?";
                
                $stmt_update = $pdo->prepare($query_update);
                $result = $stmt_update->execute([
                    $fichier_rendu,
                    $date_actuelle,
                    $statut,
                    $id_devoir_rendre,
                    $id_eleve
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Votre devoir a été modifié avec succès !'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erreur lors de la modification'
                    ]);
                }
            } else {
                // Vérifier si l'élève n'a pas déjà rendu ce devoir
                $query_check = "SELECT id_devoir_rendre FROM devoirs_rendre 
                               WHERE id_devoir = ? AND id_eleve = ?";
                $stmt_check = $pdo->prepare($query_check);
                $stmt_check->execute([$id_devoir, $id_eleve]);
                
                if ($stmt_check->fetch()) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Vous avez déjà rendu ce devoir. Utilisez le bouton "Modifier" pour le mettre à jour.'
                    ]);
                    exit;
                }
                
                // Insertion d'un nouveau devoir rendu
                $query_insert = "INSERT INTO devoirs_rendre (
                                    id_devoir, 
                                    id_eleve, 
                                    titre_devoir,
                                    description_devoir,
                                    enonce_devoir,
                                    fichier_enonce,
                                    fichier_rendu,
                                    date_limite,
                                    date_rendu,
                                    note_max,
                                    id_matiere,
                                    id_professeur,
                                    niveau_etude,
                                    type_devoir,
                                    statut
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $pdo->prepare($query_insert);
                $result = $stmt_insert->execute([
                    $id_devoir,
                    $id_eleve,
                    $devoir['titre_devoir'],
                    $devoir['description_devoir'],
                    $devoir['enonce_devoir'],
                    $devoir['fichier_enonce'],
                    $fichier_rendu,
                    $devoir['date_limite'],
                    $date_actuelle,
                    $devoir['note_max'],
                    $devoir['id_matiere'],
                    $devoir['id_professeur'],
                    $devoir['niveau_etude'],
                    $devoir['type_devoir'],
                    $statut
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Votre devoir a été soumis avec succès !'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erreur lors de la soumission'
                    ]);
                }
            }
            exit;
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la soumission du devoir',
                'error' => $e->getMessage()
            ]);
            exit;
        }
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