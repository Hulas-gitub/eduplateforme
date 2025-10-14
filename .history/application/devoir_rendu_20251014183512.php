<?php
require_once './config/cheksession.php';

checkUserType('professeur');

// Récupérer les niveaux d'étude du professeur
$stmtNiveaux = $pdo->prepare("
    SELECT DISTINCT niveau_etude 
    FROM niveau_etude 
    WHERE id_professeur = ? 
    AND statut = 'actif'
    ORDER BY niveau_etude
");
$stmtNiveaux->execute([$id_professeur]);
$niveauxEtude = $stmtNiveaux->fetchAll(PDO::FETCH_COLUMN);
$niveauxEtudeJSON = json_encode($niveauxEtude);

// Récupérer les devoirs du professeur avec leurs informations complètes
$stmtDevoirs = $pdo->prepare("
    SELECT 
        d.id_devoir,
        d.titre_devoir,
        d.type_devoir,
        d.niveau_etude,
        m.nom_matiere,
        d.date_limite,
        d.note_max
    FROM devoir d
    INNER JOIN matiere m ON d.id_matiere = m.id_matiere
    WHERE d.id_professeur = ?
    AND d.statut = 'publié'
    ORDER BY d.date_creation DESC
");
$stmtDevoirs->execute([$id_professeur]);
$devoirs = $stmtDevoirs->fetchAll(PDO::FETCH_ASSOC);

// Formater les devoirs pour JavaScript
$devoirsJSON = [];
foreach ($devoirs as $devoir) {
    // Normaliser le nom de la matière pour la clé
    $subjectKey = strtolower(str_replace([' ', '-', "'"], '', $devoir['nom_matiere']));
    
    // Label du type de devoir
    $typeLabels = [
        'contrôle' => 'Contrôle',
        'devoir_maison' => 'Devoir de maison',
        'exercice' => 'Exercice',
        'projet' => 'Projet'
    ];
    
    $devoirsJSON[] = [
        'id' => (int)$devoir['id_devoir'],
        'title' => $devoir['titre_devoir'],
        'type' => $devoir['type_devoir'],
        'typeLabel' => $typeLabels[$devoir['type_devoir']] ?? $devoir['type_devoir'],
        'class' => $devoir['niveau_etude'],
        'subject' => $devoir['nom_matiere'],
        'subjectKey' => $subjectKey,
        'deadline' => $devoir['date_limite'],
        'noteMax' => (float)$devoir['note_max']
    ];
}

// Récupérer TOUS les devoirs rendus pour ce professeur (avec filtrage par niveau et matière)
$stmtRendus = $pdo->prepare("
    SELECT 
        dr.id_devoir_rendre,
        dr.id_devoir,
        dr.id_eleve,
        dr.fichier_rendu,
        dr.date_rendu,
        dr.statut,
        dr.note_obtenue,
        dr.note_max,
        dr.commentaire_professeur,
        dr.niveau_etude,
        e.nom_eleve,
        e.prenom_eleve,
        d.titre_devoir,
        d.type_devoir,
        m.nom_matiere
    FROM devoirs_rendre dr
    INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
    INNER JOIN devoir d ON dr.id_devoir = d.id_devoir
    INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
    WHERE dr.id_professeur = ?
    AND EXISTS (
        SELECT 1 FROM niveau_etude ne 
        WHERE ne.id_professeur = ? 
        AND ne.niveau_etude = dr.niveau_etude 
        AND ne.statut = 'actif'
    )
    AND EXISTS (
        SELECT 1 FROM prof_matiere pm 
        WHERE pm.id_professeur = ? 
        AND pm.id_matiere = dr.id_matiere 
        AND pm.statut = 'actif'
    )
    ORDER BY dr.date_rendu DESC
");
$stmtRendus->execute([$id_professeur, $id_professeur, $id_professeur]);
$rendus = $stmtRendus->fetchAll(PDO::FETCH_ASSOC);

// Formater les devoirs rendus pour JavaScript
$devoirsRendusJSON = [];
foreach ($rendus as $rendu) {
    $fileName = '';
    $fileSize = 0;
    
    if (!empty($rendu['fichier_rendu']) && file_exists($rendu['fichier_rendu'])) {
        $fileName = basename($rendu['fichier_rendu']);
        $fileSize = round(filesize($rendu['fichier_rendu']) / 1024 / 1024, 2); // Taille en Mo
    }
    
    $devoirsRendusJSON[] = [
        'id' => (int)$rendu['id_devoir_rendre'], // ID du devoir rendu (pas l'ID du devoir)
        'devoirId' => (int)$rendu['id_devoir'],
        'studentName' => $rendu['prenom_eleve'] . ' ' . $rendu['nom_eleve'],
        'class' => $rendu['niveau_etude'],
        'dateRendu' => $rendu['date_rendu'],
        'statut' => $rendu['statut'],
        'noteObtenue' => $rendu['note_obtenue'] ? (float)$rendu['note_obtenue'] : null,
        'noteMax' => (float)$rendu['note_max'],
        'commentaire' => $rendu['commentaire_professeur'],
        'fileName' => $fileName,
        'fileSize' => $fileSize,
        'filePath' => $rendu['fichier_rendu']
    ];
}

$devoirsJSON = json_encode($devoirsJSON);
$devoirsRendusJSON = json_encode($devoirsRendusJSON);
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
   <?php require_once './comon/notification.php'; ?>
<?php
require_once './config/cheksession.php';

checkUserType('professeur');

// Récupérer les niveaux d'étude du professeur
$stmtNiveaux = $pdo->prepare("
    SELECT DISTINCT niveau_etude 
    FROM niveau_etude 
    WHERE id_professeur = ? 
    AND statut = 'actif'
    ORDER BY niveau_etude
");
$stmtNiveaux->execute([$id_professeur]);
$niveauxEtude = $stmtNiveaux->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les devoirs du professeur avec leurs informations complètes
$stmtDevoirs = $pdo->prepare("
    SELECT 
        d.id_devoir,
        d.titre_devoir,
        d.type_devoir,
        d.niveau_etude,
        m.nom_matiere,
        d.date_limite,
        d.note_max
    FROM devoir d
    INNER JOIN matiere m ON d.id_matiere = m.id_matiere
    WHERE d.id_professeur = ?
    AND d.statut = 'publié'
    ORDER BY d.date_creation DESC
");
$stmtDevoirs->execute([$id_professeur]);
$devoirs = $stmtDevoirs->fetchAll(PDO::FETCH_ASSOC);

// Formater les devoirs pour JavaScript
$devoirsJSON = [];
foreach ($devoirs as $devoir) {
    // Normaliser le nom de la matière pour la clé
    $subjectKey = strtolower(str_replace([' ', '-', "'", 'é', 'è', 'ê'], ['', '', '', 'e', 'e', 'e'], $devoir['nom_matiere']));
    
    // Label du type de devoir
    $typeLabels = [
        'contrôle' => 'Contrôle',
        'devoir_maison' => 'Devoir de maison',
        'exercice' => 'Exercice',
        'projet' => 'Projet'
    ];
    
    $devoirsJSON[] = [
        'id' => (int)$devoir['id_devoir'],
        'title' => $devoir['titre_devoir'],
        'type' => $devoir['type_devoir'],
        'typeLabel' => $typeLabels[$devoir['type_devoir']] ?? $devoir['type_devoir'],
        'class' => $devoir['niveau_etude'],
        'subject' => $devoir['nom_matiere'],
        'subjectKey' => $subjectKey,
        'deadline' => $devoir['date_limite'],
        'noteMax' => (float)$devoir['note_max']
    ];
}

// Récupérer TOUS les devoirs rendus pour ce professeur
$stmtRendus = $pdo->prepare("
    SELECT 
        dr.id_devoir_rendre,
        dr.id_devoir,
        dr.id_eleve,
        dr.fichier_rendu,
        dr.date_rendu,
        dr.statut,
        dr.note_obtenue,
        dr.note_max,
        dr.commentaire_professeur,
        dr.niveau_etude,
        dr.type_devoir,
        e.nom_eleve,
        e.prenom_eleve,
        d.titre_devoir,
        m.nom_matiere
    FROM devoirs_rendre dr
    INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
    INNER JOIN devoir d ON dr.id_devoir = d.id_devoir
    INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
    WHERE dr.id_professeur = ?
    ORDER BY dr.date_rendu DESC
");
$stmtRendus->execute([$id_professeur]);
$rendus = $stmtRendus->fetchAll(PDO::FETCH_ASSOC);

// Formater les devoirs rendus pour JavaScript
$devoirsRendusJSON = [];
foreach ($rendus as $rendu) {
    $fileName = '';
    $fileSize = 0;
    
    if (!empty($rendu['fichier_rendu']) && file_exists($rendu['fichier_rendu'])) {
        $fileName = basename($rendu['fichier_rendu']);
        $fileSize = round(filesize($rendu['fichier_rendu']) / 1024 / 1024, 2); // Taille en Mo
    }
    
    $devoirsRendusJSON[] = [
        'id' => (int)$rendu['id_devoir_rendre'],
        'devoirId' => (int)$rendu['id_devoir'],
        'studentName' => $rendu['prenom_eleve'] . ' ' . $rendu['nom_eleve'],
        'class' => $rendu['niveau_etude'],
        'dateRendu' => $rendu['date_rendu'],
        'statut' => $rendu['statut'],
        'noteObtenue' => $rendu['note_obtenue'] ? (float)$rendu['note_obtenue'] : null,
        'noteMax' => (float)$rendu['note_max'],
        'commentaire' => $rendu['commentaire_professeur'],
        'fileName' => $fileName,
        'fileSize' => $fileSize,
        'filePath' => $rendu['fichier_rendu'],
        'typeDevoir' => $rendu['type_devoir']
    ];
}
?>

<?php require_once './comon/header.php'; ?>
<?php require_once './comon/sidebar.php'; ?>
 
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
            <?php foreach ($niveauxEtude as $niveau): ?>
                <option value="<?php echo htmlspecialchars($niveau); ?>"><?php echo htmlspecialchars($niveau); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" id="filterRendusType">
            <option value="">Tous les types</option>
            <option value="devoir_maison">Devoir de maison</option>
            <option value="contrôle">Contrôle</option>
            <option value="exercice">Exercice</option>
            <option value="projet">Projet</option>
        </select>
        <select class="filter-select" id="filterRendusDevoir">
            <option value="">Tous les devoirs</option>
            <?php foreach ($devoirs as $devoir): ?>
                <option value="<?php echo $devoir['id_devoir']; ?>">
                    <?php echo htmlspecialchars($devoir['titre_devoir'] . ' (' . $devoir['niveau_etude'] . ')'); ?>
                </option>
            <?php endforeach; ?>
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
        <!-- Les devoirs rendus seront ajoutés dynamiquement ici -->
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

<!-- JAVASCRIPT COMPLET -->
<script>
    // Récupération des données depuis PHP
    const devoirs = <?php echo json_encode($devoirsJSON); ?>;
    const devoirsRendus = <?php echo json_encode($devoirsRendusJSON); ?>;

    console.log('=== DEBUG ===');
    console.log('Devoirs:', devoirs);
    console.log('Devoirs Rendus:', devoirsRendus);
    console.log('Nombre de devoirs rendus:', devoirsRendus.length);

    let rendusFilters = {
        class: '',
        type: '',
        devoir: '',
        search: ''
    };
    
    let currentPage = 1;
    const itemsPerPage = 9;
    let isGridView = true;

    // Mapping des matières vers les couleurs et icônes
    const subjectStyles = {
        mathematiques: { color: 'blue', icon: 'fa-calculator' },
        physiquechimie: { color: 'blue', icon: 'fa-atom' },
        physique: { color: 'blue', icon: 'fa-atom' },
        chimie: { color: 'red', icon: 'fa-flask' },
        sciencesdelavieetdelaterre: { color: 'cyan', icon: 'fa-microscope' },
        svt: { color: 'cyan', icon: 'fa-microscope' },
        francais: { color: 'purple', icon: 'fa-book' },
        anglais: { color: 'green', icon: 'fa-language' },
        histoiregeographie: { color: 'yellow', icon: 'fa-globe' },
        philosophie: { color: 'purple', icon: 'fa-brain' },
        informatique: { color: 'blue', icon: 'fa-laptop-code' },
        economie: { color: 'yellow', icon: 'fa-chart-line' },
        sport: { color: 'green', icon: 'fa-running' }
    };

    // Éléments DOM
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    const sidebar = document.getElementById('sidebar');
    const header = document.getElementById('header');
    const mainContent = document.getElementById('mainContent');
    const footer = document.getElementById('footer');
    const toast = document.getElementById('toast');
    const toastClose = document.getElementById('toastClose');
    
    // Éléments pour les devoirs rendus
    const rendusGrid = document.getElementById('rendusGrid');
    const filterRendusClass = document.getElementById('filterRendusClass');
    const filterRendusType = document.getElementById('filterRendusType');
    const filterRendusDevoir = document.getElementById('filterRendusDevoir');
    const searchStudent = document.getElementById('searchStudent');
    const prevPageBtn = document.getElementById('prevPageBtn');
    const nextPageBtn = document.getElementById('nextPageBtn');
    const pageInfo = document.getElementById('pageInfo');
    const gridViewBtn = document.getElementById('gridViewBtn');
    const listViewBtn = document.getElementById('listViewBtn');

    // Thème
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
    
    // Menu hamburger
    const hamburger = document.getElementById('hamburger');
    const overlay = document.getElementById('overlay');
    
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
            const notificationPopup = document.getElementById('notificationPopup');
            if (notificationPopup) {
                notificationPopup.classList.remove('active');
            }
            document.body.style.overflow = 'auto';
        });
    }
    
    // Notifications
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
        
        const markReadBtn = document.querySelector('.mark-read-btn');
        if (markReadBtn) {
            markReadBtn.addEventListener('click', () => {
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    badge.textContent = '0';
                }
            });
        }
    }

    // Fonctions Toast
    function showToast(title, message, type = 'success') {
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

    toastClose.addEventListener('click', () => {
        toast.classList.remove('show');
    });

    // Basculer entre vue grille et liste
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

    // Filtres devoirs rendus
    filterRendusClass.addEventListener('change', (e) => {
        rendusFilters.class = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    filterRendusType.addEventListener('change', (e) => {
        rendusFilters.type = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    filterRendusDevoir.addEventListener('change', (e) => {
        rendusFilters.devoir = e.target.value;
        currentPage = 1;
        renderDevoirsRendus();
    });

    searchStudent.addEventListener('input', (e) => {
        rendusFilters.search = e.target.value.toLowerCase();
        currentPage = 1;
        renderDevoirsRendus();
    });

    // Pagination
    prevPageBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            renderDevoirsRendus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    nextPageBtn.addEventListener('click', () => {
        const filtered = getFilteredDevoirsRendus();
        const totalPages = Math.ceil(filtered.length / itemsPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            renderDevoirsRendus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    // Afficher les devoirs rendus
    function renderDevoirsRendus() {
        const filtered = getFilteredDevoirsRendus();
        const totalPages = Math.ceil(filtered.length / itemsPerPage);
        
        // Pagination
        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const paginatedRendus = filtered.slice(startIndex, endIndex);
        
        rendusGrid.innerHTML = '';
        
        // Ajouter ou retirer la classe list-view selon le mode
        if (isGridView) {
            rendusGrid.classList.remove('list-view');
        } else {
            rendusGrid.classList.add('list-view');
        }
        
        if (paginatedRendus.length === 0) {
            rendusGrid.innerHTML = `
                <div style="text-align: center; padding: 40px; width: 100%; grid-column: 1 / -1;">
                    <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                    <p style="color: #666; font-size: 18px;">Aucun devoir rendu trouvé</p>
                </div>
            `;
        } else {
            paginatedRendus.forEach(rendu => {
                const devoir = devoirs.find(d => d.id === rendu.devoirId);
                if (!devoir) return;
                
                const style = subjectStyles[devoir.subjectKey] || subjectStyles['mathematiques'];
                
                const renduCard = document.createElement('div');
                renduCard.className = `course-card ${style.color}`;
                if (!isGridView) {
                    renduCard.classList.add('list-view-card');
                }
                
                // Afficher le statut avec badge
                let statutBadge = '';
                if (rendu.statut === 'rendu') {
                    statutBadge = '<span style="background: #28a745; color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold;">Rendu</span>';
                } else if (rendu.statut === 'noté') {
                    statutBadge = '<span style="background: #007bff; color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold;">Noté: ' + rendu.noteObtenue + '/' + rendu.noteMax + '</span>';
                } else if (rendu.statut === 'en_retard') {
                    statutBadge = '<span style="background: #dc3545; color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold;">En retard</span>';
                } else {
                    statutBadge = '<span style="background: #ffc107; color: #000; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold;">En attente</span>';
                }
                
                renduCard.innerHTML = `
                    <div class="course-header">
                        <div class="course-title-section">
                            <div class="course-title">${devoir.title}</div>
                            <div class="course-teacher">
                                <i class="fas fa-user"></i> ${rendu.studentName} - ${rendu.class}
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
                                <span>${devoir.typeLabel}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Rendu le: ${formatDateTime(rendu.dateRendu)}</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-file-pdf"></i>
                                <span>${rendu.fileName} (${rendu.fileSize} Mo)</span>
                            </div>
                            <div class="course-info-item">
                                <i class="fas fa-book"></i>
                                <span>${devoir.subject}</span>
                            </div>
                            <div class="course-info-item">
                                ${statutBadge}
                            </div>
                        </div>
                    </div>
                    <div class="course-actions">
                        <button class="action-btn btn-edit" onclick="downloadRendu(${rendu.id})">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="action-btn btn-delete" onclick="viewRenduDetails(${rendu.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                `;
                
                rendusGrid.appendChild(renduCard);
            });
        }
        
        // Mettre à jour les informations de pagination
        pageInfo.textContent = `Page ${currentPage} sur ${totalPages || 1}`;
        prevPageBtn.disabled = currentPage === 1;
        nextPageBtn.disabled = currentPage >= totalPages;
        
        updateRendusCount(filtered.length);
    }

    // Filtrer les devoirs rendus
    function getFilteredDevoirsRendus() {
        return devoirsRendus.filter(rendu => {
            const devoir = devoirs.find(d => d.id === rendu.devoirId);
            if (!devoir) return false;
            
            // Filtrer par classe
            if (rendusFilters.class && rendu.class !== rendusFilters.class) return false;
            
            // Filtrer par type de devoir
            if (rendusFilters.type && rendu.typeDevoir !== rendusFilters.type) return false;
            
            // Filtrer par devoir spécifique
            if (rendusFilters.devoir && devoir.id !== parseInt(rendusFilters.devoir)) return false;
            
            // Recherche par nom d'élève
            if (rendusFilters.search && !rendu.studentName.toLowerCase().includes(rendusFilters.search)) return false;
            
            return true;
        });
    }

    // Télécharger un devoir rendu
    window.downloadRendu = function(id) {
        const rendu = devoirsRendus.find(r => r.id === id);
        if (!rendu) {
            showToast('Erreur', 'Devoir rendu introuvable', 'error');
            return;
        }
        
        if (!rendu.filePath || rendu.filePath === '') {
            showToast('Erreur', 'Aucun fichier disponible pour ce devoir', 'error');
            return;
        }
        
        showToast('Téléchargement', `Téléchargement de "${rendu.fileName}" en cours...`, 'success');
        
        // Utiliser le script PHP de téléchargement sécurisé
        const downloadUrl = `download-file.php?id=${id}`;
        
        // Créer un lien temporaire pour télécharger le fichier
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = rendu.fileName;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        
        // Nettoyer après un court délai
        setTimeout(() => {
            document.body.removeChild(link);
        }, 100);
    };

    // Voir les détails d'un rendu
    window.viewRenduDetails = function(id) {
        const rendu = devoirsRendus.find(r => r.id === id);
        if (!rendu) {
            showToast('Erreur', 'Devoir rendu introuvable', 'error');
            return;
        }
        
        const devoir = devoirs.find(d => d.id === rendu.devoirId);
        if (!devoir) {
            showToast('Erreur', 'Devoir introuvable', 'error');
            return;
        }
        
        // Vérifier si le fichier peut être visualisé dans le navigateur
        const viewableExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt'];
        const fileExtension = rendu.fileName.split('.').pop().toLowerCase();
        const canView = viewableExtensions.includes(fileExtension);
        
        if (canView && rendu.filePath && rendu.filePath !== '') {
            // Ouvrir le fichier dans un nouvel onglet pour visualisation
            const viewUrl = `view-file.php?id=${id}`;
            window.open(viewUrl, '_blank');
        } else {
            // Afficher les détails dans un toast
            let detailsMessage = `Élève: ${rendu.studentName}\nClasse: ${rendu.class}\nFichier: ${rendu.fileName}\nStatut: ${rendu.statut}`;
            
            if (rendu.noteObtenue) {
                detailsMessage += `\nNote: ${rendu.noteObtenue}/${rendu.noteMax}`;
            }
            
            if (rendu.commentaire) {
                detailsMessage += `\nCommentaire: ${rendu.commentaire}`;
            }
            
            showToast('Détails du rendu', detailsMessage, 'success');
        }
    };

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

    function updateRendusCount(count) {
        document.getElementById('rendusCount').textContent = count;
    }

    // Responsive
    function checkScreenSize() {
        if (window.innerWidth <= 992) {
            if (sidebar) sidebar.classList.add('hidden');
            if (header) header.classList.add('full-width');
            if (mainContent) mainContent.classList.add('full-width');
            if (footer) footer.classList.add('full-width');
        } else {
            if (sidebar) {
                sidebar.classList.remove('hidden');
                sidebar.classList.remove('active');
            }
            if (header) header.classList.remove('full-width');
            if (mainContent) mainContent.classList.remove('full-width');
            if (footer) footer.classList.remove('full-width');
            if (overlay) overlay.classList.remove('active');
        }
    }
    
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);

    // Initialiser l'affichage au chargement de la page
    document.addEventListener('DOMContentLoaded', function() {
        renderDevoirsRendus();
    });

    // Si le DOM est déjà chargé, initialiser immédiatement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderDevoirsRendus);
    } else {
        renderDevoirsRendus();
    }
</script>
</body>
</html>