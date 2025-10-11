<?php
      
require_once __DIR__ . '/database.php';
// Vérifier que l'élève est connecté
checkUserType('eleve');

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
    
    // Classifier les matières par catégorie
    $categories = [
        'Scientifiques' => ['Mathématiques', 'Physique-Chimie', 'Sciences de la Vie et de la Terre', 'Sciences de l\'Ingénieur', 'Informatique'],
        'Littéraires' => ['Français', 'Philosophie', 'Histoire-Géographie', 'Éducation Civique'],
        'Économiques' => ['Économie', 'Gestion', 'Droit', 'Comptabilité'],
        'Langues Étrangères' => ['Anglais', 'Espagnol', 'Allemand', 'Italien', 'Chinois', 'Arabe', 'Portugais'],
        'Techniques' => ['Technologie', 'Dessin Technique', 'Électrotechnique', 'Mécanique'],
        'Autres' => []
    ];
    
    $matieres_classees = [];
    
    foreach ($matieres as $matiere) {
        $nom = $matiere['nom_matiere'];
        $classe = false;
        
        foreach ($categories as $categorie => $mots_cles) {
            foreach ($mots_cles as $mot_cle) {
                if (stripos($nom, $mot_cle) !== false || $nom === $mot_cle) {
                    if (!isset($matieres_classees[$categorie])) {
                        $matieres_classees[$categorie] = [];
                    }
                    $matieres_classees[$categorie][] = $matiere;
                    $classe = true;
                    break 2;
                }
            }
        }
        
        // Si non classée, ajouter dans "Autres"
        if (!$classe) {
            if (!isset($matieres_classees['Autres'])) {
                $matieres_classees['Autres'] = [];
            }
            $matieres_classees['Autres'][] = $matiere;
        }
    }
    
    // Supprimer la catégorie "Autres" si vide
    if (isset($matieres_classees['Autres']) && empty($matieres_classees['Autres'])) {
        unset($matieres_classees['Autres']);
    }
    
    echo json_encode([
        'success' => true,
        'matieres' => $matieres_classees
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur charger_matieres: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement des matières'
    ]);
}
?>