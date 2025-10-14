<?php
require_once __DIR__ . '/cheksession.php';

header('Content-Type: application/json');

$id_professeur = $_SESSION['user_id'];

try {
    // Récupérer les matières
    $stmt = $pdo->prepare("
        SELECT m.id_matiere, m.nom_matiere, m.code_matiere
        FROM matiere m
        JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
        WHERE pm.id_professeur = ? AND m.statut = 'actif'
    ");
    $stmt->execute([$id_professeur]);
    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les niveaux
    $stmt = $pdo->prepare("
        SELECT ne.id_niveau, ne.nom_niveau
        FROM niveau_etude ne
        JOIN prof_niveau pn ON ne.id_niveau = pn.id_niveau
        WHERE pn.id_professeur = ? AND ne.statut = 'actif'
    ");
    $stmt->execute([$id_professeur]);
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les devoirs
    $stmt = $pdo->prepare("
        SELECT d.id_devoir, d.titre, d.description, d.type, d.date_limite, d.bareme, d.statut,
               m.nom_matiere, m.code_matiere,
               ne.nom_niveau,
               COUNT(dr.id_rendu) as submittedCount,
               (SELECT COUNT(*) FROM eleve e WHERE e.niveau_etude = ne.id_niveau) as totalStudents,
               d.fichier
        FROM devoir d
        JOIN matiere m ON d.id_matiere = m.id_matiere
        JOIN niveau_etude ne ON d.niveau_etude = ne.id_niveau
        LEFT JOIN devoirs_rendre dr ON d.id_devoir = dr.id_devoir
        WHERE d.id_professeur = ?
        GROUP BY d.id_devoir
    ");
    $stmt->execute([$id_professeur]);
    $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les devoirs rendus
    $stmt = $pdo->prepare("
        SELECT dr.id_rendu, dr.id_devoir, dr.fichier_rendu, dr.date_rendu,
               e.nom_eleve, e.prenom_eleve, ne.nom_niveau as classe,
               d.titre as titre_devoir, m.nom_matiere, d.type
        FROM devoirs_rendre dr
        JOIN eleve e ON dr.id_eleve = e.id_eleve
        JOIN devoir d ON dr.id_devoir = d.id_devoir
        JOIN matiere m ON d.id_matiere = m.id_matiere
        JOIN niveau_etude ne ON e.niveau_etude = ne.id_niveau
        JOIN prof_matiere pm ON d.id_matiere = pm.id_matiere
        WHERE pm.id_professeur = ?
        ORDER BY dr.date_rendu DESC
    ");
    $stmt->execute([$id_professeur]);
    $devoirsRendus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'matieres' => $matieres,
        'niveaux' => $niveaux,
        'devoirs' => $devoirs,
        'devoirsRendus' => $devoirsRendus
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
