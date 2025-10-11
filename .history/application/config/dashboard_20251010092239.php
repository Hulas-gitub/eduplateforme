<?php
require_once './database.php';

$total_eleves = 0;
$total_matieres_inscrites = 0;
$total_niveaux = 0;
$total_devoirs = 0;
$total_cours = 0;

try {
    // 1. COMPTER LE NOMBRE TOTAL D'ÉLÈVES INSCRITS (statut actif)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM eleve WHERE statut = 'actif'");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_eleves = (int)$result['total'];
    
    // 2. COMPTER LE NOMBRE TOTAL DE MATIÈRES CHOISIES (inscriptions validées)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT id_matiere) as total 
        FROM inscription 
        WHERE statut_inscription = 'validée'
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_matieres_inscrites = (int)$result['total'];
    
    // 3. COMPTER LE NOMBRE TOTAL DE NIVEAUX D'ÉTUDES (filières)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT niveau_etude) as total 
        FROM eleve 
        WHERE statut = 'actif'
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_niveaux = (int)$result['total'];
    
    // 4. COMPTER LE NOMBRE TOTAL DE DEVOIRS PUBLIÉS
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM devoir 
        WHERE statut = 'publié'
        
    ");

    $stmt->execute();
    $result = $stmt->fetch();
    $total_devoirs = (int)$result['total'];
 
// 5. COMPTER LE NOMBRE TOTAL DE COURS PUBLIÉS
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM cours 
        WHERE statut = 'publié'
        
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_cours = (int)$result['total'];

} catch (PDOException $e) {
    // Logger l'erreur sans l'afficher à l'utilisateur
    error_log("Erreur lors du calcul des statistiques : " . $e->getMessage());
}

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