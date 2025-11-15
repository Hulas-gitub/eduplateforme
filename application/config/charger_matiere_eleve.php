<?php

header('Content-Type: application/json');
require_once './cheksession.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour accéder à vos matières'
    ]);
    exit;
}

try {
    $id_eleve = $_SESSION['user_id'];
    
    // ✅ REQUÊTE ULTRA-STRICTE : Filtre UNIQUEMENT les profs du niveau de l'élève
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
                e.niveau_etude,
                -- Compter les cours du niveau de l'élève
                COUNT(DISTINCT c.id_cours) as nombre_cours,
                -- ✅ RÉCUPÉRER UNIQUEMENT LES PROFS QUI ENSEIGNENT CETTE MATIÈRE À CE NIVEAU
                GROUP_CONCAT(DISTINCT CONCAT(p.prenom, ' ', p.nom) SEPARATOR ', ') as professeurs
              FROM inscription i
              INNER JOIN matiere m ON i.id_matiere = m.id_matiere
              INNER JOIN eleve e ON i.id_eleve = e.id_eleve
              
              -- ✅ ÉTAPE 1 : Joindre prof_matiere (prof assigné à la matière)
              LEFT JOIN prof_matiere pm ON pm.id_matiere = m.id_matiere 
                  AND pm.statut = 'actif'
                  AND pm.annee_scolaire = i.annee_scolaire
              
              -- ✅ ÉTAPE 2 : CRITIQUE - Vérifier que ce prof enseigne AU NIVEAU DE L'ÉLÈVE
              LEFT JOIN niveau_etude ne ON ne.id_professeur = pm.id_professeur
                  AND ne.niveau_etude = e.niveau_etude
                  AND ne.statut = 'actif'
                  AND ne.annee_scolaire = i.annee_scolaire
              
              -- ✅ ÉTAPE 3 : Récupérer le prof UNIQUEMENT si les 2 conditions sont remplies
              LEFT JOIN professeur p ON p.id_professeur = ne.id_professeur
                  AND p.statut = 'actif'
              
              -- Compter les cours publiés
              LEFT JOIN cours c ON c.id_matiere = m.id_matiere 
                  AND c.niveau_etude = e.niveau_etude
                  AND c.statut = 'publié'
                  AND c.annee_scolaire = i.annee_scolaire
                  
              WHERE i.id_eleve = ?
                AND i.statut_inscription != 'annulée'
              GROUP BY i.id_inscription, i.id_matiere, m.nom_matiere, m.description_matiere, 
                       m.coefficient, i.date_inscription, i.statut_inscription, 
                       i.frais_inscription, i.annee_scolaire, e.niveau_etude
              ORDER BY i.date_inscription DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id_eleve]);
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
            'professeurs' => !empty($matiere['professeurs']) ? $matiere['professeurs'] : 'Aucun professeur assigné',
            'date_inscription' => date('d/m/Y', strtotime($matiere['date_inscription'])),
            'statut_inscription' => $matiere['statut_inscription'],
            'frais_inscription' => number_format($matiere['frais_inscription'], 0, ',', ' '),
            'annee_scolaire' => $matiere['annee_scolaire'],
            'niveau_etude' => $matiere['niveau_etude'],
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