<?php
// API pour la gestion des devoirs du professeur
require_once './cheksession.php';

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier que l'utilisateur est connecté et est un professeur
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'professeur') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$id_professeur = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

header('Content-Type: application/json');

try {
    switch ($action) {
        
        // RÉCUPÉRER TOUS LES DEVOIRS DU PROFESSEUR (avec pagination)
        case 'get_devoirs':
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = 5; // 5 devoirs par page
            $offset = ($page - 1) * $limit;
            
            // Filtres optionnels
            $filterType = $_GET['type'] ?? '';
            $filterClass = $_GET['class'] ?? '';
            $filterStatus = $_GET['status'] ?? '';
            
            // Construire la requête avec filtres
            $whereFilters = ["d.id_professeur = :id_professeur"];
            $params = [':id_professeur' => $id_professeur];
            
            if (!empty($filterType)) {
                $whereFilters[] = "d.type_devoir = :type_devoir";
                $params[':type_devoir'] = $filterType;
            }
            
            if (!empty($filterClass)) {
                $whereFilters[] = "d.niveau_etude LIKE :niveau_etude";
                $params[':niveau_etude'] = "%$filterClass%";
            }
            
            if (!empty($filterStatus)) {
                $whereFilters[] = "d.statut = :statut";
                $params[':statut'] = $filterStatus;
            }
            
            $whereClause = implode(' AND ', $whereFilters);
            
            // Compter le total de devoirs
            $countQuery = "SELECT COUNT(*) as total 
                          FROM devoir d
                          INNER JOIN prof_matiere pm ON d.id_matiere = pm.id_matiere AND d.id_professeur = pm.id_professeur
                          INNER JOIN niveau_etude ne ON d.id_professeur = ne.id_professeur AND d.niveau_etude = ne.niveau_etude
                          WHERE $whereClause";
            
            $stmtCount = $pdo->prepare($countQuery);
            $stmtCount->execute($params);
            $totalDevoirs = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Récupérer les devoirs paginés
            $query = "SELECT 
                        d.*,
                        m.nom_matiere,
                        (SELECT COUNT(*) FROM devoirs_rendre dr WHERE dr.id_devoir = d.id_devoir AND dr.statut IN ('rendu', 'noté')) as submitted_count,
                        (SELECT COUNT(DISTINCT e.id_eleve) 
                         FROM eleve e 
                         INNER JOIN inscription i ON e.id_eleve = i.id_eleve 
                         WHERE i.id_matiere = d.id_matiere 
                         AND e.niveau_etude = d.niveau_etude 
                         AND e.statut = 'actif') as total_students
                      FROM devoir d
                      INNER JOIN matiere m ON d.id_matiere = m.id_matiere
                      INNER JOIN prof_matiere pm ON d.id_matiere = pm.id_matiere AND d.id_professeur = pm.id_professeur
                      INNER JOIN niveau_etude ne ON d.id_professeur = ne.id_professeur AND d.niveau_etude = ne.niveau_etude
                      WHERE $whereClause
                      ORDER BY d.date_creation DESC
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $pdo->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les données pour le frontend
            $devoirsFormatted = array_map(function($devoir) {
                return [
                    'id' => $devoir['id_devoir'],
                    'title' => $devoir['titre_devoir'],
                    'type' => $devoir['type_devoir'],
                    'typeLabel' => ucfirst(str_replace('_', ' ', $devoir['type_devoir'])),
                    'subject' => $devoir['nom_matiere'],
                    'subjectKey' => strtolower(str_replace([' ', '-', 'é', 'è'], ['_', '_', 'e', 'e'], $devoir['nom_matiere'])),
                    'class' => $devoir['niveau_etude'],
                    'date' => $devoir['date_limite'],
                    'description' => $devoir['description_devoir'],
                    'status' => $devoir['statut'],
                    'bareme' => (float)$devoir['note_max'],
                    'totalStudents' => (int)$devoir['total_students'],
                    'submittedCount' => (int)$devoir['submitted_count'],
                    'file' => $devoir['fichier_enonce']
                ];
            }, $devoirs);
            
            echo json_encode([
                'success' => true,
                'devoirs' => $devoirsFormatted,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($totalDevoirs / $limit),
                    'total_devoirs' => (int)$totalDevoirs,
                    'per_page' => $limit
                ]
            ]);
            break;
            
        // RÉCUPÉRER LES MATIÈRES DU PROFESSEUR
        case 'get_matieres':
            $query = "SELECT DISTINCT m.id_matiere, m.nom_matiere 
                     FROM matiere m
                     INNER JOIN prof_matiere pm ON m.id_matiere = pm.id_matiere
                     WHERE pm.id_professeur = :id_professeur 
                     AND pm.statut = 'actif'
                     AND m.statut = 'active'
                     ORDER BY m.nom_matiere";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([':id_professeur' => $id_professeur]);
            $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'matieres' => $matieres]);
            break;
            
        // RÉCUPÉRER LES NIVEAUX D'ÉTUDE DU PROFESSEUR
        case 'get_niveaux':
            $query = "SELECT DISTINCT niveau_etude 
                     FROM niveau_etude 
                     WHERE id_professeur = :id_professeur 
                     AND statut = 'actif'
                     ORDER BY niveau_etude";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([':id_professeur' => $id_professeur]);
            $niveaux = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo json_encode(['success' => true, 'niveaux' => $niveaux]);
            break;
            
        // CRÉER UN NOUVEAU DEVOIR
        case 'create':
            // Validation des données
            $required = ['titre_devoir', 'type_devoir', 'id_matiere', 'niveau_etude', 'date_limite', 'description_devoir'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Le champ $field est requis");
                }
            }
            
            // Vérifier que la matière appartient au professeur
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM prof_matiere 
                                       WHERE id_professeur = ? AND id_matiere = ? AND statut = 'actif'");
            $stmtCheck->execute([$id_professeur, $_POST['id_matiere']]);
            if ($stmtCheck->fetchColumn() == 0) {
                throw new Exception("Vous n'êtes pas autorisé à enseigner cette matière");
            }
            
            // Vérifier que le niveau appartient au professeur
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM niveau_etude 
                                       WHERE id_professeur = ? AND niveau_etude = ? AND statut = 'actif'");
            $stmtCheck->execute([$id_professeur, $_POST['niveau_etude']]);
            if ($stmtCheck->fetchColumn() == 0) {
                throw new Exception("Vous n'êtes pas autorisé à enseigner ce niveau");
            }
            
            // Gérer l'upload de fichier
            $fichier_enonce = null;
            if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../uploads/devoirs/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['fichier_enonce']['name'], PATHINFO_EXTENSION);
                $file_name = $id_professeur . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['fichier_enonce']['tmp_name'], $file_path)) {
                    $fichier_enonce = 'uploads/devoirs/' . $file_name;
                }
            }
            
            // Insérer le devoir
            $query = "INSERT INTO devoir (
                        titre_devoir, description_devoir, enonce_devoir, fichier_enonce,
                        date_limite, note_max, id_matiere, id_professeur, niveau_etude,
                        type_devoir, statut, annee_scolaire, semestre
                      ) VALUES (
                        :titre_devoir, :description_devoir, :enonce_devoir, :fichier_enonce,
                        :date_limite, :note_max, :id_matiere, :id_professeur, :niveau_etude,
                        :type_devoir, :statut, :annee_scolaire, :semestre
                      )";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':titre_devoir' => $_POST['titre_devoir'],
                ':description_devoir' => $_POST['description_devoir'],
                ':enonce_devoir' => $_POST['enonce_devoir'] ?? $_POST['description_devoir'],
                ':fichier_enonce' => $fichier_enonce,
                ':date_limite' => $_POST['date_limite'],
                ':note_max' => $_POST['note_max'] ?? 20,
                ':id_matiere' => $_POST['id_matiere'],
                ':id_professeur' => $id_professeur,
                ':niveau_etude' => $_POST['niveau_etude'],
                ':type_devoir' => $_POST['type_devoir'],
                ':statut' => $_POST['statut'] ?? 'brouillon',
                ':annee_scolaire' => date('Y') . '-' . (date('Y') + 1),
                ':semestre' => $_POST['semestre'] ?? '1'
            ]);
            
            $id_devoir = $pdo->lastInsertId();
            
            // Si le devoir est publié, créer les entrées dans devoirs_rendre pour tous les élèves concernés
            if ($_POST['statut'] === 'publié') {
                $queryEleves = "SELECT DISTINCT e.id_eleve 
                               FROM eleve e
                               INNER JOIN inscription i ON e.id_eleve = i.id_eleve
                               WHERE i.id_matiere = :id_matiere 
                               AND e.niveau_etude = :niveau_etude 
                               AND e.statut = 'actif'
                               AND i.statut_inscription = 'validée'";
                
                $stmtEleves = $pdo->prepare($queryEleves);
                $stmtEleves->execute([
                    ':id_matiere' => $_POST['id_matiere'],
                    ':niveau_etude' => $_POST['niveau_etude']
                ]);
                
                $eleves = $stmtEleves->fetchAll(PDO::FETCH_COLUMN);
                
                $queryInsertRendre = "INSERT INTO devoirs_rendre (
                                        id_devoir, id_eleve, titre_devoir, description_devoir,
                                        enonce_devoir, fichier_enonce, date_limite, note_max,
                                        id_matiere, id_professeur, niveau_etude, type_devoir, statut
                                      ) VALUES (
                                        :id_devoir, :id_eleve, :titre_devoir, :description_devoir,
                                        :enonce_devoir, :fichier_enonce, :date_limite, :note_max,
                                        :id_matiere, :id_professeur, :niveau_etude, :type_devoir, 'en_attente'
                                      )";
                
                $stmtInsertRendre = $pdo->prepare($queryInsertRendre);
                
                foreach ($eleves as $id_eleve) {
                    $stmtInsertRendre->execute([
                        ':id_devoir' => $id_devoir,
                        ':id_eleve' => $id_eleve,
                        ':titre_devoir' => $_POST['titre_devoir'],
                        ':description_devoir' => $_POST['description_devoir'],
                        ':enonce_devoir' => $_POST['enonce_devoir'] ?? $_POST['description_devoir'],
                        ':fichier_enonce' => $fichier_enonce,
                        ':date_limite' => $_POST['date_limite'],
                        ':note_max' => $_POST['note_max'] ?? 20,
                        ':id_matiere' => $_POST['id_matiere'],
                        ':id_professeur' => $id_professeur,
                        ':niveau_etude' => $_POST['niveau_etude'],
                        ':type_devoir' => $_POST['type_devoir']
                    ]);
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Devoir créé avec succès', 'id_devoir' => $id_devoir]);
            break;
            
        // MODIFIER UN DEVOIR
        case 'update':
            if (empty($_POST['id_devoir'])) {
                throw new Exception("ID du devoir requis");
            }
            
            // Vérifier que le devoir appartient au professeur
            $stmtCheck = $pdo->prepare("SELECT * FROM devoir WHERE id_devoir = ? AND id_professeur = ?");
            $stmtCheck->execute([$_POST['id_devoir'], $id_professeur]);
            $devoir = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir) {
                throw new Exception("Devoir non trouvé ou accès non autorisé");
            }
            
            // Vérifier matière et niveau si modifiés
            if (!empty($_POST['id_matiere']) && $_POST['id_matiere'] != $devoir['id_matiere']) {
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM prof_matiere 
                                           WHERE id_professeur = ? AND id_matiere = ? AND statut = 'actif'");
                $stmtCheck->execute([$id_professeur, $_POST['id_matiere']]);
                if ($stmtCheck->fetchColumn() == 0) {
                    throw new Exception("Vous n'êtes pas autorisé à enseigner cette matière");
                }
            }
            
            if (!empty($_POST['niveau_etude']) && $_POST['niveau_etude'] != $devoir['niveau_etude']) {
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM niveau_etude 
                                           WHERE id_professeur = ? AND niveau_etude = ? AND statut = 'actif'");
                $stmtCheck->execute([$id_professeur, $_POST['niveau_etude']]);
                if ($stmtCheck->fetchColumn() == 0) {
                    throw new Exception("Vous n'êtes pas autorisé à enseigner ce niveau");
                }
            }
            
            // Gérer l'upload de fichier si nouveau fichier
            $fichier_enonce = $devoir['fichier_enonce'];
            if (isset($_FILES['fichier_enonce']) && $_FILES['fichier_enonce']['error'] === UPLOAD_ERR_OK) {
                // Supprimer l'ancien fichier
                if ($fichier_enonce && file_exists(__DIR__ . '/../' . $fichier_enonce)) {
                    unlink(__DIR__ . '/../' . $fichier_enonce);
                }
                
                $upload_dir = __DIR__ . '/../uploads/devoirs/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['fichier_enonce']['name'], PATHINFO_EXTENSION);
                $file_name = $id_professeur . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['fichier_enonce']['tmp_name'], $file_path)) {
                    $fichier_enonce = 'uploads/devoirs/' . $file_name;
                }
            }
            
            // Mettre à jour le devoir
            $query = "UPDATE devoir SET 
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
                      WHERE id_devoir = :id_devoir AND id_professeur = :id_professeur";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':titre_devoir' => $_POST['titre_devoir'] ?? $devoir['titre_devoir'],
                ':description_devoir' => $_POST['description_devoir'] ?? $devoir['description_devoir'],
                ':enonce_devoir' => $_POST['enonce_devoir'] ?? $devoir['enonce_devoir'],
                ':fichier_enonce' => $fichier_enonce,
                ':date_limite' => $_POST['date_limite'] ?? $devoir['date_limite'],
                ':note_max' => $_POST['note_max'] ?? $devoir['note_max'],
                ':id_matiere' => $_POST['id_matiere'] ?? $devoir['id_matiere'],
                ':niveau_etude' => $_POST['niveau_etude'] ?? $devoir['niveau_etude'],
                ':type_devoir' => $_POST['type_devoir'] ?? $devoir['type_devoir'],
                ':statut' => $_POST['statut'] ?? $devoir['statut'],
                ':id_devoir' => $_POST['id_devoir'],
                ':id_professeur' => $id_professeur
            ]);
            
            // Mettre à jour aussi dans devoirs_rendre si nécessaire
            $queryUpdate = "UPDATE devoirs_rendre SET 
                           titre_devoir = :titre_devoir,
                           description_devoir = :description_devoir,
                           enonce_devoir = :enonce_devoir,
                           fichier_enonce = :fichier_enonce,
                           date_limite = :date_limite,
                           note_max = :note_max
                           WHERE id_devoir = :id_devoir";
            
            $stmtUpdate = $pdo->prepare($queryUpdate);
            $stmtUpdate->execute([
                ':titre_devoir' => $_POST['titre_devoir'] ?? $devoir['titre_devoir'],
                ':description_devoir' => $_POST['description_devoir'] ?? $devoir['description_devoir'],
                ':enonce_devoir' => $_POST['enonce_devoir'] ?? $devoir['enonce_devoir'],
                ':fichier_enonce' => $fichier_enonce,
                ':date_limite' => $_POST['date_limite'] ?? $devoir['date_limite'],
                ':note_max' => $_POST['note_max'] ?? $devoir['note_max'],
                ':id_devoir' => $_POST['id_devoir']
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Devoir modifié avec succès']);
            break;
            
        // SUPPRIMER UN DEVOIR
        case 'delete':
            if (empty($_POST['id_devoir'])) {
                throw new Exception("ID du devoir requis");
            }
            
            // Vérifier que le devoir appartient au professeur
            $stmtCheck = $pdo->prepare("SELECT fichier_enonce FROM devoir WHERE id_devoir = ? AND id_professeur = ?");
            $stmtCheck->execute([$_POST['id_devoir'], $id_professeur]);
            $devoir = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if (!$devoir) {
                throw new Exception("Devoir non trouvé ou accès non autorisé");
            }
            
            // Supprimer le fichier si existe
            if ($devoir['fichier_enonce'] && file_exists(__DIR__ . '/../' . $devoir['fichier_enonce'])) {
                unlink(__DIR__ . '/../' . $devoir['fichier_enonce']);
            }
            
            // Supprimer le devoir (cascade supprimera aussi dans devoirs_rendre)
            $stmt = $pdo->prepare("DELETE FROM devoir WHERE id_devoir = ? AND id_professeur = ?");
            $stmt->execute([$_POST['id_devoir'], $id_professeur]);
            
            echo json_encode(['success' => true, 'message' => 'Devoir supprimé avec succès']);
            break;
            
        default:
            throw new Exception("Action non reconnue");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>