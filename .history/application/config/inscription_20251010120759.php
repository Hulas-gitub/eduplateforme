<?php
require_once './cheksession.php'; // Ajuste le chemin selon ta structure
require_once './database.php'; // Ajuste le chemin selon ta structure
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour vous inscrire'
    ]);
    exit;
}

// Vérifier que c'est bien une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données JSON envoyées
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Log pour déboguer
error_log("Données reçues: " . print_r($data, true));
error_log("ID Élève: " . $_SESSION['user_id']);

// Vérifier que des matières ont été sélectionnées
if (!isset($data['matieres']) || empty($data['matieres']) || !is_array($data['matieres'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Aucune matière sélectionnée'
    ]);
    exit;
}

$id_eleve = $_SESSION['user_id'];
$matieres_selectionnees = $data['matieres'];
$annee_scolaire = '2024-2025';

try {
    // Démarrer une transaction
    $pdo->beginTransaction();
    
    // Vérifier les inscriptions existantes pour cette année
    $stmt = $pdo->prepare("
        SELECT id_matiere 
        FROM inscription 
        WHERE id_eleve = ? AND annee_scolaire = ?
    ");
    $stmt->execute([$id_eleve, $annee_scolaire]);
    $inscriptions_existantes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $matieres_ajoutees = 0;
    $matieres_deja_inscrites = [];
    
    // Parcourir chaque matière sélectionnée
    foreach ($matieres_selectionnees as $id_matiere) {
        // Convertir en entier pour sécurité
        $id_matiere = intval($id_matiere);
        
        // Vérifier si déjà inscrit à cette matière
        if (in_array($id_matiere, $inscriptions_existantes)) {
            // Récupérer le nom de la matière
            $stmt = $pdo->prepare("SELECT nom_matiere FROM matiere WHERE id_matiere = ?");
            $stmt->execute([$id_matiere]);
            $nom = $stmt->fetchColumn();
            if ($nom) {
                $matieres_deja_inscrites[] = htmlspecialchars($nom, ENT_QUOTES, 'UTF-8');
            }
            continue;
        }
        
        // Vérifier que la matière existe et est active
        $stmt = $pdo->prepare("SELECT id_matiere FROM matiere WHERE id_matiere = ? AND statut = 'active'");
        $stmt->execute([$id_matiere]);
        if (!$stmt->fetchColumn()) {
            continue; // Matière non valide, on passe à la suivante
        }
        
        // Insérer la nouvelle inscription
        $stmt = $pdo->prepare("
            INSERT INTO inscription 
            (id_eleve, id_matiere, date_inscription, frais_inscription, statut_inscription, annee_scolaire) 
            VALUES (?, ?, NOW(), 50000.00, 'en_attente', ?)
        ");
        
        if ($stmt->execute([$id_eleve, $id_matiere, $annee_scolaire])) {
            $matieres_ajoutees++;
            error_log("Matière $id_matiere inscrite avec succès pour l'élève $id_eleve");
        }
    }
    
    // Valider la transaction
    $pdo->commit();
    
    // Préparer le message de réponse
    if ($matieres_ajoutees === 0) {
        if (!empty($matieres_deja_inscrites)) {
            echo json_encode([
                'success' => false,
                'message' => 'Vous êtes déjà inscrit(e) à toutes ces matières : ' . implode(', ', $matieres_deja_inscrites)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Aucune matière valide n\'a pu être ajoutée'
            ]);
        }
        exit;
    }
    
    $message = "Inscription réussie ! $matieres_ajoutees matière(s) ajoutée(s).";
    if (!empty($matieres_deja_inscrites)) {
        $message .= " Vous étiez déjà inscrit(e) à : " . implode(', ', $matieres_deja_inscrites) . ".";
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'matieres_ajoutees' => $matieres_ajoutees
    ]);
    
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Logger l'erreur
    error_log("Erreur inscription PDO: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
    ]);
    exit;
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Erreur inscription générale: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue. Veuillez réessayer.'
    ]);
    exit;
}
?>