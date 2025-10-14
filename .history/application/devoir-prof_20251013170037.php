<?php
require_once './config/cheksession.php';

/**
 * Code à placer en HAUT de la page HTML des devoirs du professeur
 * Récupère tous les devoirs créés par le prof et les devoirs rendus par les élèves
 */

checkUserType('professeur');

// Récupérer les infos du professeur connecté
$user_info = getUserInfo();
$id_professeur = $user_info['user_id'];
$annee_scolaire = '2025-2026'; // Ou depuis une config

try {
    // ========================================
    // 1. RÉCUPÉRER LES MATIÈRES DU PROFESSEUR
    // ========================================
    $stmt_matieres = $pdo->prepare("
       SELECT DISTINCT
    m.id_matiere,
    m.nom_matiere
FROM prof_matiere pm
INNER JOIN matiere m ON pm.id_matiere = m.id_matiere
WHERE pm.id_professeur = :id_professeur
ORDER BY m.nom_matiere
    ");
    $stmt_matieres->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
    $matieres_json = json_encode($matieres, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 2. RÉCUPÉRER LES NIVEAUX D'ÉTUDE DU PROFESSEUR
    // ========================================
    $stmt_niveaux = $pdo->prepare("
    
sql
SELECT DISTINCT n.niveau_etude
FROM niveau_etude n
WHERE n.id_professeur = ;id_professeur
  AND n.annee_scolaire = :annee_scolaire
ORDER BY n.niveau_etude;


    ");
    $stmt_niveaux->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $niveaux = $stmt_niveaux->fetchAll(PDO::FETCH_COLUMN);
    $niveaux_json = json_encode($niveaux, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 3. RÉCUPÉRER TOUS LES DEVOIRS CRÉÉS PAR LE PROF
    // ========================================
    $stmt_devoirs = $pdo->prepare("
        SELECT 
            d.id_devoir,
            d.titre_devoir,
            d.description_devoir,
            d.enonce_devoir,
            d.fichier_enonce,
            d.date_creation,
            d.date_limite,
            d.note_max,
            d.niveau_etude,
            d.type_devoir,
            d.statut,
            m.nom_matiere,
            m.id_matiere,
            -- Nombre d'élèves ayant rendu
            COUNT(DISTINCT CASE 
                WHEN dr.statut IN ('rendu', 'noté') 
                THEN dr.id_eleve 
            END) as rendus_count,
            -- Nombre total d'élèves concernés
            COUNT(DISTINCT CASE 
                WHEN i.statut_inscription IN ('validée', 'en_attente') 
                AND e.niveau_etude = d.niveau_etude 
                AND e.statut = 'actif'
                AND i.annee_scolaire = :annee_scolaire
                THEN e.id_eleve 
            END) as total_eleves
        FROM devoir d
        INNER JOIN matiere m ON d.id_matiere = m.id_matiere
        LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir
        LEFT JOIN inscription i ON i.id_matiere = d.id_matiere
        LEFT JOIN eleve e ON i.id_eleve = e.id_eleve
        WHERE d.id_professeur = :id_professeur
        GROUP BY 
            d.id_devoir,
            d.titre_devoir,
            d.description_devoir,
            d.enonce_devoir,
            d.fichier_enonce,
            d.date_creation,
            d.date_limite,
            d.note_max,
            d.niveau_etude,
            d.type_devoir,
            d.statut,
            m.nom_matiere,
            m.id_matiere
        ORDER BY d.date_creation DESC
    ");
    $stmt_devoirs->execute([
        ':id_professeur' => $id_professeur,
        ':annee_scolaire' => $annee_scolaire
    ]);
    $devoirs = $stmt_devoirs->fetchAll(PDO::FETCH_ASSOC);
    $devoirs_json = json_encode($devoirs, JSON_UNESCAPED_UNICODE);

    // ========================================
    // 4. RÉCUPÉRER LES DEVOIRS RENDUS PAR LES ÉLÈVES
    // ========================================
    $stmt_rendus = $pdo->prepare("
        SELECT 
            dr.id_devoir_rendre,
            dr.id_devoir,
            dr.id_eleve,
            dr.titre_devoir,
            dr.description_devoir,
            dr.fichier_rendu,
            dr.date_rendu,
            dr.note_obtenue,
            dr.note_max,
            dr.statut,
            dr.commentaire_professeur,
            dr.niveau_etude,
            dr.type_devoir,
            dr.date_limite,
            e.nom_eleve,
            e.prenom_eleve,
            e.photo_eleve,
            m.nom_matiere,
            m.id_matiere
        FROM devoirs_rendre dr
        INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
        INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
        WHERE dr.id_professeur = :id_professeur
        AND e.statut = 'actif'
        ORDER BY 
            CASE dr.statut
                WHEN 'rendu' THEN 1
                WHEN 'en_attente' THEN 2
                WHEN 'noté' THEN 3
                WHEN 'en_retard' THEN 4
            END,
            dr.date_rendu DESC
    ");
    $stmt_rendus->execute([':id_professeur' => $id_professeur]);
    $devoirs_rendus = $stmt_rendus->fetchAll(PDO::FETCH_ASSOC);
    $devoirs_rendus_json = json_encode($devoirs_rendus, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log("Erreur récupération devoirs: " . $e->getMessage());
    $matieres = [];
    $niveaux = [];
    $devoirs = [];
    $devoirs_rendus = [];
    $matieres_json = '[]';
    $niveaux_json = '[]';
    $devoirs_json = '[]';
    $devoirs_rendus_json = '[]';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mes Devoirs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
          <link rel="icon" type="image/png" href="./application/assets/images/logo.png ">
  <link rel="stylesheet" href="assets/css/devoir-prof.css">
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
   <header class="top-header">
                <div class="header-left">
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Gestion des Devoirs</h1>
                </div>
                <div class="header-right">
                    <div class="user-info">
                        <span><?php echo htmlspecialchars($_SESSION['nom'] ?? 'Professeur'); ?></span>
                        <i class="fas fa-user-circle"></i>
                    </div>
                </div>
            </header>
   <!-- Toast Container -->
            <div id="toastContainer" class="toast-container"></div>

            <!-- Content Area -->
            <div class="content-wrapper">
                <!-- Section d'ajout de devoir -->
                <section class="devoir-form-section">
                    <div class="section-header">
                        <h2><i class="fas fa-plus-circle"></i> Ajouter un Devoir</h2>
                    </div>
                    <div class="form-card">
                        <form id="devoirForm" enctype="multipart/form-data">
                            <input type="hidden" name="action" id="formAction" value="ajouter">
                            <input type="hidden" name="devoir_id" id="devoirId">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="classe">Classe <span class="required">*</span></label>
                                    <select name="niveau_etude_id" id="classe" required>
                                        <option value="">Sélectionner une classe</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="matiere">Matière <span class="required">*</span></label>
                                    <select name="matiere_id" id="matiere" required>
                                        <option value="">Sélectionner une matière</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="typeDevoir">Type de Devoir <span class="required">*</span></label>
                                    <select name="type_devoir" id="typeDevoir" required>
                                        <option value="">Sélectionner un type</option>
                                        <option value="Devoir maison">Devoir maison</option>
                                        <option value="Exercice maison">Exercice maison</option>
                                        <option value="Devoir de recherche">Devoir de recherche</option>
                                        <option value="Autre type de devoir maison">Autre type de devoir maison</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="dateRemise">Date de Remise <span class="required">*</span></label>
                                    <input type="date" name="date_remise" id="dateRemise" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="titre">Titre du Devoir <span class="required">*</span></label>
                                <input type="text" name="titre" id="titre" placeholder="Ex: Devoir sur les équations du second degré" required>
                            </div>

                            <div class="form-group">
                                <label for="description">Description / Consignes</label>
                                <textarea name="description" id="description" rows="4" placeholder="Décrivez les consignes du devoir..."></textarea>
                            </div>

                            <div class="form-group">
                                <label for="fichier">Fichier Joint (PDF, DOC, DOCX, JPG, PNG)</label>
                                <input type="file" name="fichier" id="fichier" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <small class="form-text">Taille maximale: 5MB</small>
                                <div id="fichierActuel" style="display:none; margin-top:10px;">
                                    <span id="fichierNom"></span>
                                    <label style="margin-left:15px;">
                                        <input type="checkbox" name="supprimer_fichier" id="supprimerFichier">
                                        Supprimer le fichier actuel
                                    </label>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary" id="btnSubmit">
                                    <i class="fas fa-save"></i> Enregistrer le Devoir
                                </button>
                                <button type="button" class="btn btn-secondary" id="btnCancel" style="display:none;">
                                    <i class="fas fa-times"></i> Annuler
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- Section des devoirs créés par le prof -->
                <section class="devoirs-list-section">
                    <div class="section-header">
                        <h2><i class="fas fa-clipboard-list"></i> Mes Devoirs Créés</h2>
                        <div class="filter-group">
                            <label>Filtrer par type:</label>
                            <select id="filterType" class="filter-select">
                                <option value="">Tous les types</option>
                                <option value="Devoir maison">Devoir maison</option>
                                <option value="Exercice maison">Exercice maison</option>
                                <option value="Devoir de recherche">Devoir de recherche</option>
                                <option value="Autre type de devoir maison">Autre type de devoir maison</option>
                            </select>
                        </div>
                    </div>

                    <div class="devoirs-grid" id="devoirsGrid">
                        <!-- Les devoirs seront chargés dynamiquement par JavaScript -->
                    </div>
                </section>

                <!-- Section des devoirs rendus par les élèves -->
                <section class="devoirs-rendus-section">
                    <div class="section-header">
                        <h2><i class="fas fa-file-upload"></i> Devoirs Rendus par les Élèves</h2>
                        <div class="filter-group">
                            <label>Filtrer par classe:</label>
                            <select id="filterClasse" class="filter-select">
                                <option value="">Toutes les classes</option>
                            </select>
                        </div>
                    </div>

                    <div class="devoirs-rendus-grid" id="devoirsRendusGrid">
                        <!-- Les devoirs rendus seront chargés dynamiquement par JavaScript -->
                    </div>
                </section>
            </div>
        </div>
    </div>
    </main>

    <!-- Modal ajouter devoir/Modifier Devoir -->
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
  <?php require_once'./comon/footer.php' ?>  
 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
  
    <script>
        // Configuration
        const API_URL = '../config/devoir_prof.php';
        
        // Récupération des données PHP
        const phpData = <?php echo json_encode($response['data']); ?>;
        
        // Variables globales pour stocker les données
        let niveauxEtude = phpData.niveaux_etude || [];
        let matieres = phpData.matieres || [];
        let devoirsData = phpData.devoirs_crees || [];
        let devoirsRendus = phpData.devoirs_rendus || [];
        let editMode = false;

        // Fonction pour afficher les toasts
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 
                        'fa-info-circle';
            
            toast.innerHTML = `
                <i class="fas ${icon}"></i>
                <span>${message}</span>
            `;
            
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.classList.add('show');
            }, 100);
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }

        // Fonction pour pré-remplir les selects (classes et matières)
        function populateSelects() {
            const classeSelect = document.getElementById('classe');
            const matiereSelect = document.getElementById('matiere');
            const filterClasseSelect = document.getElementById('filterClasse');
            
            // Remplir les classes
            niveauxEtude.forEach(niveau => {
                const option = document.createElement('option');
                option.value = niveau.id;
                option.textContent = niveau.nom;
                classeSelect.appendChild(option);
                
                // Ajouter aussi au filtre
                const filterOption = document.createElement('option');
                filterOption.value = niveau.nom;
                filterOption.textContent = niveau.nom;
                filterClasseSelect.appendChild(filterOption);
            });
            
            // Remplir les matières
            matieres.forEach(matiere => {
                const option = document.createElement('option');
                option.value = matiere.id;
                option.textContent = matiere.nom;
                matiereSelect.appendChild(option);
            });
        }

        // Fonction pour afficher les devoirs créés
        function displayDevoirs() {
            const grid = document.getElementById('devoirsGrid');
            grid.innerHTML = '';
            
            if (devoirsData.length === 0) {
                grid.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun devoir créé pour le moment</p>
                    </div>
                `;
                return;
            }
            
            devoirsData.forEach(devoir => {
                const card = document.createElement('div');
                card.className = 'devoir-card';
                card.setAttribute('data-type', devoir.type_devoir);
                
                const dateRemise = new Date(devoir.date_remise);
                const dateFormatted = dateRemise.toLocaleDateString('fr-FR');
                
                card.innerHTML = `
                    <div class="devoir-header">
                        <span class="devoir-type-badge">${devoir.type_devoir}</span>
                        <div class="devoir-actions">
                            <button class="btn-icon btn-edit" onclick="editDevoir(${devoir.id})" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon btn-delete" onclick="deleteDevoir(${devoir.id})" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <h3>${devoir.titre}</h3>
                    <div class="devoir-info">
                        <p><i class="fas fa-chalkboard"></i> ${devoir.niveau_etude}</p>
                        <p><i class="fas fa-book"></i> ${devoir.matiere}</p>
                        <p><i class="fas fa-calendar"></i> À rendre le ${dateFormatted}</p>
                    </div>
                    ${devoir.description ? `<p class="devoir-description">${devoir.description.replace(/\n/g, '<br>')}</p>` : ''}
                    ${devoir.fichier ? `
                        <div class="devoir-file">
                            <a href="../upload/devoir_a_faire/${devoir.fichier}" target="_blank" class="btn-download">
                                <i class="fas fa-download"></i> Télécharger le fichier
                            </a>
                        </div>
                    ` : ''}
                `;
                
                grid.appendChild(card);
            });
        }

        // Fonction pour afficher les devoirs rendus
        function displayDevoirsRendus() {
            const grid = document.getElementById('devoirsRendusGrid');
            grid.innerHTML = '';
            
            if (devoirsRendus.length === 0) {
                grid.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun devoir rendu pour le moment</p>
                    </div>
                `;
                return;
            }
            
            devoirsRendus.forEach(rendu => {
                const card = document.createElement('div');
                card.className = 'devoir-rendu-card';
                card.setAttribute('data-classe', rendu.niveau_etude);
                
                const dateRendu = new Date(rendu.date_rendu);
                const dateFormatted = dateRendu.toLocaleDateString('fr-FR') + ' ' + dateRendu.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'});
                
                card.innerHTML = `
                    <div class="rendu-header">
                        <div class="eleve-info">
                            <i class="fas fa-user-graduate"></i>
                            <div>
                                <h4>${rendu.eleve_nom} ${rendu.eleve_prenom || ''}</h4>
                                <span class="classe-badge">${rendu.niveau_etude}</span>
                            </div>
                        </div>
                        <span class="date-rendu">${dateFormatted}</span>
                    </div>
                    <div class="rendu-details">
                        <p><strong>Devoir:</strong> ${rendu.titre_devoir}</p>
                        <p><strong>Matière:</strong> ${rendu.matiere}</p>
                        ${rendu.commentaire ? `<p><strong>Commentaire:</strong> ${rendu.commentaire.replace(/\n/g, '<br>')}</p>` : ''}
                    </div>
                    ${rendu.fichier ? `
                        <div class="rendu-file">
                            <a href="../upload/devoir_rendu/${rendu.fichier}" target="_blank" class="btn-download">
                                <i class="fas fa-file-download"></i> Télécharger le devoir rendu
                            </a>
                        </div>
                    ` : ''}
                `;
                
                grid.appendChild(card);
            });
        }

        // Gestion du formulaire
        document.getElementById('devoirForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const btnSubmit = document.getElementById('btnSubmit');
            const originalText = btnSubmit.innerHTML;
            
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message, 'success');
                    this.reset();
                    resetForm();
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Une erreur est survenue', 'error');
                }
            } catch (error) {
                showToast('Erreur de connexion au serveur', 'error');
                console.error('Erreur:', error);
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
            }
        });

        // Fonction pour éditer un devoir
        function editDevoir(id) {
            const devoir = devoirsData.find(d => d.id == id);
            if (!devoir) {
                showToast('Devoir introuvable', 'error');
                return;
            }
            
            editMode = true;
            document.getElementById('formAction').value = 'modifier';
            document.getElementById('devoirId').value = id;
            document.getElementById('classe').value = devoir.niveau_etude_id;
            document.getElementById('matiere').value = devoir.matiere_id;
            document.getElementById('typeDevoir').value = devoir.type_devoir;
            document.getElementById('dateRemise').value = devoir.date_remise;
            document.getElementById('titre').value = devoir.titre;
            document.getElementById('description').value = devoir.description || '';
            
            if (devoir.fichier) {
                document.getElementById('fichierActuel').style.display = 'block';
                document.getElementById('fichierNom').textContent = 'Fichier actuel: ' + devoir.fichier;
            }
            
            document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
            document.getElementById('btnCancel').style.display = 'inline-block';
            
            // Scroll vers le formulaire
            document.querySelector('.devoir-form-section').scrollIntoView({ behavior: 'smooth' });
        }

        // Fonction pour supprimer un devoir
        async function deleteDevoir(id) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer ce devoir ?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'supprimer');
            formData.append('devoir_id', id);
            
            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message, 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Erreur lors de la suppression', 'error');
                }
            } catch (error) {
                showToast('Erreur de connexion au serveur', 'error');
                console.error('Erreur:', error);
            }
        }

        // Fonction pour réinitialiser le formulaire
        function resetForm() {
            editMode = false;
            document.getElementById('formAction').value = 'ajouter';
            document.getElementById('devoirId').value = '';
            document.getElementById('fichierActuel').style.display = 'none';
            document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Enregistrer le Devoir';
            document.getElementById('btnCancel').style.display = 'none';
        }

        // Bouton Annuler
        document.getElementById('btnCancel').addEventListener('click', function() {
            document.getElementById('devoirForm').reset();
            resetForm();
        });

        // Filtre par type de devoir
        document.getElementById('filterType').addEventListener('change', function() {
            const filterValue = this.value.toLowerCase();
            const cards = document.querySelectorAll('.devoir-card');
            
            cards.forEach(card => {
                const type = card.dataset.type.toLowerCase();
                if (filterValue === '' || type === filterValue) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Filtre par classe pour les devoirs rendus
        document.getElementById('filterClasse').addEventListener('change', function() {
            const filterValue = this.value.toLowerCase();
            const cards = document.querySelectorAll('.devoir-rendu-card');
            
            cards.forEach(card => {
                const classe = card.dataset.classe.toLowerCase();
                if (filterValue === '' || classe === filterValue) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Toggle menu mobile
        document.getElementById('menuToggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });

        // Initialisation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            // Pré-remplir les selects
            populateSelects();
            
            // Afficher les devoirs
            displayDevoirs();
            
            // Afficher les devoirs rendus
            displayDevoirsRendus();
            
            // Définir la date minimale à aujourd'hui
            document.getElementById('dateRemise').min = new Date().toISOString().split('T')[0];
        });
    </script>



</body>
</html>