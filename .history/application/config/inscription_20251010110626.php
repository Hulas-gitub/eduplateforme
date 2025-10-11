<?php
require_once __DIR__ . './cheksession.php';
require_once __DIR__ . '/database.php';

// Vérifier que l'élève est connecté
checkUserType('eleve');

header('Content-Type: application/json');

// Vérifier que la requête est POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!isset($data['matieres']) || empty($data['matieres'])) {
    echo json_encode(['success' => false, 'message' => 'Aucune matière sélectionnée']);
    exit;
}

$id_eleve = $_SESSION['user_id'];
$matieres_selectionnees = $data['matieres'];
$annee_scolaire = '2024-2025'; // À adapter selon vos besoins

try {
    $pdo->beginTransaction();
    
    // Vérifier les inscriptions déjà existantes
    $stmt = $pdo->prepare("
        SELECT id_matiere 
        FROM inscription 
        WHERE id_eleve = ? AND annee_scolaire = ?
    ");
    $stmt->execute([$id_eleve, $annee_scolaire]);
    $inscriptions_existantes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $matieres_ajoutees = 0;
    $matieres_deja_inscrites = [];
    
    foreach ($matieres_selectionnees as $id_matiere) {
        // Vérifier si déjà inscrit
        if (in_array($id_matiere, $inscriptions_existantes)) {
            // Récupérer le nom de la matière
            $stmt = $pdo->prepare("SELECT nom_matiere FROM matiere WHERE id_matiere = ?");
            $stmt->execute([$id_matiere]);
            $nom = $stmt->fetchColumn();
            $matieres_deja_inscrites[] = htmlspecialchars($nom);
            continue;
        }
        
        // Insérer l'inscription
        $stmt = $pdo->prepare("
            INSERT INTO inscription 
            (id_eleve, id_matiere, frais_inscription, statut_inscription, annee_scolaire) 
            VALUES (?, ?, 50000.00, 'en_attente', ?)
        ");
        $stmt->execute([$id_eleve, $id_matiere, $annee_scolaire]);
        $matieres_ajoutees++;
    }
    
    $pdo->commit();
    
    $message = "Inscription réussie ! $matieres_ajoutees matière(s) ajoutée(s).";
    if (!empty($matieres_deja_inscrites)) {
        $message .= " Vous êtes déjà inscrit(e) à : " . implode(', ', $matieres_deja_inscrites);
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'matieres_ajoutees' => $matieres_ajoutees
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Erreur traiter_inscription: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
    ]);
}
?>