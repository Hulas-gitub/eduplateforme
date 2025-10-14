<?php
require_once './config/cheksession.php';

checkUserType('professeur');

// Vérifier que l'ID du devoir rendu est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    die('ID du devoir rendu non fourni');
}

$id_devoir_rendre = (int)$_GET['id'];

try {
    // Récupérer les informations du devoir rendu avec vérification des droits
    $stmt = $pdo->prepare("
        SELECT 
            dr.fichier_rendu,
            dr.id_professeur,
            dr.niveau_etude,
            dr.id_matiere,
            e.nom_eleve,
            e.prenom_eleve
        FROM devoirs_rendre dr
        INNER JOIN eleve e ON dr.id_eleve = e.id_eleve
        WHERE dr.id_devoir_rendre = ?
    ");
    $stmt->execute([$id_devoir_rendre]);
    $rendu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rendu) {
        http_response_code(404);
        die('Devoir rendu introuvable');
    }
    
    // Vérifier que le professeur a le droit d'accéder à ce fichier
    // 1. Vérifier que c'est bien son devoir
    if ($rendu['id_professeur'] != $id_professeur) {
        http_response_code(403);
        die('Accès non autorisé à ce fichier');
    }
    
    // 2. Vérifier que le professeur enseigne ce niveau
    $stmtNiveau = $pdo->prepare("
        SELECT COUNT(*) 
        FROM niveau_etude 
        WHERE id_professeur = ? 
        AND niveau_etude = ? 
        AND statut = 'actif'
    ");
    $stmtNiveau->execute([$id_professeur, $rendu['niveau_etude']]);
    $hasNiveau = $stmtNiveau->fetchColumn();
    
    if (!$hasNiveau) {
        http_response_code(403);
        die('Accès non autorisé - Niveau d\'étude non attribué');
    }
    
    // 3. Vérifier que le professeur enseigne cette matière
    $stmtMatiere = $pdo->prepare("
        SELECT COUNT(*) 
        FROM prof_matiere 
        WHERE id_professeur = ? 
        AND id_matiere = ? 
        AND statut = 'actif'
    ");
    $stmtMatiere->execute([$id_professeur, $rendu['id_matiere']]);
    $hasMatiere = $stmtMatiere->fetchColumn();
    
    if (!$hasMatiere) {
        http_response_code(403);
        die('Accès non autorisé - Matière non enseignée');
    }
    
    // Vérifier que le fichier existe
    $filePath = $rendu['fichier_rendu'];
    
    if (empty($filePath) || !file_exists($filePath)) {
        http_response_code(404);
        die('Fichier introuvable sur le serveur');
    }
    
    // Obtenir les informations du fichier
    $fileName = basename($filePath);
    $fileSize = filesize($filePath);
    $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
    // Définir le type MIME selon l'extension
    $mimeTypes = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'txt' => 'text/plain',
        'zip' => 'application/zip',
        'rar' => 'application/x-rar-compressed',
        '7z' => 'application/x-7z-compressed'
    ];
    
    $mimeType = $mimeTypes[$fileExtension] ?? 'application/octet-stream';
    
    // Nettoyer le buffer de sortie
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Définir les en-têtes pour le téléchargement
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');
    
    // Lire et envoyer le fichier
    readfile($filePath);
    
    // Logger le téléchargement (optionnel)
    // Note: Créez cette table si vous souhaitez garder un historique des téléchargements
    /*
    $logStmt = $pdo->prepare("
        INSERT INTO logs_telechargements 
        (id_professeur, id_devoir_rendre, nom_fichier, date_telechargement) 
        VALUES (?, ?, ?, NOW())
    ");
    $logStmt->execute([$id_professeur, $id_devoir_rendre, $fileName]);
    */
    
    exit;
    
} catch (PDOException $e) {
    error_log("Erreur lors du téléchargement du fichier: " . $e->getMessage());
    http_response_code(500);
    die('Erreur serveur lors du téléchargement');
}
?>