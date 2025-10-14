<?php
require_once __DIR__ . '/cheksession.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$id_professeur = $_SESSION['user_id'];

try {
    if ($action === 'create') {
        // Récupération des données du formulaire
        $titre = $_POST['courseTitle'];
        $type = $_POST['courseType'];
        $id_matiere = $_POST['courseSubject'];
        $niveau_etude = $_POST['courseClass'];
        $date_limite = $_POST['courseDate'];
        $bareme = $_POST['courseBareme'];
        $description = $_POST['courseDescription'];
        $statut = $_POST['courseStatus'];
        $totalStudents = $_POST['totalStudents'];

        // Gestion du fichier uploadé
        $fichier = null;
        if (isset($_FILES['fileInput']) && $_FILES['fileInput']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/devoirs/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $fichier = 'devoir_' . uniqid() . '_' . basename($_FILES['fileInput']['name']);
            move_uploaded_file($_FILES['fileInput']['tmp_name'], $uploadDir . $fichier);
        }

        // Insertion en base
        $stmt = $pdo->prepare("
            INSERT INTO devoir (titre, type, id_matiere, niveau_etude, date_limite, bareme, description, statut, id_professeur, fichier)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$titre, $type, $id_matiere, $niveau_etude, $date_limite, $bareme, $description, $statut, $id_professeur, $fichier]);

        echo json_encode(['success' => true, 'message' => 'Devoir créé avec succès']);
    }
    elseif ($action === 'update') {
        // Mise à jour d'un devoir
        $id_devoir = $_GET['id'];
        $titre = $_POST['courseTitle'];
        $type = $_POST['courseType'];
        $id_matiere = $_POST['courseSubject'];
        $niveau_etude = $_POST['courseClass'];
        $date_limite = $_POST['courseDate'];
        $bareme = $_POST['courseBareme'];
        $description = $_POST['courseDescription'];
        $statut = $_POST['courseStatus'];

        // Gestion du fichier uploadé
        $fichier = $_POST['existingFile'] ?? null;
        if (isset($_FILES['fileInput']) && $_FILES['fileInput']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/devoirs/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $fichier = 'devoir_' . uniqid() . '_' . basename($_FILES['fileInput']['name']);
            move_uploaded_file($_FILES['fileInput']['tmp_name'], $uploadDir . $fichier);
        }

        // Mise à jour en base
        $stmt = $pdo->prepare("
            UPDATE devoir
            SET titre = ?, type = ?, id_matiere = ?, niveau_etude = ?, date_limite = ?, bareme = ?, description = ?, statut = ?, fichier = ?
            WHERE id_devoir = ? AND id_professeur = ?
        ");
        $stmt->execute([$titre, $type, $id_matiere, $niveau_etude, $date_limite, $bareme, $description, $statut, $fichier, $id_devoir, $id_professeur]);

        echo json_encode(['success' => true, 'message' => 'Devoir mis à jour avec succès']);
    }
    elseif ($action === 'delete') {
        // Suppression d'un devoir
        $id_devoir = $_GET['id'];

        // Suppression en base
        $stmt = $pdo->prepare("DELETE FROM devoir WHERE id_devoir = ? AND id_professeur = ?");
        $stmt->execute([$id_devoir, $id_professeur]);

        echo json_encode(['success' => true, 'message' => 'Devoir supprimé avec succès']);
    }
    elseif ($action === 'get') {
        // Récupération des données pour le tableau de bord
        $matieres = [];
        $niveaux = [];
        $devoirs = [];
        $devoirsRendus = [];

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
    }
    else {
        echo json_encode(['success' => false, 'message' => 'Action non valide']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
