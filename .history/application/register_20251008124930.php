<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Inscription</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/register.css">
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body>
    <!-- Bouton de changement de thème -->
    <div class="theme-toggle" id="themeToggle" title="Changer le thème">
        <i class="fas fa-moon" id="themeIcon"></i>
    </div>
    
    <div class="container-fluid px-0">
        <div class="row g-0">
            <!-- Section gauche - Fonctionnalités -->
            <div class="col-lg-7 col-12 p-3 p-md-4 p-lg-5 features-section">
                <div class="mb-5">
                    <div class="d-flex align-items-center mb-3">
                        <div class="logo">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h1 class="ms-3 mb-0 fw-bold">EduPlatform</h1>
                    </div>
                    <p class="text-muted-custom fs-5">Rejoignez notre communauté d'apprentissage</p>
                </div>
                
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-book-reader feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Cours interactifs</h3>
                            <p class="text-muted-custom mb-0">Accédez à des cours complets et interactifs adaptés à votre niveau</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-trophy feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Suivi de progression</h3>
                            <p class="text-muted-custom mb-0">Visualisez vos progrès et atteignez vos objectifs</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-comments feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Communication directe</h3>
                            <p class="text-muted-custom mb-0">Échangez facilement avec vos enseignants</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="feature-card">
                            <i class="fas fa-mobile-alt feature-icon"></i>
                            <h3 class="h5 fw-bold mb-3">Accès mobile</h3>
                            <p class="text-muted-custom mb-0">Apprenez n'importe où, n'importe quand depuis votre appareil</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section droite - Formulaire d'inscription -->
            <div class="col-lg-5 col-12 d-flex align-items-center justify-content-center p-3 p-md-4 p-lg-5 register-section">
                <div class="register-card w-100" style="max-width: 500px;">
                    <!-- Logo mobile uniquement -->
                    <div class="d-lg-none mb-4 text-center">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <div class="logo">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <h1 class="ms-3 mb-0 fw-bold fs-3">EduPlatform</h1>
                        </div>
                    </div>
                    
                    <h2 class="fw-bold mb-2">Inscription Élève</h2>
                    <p class="text-muted-custom mb-4">Créez votre compte pour commencer</p>
                    
                    <form id="registerForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nom_eleve" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="nom_eleve" name="nom_eleve" placeholder="Dupont" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="prenom_eleve" class="form-label">Prénom *</label>
                                <input type="text" class="form-control" id="prenom_eleve" name="prenom_eleve" placeholder="Jean" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email_eleve" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email_eleve" name="email_eleve" placeholder="jean.dupont@email.fr" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="telephone" class="form-label">Téléphone *</label>
                            <input type="tel" class="form-control" id="telephone" name="telephone" placeholder="06 12 34 56 78" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="date_naissance" class="form-label">Date de naissance *</label>
                                <input type="date" class="form-control" id="date_naissance" name="date_naissance" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="niveau_etude" class="form-label">Niveau d'étude *</label>
                                <select class="form-select" id="niveau_etude" name="niveau_etude" required>
                                    <option value="">Sélectionner</option>
                                    <option value="2nde S">2nde S</option>
                                    <option value="2nde LE">2nde LE</option>
                                    <option value="2nde STT">2nde STT</option>
                                    <option value="2nde STI">2nde STI</option>
                                    <option value="1ère S">1ère S</option>
                                    <option value="1ère F1">1ère F1</option>
                                    <option value="1ère F2">1ère F2</option>
                                    <option value="1ère F4">1ère F4</option>
                                    <option value="1ère E">1ère E</option>
                                    <option value="1ère F1D">1ère F1D</option>
                                    <option value="1ère A1">1ère A1</option>
                                    <option value="1ère B">1ère B</option>
                                    <option value="1ère A2">1ère A2</option>
                                    <option value="Tle ACA">Tle ACA</option>
                                    <option value="Tle ACC">Tle ACC</option>
                                    <option value="Tle CG">Tle CG</option>
                                    <option value="Tle E">Tle E</option>
                                    <option value="Tle D">Tle D</option>
                                    <option value="Tle C">Tle C</option>
                                    <option value="Tle A1">Tle A1</option>
                                    <option value="Tle A2">Tle A2</option>
                                    <option value="Tle B">Tle B</option>
                                    <option value="Tle F1">Tle F1</option>
                                    <option value="Tle F2">Tle F2</option>
                                    <option value="Tle F3">Tle F3</option>
                                    <option value="Tle F4">Tle F4</option>
                                    <option value="Tle MI">Tle MI</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label d-block">Sexe *</label>
                            <div class="d-flex gap-4 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sexe" id="sexeM" value="M" required>
                                    <label class="form-check-label" for="sexeM">
                                        Masculin
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sexe" id="sexeF" value="F" required>
                                    <label class="form-check-label" for="sexeF">
                                        Féminin
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="mot_de_passe" class="form-label">Mot de passe *</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="••••••••" required>
                                <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirmer le mot de passe *</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="••••••••" required>
                                <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">Créer mon compte</button>
                        
                        <div class="text-center">
                            <span class="text-muted-custom">Vous avez déjà un compte ? </span>
                            <a href="../index.html" class="text-primary-custom">Se connecter</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/javascript/register.js"></script>
    <script></script>
</body>
</html>