<?php
require_once './cheksession.php'; // Ajuste le chemin selon ta structure

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour vous inscrire'
    ]);
    exit;
}

try {
    // Requête pour récupérer l'emploi du temps de l'élève
    // On récupère uniquement les cours des matières auxquelles l'élève est inscrit
    $query = "
        SELECT 
            s.id_seance,
            s.jour_semaine,
            s.heure_debut,
            s.heure_fin,
            s.salle,
            s.statut,
            c.id_cours,
            c.titre_cours,
            c.niveau_etude,
            m.id_matiere,
            m.nom_matiere,
            p.id_professeur,
            CONCAT(p.prenom, ' ', p.nom) as nom_professeur,
            i.statut_inscription
        FROM seances_cours s
        INNER JOIN cours c ON s.id_cours = c.id_cours
        INNER JOIN matiere m ON c.id_matiere = m.id_matiere
        INNER JOIN professeur p ON c.id_professeur = p.id_professeur
        INNER JOIN inscription i ON i.id_matiere = m.id_matiere AND i.id_eleve = :id_eleve
        WHERE i.statut_inscription = 'en_attente'
        AND c.statut = 'publié'
        AND s.statut IN ('planifié', 'effectué')
        AND c.annee_scolaire = '2024-2025'
        ORDER BY 
            FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
            s.heure_debut
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['id_eleve' => $id_eleve]);
    $seances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Mapper les jours en indices (0 = Lundi, 1 = Mardi, etc.)
    $jourMap = [
        'Lundi' => 0,
        'Mardi' => 1,
        'Mercredi' => 2,
        'Jeudi' => 3,
        'Vendredi' => 4,
        'Samedi' => 5
    ];

    // Mapper les matières à des couleurs
    $couleurMap = [
        'Mathématiques' => 'math',
        'Physique-Chimie' => 'physique',
        'Français' => 'francais',
        'Anglais' => 'anglais',
        'Histoire-Géographie' => 'histoire',
        'Sciences de la Vie et de la Terre' => 'svt',
        'Philosophie' => 'philo',
        'Informatique' => 'informatique',
        'Économie' => 'espagnol',
        'Sport' => 'chimie'
    ];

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

        // Déterminer la couleur en fonction de la matière
        $color = $couleurMap[$seance['nom_matiere']] ?? 'math';

        $coursesData[] = [
            'id' => (int)$seance['id_seance'],
            'name' => $seance['nom_matiere'],
            'title' => $seance['titre_cours'],
            'teacher' => $seance['nom_professeur'],
            'room' => $seance['salle'] ?? 'Non définie',
            'day' => $jourMap[$seance['jour_semaine']],
            'startHour' => $startHour,
            'duration' => round($duration, 2),
            'color' => $color,
            'niveau' => $seance['niveau_etude'],
            'statut' => $seance['statut']
        ];
    }

    echo json_encode([
        'success' => true,
        'courses' => $coursesData,
        'count' => count($coursesData)
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération de l\'emploi du temps',
        'error' => $e->getMessage()
    ]);
}
?>