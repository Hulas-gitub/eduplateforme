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
                                        
                    <form id="loginForm">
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
<script>
// Gestion du thème clair/sombre (INCHANGÉ)
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const body = document.body;

// Charger le thème sauvegardé ou utiliser le thème sombre par défaut
const currentTheme = localStorage.getItem('theme') || 'dark';
if (currentTheme === 'light') {
    body.classList.add('light-mode');
    themeIcon.classList.remove('fa-moon');
    themeIcon.classList.add('fa-sun');
}

// Basculer entre les thèmes
themeToggle.addEventListener('click', function() {
    body.classList.toggle('light-mode');
    
    if (body.classList.contains('light-mode')) {
        themeIcon.classList.remove('fa-moon');
        themeIcon.classList.add('fa-sun');
        localStorage.setItem('theme', 'light');
    } else {
        themeIcon.classList.remove('fa-sun');
        themeIcon.classList.add('fa-moon');
        localStorage.setItem('theme', 'dark');
    }
});

// Toggle password visibility (INCHANGÉ)
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');

togglePassword.addEventListener('click', function() {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

// ⭐ MISE À JOUR : Fonction pour créer et afficher un popup de notification (ajout du paramètre titleText)
function showNotificationPopup(message, isSuccess, titleText = 'Succès') {
    let popup = document.getElementById('loginNotificationPopup');
    if (!popup) {
        popup = document.createElement('div');
        popup.id = 'loginNotificationPopup';
        popup.className = 'popup-overlay';
        popup.innerHTML = `
            <div class="popup-content" style="max-width: 400px; text-align: center;">
                <div class="notification-icon mb-3" id="notificationIcon">
                    <i class="fas fa-check-circle" style="font-size: 4rem;"></i>
                </div>
                <h3 class="fw-bold mb-2" id="notificationTitle"></h3>
                <p class="text-muted-custom mb-4" id="notificationMessage"></p>
                <button class="btn btn-primary w-100" id="notificationBtn">Continuer</button>
            </div>
        `;
        document.body.appendChild(popup);
    }
    
    const icon = popup.querySelector('#notificationIcon i');
    const title = popup.querySelector('#notificationTitle');
    const messageEl = popup.querySelector('#notificationMessage');
    const btn = popup.querySelector('#notificationBtn');
    
    if (isSuccess) {
        icon.className = 'fas fa-check-circle';
        icon.style.color = '#10b981';
        title.textContent = titleText; // Utilise le titre dynamique
        btn.textContent = 'Redirection en cours...'; // Texte pour succès
        btn.disabled = true; // Désactive le bouton pour la redirection auto
    } else {
        icon.className = 'fas fa-times-circle';
        icon.style.color = '#ef4444';
        title.textContent = 'Erreur';
        btn.textContent = 'Réessayer';
        btn.disabled = false;
    }
    
    messageEl.textContent = message;
    popup.classList.add('active');
    
    return new Promise((resolve) => {
        if (!isSuccess) {
            btn.onclick = function() {
                popup.classList.remove('active');
                resolve(false);
            };
        } else {
            // Résoudre immédiatement pour les succès (la redirection sera gérée par l'appelant)
            resolve(true);
        }
    });
}

// Form submission avec AJAX (INCHANGÉ pour la connexion)
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    // Validation basique
    if (!email || !password) {
        await showNotificationPopup('Veuillez remplir tous les champs', false);
        return;
    }
    
    // Validation de l'email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        await showNotificationPopup('Veuillez entrer une adresse email valide', false);
        return;
    }
    
    // Désactiver le bouton pendant la connexion
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Connexion...';
    
    try {
        // Créer FormData pour envoyer les données
        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);
        
        // Envoyer les données au serveur via AJAX
        const response = await fetch('./application/config/login.php', {
            method: 'POST',
            body: formData
        });
        
        // Vérifier si la réponse est ok
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        
        // Récupérer la réponse JSON
        const data = await response.json();
        
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            // Succès - Sauvegarder les infos de session
            localStorage.setItem('userEmail', email);
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userType', data.user_type);
            localStorage.setItem('userId', data.user_id);
            localStorage.setItem('loginTime', new Date().toISOString());
            
            // Afficher le popup de succès
            await showNotificationPopup(data.message, true, 'Connexion réussie !');
            
            // Redirection automatique après 2 secondes
            setTimeout(() => {
                if (data.user_type === 'eleve') {
                    window.location.href = './application/tableau-de-bord-eleve.php';
                } else if (data.user_type === 'professeur') {
                    window.location.href = './application/tableau-de-bord-prof.php';
                } else {
                    window.location.href = './application/';
                }
            }, 2000);
        } else {
            // Erreur - Afficher le message d'erreur
            await showNotificationPopup(data.message, false);
        }
        
    } catch (error) {
        console.error('Erreur lors de la connexion:', error);
        
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        await showNotificationPopup('Une erreur est survenue lors de la connexion. Veuillez vérifier votre connexion internet et réessayer.', false);
    }
});

// Animation au chargement (INCHANGÉ)
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.feature-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});

// Gestion du popup mot de passe oublié (INCHANGÉ)
const forgotPasswordLink = document.getElementById('forgotPasswordLink');
const forgotPasswordPopup = document.getElementById('forgotPasswordPopup');
const closePopup = document.getElementById('closePopup');
const backToLogin = document.getElementById('backToLogin');
const forgotPasswordForm = document.getElementById('forgotPasswordForm');

forgotPasswordLink.addEventListener('click', function(e) {
    e.preventDefault();
    forgotPasswordPopup.classList.add('active');
});

closePopup.addEventListener('click', function() {
    forgotPasswordPopup.classList.remove('active');
});

backToLogin.addEventListener('click', function(e) {
    e.preventDefault();
    forgotPasswordPopup.classList.remove('active');
});

forgotPasswordPopup.addEventListener('click', function(e) {
    if (e.target === forgotPasswordPopup) {
        forgotPasswordPopup.classList.remove('active');
    }
});

// ⭐ PARTIE CRUCIALE MISE À JOUR : Traitement du formulaire mot de passe oublié avec succès et redirection ⭐
forgotPasswordForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    const resetEmail = document.getElementById('resetEmail').value.trim();
    
    // Validation de l'email (INCHANGÉE)
    if (!resetEmail) {
        await showNotificationPopup('Veuillez entrer votre adresse email', false);
        return;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(resetEmail)) {
        await showNotificationPopup('Veuillez entrer une adresse email valide', false);
        return;
    }
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Vérification de l\'email...';
    
    try {
        // Créer FormData pour envoyer les données
        const formData = new FormData();
        formData.append('email', resetEmail);
        
        // Envoyer la requête au serveur
        const response = await fetch('./application/config/forgot-password.php', {
            method: 'POST',
            body: formData
        });
        
        // Vérifier si la réponse est ok
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        
        // Récupérer la réponse JSON
        const data = await response.json();
        
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        // Fermer le popup de mot de passe oublié
        forgotPasswordPopup.classList.remove('active');

        if (data.success && data.user_id && data.user_type) {
            // 1. Afficher le popup de notification de succès avec un titre spécifique
            await showNotificationPopup('Votre email a été vérifié. Vous allez être redirigé(e) pour créer un nouveau mot de passe.', true, 'Email trouvé !');
            
            // 2. Redirection automatique après 2 secondes (2000 ms)
            setTimeout(() => {
                const user_id = data.user_id;
                const user_type = data.user_type;

                // Redirection vers nouveau-mot-de-passe.php (sans tiret)
                window.location.href = `./application/nouveau mot de passe.php?id=${user_id}&type=${user_type}`;
            }, 2000); 
            
            // Réinitialiser le formulaire
            forgotPasswordForm.reset();
            
        } else {
            // L'email n'a pas été trouvé ou erreur
            await showNotificationPopup(data.message || 'Aucun compte actif trouvé avec cette adresse email.', false);
        }
        
    } catch (error) {
        console.error('Erreur lors de l\'envoi:', error);
        
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        // Fermer le premier popup si ouvert avant d'afficher l'erreur
        forgotPasswordPopup.classList.remove('active'); 
        await showNotificationPopup('Une erreur est survenue lors du traitement. Veuillez réessayer.', false);
    }
});

// Fermer les popups avec la touche Échap (INCHANGÉ)
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (forgotPasswordPopup.classList.contains('active')) {
            forgotPasswordPopup.classList.remove('active');
        }
        const loginNotificationPopup = document.getElementById('loginNotificationPopup');
        if (loginNotificationPopup && loginNotificationPopup.classList.contains('active')) {
            loginNotificationPopup.classList.remove('active');
        }
    }
});
</script>
</body>
</html>