<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Connexion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./application/assets/css/index.css">
    <link rel="icon" type="image/png" href="./application/assets/images/logo.png">
</head>
<body>
    <!-- Bouton de changement de thème -->
    <div class="theme-toggle" id="themeToggle" title="Changer le thème">
        <i class="fas fa-moon" id="themeIcon"></i>
    </div>
    
    <!-- Popup mot de passe oublié -->
    <div class="popup-overlay" id="forgotPasswordPopup">
        <div class="popup-content">
            <button class="popup-close" id="closePopup">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-4">
                <div class="logo mx-auto mb-3">
                    <i class="fas fa-key"></i>
                </div>
                <h2 class="fw-bold mb-2">Mot de passe oublié ?</h2>
                <p class="text-muted-custom">Entrez votre email pour recevoir un lien de réinitialisation</p>
            </div>
            
            <form id="forgotPasswordForm">
                <div class="mb-3">
                    <label for="resetEmail" class="form-label">Email</label>
                    <input type="email" class="form-control" id="resetEmail" placeholder="professeur@ecole.fr" required>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mb-3">Envoyer le lien</button>
                
                <div class="text-center">
                    <a href="#" class="text-primary-custom" id="backToLogin">Retour à la connexion</a>
                </div>
            </form>
        </div>
    </div>
    
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <!-- Section gauche - Fonctionnalités -->
            <div class="col-lg-7 p-3 p-md-4 p-lg-5 features-section">
                <div class="mb-5">
                    <div class="d-flex align-items-center mb-3">
                        <div class="logo">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h1 class="ms-3 mb-0 fw-bold">EduPlatform</h1>
                    </div>
                    <p class="text-muted-custom fs-5">Plateforme pédagogique moderne pour l'enseignement secondaire</p>
                </div>
                
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-book-open feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Gestion des cours</h3>
                            <p class="text-muted-custom mb-0">Créez et organisez vos cours avec un éditeur riche et intuitif</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-users feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Suivi des élèves</h3>
                            <p class="text-muted-custom mb-0">Suivez la progression de vos élèves en temps réel</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-chart-bar feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Analytics avancés</h3>
                            <p class="text-muted-custom mb-0">Visualisez les performances avec des graphiques détaillés</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-graduation-cap feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Correction facilitée</h3>
                            <p class="text-muted-custom mb-0">Corrigez les devoirs rapidement avec une interface optimisée</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section droite - Formulaire de connexion -->
            <div class="col-lg-5 col-12 d-flex align-items-center justify-content-center p-3 p-md-4 p-lg-5 login-section">
                <div class="login-card w-100" style="max-width: 450px;">
                    <!-- Logo mobile uniquement -->
                    <div class="d-lg-none mb-4 text-center">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <div class="logo">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <h1 class="ms-3 mb-0 fw-bold fs-3">EduPlatform</h1>
                        </div>
                    </div>
                    
                    <h2 class="fw-bold mb-2">Connexion</h2>
                    <p class="text-muted-custom mb-4">Connectez-vous à votre espace professeur ou élève</p>
                    
                    <form methode="post" action="./application/config/login.php">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="votre.email@ecole.fr" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                                <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end mb-4">
                            <a href="#" class="text-primary-custom" id="forgotPasswordLink">Mot de passe oublié ?</a>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">Se connecter</button>
                        
                        <div class="text-center">
                            <span class="text-muted-custom">Vous n'avez pas de compte ? </span>
                            <a href="./application/register.php" class="text-primary-custom">Créer un compte</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="./application/assets/javascript/index.js"></script>
</body>
</html>