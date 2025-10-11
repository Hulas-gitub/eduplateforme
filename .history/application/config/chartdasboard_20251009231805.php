<?php
require_once './database.php';

// Initialiser les tableaux
$inscriptions_par_mois = [];
$matieres_populaires = [];
$repartition_filieres = [];
$taux_presence = [];

try {
    // 1. INSCRIPTIONS PAR MOIS (6 derniers mois)
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(date_inscription, '%b') as mois_nom,
            COUNT(*) as total
        FROM eleve
        WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(date_inscription, '%Y-%m')
        ORDER BY date_inscription ASC
        LIMIT 6
    ");
    $stmt->execute();
    $inscriptions_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. MATIÈRES POPULAIRES (Top 5)
    $stmt = $pdo->prepare("
        SELECT 
            m.nom_matiere,
            COUNT(DISTINCT i.id_eleve) as nombre_eleves
        FROM inscription i
        JOIN matiere m ON i.id_matiere = m.id_matiere
        WHERE i.statut_inscription = 'validée'
        GROUP BY m.id_matiere, m.nom_matiere
        ORDER BY nombre_eleves DESC
        LIMIT 5
    ");
    $stmt->execute();
    $matieres_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. RÉPARTITION PAR FILIÈRE
    $stmt = $pdo->prepare("
        SELECT 
            niveau_etude,
            COUNT(*) as nombre_eleves
        FROM eleve
        WHERE statut = 'actif'
        GROUP BY niveau_etude
        ORDER BY nombre_eleves DESC
    ");
    $stmt->execute();
    $repartition_filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. TAUX DE PRÉSENCE (Simulation car pas de table présence)
    // Tu peux modifier cette partie selon tes besoins
    $taux_presence = [
        ['semaine' => 'Sem 1', 'taux' => 92],
        ['semaine' => 'Sem 2', 'taux' => 88],
        ['semaine' => 'Sem 3', 'taux' => 95],
        ['semaine' => 'Sem 4', 'taux' => 90],
        ['semaine' => 'Sem 5', 'taux' => 93],
        ['semaine' => 'Sem 6', 'taux' => 96]
    ];
    
} catch (PDOException $e) {
    error_log("Erreur : " . $e->getMessage());
}

// IMPORTANT : Convertir en JSON pour JavaScript
$inscriptions_json = json_encode($inscriptions_par_mois);
$matieres_json = json_encode($matieres_populaires);
$filieres_json = json_encode($repartition_filieres);
$presence_json = json_encode($taux_presence);
?>
