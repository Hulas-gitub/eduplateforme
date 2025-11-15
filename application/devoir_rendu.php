<?php 
require_once './config/cheksession.php';
// Vérifier que c'est bien un professeur
checkUserType('professeur');

// Récupérer les infos du professeur connecté
$user = getUserInfo();
$id_professeur = $user['user_id'];

// ==================== GESTION DU TÉLÉCHARGEMENT DE FICHIER ====================
if (isset($_GET['download']) && isset($_GET['id'])) {
    $id_devoir_rendre = (int)$_GET['id'];
    
    try {
        // Vérifier que le devoir appartient bien au professeur
        $stmt = $pdo->prepare("
            SELECT fichier_rendu, titre_devoir
            FROM devoirs_rendre
            WHERE id_devoir_rendre = :id_devoir_rendre
            AND id_professeur = :id_professeur
        ");
        $stmt->execute([
            ':id_devoir_rendre' => $id_devoir_rendre,
            ':id_professeur' => $id_professeur
        ]);
        
        $rendu = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($rendu && $rendu['fichier_rendu'] && file_exists($rendu['fichier_rendu'])) {
            $file_path = $rendu['fichier_rendu'];
            $file_name = basename($file_path);
            
            // Déterminer le type MIME
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_path);
            finfo_close($finfo);
            
            // Forcer le téléchargement
            header('Content-Type: ' . $mime_type);
            header('Content-Disposition: attachment; filename="' . $file_name . '"');
            header('Content-Length: ' . filesize($file_path));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: public');
            
            // Nettoyer le buffer de sortie
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            // Lire et envoyer le fichier
            readfile($file_path);
            exit;
        } else {
            echo "<script>alert('Fichier introuvable'); window.location.href='devoirs-rendus.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        error_log("Erreur téléchargement: " . $e->getMessage());
        echo "<script>alert('Erreur lors du téléchargement'); window.location.href='devoirs-rendus.php';</script>";
        exit;
    }
}

// ==================== TRAITEMENT AJAX ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        // ACTION: Récupérer les devoirs rendus avec filtres et pagination
        if ($_POST['action'] === 'get_devoirs_rendus') {
            $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
            $per_page = isset($_POST['per_page']) ? (int)$_POST['per_page'] : 9;
            $offset = ($page - 1) * $per_page;
            
            // Récupérer les filtres
            $filter_class = isset($_POST['filter_class']) ? trim($_POST['filter_class']) : '';
            $filter_type = isset($_POST['filter_type']) ? trim($_POST['filter_type']) : '';
            $filter_devoir = isset($_POST['filter_devoir']) ? trim($_POST['filter_devoir']) : '';
            $search = isset($_POST['search']) ? trim($_POST['search']) : '';
            
            // Construction de la requête SQL
            $sql = "SELECT 
                        dr.id_devoir_rendre,
                        dr.id_devoir,
                        dr.id_eleve,
                        dr.titre_devoir,
                        dr.description_devoir,
                        dr.fichier_enonce,
                        dr.fichier_rendu,
                        dr.date_rendu,
                        dr.date_limite,
                        dr.note_obtenue,
                        dr.note_max,
                        dr.statut,
                        dr.commentaire_professeur,
                        dr.type_devoir,
                        dr.niveau_etude,
                        e.nom_eleve,
                        e.prenom_eleve,
                        e.photo_eleve,
                        m.nom_matiere,
                        m.id_matiere
                    FROM devoirs_rendre dr
                    INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
                    INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
                    WHERE dr.id_professeur = :id_professeur";
            
            $params = [':id_professeur' => $id_professeur];
            
            // Appliquer les filtres
            if (!empty($filter_class)) {
                $sql .= " AND dr.niveau_etude = :filter_class";
                $params[':filter_class'] = $filter_class;
            }
            
            if (!empty($filter_type)) {
                $sql .= " AND dr.type_devoir = :filter_type";
                $params[':filter_type'] = $filter_type;
            }
            
            if (!empty($filter_devoir)) {
                $sql .= " AND dr.id_devoir = :filter_devoir";
                $params[':filter_devoir'] = $filter_devoir;
            }
            
            if (!empty($search)) {
                $sql .= " AND (CONCAT(e.nom_eleve, ' ', e.prenom_eleve) LIKE :search 
                         OR CONCAT(e.prenom_eleve, ' ', e.nom_eleve) LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            $sql .= " ORDER BY dr.date_rendu DESC";
            
            // Compter le nombre total de résultats
            $count_sql = "SELECT COUNT(*) as total FROM (" . $sql . ") as count_query";
            $count_stmt = $pdo->prepare($count_sql);
            $count_stmt->execute($params);
            $total_results = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Ajouter la pagination
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = $per_page;
            $params[':offset'] = $offset;
            
            // Exécuter la requête
            $stmt = $pdo->prepare($sql);
            
            // Bind des paramètres
            foreach ($params as $key => $value) {
                if ($key === ':limit' || $key === ':offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            $devoirs_rendus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les données
            $formatted_rendus = [];
            foreach ($devoirs_rendus as $rendu) {
                // Déterminer si le devoir est en retard
                $est_en_retard = false;
                if ($rendu['date_rendu']) {
                    $date_rendu = new DateTime($rendu['date_rendu']);
                    $date_limite = new DateTime($rendu['date_limite']);
                    $est_en_retard = $date_rendu > $date_limite;
                }
                
                // Calculer la taille du fichier si le fichier existe
                $file_size = 0;
                $file_extension = '';
                if ($rendu['fichier_rendu'] && file_exists($rendu['fichier_rendu'])) {
                    $file_size = round(filesize($rendu['fichier_rendu']) / (1024 * 1024), 2);
                    $file_extension = strtolower(pathinfo($rendu['fichier_rendu'], PATHINFO_EXTENSION));
                }
                
                // Formater le type de devoir
                $type_labels = [
                    'contrôle' => 'Contrôle',
                    'devoir_maison' => 'Devoir maison',
                    'exercice' => 'Exercice',
                    'projet' => 'Projet'
                ];
                
                $formatted_rendus[] = [
                    'id_devoir_rendre' => $rendu['id_devoir_rendre'],
                    'id_devoir' => $rendu['id_devoir'],
                    'eleve' => [
                        'id' => $rendu['id_eleve'],
                        'nom' => $rendu['nom_eleve'],
                        'prenom' => $rendu['prenom_eleve'],
                        'nom_complet' => $rendu['prenom_eleve'] . ' ' . $rendu['nom_eleve'],
                        'photo' => $rendu['photo_eleve'],
                        'niveau' => $rendu['niveau_etude']
                    ],
                    'devoir' => [
                        'id' => $rendu['id_devoir'],
                        'titre' => $rendu['titre_devoir'],
                        'description' => $rendu['description_devoir'],
                        'type' => $rendu['type_devoir'],
                        'type_label' => $type_labels[$rendu['type_devoir']] ?? $rendu['type_devoir'],
                        'date_limite' => $rendu['date_limite']
                    ],
                    'rendu' => [
                        'date_rendu' => $rendu['date_rendu'],
                        'fichier_enonce' => $rendu['fichier_enonce'],
                        'fichier_rendu' => $rendu['fichier_rendu'],
                        'file_name' => $rendu['fichier_rendu'] ? basename($rendu['fichier_rendu']) : null,
                        'file_size' => $file_size,
                        'file_extension' => $file_extension,
                        'note_obtenue' => $rendu['note_obtenue'],
                        'note_max' => $rendu['note_max'],
                        'statut' => $rendu['statut'],
                        'commentaire' => $rendu['commentaire_professeur'],
                        'est_en_retard' => $est_en_retard
                    ],
                    'matiere' => [
                        'id' => $rendu['id_matiere'],
                        'nom' => $rendu['nom_matiere']
                    ]
                ];
            }
            
            $total_pages = ceil($total_results / $per_page);
            
            echo json_encode([
                'success' => true,
                'data' => $formatted_rendus,
                'pagination' => [
                    'page_actuelle' => $page,
                    'total_pages' => $total_pages,
                    'total_resultats' => $total_results,
                    'par_page' => $per_page
                ]
            ]);
            exit;
        }
        
        // ACTION: Récupérer les niveaux d'étude du professeur
        if ($_POST['action'] === 'get_niveaux') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT niveau_etude 
                FROM niveau_etude 
                WHERE id_professeur = :id_professeur 
                AND statut = 'actif'
                ORDER BY niveau_etude
            ");
            $stmt->execute([':id_professeur' => $id_professeur]);
            $niveaux = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo json_encode([
                'success' => true,
                'data' => $niveaux
            ]);
            exit;
        }
        
        // ACTION: Récupérer les devoirs du professeur pour le filtre
        if ($_POST['action'] === 'get_devoirs_list') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT 
                    d.id_devoir,
                    d.titre_devoir,
                    d.niveau_etude
                FROM devoir d
                WHERE d.id_professeur = :id_professeur
                AND d.statut = 'publié'
                ORDER BY d.date_creation DESC
            ");
            $stmt->execute([':id_professeur' => $id_professeur]);
            $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $devoirs
            ]);
            exit;
        }
        
    } catch (PDOException $e) {
        error_log("Erreur SQL: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des données: ' . $e->getMessage()
        ]);
        exit;
    }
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
    <link rel="icon" type="image/png" href="/assets/images/logo.png">
    <link rel="stylesheet" href="assets/css/devoir-prof.css">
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
                <span>Mes Cours</span>
            </a>
            <a href="devoir-prof.php" class="menu-item">
                <i class="fas fa-pencil-alt"></i>
                <span>Mes devoirs</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-book-open"></i>
                <span>Devoir rendu</span>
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

    <!-- Section des devoirs rendus par les élèves -->
    <main class="main-content" id="mainContent">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-inbox"></i> Devoirs Rendus par les Élèves</h1>
                <p><span id="rendusCount">0</span> devoirs rendus au total</p>
            </div>
        </div>

        <div class="filter-controls">
            <select class="filter-select" id="filterRendusClass">
                <option value="">Toutes les classes</option>
            </select>
            <select class="filter-select" id="filterRendusType">
                <option value="">Tous les types</option>
                <option value="contrôle">Contrôle</option>
                <option value="devoir_maison">Devoir de maison</option>
                <option value="exercice">Exercice</option>
                <option value="projet">Projet</option>
            </select>
            <select class="filter-select" id="filterRendusDevoir">
                <option value="">Tous les devoirs</option>
            </select>
            <input type="text" class="filter-select" id="searchStudent" placeholder="Rechercher un élève..." style="max-width: 250px;">
            <div class="view-toggle">
                <button class="view-btn active" id="gridViewBtn">
                    <i class="fas fa-th-large"></i>
                </button>
                <button class="view-btn" id="listViewBtn">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </div>

        <div class="courses-grid" id="rendusGrid">
            <div style="text-align: center; padding: 40px; width: 100%; grid-column: 1 / -1;">
                <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #4CAF50; margin-bottom: 20px;"></i>
                <p style="color: #666; font-size: 18px;">Chargement des devoirs rendus...</p>
            </div>
        </div>

        <!-- Pagination -->
        <div class="filter-controls" style="justify-content: center; margin-top: 30px;">
            <button class="action-btn btn-edit" id="prevPageBtn" style="margin-right: 10px;">
                <i class="fas fa-chevron-left"></i>
            </button>
            <span style="padding: 10px 20px; font-weight: bold;" id="pageInfo">Page 1</span>
            <button class="action-btn btn-edit" id="nextPageBtn" style="margin-left: 10px;">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </main>

    <!-- Modal de visualisation du fichier -->
    <div id="fileViewerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; overflow: auto;">
        <div style="position: relative; max-width: 95%; max-height: 95%; margin: 20px auto; background: white; border-radius: 8px; overflow: hidden;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: #4CAF50; color: white;">
                <h3 style="margin: 0;" id="modalFileName">Visualisation du fichier</h3>
                <button onclick="closeFileViewer()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer; padding: 0; width: 30px; height: 30px;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="fileViewerContent" style="padding: 20px; min-height: 400px; max-height: 80vh; overflow: auto;">
                <!-- Le contenu sera inséré ici -->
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

    <?php require_once './comon/footer.php'; ?>  
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/javascript/logout.js"></script>

    <script>
        // Variables globales
        let rendusFilters = {
            class: '',
            type: '',
            devoir: '',
            search: ''
        };
        
        let currentPage = 1;
        const itemsPerPage = 9;
        let isGridView = true;
        let allDevoirsRendus = [];

        const subjectStyles = {
            'Mathématiques': { color: 'blue', icon: 'fa-calculator' },
            'Physique-Chimie': { color: 'blue', icon: 'fa-atom' },
            'Chimie': { color: 'red', icon: 'fa-flask' },
            'Sciences de la Vie et de la Terre': { color: 'cyan', icon: 'fa-microscope' },
            'Français': { color: 'purple', icon: 'fa-book' },
            'Anglais': { color: 'green', icon: 'fa-language' },
            'Histoire-Géographie': { color: 'yellow', icon: 'fa-globe' },
            'Philosophie': { color: 'purple', icon: 'fa-brain' },
            'Informatique': { color: 'blue', icon: 'fa-laptop-code' },
            'Économie': { color: 'green', icon: 'fa-chart-line' },
            'Sport': { color: 'cyan', icon: 'fa-running' }
        };

        // Fonction pour afficher les toasts
        function showToast(title, message, type = 'success') {
            const toast = document.getElementById('toast');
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

        // Fonction pour charger les devoirs rendus
        function loadDevoirsRendus() {
            console.log('Début chargement devoirs rendus...');
            
            const formData = new FormData();
            formData.append('action', 'get_devoirs_rendus');
            formData.append('page', currentPage);
            formData.append('per_page', itemsPerPage);
            formData.append('filter_class', rendusFilters.class);
            formData.append('filter_type', rendusFilters.type);
            formData.append('filter_devoir', rendusFilters.devoir);
            formData.append('search', rendusFilters.search);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Réponse reçue:', response);
                return response.json();
            })
            .then(data => {
                console.log('Données reçues:', data);
                if (data.success) {
                    allDevoirsRendus = data.data;
                    renderDevoirsRendus(data.pagination);
                } else {
                    console.error('Erreur serveur:', data.message);
                    showToast('Erreur', data.message || 'Erreur lors du chargement', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur fetch:', error);
                showToast('Erreur', 'Erreur de connexion au serveur', 'error');
            });
        }

        // Fonction pour rendre les devoirs rendus
        function renderDevoirsRendus(pagination = null) {
            const rendusGrid = document.getElementById('rendusGrid');
            rendusGrid.innerHTML = '';
            
            if (isGridView) {
                rendusGrid.classList.remove('list-view');
            } else {
                rendusGrid.classList.add('list-view');
            }
            
            if (allDevoirsRendus.length === 0) {
                rendusGrid.innerHTML = `
                    <div style="text-align: center; padding: 40px; width: 100%; grid-column: 1 / -1;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                        <p style="color: #666; font-size: 18px;">Aucun devoir rendu trouvé</p>
                    </div>
                `;
            } else {
                allDevoirsRendus.forEach(rendu => {
                    const style = subjectStyles[rendu.matiere.nom] || { color: 'blue', icon: 'fa-book' };
                    
                    const statutBadge = {
                        'en_attente': '<span style="background: #ff9800; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">En attente</span>',
                        'rendu': '<span style="background: #4CAF50; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Rendu</span>',
                        'noté': '<span style="background: #2196F3; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Noté</span>',
                        'en_retard': '<span style="background: #f44336; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">En retard</span>'
                    };
                    
                    const renduCard = document.createElement('div');
                    renduCard.className = `course-card ${style.color}`;
                    if (!isGridView) {
                        renduCard.classList.add('list-view-card');
                    }
                    
                    renduCard.innerHTML = `
                        <div class="course-header">
                            <div class="course-title-section">
                                <div class="course-title">${rendu.devoir.titre}</div>
                                <div class="course-teacher">
                                    <i class="fas fa-user"></i> ${rendu.eleve.nom_complet} - ${rendu.eleve.niveau}
                                </div>
                            </div>
                            <div class="course-icon ${style.color}">
                                <i class="fas ${style.icon}"></i>
                            </div>
                        </div>
                        <div class="course-body">
                            <div class="course-info">
                                <div class="course-info-item">
                                    <i class="fas fa-tag"></i>
                                    <span>${rendu.devoir.type_label}</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Rendu le: ${formatDateTime(rendu.rendu.date_rendu)}</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>${rendu.rendu.file_name || 'Aucun fichier'} ${rendu.rendu.file_size ? '(' + rendu.rendu.file_size + ' Mo)' : ''}</span>
                                </div>
                                <div class="course-info-item">
                                    <i class="fas fa-book"></i>
                                    <span>${rendu.matiere.nom}</span>
                                </div>
                                <div class="course-info-item">
                                    ${statutBadge[rendu.rendu.statut] || ''}
                                </div>
                            </div>
                        </div>
                        <div class="course-actions">
                            <button class="action-btn btn-edit" onclick="viewRenduFile(${rendu.id_devoir_rendre})" ${!rendu.rendu.fichier_rendu ? 'disabled' : ''} title="Voir le fichier">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn btn-delete" onclick="downloadRendu(${rendu.id_devoir_rendre})" ${!rendu.rendu.fichier_rendu ? 'disabled' : ''} title="Télécharger le fichier">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    `;
                    
                    rendusGrid.appendChild(renduCard);
                });
            }
            
            if (pagination) {
                document.getElementById('pageInfo').textContent = `Page ${pagination.page_actuelle} sur ${pagination.total_pages || 1}`;
                document.getElementById('prevPageBtn').disabled = pagination.page_actuelle === 1;
                document.getElementById('nextPageBtn').disabled = pagination.page_actuelle >= pagination.total_pages;
                updateRendusCount(pagination.total_resultats);
            }
        }

        // Télécharger un fichier rendu
        window.downloadRendu = function(id) {
            window.open(`?download=1&id=${id}`, '_blank');
            showToast('Téléchargement', 'Le téléchargement va commencer...', 'success');
        };

        // Visualiser un fichier rendu
        window.viewRenduFile = function(id) {
            const rendu = allDevoirsRendus.find(r => r.id_devoir_rendre === id);
            if (!rendu || !rendu.rendu.fichier_rendu) {
                showToast('Erreur', 'Fichier introuvable', 'error');
                return;
            }

            const modal = document.getElementById('fileViewerModal');
            const modalFileName = document.getElementById('modalFileName');
            const fileViewerContent = document.getElementById('fileViewerContent');
            
            modalFileName.textContent = rendu.rendu.file_name || 'Visualisation du fichier';
            
            const extension = rendu.rendu.file_extension.toLowerCase();
            const filePath = rendu.rendu.fichier_rendu;
            
            // Afficher le contenu selon le type de fichier
            if (extension === 'pdf') {
                fileViewerContent.innerHTML = `
                    <iframe src="${filePath}" style="width: 100%; height: 70vh; border: none;"></iframe>
                `;
            } 
            else if (['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'].includes(extension)) {
                fileViewerContent.innerHTML = `
                    <div style="text-align: center;">
                        <img src="${filePath}" style="max-width: 100%; max-height: 70vh; object-fit: contain;" alt="${rendu.rendu.file_name}">
                    </div>
                `;
            } 
            else if (['mp4', 'webm', 'ogg', 'mov'].includes(extension)) {
                fileViewerContent.innerHTML = `
                    <div style="text-align: center;">
                        <video controls style="max-width: 100%; max-height: 70vh;">
                            <source src="${filePath}" type="video/${extension}">
                            Votre navigateur ne supporte pas la lecture de vidéos.
                        </video>
                    </div>
                `;
            }
            else if (['mp3', 'wav', 'ogg', 'aac'].includes(extension)) {
                fileViewerContent.innerHTML = `
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-music" style="font-size: 64px; color: #4CAF50; margin-bottom: 20px;"></i>
                        <audio controls style="width: 100%; max-width: 500px;">
                            <source src="${filePath}" type="audio/${extension}">
                            Votre navigateur ne supporte pas la lecture audio.
                        </audio>
                    </div>
                `;
            }
            else if (['txt', 'csv', 'log', 'json', 'xml', 'html', 'css', 'js', 'php', 'py', 'java', 'c', 'cpp'].includes(extension)) {
                // Fichiers texte - on va les lire via fetch
                fetch(filePath)
                    .then(response => response.text())
                    .then(text => {
                        fileViewerContent.innerHTML = `
                            <div style="background: #f5f5f5; padding: 20px; border-radius: 4px; overflow: auto; max-height: 70vh;">
                                <pre style="margin: 0; white-space: pre-wrap; word-wrap: break-word; font-family: 'Courier New', monospace;">${escapeHtml(text)}</pre>
                            </div>
                        `;
                    })
                    .catch(error => {
                        fileViewerContent.innerHTML = `
                            <div style="text-align: center; padding: 50px;">
                                <i class="fas fa-exclamation-triangle" style="font-size: 64px; color: #ff9800; margin-bottom: 20px;"></i>
                                <p>Impossible de lire le contenu du fichier.</p>
                                <button class="action-btn btn-edit" onclick="downloadRendu(${id})" style="margin-top: 20px;">
                                    <i class="fas fa-download"></i> Télécharger le fichier
                                </button>
                            </div>
                        `;
                    });
            }
            else if (['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp'].includes(extension)) {
                // Documents Office - Prévisualisation avec Google Docs Viewer
                const encodedUrl = encodeURIComponent(window.location.origin + '/' + filePath);
                fileViewerContent.innerHTML = `
                    <div style="text-align: center; padding: 30px;">
                        <i class="fas fa-file-${getOfficeIcon(extension)}" style="font-size: 64px; color: #2196F3; margin-bottom: 20px;"></i>
                        <h3 style="margin-bottom: 20px;">Document ${extension.toUpperCase()}</h3>
                        <p style="color: #666; margin-bottom: 30px;">
                            <strong>Fichier:</strong> ${rendu.rendu.file_name}<br>
                            <strong>Taille:</strong> ${rendu.rendu.file_size} Mo<br>
                            <strong>Élève:</strong> ${rendu.eleve.nom_complet}
                        </p>
                        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                            <button class="action-btn btn-edit" onclick="downloadRendu(${id})">
                                <i class="fas fa-download"></i> Télécharger
                            </button>
                            <a href="https://docs.google.com/viewer?url=${encodedUrl}&embedded=true" target="_blank" class="action-btn btn-delete" style="text-decoration: none;">
                                <i class="fas fa-external-link-alt"></i> Ouvrir avec Google Docs
                            </a>
                        </div>
                        <div style="margin-top: 30px;">
                            <p style="color: #999; font-size: 14px;">
                                <i class="fas fa-info-circle"></i> Les documents Office peuvent être téléchargés ou ouverts avec Google Docs Viewer
                            </p>
                        </div>
                    </div>
                `;
            }
            else if (['zip', 'rar', '7z', 'tar', 'gz'].includes(extension)) {
                fileViewerContent.innerHTML = `
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-file-archive" style="font-size: 64px; color: #ff9800; margin-bottom: 20px;"></i>
                        <h3>Archive compressée</h3>
                        <p style="color: #666; margin: 20px 0;">
                            <strong>Fichier:</strong> ${rendu.rendu.file_name}<br>
                            <strong>Taille:</strong> ${rendu.rendu.file_size} Mo<br>
                            <strong>Type:</strong> ${extension.toUpperCase()}
                        </p>
                        <button class="action-btn btn-edit" onclick="downloadRendu(${id})">
                            <i class="fas fa-download"></i> Télécharger l'archive
                        </button>
                    </div>
                `;
            }
            else {
                // Type de fichier non prévisualisable
                fileViewerContent.innerHTML = `
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-file" style="font-size: 64px; color: #9e9e9e; margin-bottom: 20px;"></i>
                        <h3>Aperçu non disponible</h3>
                        <p style="color: #666; margin: 20px 0;">
                            Ce type de fichier (.${extension}) ne peut pas être prévisualisé dans le navigateur.<br>
                            <strong>Fichier:</strong> ${rendu.rendu.file_name}<br>
                            <strong>Taille:</strong> ${rendu.rendu.file_size} Mo
                        </p>
                        <button class="action-btn btn-edit" onclick="downloadRendu(${id})">
                            <i class="fas fa-download"></i> Télécharger le fichier
                        </button>
                    </div>
                `;
            }
            
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        };

        // Fermer le visualiseur
        window.closeFileViewer = function() {
            const modal = document.getElementById('fileViewerModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        };

        // Fonction pour échapper le HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Fonction pour obtenir l'icône Office appropriée
        function getOfficeIcon(extension) {
            if (['doc', 'docx', 'odt'].includes(extension)) return 'word';
            if (['xls', 'xlsx', 'ods'].includes(extension)) return 'excel';
            if (['ppt', 'pptx', 'odp'].includes(extension)) return 'powerpoint';
            return 'alt';
        }

        // Fonction pour charger les niveaux
        function loadNiveaux() {
            const formData = new FormData();
            formData.append('action', 'get_niveaux');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const filterRendusClass = document.getElementById('filterRendusClass');
                    filterRendusClass.innerHTML = '<option value="">Toutes les classes</option>';
                    data.data.forEach(niveau => {
                        const option = document.createElement('option');
                        option.value = niveau;
                        option.textContent = niveau;
                        filterRendusClass.appendChild(option);
                    });
                }
            })
            .catch(error => {
                console.error('Erreur chargement niveaux:', error);
            });
        }

        // Fonction pour peupler le filtre des devoirs
        function populateDevoirFilter() {
            const formData = new FormData();
            formData.append('action', 'get_devoirs_list');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const filterRendusDevoir = document.getElementById('filterRendusDevoir');
                    filterRendusDevoir.innerHTML = '<option value="">Tous les devoirs</option>';
                    data.data.forEach(devoir => {
                        const option = document.createElement('option');
                        option.value = devoir.id_devoir;
                        option.textContent = `${devoir.titre_devoir} (${devoir.niveau_etude})`;
                        filterRendusDevoir.appendChild(option);
                    });
                }
            })
            .catch(error => {
                console.error('Erreur chargement devoirs:', error);
            });
        }

        // Fonction pour formater la date et l'heure
        function formatDateTime(dateStr) {
            if (!dateStr) return 'Non défini';
            const date = new Date(dateStr);
            const options = { 
                day: 'numeric', 
                month: 'long', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            return date.toLocaleDateString('fr-FR', options);
        }

        // Fonction pour mettre à jour le compteur de devoirs rendus
        function updateRendusCount(count) {
            document.getElementById('rendusCount').textContent = count;
        }

        // Fonction pour vérifier la taille de l'écran
        function checkScreenSize() {
            const sidebar = document.getElementById('sidebar');
            const header = document.getElementById('header');
            const mainContent = document.getElementById('mainContent');
            const footer = document.getElementById('footer');
            const overlay = document.getElementById('overlay');
            
            if (window.innerWidth <= 992) {
                sidebar.classList.add('hidden');
                if (header) header.classList.add('full-width');
                mainContent.classList.add('full-width');
                if (footer) footer.classList.add('full-width');
            } else {
                sidebar.classList.remove('hidden');
                sidebar.classList.remove('active');
                if (header) header.classList.remove('full-width');
                mainContent.classList.remove('full-width');
                if (footer) footer.classList.remove('full-width');
                overlay.classList.remove('active');
            }
        }

        // Initialisation au chargement du DOM
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM chargé, initialisation...');
            
            // Éléments du DOM
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const body = document.body;
            const sidebar = document.getElementById('sidebar');
            const toast = document.getElementById('toast');
            const toastClose = document.getElementById('toastClose');
            const filterRendusClass = document.getElementById('filterRendusClass');
            const filterRendusType = document.getElementById('filterRendusType');
            const filterRendusDevoir = document.getElementById('filterRendusDevoir');
            const searchStudent = document.getElementById('searchStudent');
            const prevPageBtn = document.getElementById('prevPageBtn');
            const nextPageBtn = document.getElementById('nextPageBtn');
            const gridViewBtn = document.getElementById('gridViewBtn');
            const listViewBtn = document.getElementById('listViewBtn');
            const hamburger = document.getElementById('hamburger');
            const overlay = document.getElementById('overlay');
            const notificationBtn = document.getElementById('notificationBtn');

            // Gestion du thème
            const currentTheme = localStorage.getItem('theme') || 'light';
            if (currentTheme === 'dark') {
                body.classList.add('dark-mode');
                if (themeIcon) themeIcon.className = 'fas fa-sun';
            }
            
            if (themeToggle) {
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
            }
            
            // Gestion du menu hamburger
            if (hamburger) {
                hamburger.addEventListener('click', () => {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
            }
            
            if (overlay) {
                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = 'auto';
                });
            }
            
            // Gestion du toast
            if (toastClose) {
                toastClose.addEventListener('click', () => {
                    toast.classList.remove('show');
                });
            }

            // Event listeners pour les vues
            gridViewBtn.addEventListener('click', () => {
                isGridView = true;
                gridViewBtn.classList.add('active');
                listViewBtn.classList.remove('active');
                renderDevoirsRendus();
            });

            listViewBtn.addEventListener('click', () => {
                isGridView = false;
                listViewBtn.classList.add('active');
                gridViewBtn.classList.remove('active');
                renderDevoirsRendus();
            });

            // Event listeners pour les filtres
            filterRendusClass.addEventListener('change', (e) => {
                rendusFilters.class = e.target.value;
                currentPage = 1;
                loadDevoirsRendus();
            });

            filterRendusType.addEventListener('change', (e) => {
                rendusFilters.type = e.target.value;
                currentPage = 1;
                loadDevoirsRendus();
            });

            filterRendusDevoir.addEventListener('change', (e) => {
                rendusFilters.devoir = e.target.value;
                currentPage = 1;
                loadDevoirsRendus();
            });

            searchStudent.addEventListener('input', (e) => {
                rendusFilters.search = e.target.value.toLowerCase();
                currentPage = 1;
                loadDevoirsRendus();
            });

            // Event listeners pour la pagination
            prevPageBtn.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    loadDevoirsRendus();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });

            nextPageBtn.addEventListener('click', () => {
                currentPage++;
                loadDevoirsRendus();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            // Fermer la modal en cliquant en dehors
            document.getElementById('fileViewerModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeFileViewer();
                }
            });

            // Fermer avec la touche Echap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeFileViewer();
                }
            });

            // Vérifier la taille de l'écran
            checkScreenSize();
            window.addEventListener('resize', checkScreenSize);

            // Charger les données initiales
            loadNiveaux();
            populateDevoirFilter();
            loadDevoirsRendus();
        });
    </script>
</body>
</html>