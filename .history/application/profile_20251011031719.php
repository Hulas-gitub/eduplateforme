<?php
// Inclure la configuration et les fonctions d'authentification
require_once __DIR__ . './config/cheksession.php';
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
            
            $response = ['success' => true, 'message' => 'Mot de passe modifié avec succès'];
            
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
  
</head>
<body>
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
            <div class="profile-photo-card">
                <h3>Photo de profil</h3>
                <div class="photo-wrapper">
                    <div class="profile-avatar" id="profileAvatar">JM</div>
                    <button class="change-photo-btn" id="changePhotoBtn">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
            </div>

            <div class="profile-info-card">
                <div class="card-header-custom">
                    <h3>Informations personnelles</h3>
                    <button class="edit-btn" id="editBtn">
                        <i class="fas fa-edit"></i>
                        Modifier
                    </button>
                </div>
                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 20px;">Modifiez vos informations de profil</p>
                
                <form id="profileForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" value="Martin" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" value="Jean" disabled>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" value="jean.martin@graxel.com" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" id="telephone" value="+33 6 12 34 56 78" disabled>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date de naissance</label>
                            <input type="date" class="form-control" id="date_naissance" value="2005-05-15" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Sexe</label>
                            <select class="form-control" id="sexe" disabled>
                                <option value="M" selected>Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date d'inscription</label>
                        <input type="text" class="form-control" id="date_inscription" value="15/01/2024" disabled>
                    </div>

                    <button type="submit" class="save-btn" id="saveBtn" style="display: none;">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>

        <div style="margin-top: 30px;">
            <div class="profile-info-card">
                <div class="card-header-custom">
                    <h3>Sécurité du compte</h3>
                    <i class="fas fa-shield-alt" style="color: var(--accent-color); font-size: 20px;"></i>
                </div>
                <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 20px;">Modifiez votre mot de passe pour sécuriser votre compte</p>
                
                <form id="passwordForm">
                    <div class="form-group">
                        <label class="form-label">Mot de passe actuel</label>
                        <div style="position: relative;">
                            <input type="password" class="form-control" id="current_password" placeholder="Entrez votre mot de passe actuel">
                            <i class="fas fa-eye toggle-password" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);" data-target="current_password"></i>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nouveau mot de passe</label>
                            <div style="position: relative;">
                                <input type="password" class="form-control" id="new_password" placeholder="Minimum 8 caractères">
                                <i class="fas fa-eye toggle-password" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);" data-target="new_password"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirmer le mot de passe</label>
                            <div style="position: relative;">
                                <input type="password" class="form-control" id="confirm_password" placeholder="Répétez le mot de passe">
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

    <div class="photo-modal" id="photoModal">
        <div class="photo-modal-content">
            <div class="modal-header-custom">
                <h3>Changer la photo de profil</h3>
                <i class="fas fa-times modal-close" id="modalClose"></i>
            </div>

            <div class="current-photo">
                <div class="profile-avatar" id="modalAvatar">JM</div>
            </div>

            <div class="upload-zone" id="uploadZone">
                <div class="upload-icon">
                    <i class="fas fa-cloud-upload-alt"></i>
                </div>
                <div class="upload-text">Cliquez pour téléverser</div>
                <div class="upload-subtext">ou glissez-déposez votre image</div>
                <div class="upload-subtext" style="margin-top: 8px;">JPG, PNG, GIF, BMP, WEBP, SVG (Max 5MB)</div>
                <input type="file" id="photoInput" accept="image/jpeg,image/png,image/gif,image/bmp,image/webp,image/svg+xml" style="display: none;">
            </div>

            <div class="modal-actions">
                <button class="modal-btn modal-btn-cancel" id="modalCancel">Annuler</button>
                <button class="modal-btn modal-btn-confirm" id="modalConfirm">Confirmer</button>
            </div>
        </div>
    </div>

    <script>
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

        // NAVIGATION INTELLIGENTE - CORRIGÉE
        const backBtn = document.getElementById('backBtn');
        
        backBtn.addEventListener('click', function() {
            // Récupérer le referrer (page précédente)
            const referrer = document.referrer;
            
            // Si on a un referrer et qu'il provient du même domaine
            if (referrer && referrer.includes(window.location.hostname)) {
                // Extraire le nom du fichier HTML depuis le referrer
                const referrerFileName = referrer.split('/').pop().split('?')[0];
                
                // Liste des pages valides de professeur
                const profPages = [
                    'tableau-de-bord-prof.html',
                    'cours-prof.html',
                    'classe-prof.html',
                    'emploi-du-temps-prof.html',
                    'devoir-prof.html',
                    'notification-prof.html'
                ];
                
                // Liste des pages valides d'élève
                const elevePages = [
                    'tableau-de-bord-eleve.html',
                    'cours-eleve.html',
                    'devoirs-eleve.html',
                    'emploi-du-temps-eleve.html'
                ];
                
                // Vérifier si le referrer est une page prof
                if (profPages.includes(referrerFileName)) {
                    window.location.href = referrerFileName;
                }
                // Vérifier si le referrer est une page élève
                else if (elevePages.includes(referrerFileName)) {
                    window.location.href = referrerFileName;
                }
                // Si le referrer existe mais n'est pas reconnu, utiliser history.back()
                else {
                    window.history.back();
                }
            } 
            // Si pas de referrer, essayer history.back()
            else if (window.history.length > 1) {
                window.history.back();
            }
            // En dernier recours, aller au tableau de bord élève
            else {
                window.location.href = 'tableau-de-bord-eleve.html';
            }
        });

        // Gestion du mode édition
        const editBtn = document.getElementById('editBtn');
        const saveBtn = document.getElementById('saveBtn');
        const formInputs = document.querySelectorAll('#profileForm input:not(#date_inscription), #profileForm select');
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

        // Sauvegarde du formulaire
        document.getElementById('profileForm').addEventListener('submit', (e) => {
            e.preventDefault();
            
            const formData = {
                nom: document.getElementById('nom').value,
                prenom: document.getElementById('prenom').value,
                email: document.getElementById('email').value,
                telephone: document.getElementById('telephone').value,
                date_naissance: document.getElementById('date_naissance').value,
                sexe: document.getElementById('sexe').value
            };

            console.log('Données du formulaire:', formData);
            alert('Profil mis à jour avec succès !');
            
            formInputs.forEach(input => {
                input.disabled = true;
            });
            editBtn.innerHTML = '<i class="fas fa-edit"></i> Modifier';
            saveBtn.style.display = 'none';
            isEditMode = false;
        });

        // Gestion du modal de changement de photo
        const changePhotoBtn = document.getElementById('changePhotoBtn');
        const photoModal = document.getElementById('photoModal');
        const modalClose = document.getElementById('modalClose');
        const modalCancel = document.getElementById('modalCancel');
        const modalConfirm = document.getElementById('modalConfirm');
        const uploadZone = document.getElementById('uploadZone');
        const photoInput = document.getElementById('photoInput');

        let selectedFile = null;

        changePhotoBtn.addEventListener('click', () => {
            photoModal.classList.add('active');
        });

        const closeModal = () => {
            photoModal.classList.remove('active');
            selectedFile = null;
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
                alert('Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF, BMP, WEBP, SVG');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                alert('Le fichier est trop volumineux. Taille maximale: 5MB');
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

        modalConfirm.addEventListener('click', () => {
            if (!selectedFile) {
                alert('Veuillez sélectionner une photo');
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '50%';
                
                const profileAvatar = document.getElementById('profileAvatar');
                profileAvatar.innerHTML = '';
                profileAvatar.appendChild(img);
            };
            reader.readAsDataURL(selectedFile);

            closeModal();
            alert('Photo de profil mise à jour avec succès !');
        });

        // Gestion du formulaire de changement de mot de passe
        const passwordForm = document.getElementById('passwordForm');
        const newPasswordInput = document.getElementById('new_password');
        const passwordStrength = document.getElementById('passwordStrength');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');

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

        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (!currentPassword) {
                alert('Veuillez entrer votre mot de passe actuel');
                return;
            }
            
            if (!newPassword) {
                alert('Veuillez entrer un nouveau mot de passe');
                return;
            }
            
            if (newPassword.length < 8) {
                alert('Le mot de passe doit contenir au moins 8 caractères');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                alert('Les mots de passe ne correspondent pas');
                return;
            }
            
            if (currentPassword === newPassword) {
                alert('Le nouveau mot de passe doit être différent de l\'ancien');
                return;
            }
            
            console.log('Changement de mot de passe');
            alert('Mot de passe modifié avec succès !');
            
            passwordForm.reset();
            passwordStrength.style.display = 'none';
            
            document.querySelectorAll('.toggle-password').forEach(icon => {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                const targetId = icon.getAttribute('data-target');
                document.getElementById(targetId).type = 'password';
            });
        });
    </script>
</body>
</html>