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
    <div class="page-header">
        <h1><i class="fas fa-book-open"></i> Gestion des Devoirs</h1>
        <p>Créez, modifiez et consultez les devoirs de vos classes</p>
    </div>

    <main class="main-content" id="mainContent">
        <!-- Bouton Ajouter un Devoir -->
        <div class="mb-4">
            <button class="btn btn-primary" id="btnAjouterDevoir">
                <i class="fas fa-plus-circle"></i> Créer un nouveau devoir
            </button>
        </div>

        <!-- Onglets Navigation -->
        <ul class="nav nav-tabs mb-4" id="devoirTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="mes-devoirs-tab" data-bs-toggle="tab" data-bs-target="#mes-devoirs" type="button" role="tab">
                    <i class="fas fa-folder"></i> Mes Devoirs Créés (<span id="countMesDevoirs">0</span>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="devoirs-rendus-tab" data-bs-toggle="tab" data-bs-target="#devoirs-rendus" type="button" role="tab">
                    <i class="fas fa-check-circle"></i> Devoirs Rendus (<span id="countDevoirsRendus">0</span>)
                </button>
            </li>
        </ul>

        <!-- Contenu des Onglets -->
        <div class="tab-content" id="devoirTabContent">
            <!-- Onglet: Mes Devoirs Créés -->
            <div class="tab-pane fade show active" id="mes-devoirs" role="tabpanel">
                <div class="mb-3">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <select class="form-select" id="filterMatiere">
                                <option value="">Toutes les matières</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterNiveau">
                                <option value="">Toutes les classes</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterStatut">
                                <option value="">Tous les statuts</option>
                                <option value="brouillon">Brouillon</option>
                                <option value="publié">Publié</option>
                                <option value="cloturé">Clôturé</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control" id="searchDevoir" placeholder="Rechercher un devoir...">
                        </div>
                    </div>
                </div>

                <div id="listeMesDevoirs" class="row g-4">
                    <!-- Les devoirs seront chargés ici dynamiquement -->
                </div>

                <div id="noMesDevoirs" style="display: none; text-align: center; padding: 60px 20px;">
                    <i class="fas fa-folder-open" style="font-size: 64px; color: #94a3b8;"></i>
                    <h3 style="color: #64748b; margin-top: 20px;">Aucun devoir créé</h3>
                    <p style="color: #94a3b8;">Commencez par créer votre premier devoir</p>
                </div>
            </div>

            <!-- Onglet: Devoirs Rendus -->
            <div class="tab-pane fade" id="devoirs-rendus" role="tabpanel">
                <div class="mb-3">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <select class="form-select" id="filterRenduMatiere">
                                <option value="">Toutes les matières</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterRenduNiveau">
                                <option value="">Toutes les classes</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterRenduStatut">
                                <option value="">Tous les statuts</option>
                                <option value="rendu">Rendu</option>
                                <option value="en_attente">En attente</option>
                                <option value="noté">Noté</option>
                                <option value="en_retard">En retard</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control" id="searchRendu" placeholder="Rechercher un élève...">
                        </div>
                    </div>
                </div>

                <div id="listeDevoirsRendus">
                    <!-- Les devoirs rendus seront chargés ici -->
                </div>

                <div id="noDevoirsRendus" style="display: none; text-align: center; padding: 60px 20px;">
                    <i class="fas fa-inbox" style="font-size: 64px; color: #94a3b8;"></i>
                    <h3 style="color: #64748b; margin-top: 20px;">Aucun devoir rendu</h3>
                    <p style="color: #94a3b8;">Les élèves n'ont pas encore rendu de devoirs</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Formulaire Devoir -->
    <div class="modal fade" id="modalFormDevoir" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitleDevoir">
                        <i class="fas fa-plus-circle"></i> Créer un nouveau devoir
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formDevoir" enctype="multipart/form-data">
                        <input type="hidden" id="devoirAction" name="action" value="create">
                        <input type="hidden" id="devoirId" name="id_devoir">

                        <div class="mb-3">
                            <label for="titreDevoir" class="form-label">Titre du devoir <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="titreDevoir" name="titre_devoir" required>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="matiereDevoir" class="form-label">Matière <span class="text-danger">*</span></label>
                                <select class="form-select" id="matiereDevoir" name="id_matiere" required>
                                    <option value="">Sélectionner une matière</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="niveauDevoir" class="form-label">Classe <span class="text-danger">*</span></label>
                                <select class="form-select" id="niveauDevoir" name="niveau_etude" required>
                                    <option value="">Sélectionner une classe</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="typeDevoir" class="form-label">Type de devoir <span class="text-danger">*</span></label>
                                <select class="form-select" id="typeDevoir" name="type_devoir" required>
                                    <option value="devoir_maison">Devoir maison</option>
                                    <option value="exercice_maison">Exercice maison</option>
                                    <option value="devoir_recherche">Devoir de recherche</option>
                                    <option value="autre">Autre type</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="dateLimite" class="form-label">Date limite <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="dateLimite" name="date_limite" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="noteMax" class="form-label">Note maximale <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="noteMax" name="note_max" value="20" step="0.5" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label for="statutDevoir" class="form-label">Statut <span class="text-danger">*</span></label>
                                <select class="form-select" id="statutDevoir" name="statut" required>
                                    <option value="brouillon">Brouillon</option>
                                    <option value="publié">Publié</option>
                                    <option value="cloturé">Clôturé</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="descriptionDevoir" class="form-label">Description courte</label>
                            <textarea class="form-control" id="descriptionDevoir" name="description_devoir" rows="2"></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="enonceDevoir" class="form-label">Énoncé du devoir <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="enonceDevoir" name="enonce_devoir" rows="5" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="fichierEnonce" class="form-label">Fichier joint (optionnel)</label>
                            <input type="file" class="form-control" id="fichierEnonce" name="fichier_enonce" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                            <small class="form-text text-muted">Formats acceptés: PDF, DOC, DOCX, PNG, JPG (Max: 50 Mo)</small>
                            <div id="fichierActuel" class="mt-2"></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="btnSaveDevoir">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Notation Devoir Rendu -->
    <div class="modal fade" id="modalNotation" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-star"></i> Noter le devoir
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formNotation">
                        <input type="hidden" id="notationId" name="id_devoir_rendre">
                        <input type="hidden" name="action" value="noter">

                        <div class="mb-3">
                            <label class="form-label">Élève</label>
                            <p id="notationEleve" class="fw-bold"></p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Devoir</label>
                            <p id="notationDevoir"></p>
                        </div>

                        <div class="mb-3">
                            <label for="noteObtenue" class="form-label">Note obtenue <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="noteObtenue" name="note_obtenue" step="0.5" min="0" required>
                                <span class="input-group-text">/ <span id="noteMaxNotation">20</span></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="commentaireProf" class="form-label">Commentaire</label>
                            <textarea class="form-control" id="commentaireProf" name="commentaire_professeur" rows="4"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="btnSaveNotation">
                        <i class="fas fa-check"></i> Valider la note
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <div id="toastMessage" class="toast" role="alert">
            <div class="toast-header">
                <i class="fas fa-info-circle me-2"></i>
                <strong class="me-auto">Notification</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <?php require_once'./comon/footer.php' ?>  
 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>
     <script>
        // ==========================================
        // DONNÉES PHP CONVERTIES EN JAVASCRIPT
        // ==========================================
        let matieres = <?php echo $matieres_json; ?>;
        let niveaux = <?php echo $niveaux_json; ?>;
        let devoirs = <?php echo $devoirs_json; ?>;
        let devoirsRendus = <?php echo $devoirs_rendus_json; ?>;

        console.log('Matières:', matieres);
        console.log('Niveaux:', niveaux);
        console.log('Devoirs:', devoirs);
        console.log('Devoirs rendus:', devoirsRendus);

        // ==========================================
        // INITIALISATION
        // ==========================================
        document.addEventListener('DOMContentLoaded', function() {
            initFilters();
            afficherMesDevoirs();
            afficherDevoirsRendus();
            initEventListeners();
        });

        // ==========================================
        // INITIALISATION DES FILTRES
        // ==========================================
        function initFilters() {
            // Remplir les filtres de matières
            const filterMatiere = document.getElementById('filterMatiere');
            const filterRenduMatiere = document.getElementById('filterRenduMatiere');
            const matiereDevoir = document.getElementById('matiereDevoir');
            
            matieres.forEach(matiere => {
                filterMatiere.innerHTML += `<option value="${matiere.id_matiere}">${matiere.nom_matiere}</option>`;
                filterRenduMatiere.innerHTML += `<option value="${matiere.id_matiere}">${matiere.nom_matiere}</option>`;
                matiereDevoir.innerHTML += `<option value="${matiere.id_matiere}">${matiere.nom_matiere}</option>`;
            });

            // Remplir les filtres de niveaux
            const filterNiveau = document.getElementById('filterNiveau');
            const filterRenduNiveau = document.getElementById('filterRenduNiveau');
            const niveauDevoir = document.getElementById('niveauDevoir');
            
            niveaux.forEach(niveau => {
                filterNiveau.innerHTML += `<option value="${niveau}">${niveau}</option>`;
                filterRenduNiveau.innerHTML += `<option value="${niveau}">${niveau}</option>`;
                niveauDevoir.innerHTML += `<option value="${niveau}">${niveau}</option>`;
            });
        }

        // ==========================================
        // AFFICHAGE DES DEVOIRS CRÉÉS
        // ==========================================
        function afficherMesDevoirs() {
            const container = document.getElementById('listeMesDevoirs');
            const noDevoirs = document.getElementById('noMesDevoirs');
            const countElement = document.getElementById('countMesDevoirs');

            // Filtres
            const filterMatiere = document.getElementById('filterMatiere').value;
            const filterNiveau = document.getElementById('filterNiveau').value;
            const filterStatut = document.getElementById('filterStatut').value;
            const searchTerm = document.getElementById('searchDevoir').value.toLowerCase();

            let devoirsFiltres = devoirs.filter(devoir => {
                let match = true;
                
                if (filterMatiere && devoir.id_matiere != filterMatiere) match = false;
                if (filterNiveau && devoir.niveau_etude !== filterNiveau) match = false;
                if (filterStatut && devoir.statut !== filterStatut) match = false;
                if (searchTerm && !devoir.titre_devoir.toLowerCase().includes(searchTerm)) match = false;
                
                return match;
            });

            countElement.textContent = devoirsFiltres.length;

            if (devoirsFiltres.length === 0) {
                container.style.display = 'none';
                noDevoirs.style.display = 'block';
                return;
            }

            container.style.display = 'flex';
            noDevoirs.style.display = 'none';
            container.innerHTML = '';

            devoirsFiltres.forEach(devoir => {
                const card = creerCardDevoir(devoir);
                container.innerHTML += card;
            });

            // Attacher les événements après le rendu
            attacherEvenementsDevoirs();
        }

        function creerCardDevoir(devoir) {
            const dateCreation = new Date(devoir.date_creation).toLocaleDateString('fr-FR');
            const dateLimite = new Date(devoir.date_limite).toLocaleDateString('fr-FR', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            const statutBadge = {
                'brouillon': '<span class="badge bg-secondary"><i class="fas fa-file"></i> Brouillon</span>',
                'publié': '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Publié</span>',
                'cloturé': '<span class="badge bg-danger"><i class="fas fa-lock"></i> Clôturé</span>'
            };

            const typeBadge = {
                'devoir_maison': '<span class="badge bg-primary">DM</span>',
                'exercice_maison': '<span class="badge bg-info">EM</span>',
                'devoir_recherche': '<span class="badge bg-warning">DR</span>',
                'autre': '<span class="badge bg-secondary">Autre</span>'
            };

            return `
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            ${typeBadge[devoir.type_devoir] || ''}
                            ${statutBadge[devoir.statut] || ''}
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">${devoir.titre_devoir}</h5>
                            <p class="text-muted mb-2">
                                <i class="fas fa-book"></i> ${devoir.nom_matiere} | 
                                <i class="fas fa-users"></i> ${devoir.niveau_etude}
                            </p>
                            ${devoir.description_devoir ? `<p class="card-text text-secondary small">${devoir.description_devoir}</p>` : ''}
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt"></i> Créé le ${dateCreation}
                                </small>
                            </div>
                            <div class="mb-2">
                                <small class="text-danger">
                                    <i class="fas fa-clock"></i> Date limite: ${dateLimite}
                                </small>
                            </div>
                            <div class="progress mb-2" style="height: 20px;">
                                <div class="progress-bar bg-success" role="progressbar" 
                                     style="width: ${devoir.total_eleves > 0 ? (devoir.rendus_count / devoir.total_eleves * 100) : 0}%">
                                    ${devoir.rendus_count} / ${devoir.total_eleves}
                                </div>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-check-circle"></i> ${devoir.rendus_count} devoir(s) rendu(s) sur ${devoir.total_eleves}
                            </small>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-sm btn-outline-primary" onclick="modifierDevoir(${devoir.id_devoir})">
                                    <i class="fas fa-edit"></i> Modifier
                                </button>
                                ${devoir.fichier_enonce ? `
                                <a href="${devoir.fichier_enonce}" class="btn btn-sm btn-outline-info" target="_blank">
                                    <i class="fas fa-download"></i> Fichier
                                </a>
                                ` : ''}
                                <button class="btn btn-sm btn-outline-danger" onclick="supprimerDevoir(${devoir.id_devoir}, '${devoir.titre_devoir}')">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // ==========================================
        // AFFICHAGE DES DEVOIRS RENDUS
        // ==========================================
        function afficherDevoirsRendus() {
            const container = document.getElementById('listeDevoirsRendus');
            const noRendus = document.getElementById('noDevoirsRendus');
            const countElement = document.getElementById('countDevoirsRendus');

            // Filtres
            const filterMatiere = document.getElementById('filterRenduMatiere').value;
            const filterNiveau = document.getElementById('filterRenduNiveau').value;
            const filterStatut = document.getElementById('filterRenduStatut').value;
            const searchTerm = document.getElementById('searchRendu').value.toLowerCase();

            let rendusFiltres = devoirsRendus.filter(rendu => {
                let match = true;
                
                if (filterMatiere && rendu.id_matiere != filterMatiere) match = false;
                if (filterNiveau && rendu.niveau_etude !== filterNiveau) match = false;
                if (filterStatut && rendu.statut !== filterStatut) match = false;
                if (searchTerm) {
                    const nomComplet = `${rendu.nom_eleve} ${rendu.prenom_eleve}`.toLowerCase();
                    if (!nomComplet.includes(searchTerm)) match = false;
                }
                
                return match;
            });

            countElement.textContent = rendusFiltres.length;

            if (rendusFiltres.length === 0) {
                container.style.display = 'none';
                noRendus.style.display = 'block';
                return;
            }

            container.style.display = 'block';
            noRendus.style.display = 'none';
            container.innerHTML = '';

            // Créer le tableau
            let html = `
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Élève</th>
                                <th>Devoir</th>
                                <th>Matière</th>
                                <th>Classe</th>
                                <th>Date rendu</th>
                                <th>Statut</th>
                                <th>Note</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            rendusFiltres.forEach(rendu => {
                const dateRendu = new Date(rendu.date_rendu).toLocaleDateString('fr-FR', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });

                const photoEleve = rendu.photo_eleve || 'assets/images/default-avatar.png';

                const statutBadges = {
                    'rendu': '<span class="badge bg-primary">Rendu</span>',
                    'en_attente': '<span class="badge bg-warning">En attente</span>',
                    'noté': '<span class="badge bg-success">Noté</span>',
                    'en_retard': '<span class="badge bg-danger">En retard</span>'
                };

                const noteAffichage = rendu.statut === 'noté' && rendu.note_obtenue !== null
                    ? `<strong>${rendu.note_obtenue} / ${rendu.note_max}</strong>`
                    : '<span class="text-muted">Non noté</span>';

                html += `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="${photoEleve}" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                <div>
                                    <strong>${rendu.prenom_eleve} ${rendu.nom_eleve}</strong>
                                </div>
                            </div>
                        </td>
                        <td>${rendu.titre_devoir}</td>
                        <td>${rendu.nom_matiere}</td>
                        <td>${rendu.niveau_etude}</td>
                        <td><small>${dateRendu}</small></td>
                        <td>${statutBadges[rendu.statut] || ''}</td>
                        <td>${noteAffichage}</td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                ${rendu.fichier_rendu ? `
                                <a href="${rendu.fichier_rendu}" class="btn btn-outline-info" target="_blank" title="Télécharger">
                                    <i class="fas fa-download"></i>
                                </a>
                                ` : ''}
                                <button class="btn btn-outline-primary" onclick="noterDevoir(${rendu.id_devoir_rendre}, '${rendu.prenom_eleve} ${rendu.nom_eleve}', '${rendu.titre_devoir}', ${rendu.note_max}, ${rendu.note_obtenue || 0}, '${rendu.commentaire_professeur || ''}')" title="Noter">
                                    <i class="fas fa-star"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            container.innerHTML = html;
        }

        // ==========================================
        // GESTION DES ÉVÉNEMENTS
        // ==========================================
        function initEventListeners() {
            // Bouton Ajouter un devoir
            document.getElementById('btnAjouterDevoir').addEventListener('click', ouvrirModalCreation);

            // Bouton Sauvegarder devoir
            document.getElementById('btnSaveDevoir').addEventListener('click', sauvegarderDevoir);

            // Bouton Sauvegarder notation
            document.getElementById('btnSaveNotation').addEventListener('click', sauvegarderNotation);

            // Filtres Mes Devoirs
            document.getElementById('filterMatiere').addEventListener('change', afficherMesDevoirs);
            document.getElementById('filterNiveau').addEventListener('change', afficherMesDevoirs);
            document.getElementById('filterStatut').addEventListener('change', afficherMesDevoirs);
            document.getElementById('searchDevoir').addEventListener('input', afficherMesDevoirs);

            // Filtres Devoirs Rendus
            document.getElementById('filterRenduMatiere').addEventListener('change', afficherDevoirsRendus);
            document.getElementById('filterRenduNiveau').addEventListener('change', afficherDevoirsRendus);
            document.getElementById('filterRenduStatut').addEventListener('change', afficherDevoirsRendus);
            document.getElementById('searchRendu').addEventListener('input', afficherDevoirsRendus);
        }

        function attacherEvenementsDevoirs() {
            // Les événements sont gérés via les attributs onclick dans le HTML
        }

        // ==========================================
        // MODAL CRÉATION/MODIFICATION DEVOIR
        // ==========================================
        function ouvrirModalCreation() {
            document.getElementById('devoirAction').value = 'create';
            document.getElementById('devoirId').value = '';
            document.getElementById('formDevoir').reset();
            document.getElementById('modalTitleDevoir').innerHTML = '<i class="fas fa-plus-circle"></i> Créer un nouveau devoir';
            document.getElementById('fichierActuel').innerHTML = '';
            
            const modal = new bootstrap.Modal(document.getElementById('modalFormDevoir'));
            modal.show();
        }

        function modifierDevoir(idDevoir) {
            const devoir = devoirs.find(d => d.id_devoir == idDevoir);
            
            if (!devoir) {
                afficherToast('Erreur', 'Devoir introuvable', 'error');
                return;
            }

            // Remplir le formulaire
            document.getElementById('devoirAction').value = 'update';
            document.getElementById('devoirId').value = devoir.id_devoir;
            document.getElementById('titreDevoir').value = devoir.titre_devoir;
            document.getElementById('descriptionDevoir').value = devoir.description_devoir || '';
            document.getElementById('enonceDevoir').value = devoir.enonce_devoir || '';
            document.getElementById('matiereDevoir').value = devoir.id_matiere;
            document.getElementById('niveauDevoir').value = devoir.niveau_etude;
            document.getElementById('typeDevoir').value = devoir.type_devoir;
            document.getElementById('noteMax').value = devoir.note_max;
            document.getElementById('statutDevoir').value = devoir.statut;

            // Formater la date pour datetime-local
            if (devoir.date_limite) {
                const date = new Date(devoir.date_limite);
                const dateStr = date.toISOString().slice(0, 16);
                document.getElementById('dateLimite').value = dateStr;
            }

            // Afficher le fichier actuel
            if (devoir.fichier_enonce) {
                document.getElementById('fichierActuel').innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-file"></i> Fichier actuel: 
                        <a href="${devoir.fichier_enonce}" target="_blank">Télécharger</a>
                        <br><small>Vous pouvez télécharger un nouveau fichier pour le remplacer</small>
                    </div>
                `;
            }

            document.getElementById('modalTitleDevoir').innerHTML = '<i class="fas fa-edit"></i> Modifier le devoir';
            
            const modal = new bootstrap.Modal(document.getElementById('modalFormDevoir'));
            modal.show();
        }

        // ==========================================
        // SAUVEGARDER UN DEVOIR (CREATE/UPDATE)
        // ==========================================
        async function sauvegarderDevoir() {
            const form = document.getElementById('formDevoir');
            
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            const btnSave = document.getElementById('btnSaveDevoir');
            
            btnSave.disabled = true;
            btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';

            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    afficherToast('Succès', data.message, 'success');
                    
                    // Fermer le modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('modalFormDevoir'));
                    modal.hide();

                    // Mettre à jour les données
                    if (formData.get('action') === 'create') {
                        devoirs.unshift(data.data.devoir);
                    } else {
                        const index = devoirs.findIndex(d => d.id_devoir == formData.get('id_devoir'));
                        if (index !== -1) {
                            devoirs[index] = data.data.devoir;
                        }
                    }

                    // Rafraîchir l'affichage
                    afficherMesDevoirs();
                } else {
                    afficherToast('Erreur', data.message, 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                afficherToast('Erreur', 'Une erreur est survenue lors de l\'enregistrement', 'error');
            } finally {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
            }
        }

        // ==========================================
        // SUPPRIMER UN DEVOIR
        // ==========================================
        async function supprimerDevoir(idDevoir, titreDevoir) {
            if (!confirm(`Êtes-vous sûr de vouloir supprimer le devoir "${titreDevoir}" ?\n\nCette action est irréversible.`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id_devoir', idDevoir);

            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    afficherToast('Succès', data.message, 'success');
                    
                    // Retirer le devoir de la liste
                    devoirs = devoirs.filter(d => d.id_devoir != idDevoir);
                    
                    // Rafraîchir l'affichage
                    afficherMesDevoirs();
                } else {
                    afficherToast('Erreur', data.message, 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                afficherToast('Erreur', 'Une erreur est survenue lors de la suppression', 'error');
            }
        }

        // ==========================================
        // NOTER UN DEVOIR RENDU
        // ==========================================
        function noterDevoir(idDevoirRendre, nomEleve, titreDevoir, noteMax, noteObtenue, commentaire) {
            document.getElementById('notationId').value = idDevoirRendre;
            document.getElementById('notationEleve').textContent = nomEleve;
            document.getElementById('notationDevoir').textContent = titreDevoir;
            document.getElementById('noteMaxNotation').textContent = noteMax;
            document.getElementById('noteObtenue').value = noteObtenue || '';
            document.getElementById('noteObtenue').setAttribute('max', noteMax);
            document.getElementById('commentaireProf').value = commentaire || '';
            
            const modal = new bootstrap.Modal(document.getElementById('modalNotation'));
            modal.show();
        }

        async function sauvegarderNotation() {
            const form = document.getElementById('formNotation');
            
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            const noteObtenue = parseFloat(formData.get('note_obtenue'));
            const noteMax = parseFloat(document.getElementById('noteMaxNotation').textContent);

            if (noteObtenue > noteMax) {
                afficherToast('Erreur', `La note ne peut pas dépasser ${noteMax} points`, 'error');
                return;
            }

            const btnSave = document.getElementById('btnSaveNotation');
            btnSave.disabled = true;
            btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';

            try {
                const response = await fetch('/application de prépas/application/config/devoir_prof.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    afficherToast('Succès', data.message, 'success');
                    
                    // Fermer le modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('modalNotation'));
                    modal.hide();

                    // Mettre à jour les données
                    const idDevoirRendre = formData.get('id_devoir_rendre');
                    const index = devoirsRendus.findIndex(d => d.id_devoir_rendre == idDevoirRendre);
                    
                    if (index !== -1) {
                        devoirsRendus[index].note_obtenue = noteObtenue;
                        devoirsRendus[index].commentaire_professeur = formData.get('commentaire_professeur');
                        devoirsRendus[index].statut = 'noté';
                    }

                    // Rafraîchir l'affichage
                    afficherDevoirsRendus();
                } else {
                    afficherToast('Erreur', data.message, 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                afficherToast('Erreur', 'Une erreur est survenue lors de la notation', 'error');
            } finally {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="fas fa-check"></i> Valider la note';
            }
        }

        // ==========================================
        // AFFICHAGE DES TOASTS
        // ==========================================
        function afficherToast(titre, message, type = 'info') {
            const toastElement = document.getElementById('toastMessage');
            const toastHeader = toastElement.querySelector('.toast-header');
            const toastBody = toastElement.querySelector('.toast-body');

            // Icônes et couleurs selon le type
            const types = {
                'success': { icon: 'fa-check-circle', color: 'text-success' },
                'error': { icon: 'fa-exclamation-triangle', color: 'text-danger' },
                'warning': { icon: 'fa-exclamation-circle', color: 'text-warning' },
                'info': { icon: 'fa-info-circle', color: 'text-info' }
            };

            const config = types[type] || types['info'];

            toastHeader.querySelector('i').className = `fas ${config.icon} ${config.color} me-2`;
            toastHeader.querySelector('strong').textContent = titre;
            toastBody.textContent = message;

            const toast = new bootstrap.Toast(toastElement, {
                autohide: true,
                delay: 5000
            });
            
            toast.show();
        }

        // ==========================================
        // INITIALISATION DU THÈME (si applicable)
        // ==========================================
        function initializeTheme() {
            const themeToggle = document.getElementById('themeToggle');
            if (!themeToggle) return;

            const themeIcon = document.getElementById('themeIcon');
            const body = document.body;

            // Charger le thème sauvegardé
            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') {
                body.classList.add('dark-mode');
                if (themeIcon) themeIcon.className = 'fas fa-sun';
            }

            // Gérer le changement de thème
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

        // Initialiser le thème si les éléments existent
        if (document.getElementById('themeToggle')) {
            initializeTheme();
        }
    </script>


</body>
</html>