<?php

require_once './config/checksession.php';

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez être connecté pour accéder à cette ressource'
    ]);
    exit;
}

// ========================
// FONCTION UPLOAD FICHIER
// ========================
function uploadFichierDevoir($file) {
    $uploadDir = 'uploads/devoirs/';
    
    // Créer le dossier s'il n'existe pas
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];
    
    // Vérifier les erreurs
    if ($fileError !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erreur lors de l\'upload du fichier'];
    }
    
    // Récupérer l'extension
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Extensions autorisées
    $allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip'];
    
    if (!in_array($fileExt, $allowedExtensions)) {
        return ['success' => false, 'message' => 'Extension non autorisée'];
    }
    
    // Vérifier la taille (max 50 Mo)
    $maxFileSize = 50 * 1024 * 1024;
    if ($fileSize > $maxFileSize) {
        return ['success' => false, 'message' => 'Fichier trop volumineux (max 50 Mo)'];
    }
    
    // Générer un nom unique
    $uniqueFileName = uniqid('devoir_', true) . '.' . $fileExt;
    $uploadPath = $uploadDir . $uniqueFileName;
    
    // Déplacer le fichier
    if (move_uploaded_file($fileTmpName, $uploadPath)) {
        return ['success' => true, 'file_path' => $uploadPath, 'file_name' => $fileName];
    } else {
        return ['success' => false, 'message' => 'Erreur lors du déplacement du fichier'];
    }
}

// ========================
// LISTE DES DEVOIRS
// ========================
if ($action === 'list') {
    $filter_status = $_GET['filter_status'] ?? '';
    $filter_type = $_GET['filter_type'] ?? '';
    $filter_niveau = $_GET['filter_niveau'] ?? '';
    
    $sql = "SELECT d.*, m.nom_matiere 
            FROM devoir d
            INNER JOIN matiere m ON d.id_matiere = m.id_matiere
            WHERE d.id_professeur = :id_prof";
    
    $params = [':id_prof' => $id_professeur];
    
    if ($filter_status) {
        $sql .= " AND d.statut = :statut";
        $params[':statut'] = $filter_status;
    }
    
    if ($filter_type) {
        $sql .= " AND d.type_devoir = :type";
        $params[':type'] = $filter_type;
    }
    
    if ($filter_niveau) {
        $sql .= " AND d.niveau_etude = :niveau";
        $params[':niveau'] = $filter_niveau;
    }
    
    $sql .= " ORDER BY d.date_creation DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Pour chaque devoir, calculer les statistiques
    foreach ($devoirs as &$devoir) {
        // Compter les rendus
        $stmt_rendus = $pdo->prepare("
            SELECT COUNT(DISTINCT id_eleve) as count_rendus
            FROM devoirs_rendre
            WHERE id_devoir = :id_devoir
        ");
        $stmt_rendus->execute([':id_devoir' => $devoir['id_devoir']]);
        $rendus = $stmt_rendus->fetch(PDO::FETCH_ASSOC);
        $devoir['submittedCount'] = (int)$rendus['count_rendus'];
        
        // Compter le total d'élèves du niveau
        $stmt_total = $pdo->prepare("
            SELECT COUNT(*) as total_eleves
            FROM eleve
            WHERE niveau_etude = :niveau_etude
            AND statut = 'actif'
        ");
        $stmt_total->execute([':niveau_etude' => $devoir['niveau_etude']]);
        $total = $stmt_total->fetch(PDO::FETCH_ASSOC);
        $devoir['totalStudents'] = (int)$total['total_eleves'];
        
        // Calculer le pourcentage
        if ($devoir['totalStudents'] > 0) {
            $devoir['progressPercent'] = round(($devoir['submittedCount'] / $devoir['totalStudents']) * 100);
        } else {
            $devoir['progressPercent'] = 0;
        }
    }
    
    echo json_encode([
        'success' => true,
        'devoirs' => $devoirs
    ]);
    exit;
}

// ========================
// CRÉER UN DEVOIR
// ========================
if ($action === 'create') {
    // Récupérer les données du formulaire
    $titre = $_POST['titre_devoir'] ?? '';
    $description = $_POST['description_devoir'] ?? '';
    $enonce = $_POST['enonce_devoir'] ?? $description;
    $date_limite = $_POST['date_limite'] ?? '';
    $note_max = $_POST['note_max'] ?? 20;
    $id_matiere = $_POST['id_matiere'] ?? '';
    $niveau_etude = $_POST['niveau_etude'] ?? '';
    $type_devoir = $_POST['type_devoir'] ?? '';
    $statut = $_POST['statut'] ?? 'brouillon';
    
    // Validation
    if (empty($titre) || empty($date_limite) || empty($id_matiere) || empty($niveau_etude) || empty($type_devoir)) {
        echo json_encode([
            'success' => false,
            'message' => 'Veuillez remplir tous les champs obligatoires'
        ]);
        exit;
    }
    
    // Gestion de l'upload du fichier
    $fichier_enonce = null;
    if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadFichierDevoir($_FILES['fichier_enonce']);
        
        if (!$uploadResult['success']) {
            echo json_encode($uploadResult);
            exit;
        }
        
        $fichier_enonce = $uploadResult['file_path'];
    }
    
    // Insertion dans la base de données
    try {
        $stmt = $pdo->prepare("
            INSERT INTO devoir (
                titre_devoir, description_devoir, enonce_devoir, 
                fichier_enonce, date_limite, note_max, 
                id_matiere, id_professeur, niveau_etude, 
                type_devoir, statut
            ) VALUES (
                :titre, :description, :enonce,
                :fichier, :date_limite, :note_max,
                :id_matiere, :id_professeur, :niveau_etude,
                :type_devoir, :statut
            )
        ");
        
        $result = $stmt->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':enonce' => $enonce,
            ':fichier' => $fichier_enonce,
            ':date_limite' => $date_limite,
            ':note_max' => $note_max,
            ':id_matiere' => $id_matiere,
            ':id_professeur' => $id_professeur,
            ':niveau_etude' => $niveau_etude,
            ':type_devoir' => $type_devoir,
            ':statut' => $statut
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir créé avec succès',
                'id_devoir' => $pdo->lastInsertId()
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la création du devoir'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage()
        ]);
    }
    exit;
}

// ========================
// MODIFIER UN DEVOIR
// ========================
if ($action === 'update') {
    $id_devoir = $_POST['id_devoir'] ?? '';
    
    if (empty($id_devoir)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID du devoir manquant'
        ]);
        exit;
    }
    
    // Vérifier que le devoir appartient au professeur
    $stmt_check = $pdo->prepare("SELECT id_professeur, fichier_enonce FROM devoir WHERE id_devoir = :id");
    $stmt_check->execute([':id' => $id_devoir]);
    $devoir_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$devoir_check || $devoir_check['id_professeur'] != $id_professeur) {
        echo json_encode([
            'success' => false,
            'message' => 'Vous n\'avez pas l\'autorisation de modifier ce devoir'
        ]);
        exit;
    }
    
    // Récupérer les données
    $titre = $_POST['titre_devoir'] ?? '';
    $description = $_POST['description_devoir'] ?? '';
    $enonce = $_POST['enonce_devoir'] ?? $description;
    $date_limite = $_POST['date_limite'] ?? '';
    $note_max = $_POST['note_max'] ?? 20;
    $id_matiere = $_POST['id_matiere'] ?? '';
    $niveau_etude = $_POST['niveau_etude'] ?? '';
    $type_devoir = $_POST['type_devoir'] ?? '';
    $statut = $_POST['statut'] ?? 'brouillon';
    
    // Gestion de l'upload du nouveau fichier
    $fichier_enonce = $devoir_check['fichier_enonce'];
    if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadFichierDevoir($_FILES['fichier_enonce']);
        
        if (!$uploadResult['success']) {
            echo json_encode($uploadResult);
            exit;
        }
        
        // Supprimer l'ancien fichier
        if ($fichier_enonce && file_exists($fichier_enonce)) {
            unlink($fichier_enonce);
        }
        
        $fichier_enonce = $uploadResult['file_path'];
    }
    
    // Mise à jour
    try {
        $stmt = $pdo->prepare("
            UPDATE devoir SET
                titre_devoir = :titre,
                description_devoir = :description,
                enonce_devoir = :enonce,
                fichier_enonce = :fichier,
                date_limite = :date_limite,
                note_max = :note_max,
                id_matiere = :id_matiere,
                niveau_etude = :niveau_etude,
                type_devoir = :type_devoir,
                statut = :statut
            WHERE id_devoir = :id_devoir
        ");
        
        $result = $stmt->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':enonce' => $enonce,
            ':fichier' => $fichier_enonce,
            ':date_limite' => $date_limite,
            ':note_max' => $note_max,
            ':id_matiere' => $id_matiere,
            ':niveau_etude' => $niveau_etude,
            ':type_devoir' => $type_devoir,
            ':statut' => $statut,
            ':id_devoir' => $id_devoir
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir modifié avec succès'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage()
        ]);
    }
    exit;
}

// ========================
// SUPPRIMER UN DEVOIR
// ========================
if ($action === 'delete') {
    $id_devoir = $_POST['id_devoir'] ?? '';
    
    if (empty($id_devoir)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID du devoir manquant'
        ]);
        exit;
    }
    
    // Vérifier que le devoir appartient au professeur
    $stmt_check = $pdo->prepare("SELECT id_professeur, fichier_enonce FROM devoir WHERE id_devoir = :id");
    $stmt_check->execute([':id' => $id_devoir]);
    $devoir_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if (!$devoir_check || $devoir_check['id_professeur'] != $id_professeur) {
        echo json_encode([
            'success' => false,
            'message' => 'Vous n\'avez pas l\'autorisation de supprimer ce devoir'
        ]);
        exit;
    }
    
    try {
        // Supprimer le fichier du devoir s'il existe
        if ($devoir_check['fichier_enonce'] && file_exists($devoir_check['fichier_enonce'])) {
            unlink($devoir_check['fichier_enonce']);
        }
        
        // Supprimer les fichiers rendus par les élèves
        $stmt_rendus = $pdo->prepare("SELECT fichier_rendu FROM devoirs_rendre WHERE id_devoir = :id");
        $stmt_rendus->execute([':id' => $id_devoir]);
        $rendus = $stmt_rendus->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($rendus as $rendu) {
            if ($rendu['fichier_rendu'] && file_exists($rendu['fichier_rendu'])) {
                unlink($rendu['fichier_rendu']);
            }
        }
        
        // Supprimer le devoir (les devoirs_rendre seront supprimés en cascade)
        $stmt = $pdo->prepare("DELETE FROM devoir WHERE id_devoir = :id");
        $result = $stmt->execute([':id' => $id_devoir]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Devoir supprimé avec succès'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage()
        ]);
    }
    exit;
}

// ========================
// RÉCUPÉRER LES MATIÈRES
// ========================
if ($action === 'get_matieres') {
    $stmt = $pdo->prepare("
        SELECT DISTINCT m.id_matiere, m.nom_matiere
        FROM matiere m
        INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
        WHERE pm.id_professeur = :id_prof
        AND pm.statut = 'actif'
        ORDER BY m.nom_matiere
    ");
    $stmt->execute([':id_prof' => $id_professeur]);
    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'matieres' => $matieres
    ]);
    exit;
}

// ========================
// RÉCUPÉRER LES NIVEAUX
// ========================
if ($action === 'get_niveaux') {
    $stmt = $pdo->query("
        SELECT DISTINCT niveau_etude
        FROM eleve
        WHERE statut = 'actif'
        ORDER BY niveau_etude
    ");
    $niveaux = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'niveaux' => $niveaux
    ]);
    exit;
}

// Action non reconnue
echo json_encode([
    'success' => false,
    'message' => 'Action non reconnue'
]);
?>