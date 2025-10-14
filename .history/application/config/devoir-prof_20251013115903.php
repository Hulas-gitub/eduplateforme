<?php


// Fonction pour vérifier la connexion
function checkUserLogin() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        exit;
    }
}

checkUserLogin();

// Vérifier que c'est un professeur
if (!isset($_SESSION['id_professeur'])) {
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

$id_professeur = $_SESSION['id_professeur'];

// Connexion à la base de données
require_once __DIR__ . './database.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

// Fonction pour gérer l'upload de fichier
function uploadFichier($file) {
    $upload_dir = __DIR__ . '/../upload/devoir_a_faire/';
    
    // Créer le dossier s'il n'existe pas
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Vérifier la taille du fichier (50 Mo max)
    if ($file['size'] > 50 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Le fichier est trop volumineux (max 50 Mo)'];
    }
    
    // Vérifier le type de fichier
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Type de fichier non autorisé (PDF ou images uniquement)'];
    }
    
    // Générer un nom de fichier unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'devoir_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'message' => 'Erreur lors du téléchargement du fichier'];
    }
}

// Fonction pour supprimer un fichier
function deleteFichier($filename) {
    if (empty($filename)) return;
    
    $filepath = __DIR__ . '/../upload/devoir_a_faire/' . $filename;
    if (file_exists($filepath)) {
        unlink($filepath);
    }
}

try {
    switch ($action) {
        case 'ajouter':
            // Récupérer les données du formulaire
            $titre_devoir = $_POST['titre_devoir'] ?? '';
            $description_devoir = $_POST['description_devoir'] ?? '';
            $enonce_devoir = $_POST['enonce_devoir'] ?? '';
            $date_limite = $_POST['date_limite'] ?? '';
            $note_max = $_POST['note_max'] ?? 20;
            $id_matiere = $_POST['id_matiere'] ?? 0;
            $niveau_etude = $_POST['niveau_etude'] ?? '';
            $type_devoir = $_POST['type_devoir'] ?? 'devoir_maison';
            $statut = $_POST['statut'] ?? 'brouillon';
            
            // Validation
            if (empty($titre_devoir) || empty($date_limite) || empty($id_matiere) || empty($niveau_etude)) {
                echo json_encode(['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis']);
                exit;
            }
            
            // Vérifier que le professeur a accès à cette matière
            $sql_check = "SELECT COUNT(*) FROM prof_matiere 
                         WHERE id_professeur = :id_professeur 
                         AND id_matiere = :id_matiere 
                         AND statut = 'actif'";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([
                'id_professeur' => $id_professeur,
                'id_matiere' => $id_matiere
            ]);
            
            if ($stmt_check->fetchColumn() == 0) {
                echo json_encode(['success' => false, 'message' => 'Vous n\'avez pas accès à cette matière']);
                exit;
            }
            
            // Gérer l'upload du fichier
            $fichier_enonce = null;
            if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
                $upload_result = uploadFichier($_FILES['fichier_enonce']);
                if ($upload_result['success']) {
                    $fichier_enonce = $upload_result['filename'];
                } else {
                    echo json_encode($upload_result);
                    exit;
                }
            }
            
            // Insérer le devoir
            $sql_insert = "INSERT INTO devoir 
                          (titre_devoir, description_devoir, enonce_devoir, fichier_enonce, 
                           date_limite, note_max, id_matiere, id_professeur, niveau_etude, 
                           type_devoir, statut, date_creation)
                          VALUES 
                          (:titre_devoir, :description_devoir, :enonce_devoir, :fichier_enonce,
                           :date_limite, :note_max, :id_matiere, :id_professeur, :niveau_etude,
                           :type_devoir, :statut, NOW())";
            
            $stmt_insert = $pdo->prepare($sql_insert);
            $result = $stmt_insert->execute([
                'titre_devoir' => $titre_devoir,
                'description_devoir' => $description_devoir,
                'enonce_devoir' => $enonce_devoir,
                'fichier_enonce' => $fichier_enonce,
                'date_limite' => $date_limite,
                'note_max' => $note_max,
                'id_matiere' => $id_matiere,
                'id_professeur' => $id_professeur,
                'niveau_etude' => $niveau_etude,
                'type_devoir' => $type_devoir,
                'statut' => $statut
            ]);
            
            if ($result) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Devoir ajouté avec succès',
                    'id_devoir' => $pdo->lastInsertId()
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout du devoir']);
            }
            break;
            
        case 'modifier':
            $id_devoir = $_POST['id_devoir'] ?? 0;
            $titre_devoir = $_POST['titre_devoir'] ?? '';
            $description_devoir = $_POST['description_devoir'] ?? '';
            $enonce_devoir = $_POST['enonce_devoir'] ?? '';
            $date_limite = $_POST['date_limite'] ?? '';
            $note_max = $_POST['note_max'] ?? 20;
            $id_matiere = $_POST['id_matiere'] ?? 0;
            $niveau_etude = $_POST['niveau_etude'] ?? '';
            $type_devoir = $_POST['type_devoir'] ?? 'devoir_maison';
            $statut = $_POST['statut'] ?? 'brouillon';
            
            // Validation
            if (empty($id_devoir) || empty($titre_devoir) || empty($date_limite) || empty($id_matiere) || empty($niveau_etude)) {
                echo json_encode(['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis']);
                exit;
            }
            
            // Vérifier que le devoir appartient au professeur
            $sql_check_owner = "SELECT fichier_enonce FROM devoir 
                               WHERE id_devoir = :id_devoir 
                               AND id_professeur = :id_professeur";
            $stmt_check_owner = $pdo->prepare($sql_check_owner);
            $stmt_check_owner->execute([
                'id_devoir' => $id_devoir,
                'id_professeur' => $id_professeur
            ]);
            $devoir_existant = $stmt_check_owner->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir_existant) {
                echo json_encode(['success' => false, 'message' => 'Devoir introuvable ou accès refusé']);
                exit;
            }
            
            // Gérer l'upload du nouveau fichier
            $fichier_enonce = $devoir_existant['fichier_enonce'];
            if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
                // Supprimer l'ancien fichier
                if (!empty($fichier_enonce)) {
                    deleteFichier($fichier_enonce);
                }
                
                $upload_result = uploadFichier($_FILES['fichier_enonce']);
                if ($upload_result['success']) {
                    $fichier_enonce = $upload_result['filename'];
                } else {
                    echo json_encode($upload_result);
                    exit;
                }
            }
            
            // Mettre à jour le devoir
            $sql_update = "UPDATE devoir SET
                          titre_devoir = :titre_devoir,
                          description_devoir = :description_devoir,
                          enonce_devoir = :enonce_devoir,
                          fichier_enonce = :fichier_enonce,
                          date_limite = :date_limite,
                          note_max = :note_max,
                          id_matiere = :id_matiere,
                          niveau_etude = :niveau_etude,
                          type_devoir = :type_devoir,
                          statut = :statut
                          WHERE id_devoir = :id_devoir 
                          AND id_professeur = :id_professeur";
            
            $stmt_update = $pdo->prepare($sql_update);
            $result = $stmt_update->execute([
                'titre_devoir' => $titre_devoir,
                'description_devoir' => $description_devoir,
                'enonce_devoir' => $enonce_devoir,
                'fichier_enonce' => $fichier_enonce,
                'date_limite' => $date_limite,
                'note_max' => $note_max,
                'id_matiere' => $id_matiere,
                'niveau_etude' => $niveau_etude,
                'type_devoir' => $type_devoir,
                'statut' => $statut,
                'id_devoir' => $id_devoir,
                'id_professeur' => $id_professeur
            ]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Devoir modifié avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification du devoir']);
            }
            break;
            
        case 'supprimer':
            $id_devoir = $_POST['id_devoir'] ?? 0;
            
            if (empty($id_devoir)) {
                echo json_encode(['success' => false, 'message' => 'ID du devoir manquant']);
                exit;
            }
            
            // Récupérer le fichier associé
            $sql_get_file = "SELECT fichier_enonce FROM devoir 
                            WHERE id_devoir = :id_devoir 
                            AND id_professeur = :id_professeur";
            $stmt_get_file = $pdo->prepare($sql_get_file);
            $stmt_get_file->execute([
                'id_devoir' => $id_devoir,
                'id_professeur' => $id_professeur
            ]);
            $devoir = $stmt_get_file->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir) {
                echo json_encode(['success' => false, 'message' => 'Devoir introuvable ou accès refusé']);
                exit;
            }
            
            // Supprimer le devoir
            $sql_delete = "DELETE FROM devoir 
                          WHERE id_devoir = :id_devoir 
                          AND id_professeur = :id_professeur";
            $stmt_delete = $pdo->prepare($sql_delete);
            $result = $stmt_delete->execute([
                'id_devoir' => $id_devoir,
                'id_professeur' => $id_professeur
            ]);
            
            if ($result) {
                // Supprimer le fichier associé
                if (!empty($devoir['fichier_enonce'])) {
                    deleteFichier($devoir['fichier_enonce']);
                }
                
                echo json_encode(['success' => true, 'message' => 'Devoir supprimé avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression du devoir']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
            break;
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>