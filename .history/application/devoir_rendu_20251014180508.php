<?php
require_once './config/cheksession.php';


checkUserType('professeur');

// Récupérer les informations du professeur connecté
$userInfo = getUserInfo();
$id_professeur = $userInfo['user_id'];

// Initialiser les variables pour stocker les données
$devoirsRendus = [];
$devoirs = [];
$niveauxEtude = [];

try {
    // 1. Récupérer les niveaux d'étude du professeur
    $stmtNiveaux = $pdo->prepare("
        SELECT DISTINCT niveau_etude 
        FROM niveau_etude 
        WHERE id_professeur = ? 
        AND statut = 'actif'
    ");
    $stmtNiveaux->execute([$id_professeur]);
    $niveauxEtude = $stmtNiveaux->fetchAll(PDO::FETCH_COLUMN);

    // 2. Récupérer les devoirs du professeur pour remplir le filtre
    $stmtDevoirs = $pdo->prepare("
        SELECT 
            d.id_devoir,
            d.titre_devoir,
            d.type_devoir,
            d.niveau_etude,
            m.nom_matiere,
            m.id_matiere
        FROM devoir d
        INNER JOIN matiere m ON d.id_matiere = m.id_matiere
        WHERE d.id_professeur = ?
        AND d.statut = 'publié'
        ORDER BY d.date_creation DESC
    ");
    $stmtDevoirs->execute([$id_professeur]);
    $devoirs = $stmtDevoirs->fetchAll(PDO::FETCH_ASSOC);

    // 3. Récupérer les devoirs rendus avec tous les filtres
    // Construire la condition pour les niveaux d'étude
    if (!empty($niveauxEtude)) {
        $placeholdersNiveaux = str_repeat('?,', count($niveauxEtude) - 1) . '?';
        
        $sqlRendus = "
            SELECT 
                dr.id_devoir_rendre,
                dr.id_devoir,
                dr.id_eleve,
                dr.titre_devoir,
                dr.description_devoir,
                dr.fichier_enonce,
                dr.fichier_rendu,
                dr.date_creation,
                dr.date_limite,
                dr.date_rendu,
                dr.note_obtenue,
                dr.note_max,
                dr.niveau_etude,
                dr.type_devoir,
                dr.statut,
                dr.commentaire_professeur,
                e.nom_eleve,
                e.prenom_eleve,
                e.email_eleve,
                e.photo_eleve,
                m.nom_matiere,
                m.id_matiere
            FROM devoirs_rendre dr
            INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
            INNER JOIN matiere m ON dr.id_matiere = m.id_matiere
            INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere AND pm.id_professeur = ?
            WHERE dr.id_professeur = ?
            AND dr.niveau_etude IN ($placeholdersNiveaux)
            AND e.statut = 'actif'
            ORDER BY dr.date_rendu DESC, dr.date_creation DESC
        ";
        
        // Préparer les paramètres
        $params = array_merge([$id_professeur, $id_professeur], $niveauxEtude);
        
        $stmtRendus = $pdo->prepare($sqlRendus);
        $stmtRendus->execute($params);
        $devoirsRendus = $stmtRendus->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des devoirs rendus: " . $e->getMessage());
    $devoirsRendus = [];
    $devoirs = [];
}

// Fonction pour mapper les types de devoirs
function getTypeDevoirLabel($type) {
    $types = [
        'contrôle' => 'Contrôle',
        'devoir_maison' => 'Devoir maison',
        'exercice' => 'Exercice',
        'projet' => 'Projet'
    ];
    return $types[$type] ?? $type;
}

// Fonction pour obtenir la couleur selon la matière
function getSubjectColor($matiere) {
    $colors = [
        'Mathématiques' => 'blue',
        'Physique-Chimie' => 'blue',
        'Physique' => 'blue',
        'Chimie' => 'red',
        'Sciences de la Vie et de la Terre' => 'cyan',
        'Français' => 'purple',
        'Anglais' => 'green',
        'Histoire-Géographie' => 'yellow',
        'Philosophie' => 'purple',
        'Informatique' => 'blue',
        'Économie' => 'yellow'
    ];
    return $colors[$matiere] ?? 'blue';
}

// Fonction pour obtenir l'icône selon la matière
function getSubjectIcon($matiere) {
    $icons = [
        'Mathématiques' => 'fa-calculator',
        'Physique-Chimie' => 'fa-atom',
        'Physique' => 'fa-atom',
        'Chimie' => 'fa-flask',
        'Sciences de la Vie et de la Terre' => 'fa-microscope',
        'Français' => 'fa-book',
        'Anglais' => 'fa-language',
        'Histoire-Géographie' => 'fa-globe',
        'Philosophie' => 'fa-brain',
        'Informatique' => 'fa-laptop-code',
        'Économie' => 'fa-chart-line'
    ];
    return $icons[$matiere] ?? 'fa-book';
}

// Fonction pour calculer la taille du fichier (simulation)
function getFileSize($filename) {
    // Si le fichier existe, obtenir sa vraie taille
    if (!empty($filename) && file_exists($filename)) {
        $bytes = filesize($filename);
        return number_format($bytes / 1048576, 2); // Convertir en Mo
    }
    // Sinon, retourner une valeur simulée
    return number_format(rand(15, 50) / 10, 1);
}

// Préparer les données au format JSON pour JavaScript
$devoirsRendusJSON = [];
foreach ($devoirsRendus as $rendu) {
    $devoirsRendusJSON[] = [
        'id' => (int)$rendu['id_devoir_rendre'],
        'devoirId' => (int)$rendu['id_devoir'],
        'studentName' => strtoupper($rendu['nom_eleve']) . ' ' . ucfirst($rendu['prenom_eleve']),
        'class' => $rendu['niveau_etude'],
        'dateRendu' => $rendu['date_rendu'] ?? $rendu['date_creation'],
        'fileName' => !empty($rendu['fichier_rendu']) ? basename($rendu['fichier_rendu']) : 'Aucun fichier',
        'fileSize' => getFileSize($rendu['fichier_rendu']),
        'filePath' => $rendu['fichier_rendu'] ?? '',
        'statut' => $rendu['statut'],
        'noteObtenue' => $rendu['note_obtenue'],
        'noteMax' => $rendu['note_max'],
        'commentaire' => $rendu['commentaire_professeur']
    ];
}

// Préparer les données des devoirs au format JSON pour JavaScript
$devoirsJSON = [];
foreach ($devoirs as $devoir) {
    $devoirsJSON[] = [
        'id' => (int)$devoir['id_devoir'],
        'title' => $devoir['titre_devoir'],
        'type' => $devoir['type_devoir'],
        'typeLabel' => getTypeDevoirLabel($devoir['type_devoir']),
        'subject' => $devoir['nom_matiere'],
        'subjectKey' => strtolower(str_replace([' ', '-', 'é', 'è'], ['', '', 'e', 'e'], $devoir['nom_matiere'])),
        'class' => $devoir['niveau_etude']
    ];
}

// Préparer les niveaux d'étude pour le filtre
$niveauxEtudeJSON = $niveauxEtude;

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
            <option value="Seconde A">Seconde A</option>
            <option value="Seconde B">Seconde B</option>
            <option value="Première S">Première S</option>
            <option value="Première L">Première L</option>
            <option value="Terminale S">Terminale S</option>
            <option value="Terminale C">Terminale C</option>
            <option value="Terminale D">Terminale D</option>
        </select>
        <select class="filter-select" id="filterRendusType">
            <option value="">Tous les types</option>
            <option value="maison">Devoir de maison</option>
            <option value="recherche">Devoir de recherche</option>
            <option value="application">Exercice d'application</option>
            <option value="exercice">Exercice de maison</option>
        </select>
        <select class="filter-select" id="filterRendusDevoir">
            <option value="">Tous les devoirs</option>
            <!-- Sera rempli dynamiquement -->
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
    // Données des devoirs (pour référence)
    let devoirs = [
        {
            id: 1,
            title: "Devoir de mathématiques - Chapitre 5",
            type: "maison",
            typeLabel: "Devoir maison",
            subject: "Mathématiques",
            subjectKey: "maths",
            class: "Terminale S",
            date: "2025-01-16",
            bareme: 20
        },
        {
            id: 2,
            title: "Exercices de physique quantique",
            type: "application",
            typeLabel: "Exercice",
            subject: "Physique",
            subjectKey: "physique",
            class: "Terminale S",
            date: "2025-01-17",
            bareme: 20
        },
        {
            id: 3,
            title: "Contrôle sur les équations différentielles",
            type: "application",
            typeLabel: "Contrôle",
            subject: "Mathématiques",
            subjectKey: "maths",
            class: "Première S",
            date: "2025-01-18",
            bareme: 20
        },
        {
            id: 4,
            title: "Dissertation sur la révolution française",
            type: "maison",
            typeLabel: "Devoir maison",
            subject: "Histoire-Géographie",
            subjectKey: "histoire",
            class: "Seconde A",
            date: "2025-01-20",
            bareme: 20
        },
        {
            id: 5,
            title: "Projet de recherche en biologie",
            type: "recherche",
            typeLabel: "Projet",
            subject: "Biologie",
            subjectKey: "svt",
            class: "Première S",
            date: "2025-01-25",
            bareme: 40
        },
        {
            id: 6,
            title: "TP Chimie - Réactions acido-basiques",
            type: "exercice",
            typeLabel: "Exercice",
            subject: "Chimie",
            subjectKey: "chimie",
            class: "Terminale S",
            date: "2025-01-12",
            bareme: 20
        }
    ];

    // Données des devoirs rendus par les élèves
    let devoirsRendus = [
        // Terminale S - Devoir de mathématiques
        { id: 1, devoirId: 1, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-15T14:30:00", fileName: "devoir_maths_jean.pdf", fileSize: 2.5 },
        { id: 2, devoirId: 1, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-15T16:20:00", fileName: "math_chapitre5_marie.pdf", fileSize: 3.1 },
        { id: 3, devoirId: 1, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-16T09:15:00", fileName: "equations_paul.pdf", fileSize: 1.8 },
        { id: 4, devoirId: 1, studentName: "OMBIGHA Sarah", class: "Terminale S", dateRendu: "2025-01-16T11:45:00", fileName: "devoir_sarah_maths.pdf", fileSize: 2.2 },
        { id: 5, devoirId: 1, studentName: "MFOUBOU Pierre", class: "Terminale S", dateRendu: "2025-01-16T13:10:00", fileName: "maths_pierre.pdf", fileSize: 2.9 },
        
        // Terminale S - Physique quantique
        { id: 6, devoirId: 2, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-16T15:30:00", fileName: "physique_jean.pdf", fileSize: 4.2 },
        { id: 7, devoirId: 2, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-16T17:00:00", fileName: "quantique_marie.pdf", fileSize: 3.8 },
        { id: 8, devoirId: 2, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-17T08:30:00", fileName: "physique_paul.pdf", fileSize: 3.5 },
        { id: 9, devoirId: 2, studentName: "MAKAYA Lucie", class: "Terminale S", dateRendu: "2025-01-17T10:15:00", fileName: "devoir_lucie_physique.pdf", fileSize: 4.0 },
        
        // Première S - Contrôle équations
        { id: 10, devoirId: 3, studentName: "IBINGA David", class: "Première S", dateRendu: "2025-01-17T14:20:00", fileName: "controle_david.pdf", fileSize: 2.1 },
        { id: 11, devoirId: 3, studentName: "LEYAMA Sophie", class: "Première S", dateRendu: "2025-01-17T16:45:00", fileName: "equations_sophie.pdf", fileSize: 2.4 },
        { id: 12, devoirId: 3, studentName: "NDONG Michel", class: "Première S", dateRendu: "2025-01-18T09:00:00", fileName: "devoir_michel.pdf", fileSize: 1.9 },
        { id: 13, devoirId: 3, studentName: "OYONO Claire", class: "Première S", dateRendu: "2025-01-18T11:30:00", fileName: "maths_claire.pdf", fileSize: 2.6 },
        
        // Première S - Projet biologie
        { id: 14, devoirId: 5, studentName: "IBINGA David", class: "Première S", dateRendu: "2025-01-24T15:00:00", fileName: "projet_adn_david.pdf", fileSize: 5.2 },
        { id: 15, devoirId: 5, studentName: "LEYAMA Sophie", class: "Première S", dateRendu: "2025-01-24T17:30:00", fileName: "recherche_genetique_sophie.pdf", fileSize: 6.1 },
        { id: 16, devoirId: 5, studentName: "NDONG Michel", class: "Première S", dateRendu: "2025-01-25T10:00:00", fileName: "biologie_michel.pdf", fileSize: 4.8 },
        
        // Terminale S - TP Chimie
        { id: 17, devoirId: 6, studentName: "MOUSSAVOU Jean", class: "Terminale S", dateRendu: "2025-01-11T14:00:00", fileName: "tp_chimie_jean.pdf", fileSize: 3.2 },
        { id: 18, devoirId: 6, studentName: "OBAME Marie", class: "Terminale S", dateRendu: "2025-01-11T15:30:00", fileName: "acides_bases_marie.pdf", fileSize: 3.5 },
        { id: 19, devoirId: 6, studentName: "NKOGHE Paul", class: "Terminale S", dateRendu: "2025-01-12T08:45:00", fileName: "chimie_paul.pdf", fileSize: 2.9 },
        { id: 20, devoirId: 6, studentName: "MAKAYA Lucie", class: "Terminale S", dateRendu: "2025-01-12T10:20:00", fileName: "tp_lucie.pdf", fileSize: 3.1 },
        { id: 21, devoirId: 6, studentName: "MFOUBOU Pierre", class: "Terminale S", dateRendu: "2025-01-12T11:50:00", fileName: "reactions_pierre.pdf", fileSize: 3.4 },
    ];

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
        maths: { color: 'blue', icon: 'fa-calculator' },
        physique: { color: 'blue', icon: 'fa-atom' },
        chimie: { color: 'red', icon: 'fa-flask' },
        svt: { color: 'cyan', icon: 'fa-microscope' },
        francais: { color: 'purple', icon: 'fa-book' },
        anglais: { color: 'green', icon: 'fa-language' },
        histoire: { color: 'yellow', icon: 'fa-globe' },
        philo: { color: 'purple', icon: 'fa-brain' }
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
    
    // Menu hamburger
    const hamburger = document.getElementById('hamburger');
    const overlay = document.getElementById('overlay');
    
    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });
    
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        notificationPopup.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
    
    // Notifications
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
    
    document.querySelector('.mark-read-btn').addEventListener('click', () => {
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.classList.remove('unread');
        });
        document.querySelector('.notification-badge').textContent = '0';
    });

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
                
                const style = subjectStyles[devoir.subjectKey] || subjectStyles.maths;
                
                const renduCard = document.createElement('div');
                renduCard.className = `course-card ${style.color}`;
                if (!isGridView) {
                    renduCard.classList.add('list-view-card');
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
            if (rendusFilters.type && devoir.type !== rendusFilters.type) return false;
            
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
        if (!rendu) return;
        
        showToast('Téléchargement', `Téléchargement de "${rendu.fileName}" en cours...`, 'success');
        // Simulation du téléchargement
        setTimeout(() => {
            showToast('Téléchargement réussi', `Le fichier "${rendu.fileName}" a été téléchargé`, 'success');
        }, 1500);
    };

    // Voir les détails d'un rendu
    window.viewRenduDetails = function(id) {
        const rendu = devoirsRendus.find(r => r.id === id);
        if (!rendu) return;
        
        const devoir = devoirs.find(d => d.id === rendu.devoirId);
        if (!devoir) return;
        
        showToast('Détails du rendu', `Élève: ${rendu.studentName} | Classe: ${rendu.class} | Fichier: ${rendu.fileName}`, 'success');
    };

    // Remplir le filtre des devoirs
    function populateDevoirFilter() {
        filterRendusDevoir.innerHTML = '<option value="">Tous les devoirs</option>';
        
        devoirs.forEach(devoir => {
            const option = document.createElement('option');
            option.value = devoir.id;
            option.textContent = `${devoir.title} (${devoir.class})`;
            filterRendusDevoir.appendChild(option);
        });
    }

    function formatDateTime(dateStr) {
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
            sidebar.classList.add('hidden');
            header.classList.add('full-width');
            mainContent.classList.add('full-width');
            footer.classList.add('full-width');
        } else {
            sidebar.classList.remove('hidden');
            sidebar.classList.remove('active');
            header.classList.remove('full-width');
            mainContent.classList.remove('full-width');
            footer.classList.remove('full-width');
            overlay.classList.remove('active');
        }
    }
    
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);

    // Initialiser
    populateDevoirFilter();
    renderDevoirsRendus();
</script>
</body>
</html>