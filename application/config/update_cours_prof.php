<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour accéder à vos matières'
    ]);
    exit;
}

// Connexion à la base de données
require_once 'config/database.php'; // Adaptez le chemin selon votre structure

try {
    $id_eleve = $_SESSION['user_id'];
    
    // Requête pour récupérer les matières inscrites de l'élève avec les informations complètes
    $query = "SELECT 
                i.id_inscription,
                i.id_matiere,
                m.nom_matiere,
                m.description_matiere,
                m.coefficient,
                i.date_inscription,
                i.statut_inscription,
                i.frais_inscription,
                i.annee_scolaire,
                -- Compter le nombre de cours pour cette matière
                COUNT(DISTINCT c.id_cours) as nombre_cours,
                -- Récupérer les noms des professeurs
                GROUP_CONCAT(DISTINCT CONCAT(p.prenom, ' ', p.nom) SEPARATOR ', ') as professeurs
              FROM inscription i
              INNER JOIN matiere m ON i.id_matiere = m.id_matiere
              LEFT JOIN cours c ON c.id_matiere = m.id_matiere 
                  AND c.niveau_etude = (SELECT niveau_etude FROM eleve WHERE id_eleve = ?)
                  AND c.statut = 'publié'
              LEFT JOIN professeur p ON c.id_professeur = p.id_professeur
              WHERE i.id_eleve = ?
                AND i.statut_inscription != 'annulée'
              GROUP BY i.id_inscription, i.id_matiere, m.nom_matiere, m.description_matiere, 
                       m.coefficient, i.date_inscription, i.statut_inscription, 
                       i.frais_inscription, i.annee_scolaire
              ORDER BY i.date_inscription DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id_eleve, $id_eleve]);
    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    $matieres_formatees = [];
    foreach ($matieres as $matiere) {
        $matieres_formatees[] = [
            'id_inscription' => $matiere['id_inscription'],
            'id_matiere' => $matiere['id_matiere'],
            'nom_matiere' => $matiere['nom_matiere'],
            'description_matiere' => $matiere['description_matiere'],
            'coefficient' => $matiere['coefficient'],
            'nombre_cours' => $matiere['nombre_cours'] ?? 0,
            'professeurs' => $matiere['professeurs'] ?? 'Aucun professeur assigné',
            'date_inscription' => date('d/m/Y', strtotime($matiere['date_inscription'])),
            'statut_inscription' => $matiere['statut_inscription'],
            'frais_inscription' => number_format($matiere['frais_inscription'], 0, ',', ' '),
            'annee_scolaire' => $matiere['annee_scolaire'],
            // Définir une couleur selon le statut
            'statut_class' => match($matiere['statut_inscription']) {
                'validée' => 'status-validated',
                'en_attente' => 'status-pending',
                'annulée' => 'status-cancelled',
                default => 'status-pending'
            },
            'statut_text' => match($matiere['statut_inscription']) {
                'validée' => 'Validée',
                'en_attente' => 'En attente',
                'annulée' => 'Annulée',
                default => 'En attente'
            }
        ];
    }
    
    echo json_encode([
        'success' => true,
        'matieres' => $matieres_formatees,
        'total' => count($matieres_formatees)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des matières',
        'error' => $e->getMessage()
    ]);
}
?>



<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour effectuer cette action'
    ]);
    exit;
}

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Connexion à la base de données
require_once 'config/database.php'; // Adaptez le chemin selon votre structure

try {
    // Récupérer les données JSON
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!isset($data['id_inscription'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID d\'inscription manquant'
        ]);
        exit;
    }
    
    $id_inscription = $data['id_inscription'];
    $id_eleve = $_SESSION['user_id'];
    
    // Vérifier que l'inscription appartient bien à cet élève
    $query_check = "SELECT i.id_inscription, m.nom_matiere, i.statut_inscription
                    FROM inscription i
                    INNER JOIN matiere m ON i.id_matiere = m.id_matiere
                    WHERE i.id_inscription = ? AND i.id_eleve = ?";
    
    $stmt_check = $pdo->prepare($query_check);
    $stmt_check->execute([$id_inscription, $id_eleve]);
    $inscription = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$inscription) {
        echo json_encode([
            'success' => false,
            'message' => 'Inscription introuvable ou vous n\'avez pas les droits pour la supprimer'
        ]);
        exit;
    }
    
    // Vérifier si l'inscription est déjà validée (on peut empêcher la suppression dans ce cas)
    if ($inscription['statut_inscription'] === 'validée') {
        echo json_encode([
            'success' => false,
            'message' => 'Impossible de supprimer une inscription validée. Veuillez contacter l\'administration.'
        ]);
        exit;
    }
    
    // Supprimer l'inscription (ou la marquer comme annulée)
    // Option 1: Suppression définitive
    // $query_delete = "DELETE FROM inscription WHERE id_inscription = ? AND id_eleve = ?";
    
    // Option 2: Marquer comme annulée (recommandé pour garder l'historique)
    $query_delete = "UPDATE inscription 
                     SET statut_inscription = 'annulée' 
                     WHERE id_inscription = ? AND id_eleve = ?";
    
    $stmt_delete = $pdo->prepare($query_delete);
    $result = $stmt_delete->execute([$id_inscription, $id_eleve]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => "La matière \"{$inscription['nom_matiere']}\" a été supprimée avec succès"
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la suppression de l\'inscription'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression',
        'error' => $e->getMessage()
    ]);
}
?>