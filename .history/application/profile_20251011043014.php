<?php
// Inclure la configuration et les fonctions d'authentification
require_once './config/database.php';
// Vérifier si l'utilisateur est connecté
function checkUserLogin() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header('Location: /Application de prépas/index.php');
        exit;
    }
    
    $session_timeout = 7200; // 2 heures
    if (isset($_SESSION['login_time'])) {
        $elapsed_time = time() - $_SESSION['login_time'];
        if ($elapsed_time > $session_timeout) {
            session_unset();
            session_destroy();
            header('Location: /Application de prépas/index.php?error=session_expired');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

checkUserLogin();

// Récupérer les informations de l'utilisateur
function getUserInfo() {
    global $pdo;
    
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    
    try {
        if ($user_type === 'eleve') {
            $stmt = $pdo->prepare("
                SELECT 
                    id_eleve, nom_eleve, prenom_eleve, email_eleve,
                    telephone, date_naissance, niveau_etude, sexe,
                    photo_eleve, date_inscription, statut
                FROM eleve 
                WHERE id_eleve = ? AND statut = 'actif'
            ");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                return [
                    'user_id' => $user['id_eleve'],
                    'nom' => $user['nom_eleve'],
                    'prenom' => $user['prenom_eleve'],
                    'email' => $user['email_eleve'],
                    'telephone' => $user['telephone'],
                    'photo' => $user['photo_eleve'],
                    'statut' => $user['statut'],
                    'user_type' => 'eleve',
                    'date_naissance' => $user['date_naissance'],
                    'niveau_etude' => $user['niveau_etude'],
                    'sexe' => $user['sexe'],
                    'date_inscription' => $user['date_inscription'],
                    'initiales' => strtoupper(substr($user['prenom_eleve'], 0, 1) . substr($user['nom_eleve'], 0, 1))
                ];
            }
            
        } else if ($user_type === 'professeur') {
            $stmt = $pdo->prepare("
                SELECT 
                    id_professeur, nom, prenom, email, telephone,
                    quartier, photo, date_embauche, statut, date_creation
                FROM professeur 
                WHERE id_professeur = ? AND statut = 'actif'
            ");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                return [
                    'user_id' => $user['id_professeur'],
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                    'email' => $user['email'],
                    'telephone' => $user['telephone'],
                    'photo' => $user['photo'],
                    'statut' => $user['statut'],
                    'user_type' => 'professeur',
                    'quartier' => $user['quartier'],
                    'date_embauche' => $user['date_embauche'],
                    'date_creation' => $user['date_creation'],
                    'initiales' => strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1))
                ];
            }
        }
        
        return null;
        
    } catch (PDOException $e) {
        error_log("Erreur getUserInfo: " . $e->getMessage());
        return null;
    }
}

$user = getUserInfo();
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: /Application de prépas/index.php?error=user_not_found');
    exit;
}

// Traitement des formulaires
$response = ['success' => false, 'message' => ''];

// Mise à jour des informations personnelles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_info') {
        try {
            $nom = trim($_POST['nom']);
            $prenom = trim($_POST['prenom']);
            $email = trim($_POST['email']);
            $telephone = trim($_POST['telephone']);
            
            // Validation
            if (empty($nom) || empty($prenom) || empty($email) || empty($telephone)) {
                throw new Exception("Tous les champs sont obligatoires");
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Email invalide");
            }
            
            if ($user['user_type'] === 'eleve') {
                $date_naissance = $_POST['date_naissance'];
                $sexe = $_POST['sexe'];
                
                if (empty($date_naissance) || empty($sexe)) {
                    throw new Exception("Date de naissance et sexe sont obligatoires");
                }
                
                // Vérifier si l'email existe déjà pour un autre utilisateur
                $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE email_eleve = ? AND id_eleve != ?");
                $stmt->execute([$email, $user['user_id']]);
                if ($stmt->fetch()) {
                    throw new Exception("Cet email est déjà utilisé");
                }
                
                // Vérifier si le téléphone existe déjà
                $stmt = $pdo->prepare("SELECT id_eleve FROM eleve WHERE telephone = ? AND id_eleve != ?");
                $stmt->execute([$telephone, $user['user_id']]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce numéro de téléphone est déjà utilisé");
                }
                
                // Mise à jour
                $stmt = $pdo->prepare("
                    UPDATE eleve 
                    SET nom_eleve = ?, prenom_eleve = ?, email_eleve = ?, 
                        telephone = ?, date_naissance = ?, sexe = ?
                    WHERE id_eleve = ?
                ");
                $stmt->execute([$nom, $prenom, $email, $telephone, $date_naissance, $sexe, $user['user_id']]);
                
            } else {
                $quartier = trim($_POST['quartier']);
                
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id_professeur FROM professeur WHERE email = ? AND id_professeur != ?");
                $stmt->execute([$email, $user['user_id']]);
                if ($stmt->fetch()) {
                    throw new Exception("Cet email est déjà utilisé");
                }
                
                // Vérifier si le téléphone existe déjà
                $stmt = $pdo->prepare("SELECT id_professeur FROM professeur WHERE telephone = ? AND id_professeur != ?");
                $stmt->execute([$telephone, $user['user_id']]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce numéro de téléphone est déjà utilisé");
                }
                
                // Mise à jour
                $stmt = $pdo->prepare("
                    UPDATE professeur 
                    SET nom = ?, prenom = ?, email = ?, telephone = ?, quartier = ?
                    WHERE id_professeur = ?
                ");
                $stmt->execute([$nom, $prenom, $email, $telephone, $quartier, $user['user_id']]);
            }
            
            $response = ['success' => true, 'message' => 'Informations mises à jour avec succès'];
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Changement de mot de passe
    if ($_POST['action'] === 'change_password') {
        try {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            // Validation
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                throw new Exception("Tous les champs sont obligatoires");
            }
            
            if (strlen($new_password) < 8) {
                throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
            }
            
            if ($new_password !== $confirm_password) {
                throw new Exception("Les mots de passe ne correspondent pas");
            }
            
            // Récupérer le mot de passe actuel
            if ($user['user_type'] === 'eleve') {
                $stmt = $pdo->prepare("SELECT mot_de_passe FROM eleve WHERE id_eleve = ?");
                $stmt->execute([$user['user_id']]);
                $stored_password = $stmt->fetchColumn();
                
                // Vérifier le mot de passe actuel
                if (!password_verify($current_password, $stored_password)) {
                    throw new Exception("Mot de passe actuel incorrect");
                }
                
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE eleve SET mot_de_passe = ? WHERE id_eleve = ?");
                $stmt->execute([$hashed_password, $user['user_id']]);
                
            } else {
                $stmt = $pdo->prepare("SELECT mot_de_passe_professeur FROM professeur WHERE id_professeur = ?");
                $stmt->execute([$user['user_id']]);
                $stored_password = $stmt->fetchColumn();
                
                // Vérifier le mot de passe actuel
                if (!password_verify($current_password, $stored_password)) {
                    throw new Exception("Mot de passe actuel incorrect");
                }
                
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE professeur SET mot_de_passe_professeur = ? WHERE id_professeur = ?");
                $stmt->execute([$hashed_password, $user['user_id']]);
            }
            
            // Détruire la session pour déconnecter l'utilisateur
            session_unset();
            session_destroy();
            
            $response = ['success' => true, 'message' => 'Mot de passe modifié avec succès. Vous allez être déconnecté...', 'logout' => true];
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Suppression de la photo de profil
    if ($_POST['action'] === 'delete_photo') {
        try {
            // Vérifier si l'utilisateur a une photo
            if (empty($user['photo'])) {
                throw new Exception("Aucune photo de profil à supprimer");
            }
            
            // Supprimer le fichier physique s'il existe
            $photo_path = __DIR__ . '/' . $user['photo'];
            if (file_exists($photo_path)) {
                if (!unlink($photo_path)) {
                    throw new Exception("Erreur lors de la suppression du fichier");
                }
            }
            
            // Mettre à jour la base de données
            if ($user['user_type'] === 'eleve') {
                $stmt = $pdo->prepare("UPDATE eleve SET photo_eleve = NULL WHERE id_eleve = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE professeur SET photo = NULL WHERE id_professeur = ?");
            }
            $stmt->execute([$user['user_id']]);
            
            $response = ['success' => true, 'message' => 'Photo de profil supprimée avec succès'];
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Changement de photo de profil
    if ($_POST['action'] === 'update_photo') {
        try {
            // Créer le dossier photos/profile s'il n'existe pas
            $upload_dir = __DIR__ . '/photos/profile/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Erreur lors du téléchargement de la photo");
            }
            
            $file = $_FILES['photo'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/bmp', 'image/webp', 'image/svg+xml'];
            
            if (!in_array($file['type'], $allowed_types)) {
                throw new Exception("Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF, BMP, WEBP, SVG");
            }
            
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception("Le fichier est trop volumineux. Taille maximale: 5MB");
            }
            
            // Générer un nom unique pour la photo
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user['user_type'] . '_' . $user['user_id'] . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            // Supprimer l'ancienne photo si elle existe
            if (!empty($user['photo']) && file_exists(__DIR__ . '/' . $user['photo'])) {
                unlink(__DIR__ . '/' . $user['photo']);
            }
            
            // Déplacer le fichier
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                throw new Exception("Erreur lors de l'enregistrement de la photo");
            }
            
            // Mettre à jour la base de données
            $photo_path = 'photos/profile/' . $filename;
            
            if ($user['user_type'] === 'eleve') {
                $stmt = $pdo->prepare("UPDATE eleve SET photo_eleve = ? WHERE id_eleve = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE professeur SET photo = ? WHERE id_professeur = ?");
            }
            $stmt->execute([$photo_path, $user['user_id']]);
            
            $response = ['success' => true, 'message' => 'Photo de profil mise à jour avec succès', 'photo' => $photo_path];
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Retourner la réponse en JSON pour les requêtes AJAX
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

// Rafraîchir les données utilisateur après mise à jour
$user = getUserInfo();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Mon Profil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/profile.css">
    <style>
        /* Styles pour le popup de notification */
        .notification-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 20px 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            z-index: 10000;
            display: none;
            min-width: 300px;
            animation: slideIn 0.3s ease-out;
        }
        
        .notification-popup.show {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .notification-popup.success {
            border-left: 4px solid #10b981;
        }
        
        .notification-popup.error {
            border-left: 4px solid #ef4444;
        }
        
        .notification-popup .icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .notification-popup.success .icon {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        
        .notification-popup.error .icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .notification-popup .content {
            flex: 1;
        }
        
        .notification-popup .content h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
            color: #1a1a1a;
        }
        
        .notification-popup .content p {
            margin: 0;
            font-size: 14px;
            color: #666;
        }
        
        .notification-popup .close-btn {
            background: none;
            border: none;
            color: #999;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }
        
        .notification-popup .close-btn:hover {
            background: rgba(0,0,0,0.05);
            color: #666;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        body.dark-mode .notification-popup {
            background: #1e293b;
        }
        
        body.dark-mode .notification-popup .content h4 {
            color: #f1f5f9;
        }
        
        body.dark-mode .notification-popup .content p {
            color: #94a3b8;
        }
        
        /* Style pour le bouton de suppression de photo */
        .delete-photo-btn {
            position: absolute;
            bottom: 10px;
            left: 10px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid white;
            background: #ef4444;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .delete-photo-btn:hover {
            background: #dc2626;
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.4);
        }
        
        .delete-photo-btn:active {
            transform: scale(0.95);
        }
        
        body.dark-mode .delete-photo-btn {
            border-color: #1e293b;
        }
        
        /* Modal de confirmation */
        .confirm-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            animation: fadeIn 0.3s ease;
        }
        
        .confirm-modal.active {
            display: flex;
        }
        
        .confirm-modal-content {
            background: white;
            padding: 30px;
            border-radius: 16px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }
        
        body.dark-mode .confirm-modal-content {
            background: #1e293b;
        }
        
        .confirm-modal-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .confirm-modal-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .confirm-modal-header h3 {
            margin: 0;
            font-size: 20px;
            color: var(--text-primary);
        }
        
        .confirm-modal-body {
            margin-bottom: 25px;
            color: var(--text-secondary);
            line-height: 1.6;
        }
        
        .confirm-modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }
        
        .confirm-btn {
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .confirm-btn-cancel {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .confirm-btn-cancel:hover {
            background: var(--border-color);
        }
        
        .confirm-btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .confirm-btn-delete:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Notification Popup -->
    <div class="notification-popup" id="notificationPopup">
        <div class="icon">
            <i class="fas fa-check"></i>
        </div>
        <div class="content">
            <h4 id="notificationTitle">Succès</h4>
            <p id="notificationMessage">Opération réussie</p>
        </div>
        <button class="close-btn" onclick="closeNotification()">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <header class="header">
        <div class="header-content">
            <div class="header-left">
                <button class="back-btn" id="backBtn" type="button">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="header-title">
                    <h1>Mettre à jour votre profil</h1>
                    <p>Gérez vos informations personnelles</p>
                </div>
            </div>
            <div class="theme-toggle" id="themeToggle">
                <i class="fas fa-moon" id="themeIcon"></i>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="profile-container">
            <!-- Photo de profil -->
            <div class="profile-photo-card">
                <h3>Photo de profil</h3>
                <div class="photo-wrapper">
                    <div class="profile-avatar" id="profileAvatar">
                        <?php if (!empty($user['photo']) && file_exists(__DIR__ . '/' . $user['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Photo de profil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                        <?php else: ?>
                            <?php echo htmlspecialchars($user['initiales']); ?>
                        <?php endif; ?>
                    </div>
                    <button class="change-photo-btn" id="changePhotoBtn" title="Changer la photo">
                        <i class="fas fa-camera"></i>
                    </button>
                    <button class="delete-photo-btn" id="deletePhotoBtn" title="Supprimer la photo" style="<?php echo (empty($user['photo']) || !file_exists(__DIR__ . '/' . $user['photo'])) ? 'display: none;' : ''; ?>">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>

            <!-- Informations personnelles -->
            <div class="profile-info-card">
                <div class="card-header-custom">
                    <h3>Informations personnelles</h3>
                    <button class="edit-btn" id="editBtn">
                        <i class="fas fa-edit"></i>
                        Modifier
                    </button>
                </div>
                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 20px;">Modifiez vos informations de profil</p>
                
                <form id="profileForm" method="POST">
                    <input type="hidden" name="action" value="update_info">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" id="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" disabled required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="prenom" id="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" disabled required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" name="telephone" id="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" disabled required>
                        </div>
                    </div>

                    <?php if ($user['user_type'] === 'eleve'): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date de naissance</label>
                            <input type="date" class="form-control" name="date_naissance" id="date_naissance" value="<?php echo htmlspecialchars($user['date_naissance']); ?>" disabled required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Sexe</label>
                            <select class="form-control" name="sexe" id="sexe" disabled required>
                                <option value="M" <?php echo $user['sexe'] === 'M' ? 'selected' : ''; ?>>Masculin</option>
                                <option value="F" <?php echo $user['sexe'] === 'F' ? 'selected' : ''; ?>>Féminin</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Niveau d'étude</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['niveau_etude']); ?>" disabled readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date d'inscription</label>
                        <input type="text" class="form-control" id="date_inscription" value="<?php echo date('d/m/Y', strtotime($user['date_inscription'])); ?>" disabled readonly>
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label class="form-label">Quartier</label>
                        <input type="text" class="form-control" name="quartier" id="quartier" value="<?php echo htmlspecialchars($user['quartier'] ?? ''); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date d'embauche</label>
                        <input type="text" class="form-control" value="<?php echo !empty($user['date_embauche']) ? date('d/m/Y', strtotime($user['date_embauche'])) : 'Non définie'; ?>" disabled readonly>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="save-btn" id="saveBtn" style="display: none;">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>

        <!-- Changement de mot de passe -->
        <div style="margin-top: 30px;">
            <div class="profile-info-card">
                <div class="card-header-custom">
                    <h3>Sécurité du compte</h3>
                    <i class="fas fa-shield-alt" style="color: var(--accent-color); font-size: 20px;"></i>
                </div>
                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 20px;">Modifiez votre mot de passe pour sécuriser votre compte</p>
                
                <form id="passwordForm" method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label class="form-label">Mot de passe actuel</label>
                        <div style="position: relative;">
                            <input type="password" class="form-control" name="current_password" id="current_password" placeholder="Entrez votre mot de passe actuel" required>
                            <i class="fas fa-eye toggle-password" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);" data-target="current_password"></i>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nouveau mot de passe</label>
                            <div style="position: relative;">
                                <input type="password" class="form-control" name="new_password" id="new_password" placeholder="Minimum 8 caractères" required>
                                <i class="fas fa-eye toggle-password" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);" data-target="new_password"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirmer le mot de passe</label>
                            <div style="position: relative;">
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" placeholder="Répétez le mot de passe" required>
                                <i class="fas fa-eye toggle-password" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);" data-target="confirm_password"></i>
                            </div>
                        </div>
                    </div>

                    <div class="password-strength" id="passwordStrength" style="display: none; margin-bottom: 20px;">
                        <div style="font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-secondary);">
                            Force du mot de passe: <span id="strengthText">Faible</span>
                        </div>
                        <div style="height: 6px; background: var(--border-color); border-radius: 3px; overflow: hidden;">
                            <div id="strengthBar" style="height: 100%; width: 0%; transition: all 0.3s ease;"></div>
                        </div>
                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 8px;">
                            Le mot de passe doit contenir au moins 8 caractères
                        </div>
                    </div>

                    <button type="submit" class="save-btn">
                        <i class="fas fa-lock"></i> Modifier le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de changement de photo -->
    <div class="photo-modal" id="photoModal">
        <div class="photo-modal-content">
            <div class="modal-header-custom">
                <h3>Changer la photo de profil</h3>
                <i class="fas fa-times modal-close" id="modalClose"></i>
            </div>

            <div class="current-photo">
                <div class="profile-avatar" id="modalAvatar">
                    <?php if (!empty($user['photo']) && file_exists(__DIR__ . '/' . $user['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Photo de profil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    <?php else: ?>
                        <?php echo htmlspecialchars($user['initiales']); ?>
                    <?php endif; ?>
                </div>
            </div>

            <form id="photoForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_photo">
                
                <div class="upload-zone" id="uploadZone">
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="upload-text">Cliquez pour téléverser</div>
                    <div class="upload-subtext">ou glissez-déposez votre image</div>
                    <div class="upload-subtext" style="margin-top: 8px;">JPG, PNG, GIF, BMP, WEBP, SVG (Max 5MB)</div>
                    <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/gif,image/bmp,image/webp,image/svg+xml" style="display: none;" required>
                </div>

                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" id="modalCancel">Annuler</button>
                    <button type="submit" class="modal-btn modal-btn-confirm" id="modalConfirm">Confirmer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div class="confirm-modal" id="confirmDeleteModal">
        <div class="confirm-modal-content">
            <div class="confirm-modal-header">
                <div class="confirm-modal-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3>Supprimer la photo</h3>
            </div>
            <div class="confirm-modal-body">
                Êtes-vous sûr de vouloir supprimer votre photo de profil ? Cette action est irréversible.
            </div>
            <div class="confirm-modal-actions">
                <button type="button" class="confirm-btn confirm-btn-cancel" id="confirmDeleteCancel">Annuler</button>
                <button type="button" class="confirm-btn confirm-btn-delete" id="confirmDeleteConfirm">Supprimer</button>
            </div>
        </div>
    </div>

    <script>
        // Fonction pour afficher les notifications
        function showNotification(type, title, message) {
            const popup = document.getElementById('notificationPopup');
            const icon = popup.querySelector('.icon i');
            const titleEl = document.getElementById('notificationTitle');
            const messageEl = document.getElementById('notificationMessage');
            
            popup.className = 'notification-popup show ' + type;
            titleEl.textContent = title;
            messageEl.textContent = message;
            
            if (type === 'success') {
                icon.className = 'fas fa-check';
            } else {
                icon.className = 'fas fa-exclamation-circle';
            }
            
            setTimeout(() => {
                popup.classList.remove('show');
            }, 5000);
        }
        
        function closeNotification() {
            document.getElementById('notificationPopup').classList.remove('show');
        }

        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
        
        const currentTheme = localStorage.getItem('theme') || 'light';
        if (currentTheme === 'dark') {
            body.classList.add('dark-mode');
            themeIcon.className = 'fas fa-sun';
        }
        
        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            }
        });

        // Navigation intelligente
        const backBtn = document.getElementById('backBtn');
        
        backBtn.addEventListener('click', function() {
            const referrer = document.referrer;
            
            if (referrer && referrer.includes(window.location.hostname)) {
                const referrerFileName = referrer.split('/').pop().split('?')[0];
                
                const profPages = [
                    'tableau-de-bord-prof.php',
                    'cours-prof.php',
                    'classe-prof.php',
                    'emploi-du-temps-prof.php',
                    'devoir-prof.php',
                    'notification-prof.php'
                ];
                
                const elevePages = [
                    'tableau-de-bord-eleve.php',
                    'cours-eleve.php',
                    'devoirs-eleve.php',
                    'emploi-du-temps-eleve.php'
                ];
                
                if (profPages.includes(referrerFileName)) {
                    window.location.href = referrerFileName;
                } else if (elevePages.includes(referrerFileName)) {
                    window.location.href = referrerFileName;
                } else {
                    window.history.back();
                }
            } else if (window.history.length > 1) {
                window.history.back();
            } else {
                <?php if ($user['user_type'] === 'eleve'): ?>
                window.location.href = 'tableau-de-bord-eleve.php';
                <?php else: ?>
                window.location.href = 'tableau-de-bord-prof.php';
                <?php endif; ?>
            }
        });

        // Gestion du mode édition
        const editBtn = document.getElementById('editBtn');
        const saveBtn = document.getElementById('saveBtn');
        const formInputs = document.querySelectorAll('#profileForm input:not(#date_inscription):not([readonly]), #profileForm select');
        let isEditMode = false;

        editBtn.addEventListener('click', () => {
            isEditMode = !isEditMode;
            
            if (isEditMode) {
                formInputs.forEach(input => {
                    input.disabled = false;
                });
                editBtn.innerHTML = '<i class="fas fa-times"></i> Annuler';
                saveBtn.style.display = 'inline-block';
            } else {
                formInputs.forEach(input => {
                    input.disabled = true;
                });
                editBtn.innerHTML = '<i class="fas fa-edit"></i> Modifier';
                saveBtn.style.display = 'none';
            }
        });

        // Soumission du formulaire de profil avec AJAX
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Formulaire profil soumis');
            
            const formData = new FormData(this);
            
            console.log('Données du formulaire:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            fetch('profile.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Réponse reçue:', response);
                if (!response.ok) {
                    throw new Error('Erreur HTTP: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Données reçues:', data);
                
                if (data.success) {
                    showNotification('success', 'Succès', data.message);
                    
                    // Désactiver le mode édition
                    formInputs.forEach(input => {
                        input.disabled = true;
                    });
                    editBtn.innerHTML = '<i class="fas fa-edit"></i> Modifier';
                    saveBtn.style.display = 'none';
                    isEditMode = false;
                    
                    // Rafraîchir la page après 2 secondes
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showNotification('error', 'Erreur', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur complète:', error);
                showNotification('error', 'Erreur', 'Une erreur est survenue lors de la mise à jour: ' + error.message);
            });
            
            return false;
        });

        // Gestion du formulaire de mot de passe avec AJAX
        const passwordForm = document.getElementById('passwordForm');
        const newPasswordInput = document.getElementById('new_password');
        const passwordStrength = document.getElementById('passwordStrength');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');

        // Toggle visibilité mot de passe
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const targetInput = document.getElementById(targetId);
                
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    this.classList.remove('fa-eye');
                    this.classList.add('fa-eye-slash');
                } else {
                    targetInput.type = 'password';
                    this.classList.remove('fa-eye-slash');
                    this.classList.add('fa-eye');
                }
            });
        });

        // Indicateur de force du mot de passe
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length === 0) {
                passwordStrength.style.display = 'none';
                return;
            }
            
            passwordStrength.style.display = 'block';
            
            let strength = 0;
            
            if (password.length >= 8) strength += 25;
            if (password.length >= 12) strength += 25;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
            if (/\d/.test(password)) strength += 15;
            if (/[^a-zA-Z0-9]/.test(password)) strength += 10;
            
            strengthBar.style.width = strength + '%';
            
            if (strength <= 25) {
                strengthBar.style.background = '#ef4444';
                strengthText.textContent = 'Faible';
                strengthText.style.color = '#ef4444';
            } else if (strength <= 50) {
                strengthBar.style.background = '#f59e0b';
                strengthText.textContent = 'Moyen';
                strengthText.style.color = '#f59e0b';
            } else if (strength <= 75) {
                strengthBar.style.background = '#3b82f6';
                strengthText.textContent = 'Bon';
                strengthText.style.color = '#3b82f6';
            } else {
                strengthBar.style.background = '#10b981';
                strengthText.textContent = 'Fort';
                strengthText.style.color = '#10b981';
            }
        });

        // Soumission du formulaire de mot de passe avec AJAX
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Formulaire mot de passe soumis');
            
            const formData = new FormData(this);
            
            console.log('Données du formulaire mot de passe:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + (pair[0].includes('password') ? '***' : pair[1]));
            }
            
            fetch('profile.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Réponse reçue:', response);
                if (!response.ok) {
                    throw new Error('Erreur HTTP: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Données reçues:', data);
                
                if (data.success) {
                    showNotification('success', 'Succès', data.message);
                    
                    // Réinitialiser le formulaire
                    passwordForm.reset();
                    passwordStrength.style.display = 'none';
                    
                    // Réinitialiser les icônes de visibilité
                    document.querySelectorAll('.toggle-password').forEach(icon => {
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                        const targetId = icon.getAttribute('data-target');
                        document.getElementById(targetId).type = 'password';
                    });
                    
                    // Si logout requis, rediriger vers la page de connexion après 2 secondes
                    if (data.logout) {
                        setTimeout(() => {
                            window.location.href = '/Application de prépas/index.php';
                        }, 2000);
                    } else {
                        // Sinon, rafraîchir la page
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    }
                } else {
                    showNotification('error', 'Erreur', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur complète:', error);
                showNotification('error', 'Erreur', 'Une erreur est survenue lors du changement de mot de passe: ' + error.message);
            });
            
            return false;
        });

        // Gestion du modal de changement de photo
        const changePhotoBtn = document.getElementById('changePhotoBtn');
        const photoModal = document.getElementById('photoModal');
        const modalClose = document.getElementById('modalClose');
        const modalCancel = document.getElementById('modalCancel');
        const photoForm = document.getElementById('photoForm');
        const uploadZone = document.getElementById('uploadZone');
        const photoInput = document.getElementById('photoInput');

        let selectedFile = null;

        changePhotoBtn.addEventListener('click', () => {
            photoModal.classList.add('active');
        });

        const closeModal = () => {
            photoModal.classList.remove('active');
            selectedFile = null;
            photoForm.reset();
            uploadZone.querySelector('.upload-text').textContent = 'Cliquez pour téléverser';
            uploadZone.querySelector('.upload-subtext').textContent = 'ou glissez-déposez votre image';
        };

        modalClose.addEventListener('click', closeModal);
        modalCancel.addEventListener('click', closeModal);
        photoModal.addEventListener('click', (e) => {
            if (e.target === photoModal) {
                closeModal();
            }
        });

        uploadZone.addEventListener('click', () => {
            photoInput.click();
        });

        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.style.borderColor = 'var(--accent-color)';
            uploadZone.style.background = 'rgba(79, 124, 255, 0.1)';
        });

        uploadZone.addEventListener('dragleave', () => {
            uploadZone.style.borderColor = '';
            uploadZone.style.background = '';
        });

        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.style.borderColor = '';
            uploadZone.style.background = '';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelection(files[0]);
            }
        });

        photoInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelection(e.target.files[0]);
            }
        });

        function handleFileSelection(file) {
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/bmp', 'image/webp', 'image/svg+xml'];
            if (!allowedTypes.includes(file.type)) {
                showNotification('error', 'Erreur', 'Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF, BMP, WEBP, SVG');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                showNotification('error', 'Erreur', 'Le fichier est trop volumineux. Taille maximale: 5MB');
                return;
            }

            selectedFile = file;
            
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '50%';
                
                const modalAvatar = document.getElementById('modalAvatar');
                modalAvatar.innerHTML = '';
                modalAvatar.appendChild(img);
            };
            reader.readAsDataURL(file);

            uploadZone.querySelector('.upload-text').textContent = file.name;
            uploadZone.querySelector('.upload-subtext').textContent = 'Fichier sélectionné - Cliquez sur Confirmer';
        }

        // Intercepter le clic sur le bouton Confirmer du modal photo
        const modalConfirm = document.getElementById('modalConfirm');
        
        modalConfirm.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Bouton Confirmer cliqué');
            console.log('Fichiers:', photoInput.files);
            
            if (!photoInput.files || photoInput.files.length === 0) {
                showNotification('error', 'Erreur', 'Veuillez sélectionner une photo');
                return false;
            }
            
            const formData = new FormData(photoForm);
            
            console.log('Envoi de la photo...');
            
            fetch('profile.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Réponse reçue:', response);
                return response.json();
            })
            .then(data => {
                console.log('Données:', data);
                
                if (data.success) {
                    showNotification('success', 'Succès', data.message);
                    
                    // Mettre à jour la photo de profil principale
                    if (data.photo) {
                        const profileAvatar = document.getElementById('profileAvatar');
                        const img = document.createElement('img');
                        img.src = data.photo + '?' + new Date().getTime(); // Cache busting
                        img.style.width = '100%';
                        img.style.height = '100%';
                        img.style.objectFit = 'cover';
                        img.style.borderRadius = '50%';
                        profileAvatar.innerHTML = '';
                        profileAvatar.appendChild(img);
                    }
                    
                    closeModal();
                    
                    // Rafraîchir après 2 secondes
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showNotification('error', 'Erreur', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur complète:', error);
                showNotification('error', 'Erreur', 'Une erreur est survenue lors du téléchargement de la photo');
            });
            
            return false;
        });
        
        // Empêcher la soumission normale du formulaire photo
        photoForm.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Submit form photo intercepté');
            return false;
        });

        // Gestion de la suppression de photo
        const deletePhotoBtn = document.getElementById('deletePhotoBtn');
        const confirmDeleteModal = document.getElementById('confirmDeleteModal');
        const confirmDeleteCancel = document.getElementById('confirmDeleteCancel');
        const confirmDeleteConfirm = document.getElementById('confirmDeleteConfirm');

        // Fonction pour vérifier et afficher/masquer le bouton de suppression
        function toggleDeleteButton() {
            const profileAvatar = document.getElementById('profileAvatar');
            const hasImage = profileAvatar.querySelector('img') !== null;
            
            if (deletePhotoBtn) {
                if (hasImage) {
                    deletePhotoBtn.style.display = 'flex';
                } else {
                    deletePhotoBtn.style.display = 'none';
                }
            }
        }

        // Vérifier au chargement
        toggleDeleteButton();

        if (deletePhotoBtn) {
            deletePhotoBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                confirmDeleteModal.classList.add('active');
            });
        }

        if (confirmDeleteCancel) {
            confirmDeleteCancel.addEventListener('click', () => {
                confirmDeleteModal.classList.remove('active');
            });
        }

        // Fermer le modal en cliquant à l'extérieur
        if (confirmDeleteModal) {
            confirmDeleteModal.addEventListener('click', (e) => {
                if (e.target === confirmDeleteModal) {
                    confirmDeleteModal.classList.remove('active');
                }
            });
        }

        if (confirmDeleteConfirm) {
            confirmDeleteConfirm.addEventListener('click', () => {
                console.log('Confirmation de suppression de photo');
                
                const formData = new FormData();
                formData.append('action', 'delete_photo');
                
                fetch('profile.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    console.log('Réponse reçue:', response);
                    if (!response.ok) {
                        throw new Error('Erreur HTTP: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Données reçues:', data);
                    
                    // Fermer le modal de confirmation
                    confirmDeleteModal.classList.remove('active');
                    
                    if (data.success) {
                        showNotification('success', 'Succès', data.message);
                        
                        // Rafraîchir la page après 2 secondes
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        showNotification('error', 'Erreur', data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur complète:', error);
                    confirmDeleteModal.classList.remove('active');
                    showNotification('error', 'Erreur', 'Une erreur est survenue lors de la suppression de la photo: ' + error.message);
                });
            });
        }
    </script>
</body>
</html>