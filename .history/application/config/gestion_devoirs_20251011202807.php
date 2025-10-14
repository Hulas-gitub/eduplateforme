<?php
require_once'./config/cheksession.php';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // AJOUTER un devoir
    if ($action === 'add') {
        $titre = $_POST['titre'] ?? '';
        $description = $_POST['description'] ?? '';
        $date_limite = $_POST['date_limite'] ?? '';
        $note_max = $_POST['note_max'] ?? 20;
        $id_matiere = $_POST['id_matiere'] ?? null;
        $niveau_etude = $_POST['niveau_etude'] ?? '';
        $type_devoir = $_POST['type_devoir'] ?? 'devoir_maison';
        $statut = $_POST['statut'] ?? 'brouillon';

        if (empty($titre) || empty($date_limite) || empty($id_matiere) || empty($niveau_etude)) {
            echo json_encode(['success' => false, 'message' => 'Champs obligatoires manquants']);
            exit;
        }

        // Gérer l'upload du fichier
        $fichier_enonce = null;
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/devoirs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
            $filename = 'devoir_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['fichier']['tmp_name'], $filepath)) {
                $fichier_enonce = $filepath;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO devoir 
            (titre_devoir, description_devoir, enonce_devoir, fichier_enonce, 
             date_limite, note_max, id_matiere, id_professeur, niveau_etude, 
             type_devoir, statut)
            VALUES 
            (:titre, :description, :enonce, :fichier, :date_limite, :note_max, 
             :id_matiere, :id_professeur, :niveau_etude, :type_devoir, :statut)
        ");
        
        $stmt->execute([
            'titre' => $titre,
            'description' => $description,
            'enonce' => $description,
            'fichier' => $fichier_enonce,
            'date_limite' => $date_limite,
            'note_max' => $note_max,
            'id_matiere' => $id_matiere,
            'id_professeur' => $id_professeur,
            'niveau_etude' => $niveau_etude,
            'type_devoir' => $type_devoir,
            'statut' => $statut
        ]);

        echo json_encode(['success' => true, 'message' => 'Devoir créé avec succès']);
    }
    
    // MODIFIER un devoir
    elseif ($action === 'update') {
        $id_devoir = $_POST['id_devoir'] ?? null;
        $titre = $_POST['titre'] ?? '';
        $description = $_POST['description'] ?? '';
        $date_limite = $_POST['date_limite'] ?? '';
        $note_max = $_POST['note_max'] ?? 20;
        $id_matiere = $_POST['id_matiere'] ?? null;
        $niveau_etude = $_POST['niveau_etude'] ?? '';
        $type_devoir = $_POST['type_devoir'] ?? 'devoir_maison';
        $statut = $_POST['statut'] ?? 'brouillon';

        if (!$id_devoir || empty($titre) || empty($date_limite)) {
            echo json_encode(['success' => false, 'message' => 'Données invalides']);
            exit;
        }

        // Gérer l'upload du nouveau fichier
        $fichier_enonce = null;
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/devoirs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
            $filename = 'devoir_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['fichier']['tmp_name'], $filepath)) {
                // Supprimer l'ancien fichier
                $stmt_old = $pdo->prepare("SELECT fichier_enonce FROM devoir WHERE id_devoir = :id");
                $stmt_old->execute(['id' => $id_devoir]);
                $old_file = $stmt_old->fetchColumn();
                if ($old_file && file_exists($old_file)) {
                    unlink($old_file);
                }
                $fichier_enonce = $filepath;
            }
        }

        $sql = "UPDATE devoir SET
                titre_devoir = :titre,
                description_devoir = :description,
                enonce_devoir = :enonce,
                date_limite = :date_limite,
                note_max = :note_max,
                id_matiere = :id_matiere,
                niveau_etude = :niveau_etude,
                type_devoir = :type_devoir,
                statut = :statut";

        $params = [
            'titre' => $titre,
            'description' => $description,
            'enonce' => $description,
            'date_limite' => $date_limite,
            'note_max' => $note_max,
            'id_matiere' => $id_matiere,
            'niveau_etude' => $niveau_etude,
            'type_devoir' => $type_devoir,
            'statut' => $statut,
            'id_devoir' => $id_devoir,
            'id_professeur' => $id_professeur
        ];

        if ($fichier_enonce) {
            $sql .= ", fichier_enonce = :fichier";
            $params['fichier'] = $fichier_enonce;
        }

        $sql .= " WHERE id_devoir = :id_devoir AND id_professeur = :id_professeur";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'Devoir modifié avec succès']);
    }
    
    // SUPPRIMER un devoir
    elseif ($action === 'delete') {
        $id_devoir = $_POST['id_devoir'] ?? null;

        if (!$id_devoir) {
            echo json_encode(['success' => false, 'message' => 'ID manquant']);
            exit;
        }

        // Récupérer le fichier pour le supprimer
        $stmt = $pdo->prepare("
            SELECT fichier_enonce 
            FROM devoir 
            WHERE id_devoir = :id AND id_professeur = :id_professeur
        ");
        $stmt->execute(['id' => $id_devoir, 'id_professeur' => $id_professeur]);
        $devoir = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$devoir) {
            echo json_encode(['success' => false, 'message' => 'Devoir non trouvé']);
            exit;
        }

        // Supprimer le fichier
        if ($devoir['fichier_enonce'] && file_exists($devoir['fichier_enonce'])) {
            unlink($devoir['fichier_enonce']);
        }

        // Supprimer le devoir (cascade pour devoirs_rendre)
        $stmt = $pdo->prepare("
            DELETE FROM devoir 
            WHERE id_devoir = :id AND id_professeur = :id_professeur
        ");
        $stmt->execute(['id' => $id_devoir, 'id_professeur' => $id_professeur]);

        echo json_encode(['success' => true, 'message' => 'Devoir supprimé avec succès']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>