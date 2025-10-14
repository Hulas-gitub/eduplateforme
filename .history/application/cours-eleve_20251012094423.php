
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
function getAnneeScolaireEnCours() {
    $mois_actuel = (int)date('n');
    $annee_actuelle = (int)date('Y');
    
    if ($mois_actuel >= 9) {
        $annee_debut = $annee_actuelle;
        $annee_fin = $annee_actuelle + 1;
    } else {
        $annee_debut = $annee_actuelle - 1;
        $annee_fin = $annee_actuelle;
    }
    
    return $annee_debut . '-' . $annee_fin;
}

// Récupérer les informations de l'élève connecté
$user = getUserInfo();
$id_eleve = $user['user_id'];
$annee_scolaire = getAnneeScolaireEnCours();

// Récupérer le niveau d'étude de l'élève
try {
    $stmt = $pdo->prepare("SELECT niveau_etude FROM eleve WHERE id_eleve = ?");
    $stmt->execute([$id_eleve]);
    $eleve_info = $stmt->fetch(PDO::FETCH_ASSOC);
    $niveau_etude_eleve = $eleve_info['niveau_etude'] ?? '';
} catch (PDOException $e) {
    error_log("Erreur récupération niveau élève: " . $e->getMessage());
    $niveau_etude_eleve = '';
}

// Pagination
$cours_par_page = 6;
$page_actuelle = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page_actuelle - 1) * $cours_par_page;

/**
 * Fonction pour récupérer les cours des matières auxquelles l'élève est inscrit
 * CORRIGÉE : Récupère les cours selon le niveau_etude de l'élève
 */
function getCoursEleve($pdo, $id_eleve, $annee_scolaire, $niveau_etude_eleve, $limit, $offset) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id_cours,
                c.titre_cours,
                c.description_cours,
                c.contenu_cours,
                c.support_cours,
                c.date_creation,
                c.niveau_etude,
                c.semestre,
                c.statut,
                m.id_matiere,
                m.nom_matiere,
                p.nom as nom_professeur,
                p.prenom as prenom_professeur
            FROM cours c
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            INNER JOIN professeur p ON c.id_professeur = p.id_professeur
            INNER JOIN inscription i ON c.id_matiere = i.id_matiere AND i.id_eleve = ?
            WHERE c.niveau_etude = ?
            AND c.annee_scolaire = ?
            AND c.statut = 'publié'
            AND i.statut_inscription IN ('en_attente', 'validée')
            ORDER BY c.date_creation DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$id_eleve, $niveau_etude_eleve, $annee_scolaire, $limit, $offset]);
        $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug : Log pour vérifier
        error_log("=== DEBUG COURS ÉLÈVE ===");
        error_log("ID Élève: $id_eleve");
        error_log("Niveau élève: $niveau_etude_eleve");
        error_log("Année scolaire: $annee_scolaire");
        error_log("Nombre de cours trouvés: " . count($cours));
        
        return $cours;
    } catch (PDOException $e) {
        error_log("Erreur getCoursEleve: " . $e->getMessage());
        return [];
    }
}

/**
 * Fonction pour compter le nombre total de cours de l'élève
 * CORRIGÉE
 */
function countCoursEleve($pdo, $id_eleve, $annee_scolaire, $niveau_etude_eleve) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT c.id_cours) as total
            FROM cours c
            INNER JOIN inscription i ON c.id_matiere = i.id_matiere AND i.id_eleve = ?
            WHERE c.niveau_etude = ?
            AND c.annee_scolaire = ?
            AND c.statut = 'publié'
            AND i.statut_inscription IN ('en_attente', 'validée')
        ");
        
        $stmt->execute([$id_eleve, $niveau_etude_eleve, $annee_scolaire]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    } catch (PDOException $e) {
        error_log("Erreur countCoursEleve: " . $e->getMessage());
        return 0;
    }
}

/**
 * Fonction pour récupérer les statistiques de l'élève
 */
function getStatistiquesEleve($pdo, $id_eleve, $annee_scolaire) {
    try {
        // Nombre de matières inscrites
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT id_matiere) as nb_matieres
            FROM inscription
            WHERE id_eleve = ?
            AND annee_scolaire = ?
            AND statut_inscription IN ('en_attente', 'validée')
        ");
        $stmt->execute([$id_eleve, $annee_scolaire]);
        $nb_matieres = $stmt->fetchColumn();
        
        return [
            'nb_matieres' => $nb_matieres
        ];
    } catch (PDOException $e) {
        error_log("Erreur getStatistiquesEleve: " . $e->getMessage());
        return ['nb_matieres' => 0];
    }
}

/**
 * FONCTION DE DEBUG : Récupérer les matières de l'élève
 */
function getMatieresEleve($pdo, $id_eleve, $annee_scolaire) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id_matiere, m.nom_matiere
            FROM inscription i
            INNER JOIN matiere m ON i.id_matiere = m.id_matiere
            WHERE i.id_eleve = ?
            AND i.annee_scolaire = ?
            AND i.statut_inscription IN ('en_attente', 'validée')
        ");
        $stmt->execute([$id_eleve, $annee_scolaire]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getMatieresEleve: " . $e->getMessage());
        return [];
    }
}

/**
 * FONCTION DE DEBUG : Récupérer tous les cours du niveau de l'élève
 */
function getCoursParNiveau($pdo, $niveau_etude, $annee_scolaire) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id_cours,
                c.titre_cours,
                c.niveau_etude,
                m.nom_matiere,
                c.statut
            FROM cours c
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            WHERE c.niveau_etude = ?
            AND c.annee_scolaire = ?
        ");
        $stmt->execute([$niveau_etude, $annee_scolaire]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getCoursParNiveau: " . $e->getMessage());
        return [];
    }
}

// Récupérer les données
$cours_eleve = getCoursEleve($pdo, $id_eleve, $annee_scolaire, $niveau_etude_eleve, $cours_par_page, $offset);
$total_cours = countCoursEleve($pdo, $id_eleve, $annee_scolaire, $niveau_etude_eleve);
$total_pages = ceil($total_cours / $cours_par_page);
$stats = getStatistiquesEleve($pdo, $id_eleve, $annee_scolaire);

// DEBUG : Récupérer les matières et cours pour diagnostic
$matieres_eleve = getMatieresEleve($pdo, $id_eleve, $annee_scolaire);
$tous_cours_niveau = getCoursParNiveau($pdo, $niveau_etude_eleve, $annee_scolaire);

/**
 * Fonction pour formater la taille du fichier
 */
function formatFileSize($filepath) {
    if (!$filepath || !file_exists($filepath)) {
        return '0 KB';
    }
    
    $bytes = filesize($filepath);
    $units = ['B', 'KB', 'MB', 'GB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Fonction pour déterminer le type de fichier
 */
function getFileType($filename) {
    if (!$filename) return ['icon' => 'fa-file', 'type' => 'Document', 'class' => 'default'];
    
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $types = [
        'pdf' => ['icon' => 'fa-file-pdf', 'type' => 'PDF', 'class' => 'pdf'],
        'doc' => ['icon' => 'fa-file-word', 'type' => 'Word', 'class' => 'word'],
        'docx' => ['icon' => 'fa-file-word', 'type' => 'Word', 'class' => 'word'],
        'png' => ['icon' => 'fa-file-image', 'type' => 'Image', 'class' => 'image'],
        'jpg' => ['icon' => 'fa-file-image', 'type' => 'Image', 'class' => 'image'],
        'jpeg' => ['icon' => 'fa-file-image', 'type' => 'Image', 'class' => 'image'],
    ];
    
    return $types[$extension] ?? ['icon' => 'fa-file', 'type' => 'Document', 'class' => 'default'];
}

/**
 * Fonction pour formater la date
 */
function formatDate($date) {
    $timestamp = strtotime($date);
    $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 
             'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    
    $jour = date('j', $timestamp);
    $mois_num = (int)date('n', $timestamp);
    $annee = date('Y', $timestamp);
    
    return $jour . ' ' . $mois[$mois_num] . ' ' . $annee;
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

  <!-- En-tête de la page -->
<div class="bg-white rounded-lg shadow-sm p-6 mb-6">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3 mb-2">
                <i class="fas fa-book-open text-blue-600"></i> 
                Mes Cours
            </h1>
            <p class="text-gray-600 mb-2">
                <span id="totalCoursCount" class="font-semibold text-blue-600"><?php echo $total_cours; ?></span> cours disponibles 
                dans <span class="font-semibold text-blue-600"><?php echo $stats['nb_matieres']; ?></span> matières
            </p>
            <div class="flex items-center gap-4 text-sm text-gray-500">
                <span>Niveau : <strong class="text-gray-700"><?php echo htmlspecialchars($niveau_etude_eleve); ?></strong></span>
                <span class="text-gray-300">|</span>
                <span>Année : <strong class="text-gray-700"><?php echo $annee_scolaire; ?></strong></span>
            </div>
        </div>
    </div>
</div>

<!-- DEBUG : Panneau de diagnostic (à retirer en production) -->
<?php if (isset($_GET['debug'])): ?>
    <div class="bg-orange-50 border-l-4 border-orange-500 rounded-lg p-6 mb-6">
        <h3 class="text-xl font-bold text-orange-700 flex items-center gap-2 mb-4">
            <i class="fas fa-bug"></i> 
            Panneau de diagnostic
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <h4 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    📋 Informations élève
                </h4>
                <ul class="space-y-2 text-sm">
                    <li class="flex justify-between">
                        <span class="text-gray-600">ID :</span>
                        <span class="font-medium"><?php echo $id_eleve; ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">Niveau :</span>
                        <span class="font-medium"><?php echo $niveau_etude_eleve; ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">Année :</span>
                        <span class="font-medium"><?php echo $annee_scolaire; ?></span>
                    </li>
                </ul>
            </div>
            
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <h4 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    📚 Matières inscrites (<?php echo count($matieres_eleve); ?>)
                </h4>
                <ul class="space-y-1 text-sm">
                    <?php foreach ($matieres_eleve as $mat): ?>
                        <li class="flex items-center gap-2 text-gray-700">
                            <span class="text-green-500">✓</span>
                            <?php echo htmlspecialchars($mat['nom_matiere']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        
        <div class="mt-6 bg-white rounded-lg p-4 shadow-sm">
            <h4 class="font-semibold text-gray-900 mb-3">
                📖 Tous les cours de mon niveau (<?php echo count($tous_cours_niveau); ?>)
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-gray-700">ID</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-700">Titre</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-700">Matière</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-700">Niveau</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-700">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($tous_cours_niveau as $cours_debug): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2"><?php echo $cours_debug['id_cours']; ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($cours_debug['titre_cours']); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($cours_debug['nom_matiere']); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($cours_debug['niveau_etude']); ?></td>
                                <td class="px-4 py-2">
                                    <span class="<?php echo $cours_debug['statut'] === 'publié' ? 'text-green-600' : 'text-orange-600'; ?> font-medium">
                                        <?php echo $cours_debug['statut']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Filtres des cours -->
<div class="bg-white rounded-lg shadow-sm mb-6">
    <div class="flex border-b border-gray-200">
        <button class="px-6 py-3 font-medium text-blue-600 border-b-2 border-blue-600 bg-blue-50">
            En cours (<?php echo $total_cours; ?>)
        </button>
    </div>
</div>

<!-- Section cours en cours -->
<div class="space-y-6">
    <?php if (empty($cours_eleve)): ?>
        <div class="bg-white rounded-lg shadow-sm p-12 text-center">
            <div class="flex flex-col items-center gap-4">
                <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-book-open text-3xl text-blue-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Aucun cours disponible</h3>
                <p class="text-gray-600 max-w-md">
                    Il n'y a pas encore de cours publiés pour votre niveau 
                    <span class="font-semibold">(<?php echo htmlspecialchars($niveau_etude_eleve); ?>)</span> 
                    dans vos matières.
                </p>
                <a href="?debug=1" class="mt-4 inline-flex items-center gap-2 text-blue-600 hover:text-blue-700 font-medium">
                    <i class="fas fa-tools"></i> 
                    Activer le mode diagnostic
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($cours_eleve as $cours): ?>
            <?php 
                $fileInfo = getFileType($cours['support_cours']);
                $fileSize = $cours['support_cours'] ? formatFileSize($cours['support_cours']) : null;
            ?>
            
            <!-- Card de cours -->
            <div class="bg-white rounded-lg shadow-sm hover:shadow-md transition-shadow duration-200 overflow-hidden">
                <!-- En-tête du cours -->
                <div class="p-4 sm:p-6 border-b border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 mb-2 break-words">
                                <?php echo htmlspecialchars($cours['titre_cours']); ?>
                            </h3>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2 text-sm sm:text-base text-gray-600">
                                <span class="font-medium text-blue-600"><?php echo htmlspecialchars($cours['nom_matiere']); ?></span>
                                <span class="hidden sm:inline text-gray-400">•</span>
                                <span class="truncate"><?php echo htmlspecialchars($cours['prenom_professeur'] . ' ' . $cours['nom_professeur']); ?></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 px-3 sm:px-4 py-2 bg-blue-100 text-blue-700 rounded-full font-medium text-sm whitespace-nowrap self-start">
                            <i class="fas fa-eye"></i> 
                            <span>À réviser</span>
                        </div>
                    </div>
                </div>
                
                <!-- Corps du cours -->
                <div class="p-4 sm:p-6">
                    <!-- Description -->
                    <div class="mb-4 sm:mb-6">
                        <p class="text-sm sm:text-base text-gray-700 leading-relaxed break-words">
                            <?php echo nl2br(htmlspecialchars($cours['description_cours'])); ?>
                        </p>
                    </div>
                    
                    <!-- Contenu du cours -->
                    <?php if ($cours['contenu_cours']): ?>
                        <div class="mb-4 sm:mb-6 bg-gray-50 rounded-lg p-3 sm:p-4 border border-gray-200">
                            <h4 class="font-semibold text-gray-900 flex items-center gap-2 mb-2 sm:mb-3 text-sm sm:text-base">
                                <i class="fas fa-list text-blue-600"></i> 
                                <span>Contenu du cours</span>
                            </h4>
                            <p class="text-sm sm:text-base text-gray-700 leading-relaxed break-words">
                                <?php echo nl2br(htmlspecialchars($cours['contenu_cours'])); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Informations complémentaires -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-4 sm:mb-6">
                        <div class="flex items-center gap-2 sm:gap-3 text-gray-600">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-calendar-alt text-purple-600 text-sm sm:text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500">Publié le</p>
                                <p class="font-medium text-gray-900 text-sm sm:text-base truncate"><?php echo formatDate($cours['date_creation']); ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 sm:gap-3 text-gray-600">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-graduation-cap text-green-600 text-sm sm:text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500">Niveau</p>
                                <p class="font-medium text-gray-900 text-sm sm:text-base truncate"><?php echo htmlspecialchars($cours['niveau_etude']); ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 sm:gap-3 text-gray-600">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-orange-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-clock text-orange-600 text-sm sm:text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500">Période</p>
                                <p class="font-medium text-gray-900 text-sm sm:text-base">Semestre <?php echo $cours['semestre']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Fichiers joints -->
                    <?php if ($cours['support_cours']): ?>
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-3 sm:p-4 border border-blue-200">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="fas fa-paperclip text-blue-600"></i>
                                <span class="font-medium text-gray-900 text-sm sm:text-base">Fichier joint</span>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-lg p-3 sm:p-4 shadow-sm">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 <?php echo $fileInfo['class']; ?> rounded-lg flex items-center justify-center flex-shrink-0">
                                        <i class="fas <?php echo $fileInfo['icon']; ?> text-lg sm:text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 text-sm sm:text-base truncate">
                                            <?php echo htmlspecialchars(basename($cours['support_cours'])); ?>
                                        </p>
                                        <p class="text-xs sm:text-sm text-gray-500"><?php echo $fileSize; ?></p>
                                    </div>
                                </div>
                                <button onclick="downloadFile('<?php echo htmlspecialchars($cours['support_cours']); ?>')" 
                                        class="flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors text-sm sm:text-base whitespace-nowrap flex-shrink-0 w-full sm:w-auto">
                                    <i class="fas fa-download"></i>
                                    <span>Télécharger</span>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <div class="flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-3 mt-8">
        <?php if ($page_actuelle > 1): ?>
            <a href="?page=<?php echo $page_actuelle - 1; ?>" 
               class="flex items-center justify-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors font-medium text-gray-700 w-full sm:w-auto">
                <i class="fas fa-chevron-left"></i> 
                <span>Précédent</span>
            </a>
        <?php endif; ?>
        
        <div class="flex flex-wrap gap-2 justify-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" 
                   class="w-10 h-10 flex items-center justify-center rounded-lg font-medium transition-colors <?php echo $i === $page_actuelle ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        
        <?php if ($page_actuelle < $total_pages): ?>
            <a href="?page=<?php echo $page_actuelle + 1; ?>" 
               class="flex items-center justify-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors font-medium text-gray-700 w-full sm:w-auto">
                <span>Suivant</span>
                <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>
    </main>

    <script>
        /**
         * Fonction pour télécharger un fichier
         */
        function downloadFile(filepath) {
            if (!filepath) {
                alert('Aucun fichier disponible');
                return;
            }
            
            // Ouvrir le fichier dans un nouvel onglet
            window.open(filepath, '_blank');
        }

        // Smooth scroll pour la pagination
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function(e) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>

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
  /**
         * Fonction pour télécharger un fichier
         */
        function downloadFile(filepath) {
            if (!filepath) {
                alert('Aucun fichier disponible');
                return;
            }
            
            // Ouvrir le fichier dans un nouvel onglet
            window.open(filepath, '_blank');
        }

        // Smooth scroll pour la pagination
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function(e) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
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