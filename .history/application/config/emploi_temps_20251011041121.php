<?php
require_once './cheksession.php'; // Ajuste le chemin selon ta structure

header('Content-Type: application/json');


// Vérifier qu'un utilisateur est connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Palette de couleurs pour générer automatiquement des couleurs
$colorPalette = [
    '#4F7CFF', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899', 
    '#f59e0b', '#10b981', '#7c3aed', '#f97316', '#ea580c',
    '#14b8a6', '#f43f5e', '#a855f7', '#3b82f6', '#22c55e',
    '#eab308', '#ec4899', '#6366f1', '#84cc16', '#fb923c'
];

// Fonction pour générer une couleur basée sur le nom de la matière
function getColorForMatiere($nomMatiere, $palette) {
    $hash = crc32($nomMatiere);
    $index = abs($hash) % count($palette);
    return $palette[$index];
}

// Mapper les jours en indices (0 = Lundi, 1 = Mardi, etc.)
$jourMap = [
    'Lundi' => 0,
    'Mardi' => 1,
    'Mercredi' => 2,
    'Jeudi' => 3,
    'Vendredi' => 4,
    'Samedi' => 5
];

try {
    $seances = [];
    
    if ($user_type === 'eleve') {
        // REQUÊTE POUR LES ÉLÈVES
        // Récupérer uniquement les séances des matières auxquelles l'élève est inscrit et validées
        $query = "
            SELECT 
                s.id_seance,
                s.jour_semaine,
                s.heure_debut,
                s.heure_fin,
                s.salle,
                s.statut as statut_seance,
                c.id_cours,
                c.titre_cours,
                c.niveau_etude,
                m.id_matiere,
                m.nom_matiere,
                p.id_professeur,
                CONCAT(p.prenom, ' ', p.nom) as nom_professeur,
                i.statut_inscription
            FROM inscription i
            INNER JOIN matiere m ON i.id_matiere = m.id_matiere
            INNER JOIN cours c ON c.id_matiere = m.id_matiere
            INNER JOIN seances_cours s ON s.id_cours = c.id_cours
            INNER JOIN professeur p ON c.id_professeur = p.id_professeur
            WHERE i.id_eleve = :user_id
            AND i.statut_inscription = 'en_attente'
            AND i.annee_scolaire = '2024-2025'
            AND c.statut = 'publié'
            AND c.annee_scolaire = '2024-2025'
            AND s.statut IN ('planifié', 'effectué')
            AND m.statut = 'active'
            ORDER BY 
                FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
                s.heure_debut
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute(['user_id' => $user_id]);
        $seances = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else if ($user_type === 'professeur') {
        // REQUÊTE POUR LES PROFESSEURS
        // Récupérer toutes les séances des cours enseignés par le professeur
        $query = "
            SELECT 
                s.id_seance,
                s.jour_semaine,
                s.heure_debut,
                s.heure_fin,
                s.salle,
                s.statut as statut_seance,
                c.id_cours,
                c.titre_cours,
                c.niveau_etude,
                m.id_matiere,
                m.nom_matiere,
                p.id_professeur,
                CONCAT(p.prenom, ' ', p.nom) as nom_professeur
            FROM seances_cours s
            INNER JOIN cours c ON s.id_cours = c.id_cours
            INNER JOIN matiere m ON c.id_matiere = m.id_matiere
            INNER JOIN professeur p ON c.id_professeur = p.id_professeur
            WHERE c.id_professeur = :user_id
            AND c.statut = 'publié'
            AND c.annee_scolaire = '2024-2025'
            AND s.statut IN ('planifié', 'effectué')
            AND m.statut = 'active'
            ORDER BY 
                FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
                s.heure_debut
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute(['user_id' => $user_id]);
        $seances = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Type d\'utilisateur non reconnu'
        ]);
        exit;
    }

    // Formater les données pour JavaScript
    $coursesData = [];
    foreach ($seances as $seance) {
        // Extraire l'heure de début (format HH:MM:SS -> HH.MM en décimal)
        $heureDebut = explode(':', $seance['heure_debut']);
        $startHour = (int)$heureDebut[0] + ((int)$heureDebut[1] / 60);

        // Extraire l'heure de fin pour calculer la durée
        $heureFin = explode(':', $seance['heure_fin']);
        $endHour = (int)$heureFin[0] + ((int)$heureFin[1] / 60);
        $duration = $endHour - $startHour;

        // Déterminer la couleur automatiquement
        $color = getColorForMatiere($seance['nom_matiere'], $colorPalette);

        $coursesData[] = [
            'id' => (int)$seance['id_seance'],
            'name' => $seance['nom_matiere'],
            'title' => $seance['titre_cours'],
            'teacher' => $seance['nom_matiere'] . ' - ' . $seance['nom_professeur'],
            'room' => $seance['salle'] ?? 'Non définie',
            'day' => $jourMap[$seance['jour_semaine']],
            'startHour' => $startHour,
            'duration' => round($duration, 2),
            'color' => $color, // Couleur hexadécimale directe
            'niveau' => $seance['niveau_etude'],
            'statut' => $seance['statut_seance']
        ];
    }

    echo json_encode([
        'success' => true,
        'courses' => $coursesData,
        'count' => count($coursesData),
        'user_type' => $user_type
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération de l\'emploi du temps',
        'error' => $e->getMessage()
    ]);
}
?>