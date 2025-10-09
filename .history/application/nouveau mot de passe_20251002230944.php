<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Nouveau Mot de Passe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="assets/css/new-password.css">
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body>
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <!-- Formulaire centré -->
            <div class="col-12 d-flex align-items-center justify-content-center p-3 p-md-4 p-lg-5">
                <div class="login-card w-100" style="max-width: 500px;">
                    <!-- Bouton de changement de thème -->
                    <div class="theme-toggle" id="themeToggle" title="Changer le thème">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </div>
                    
                    <!-- Logo et titre -->
                    <div class="mb-4 text-center">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                             <div class="logo">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h1 class="ms-3 mb-0 fw-bold">EduPlatform</h1>
                    </div>
                    </div>
                    
                    <div class="text-center mb-4">
                        <div class="logo mx-auto mb-3">
                            <i class="fas fa-key"></i>
                        </div>
                        <h2 class="fw-bold mb-2">Nouveau mot de passe</h2>
                        <p class="text-muted-custom mb-0">Créez un mot de passe sécurisé pour votre compte</p>
                    </div>
                    
                    <form id="resetPasswordForm">
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">Nouveau mot de passe</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" id="newPassword" placeholder="••••••••" required>
                                <i class="fas fa-eye password-toggle" id="toggleNewPassword"></i>
                            </div>
                            
                            <!-- Barre de force -->
                            <div class="strength-bar">
                                <div class="strength-bar-fill" id="strengthBar"></div>
                            </div>
                            <div class="strength-text" id="strengthText"></div>
                            
                            <!-- Critères de validation -->
                            <div class="criteria-list">
                                <div class="criteria-item criteria-invalid" id="criteriaLength">
                                    <i class="fas fa-times"></i>
                                    <span>Au moins 8 caractères</span>
                                </div>
                                <div class="criteria-item criteria-invalid" id="criteriaUppercase">
                                    <i class="fas fa-times"></i>
                                    <span>Au moins une lettre majuscule</span>
                                </div>
                                <div class="criteria-item criteria-invalid" id="criteriaLowercase">
                                    <i class="fas fa-times"></i>
                                    <span>Au moins une lettre minuscule</span>
                                </div>
                                <div class="criteria-item criteria-invalid" id="criteriaNumber">
                                    <i class="fas fa-times"></i>
                                    <span>Au moins un chiffre</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirmPassword" class="form-label">Confirmer le mot de passe</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" id="confirmPassword" placeholder="••••••••" required>
                                <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
                            </div>
                            <div class="match-message" id="matchMessage"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3" id="submitBtn" disabled>Réinitialiser le mot de passe</button>
                        
                        <div class="text-center">
                            <a href="../index.html"text-primary-custom" >Retour à la connexion</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/javascript/nouveau mot de passe.js"></script>
</body>
</html>