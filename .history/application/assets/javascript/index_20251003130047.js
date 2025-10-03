// Gestion du thème clair/sombre
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const body = document.body;

// Charger le thème sauvegardé ou utiliser le thème sombre par défaut
const currentTheme = sessionStorage.getItem('theme') || 'dark';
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
        sessionStorage.setItem('theme', 'light');
    } else {
        themeIcon.classList.remove('fa-sun');
        themeIcon.classList.add('fa-moon');
        sessionStorage.setItem('theme', 'dark');
    }
});

// Toggle password visibility
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');

togglePassword.addEventListener('click', function() {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

// Fonction pour créer et afficher un popup de notification
function showNotificationPopup(message, isSuccess) {
    // Créer le popup s'il n'existe pas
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
                <h3 class="fw-bold mb-2" id="notificationTitle">Succès</h3>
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
        title.textContent = 'Connexion réussie !';
        btn.textContent = 'Accéder au tableau de bord';
    } else {
        icon.className = 'fas fa-times-circle';
        icon.style.color = '#ef4444';
        title.textContent = 'Erreur de connexion';
        btn.textContent = 'Réessayer';
    }
    
    messageEl.textContent = message;
    popup.classList.add('active');
    
    return new Promise((resolve) => {
        btn.onclick = function() {
            popup.classList.remove('active');
            resolve(isSuccess);
        };
    });
}

// Form submission avec simulation de connexion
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
    
    // Désactiver le bouton pendant la vérification
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Connexion...';
    
    // Simulation d'un délai de connexion (API call)
    await new Promise(resolve => setTimeout(resolve, 1500));
    
    // Simulation de vérification des identifiants
    // Comptes de démonstration
    const validCredentials = [
        { email: 'jean.martin@graxel.com', password: 'password123' },
        { email: 'professeur@ecole.fr', password: 'demo123' },
        { email: 'test@eduplatform.com', password: 'test2024' }
    ];
    
    const isValidUser = validCredentials.some(
        cred => cred.email === email && cred.password === password
    );
    
    // Réactiver le bouton
    submitBtn.disabled = false;
    submitBtn.innerHTML = originalText;
    
    if (isValidUser) {
        // Succès - Sauvegarder les infos de session
        sessionStorage.setItem('userEmail', email);
        sessionStorage.setItem('isLoggedIn', 'true');
        sessionStorage.setItem('loginTime', new Date().toISOString());
        
        const success = await showNotificationPopup(
            `Bienvenue ! Vous allez être redirigé vers votre tableau de bord.`,
            true
        );
        
        if (success) {
            // Redirection vers le tableau de bord
            window.location.href = './application/tableau-de-bord-eleve.html';
        }
    } else {
        // Échec
        await showNotificationPopup(
            'Email ou mot de passe incorrect. Veuillez réessayer.',
            false
        );
        
        // Réinitialiser le champ mot de passe
        document.getElementById('password').value = '';
        document.getElementById('password').focus();
    }
});

// Animation au chargement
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

// Gestion du popup mot de passe oublié
const forgotPasswordLink = document.getElementById('forgotPasswordLink');
const forgotPasswordPopup = document.getElementById('forgotPasswordPopup');
const closePopup = document.getElementById('closePopup');
const backToLogin = document.getElementById('backToLogin');
const forgotPasswordForm = document.getElementById('forgotPasswordForm');

// Ouvrir le popup
forgotPasswordLink.addEventListener('click', function(e) {
    e.preventDefault();
    forgotPasswordPopup.classList.add('active');
});

// Fermer le popup avec le bouton X
closePopup.addEventListener('click', function() {
    forgotPasswordPopup.classList.remove('active');
});

// Fermer le popup avec "Retour à la connexion"
backToLogin.addEventListener('click', function(e) {
    e.preventDefault();
    forgotPasswordPopup.classList.remove('active');
});

// Fermer le popup en cliquant sur l'overlay
forgotPasswordPopup.addEventListener('click', function(e) {
    if (e.target === forgotPasswordPopup) {
        forgotPasswordPopup.classList.remove('active');
    }
});

// Soumettre le formulaire de réinitialisation
forgotPasswordForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    const resetEmail = document.getElementById('resetEmail').value.trim();
    
    if (resetEmail) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi...';
        
        // Simulation d'envoi
        await new Promise(resolve => setTimeout(resolve, 1500));
        
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        await showNotificationPopup(
            `Un lien de réinitialisation a été envoyé à ${resetEmail}`,
            true
        );
        
        forgotPasswordPopup.classList.remove('active');
        forgotPasswordForm.reset();
    }
});

// Fermer le popup avec la touche Échap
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

// Afficher les identifiants de démonstration au survol du champ email
document.getElementById('email').addEventListener('focus', function() {
    if (!document.getElementById('demoHint')) {
        const hint = document.createElement('div');
        hint.id = 'demoHint';
        hint.className = 'demo-section';
        hint.style.marginTop = '10px';
        hint.innerHTML = `
            <div style="font-size: 0.75rem; color: var(--text-muted);">
                <strong>Comptes de démonstration :</strong><br>
                📧 jean.martin@graxel.com | 🔑 password123<br>
                📧 professeur@ecole.fr | 🔑 demo123
            </div>
        `;
        this.parentElement.appendChild(hint);
        
        setTimeout(() => {
            hint.style.opacity = '1';
        }, 100);
    }
});