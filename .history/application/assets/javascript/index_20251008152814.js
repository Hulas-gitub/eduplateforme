// Gestion du thème clair/sombre
const themeToggle = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const body = document.body;

const currentTheme = sessionStorage.getItem('theme') || 'dark';
if (currentTheme === 'light') {
    body.classList.add('light-mode');
    themeIcon.classList.remove('fa-moon');
    themeIcon.classList.add('fa-sun');
}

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

// Fonction pour afficher un popup personnalisé
function showPopup(message, isSuccess, redirectUrl = null) {
    // Créer l'overlay
    const overlay = document.createElement('div');
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
        animation: fadeIn 0.3s ease;
    `;
    
    // Créer le popup
    const popup = document.createElement('div');
    popup.style.cssText = `
        background: ${isSuccess ? '#10b981' : '#ef4444'};
        color: white;
        padding: 30px 40px;
        border-radius: 15px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        text-align: center;
        max-width: 400px;
        animation: slideDown 0.3s ease;
    `;
    
    // Ajouter l'icône
    const icon = document.createElement('div');
    icon.innerHTML = isSuccess 
        ? '<i class="fas fa-check-circle" style="font-size: 50px; margin-bottom: 15px;"></i>'
        : '<i class="fas fa-times-circle" style="font-size: 50px; margin-bottom: 15px;"></i>';
    
    // Ajouter le message
    const messageElement = document.createElement('p');
    messageElement.style.cssText = 'font-size: 16px; margin: 0; line-height: 1.5;';
    messageElement.textContent = message;
    
    popup.appendChild(icon);
    popup.appendChild(messageElement);
    overlay.appendChild(popup);
    document.body.appendChild(overlay);
    
    // Ajouter les animations CSS
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    
    // Fermer après 2.5 secondes et rediriger si succès
    setTimeout(() => {
        overlay.style.animation = 'fadeIn 0.3s ease reverse';
        setTimeout(() => {
            document.body.removeChild(overlay);
            if (isSuccess && redirectUrl) {
                // Redirection vers la page appropriée
                window.location.href = redirectUrl;
            }
        }, 300);
    }, 2500);
}

// Form submission pour la connexion
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    // Validation côté client
    if (!email || !password) {
        showPopup('Veuillez remplir tous les champs', false);
        return;
    }
    
    // Validation de l'email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showPopup('Veuillez entrer une adresse email valide', false);
        return;
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion en cours...';
    
    // Créer FormData pour envoyer les données
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    
    // Envoyer les données au serveur via AJAX
    fetch('./application/config/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur réseau');
        }
        return response.json();
    })
    .then(data => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        if (data.success) {
            // Stocker les informations dans sessionStorage pour un usage client
            sessionStorage.setItem('userEmail', email);
            sessionStorage.setItem('isLoggedIn', 'true');
            sessionStorage.setItem('loginTime', new Date().toISOString());
            sessionStorage.setItem('userType', data.user_type);
            sessionStorage.setItem('userId', data.user_id);
            
            // Afficher le popup avec redirection automatique
            showPopup(data.message, true, data.redirect);
        } else {
            showPopup(data.message, false);
        }
    })
    .catch(error => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        console.error('Erreur:', error);
        showPopup('Une erreur est survenue lors de la connexion. Veuillez réessayer.', false);
    });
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
forgotPasswordForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const resetEmail = document.getElementById('resetEmail').value.trim();
    
    if (resetEmail) {// Form submission pour la connexion
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    // Validation côté client
    if (!email || !password) {
        showPopup('Veuillez remplir tous les champs', false);
        return;
    }
    
    // Validation de l'email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showPopup('Veuillez entrer une adresse email valide', false);
        return;
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion en cours...';
    
    // Créer FormData pour envoyer les données
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    
    // Envoyer les données au serveur via AJAX
    fetch('./application/config/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur réseau');
        }
        return response.json();
    })
    .then(data => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        if (data.success) {
            // Stocker les informations dans sessionStorage pour un usage client
            sessionStorage.setItem('userEmail', email);
            sessionStorage.setItem('isLoggedIn', 'true');
            sessionStorage.setItem('loginTime', new Date().toISOString());
            sessionStorage.setItem('userType', data.user_type);
            sessionStorage.setItem('userId', data.user_id);
            
            // Afficher le popup de succès avec redirection automatique
            showPopup(data.message, true, data.redirect_url);
        } else {
            showPopup(data.message, false);
        }
    })
    .catch(error => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        console.error('Erreur:', error);
        showPopup('Une erreur est survenue lors de la connexion. Veuillez réessayer.', false);
    });
});
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi...';
        
        // Envoyer la demande de réinitialisation au serveur
        const formData = new FormData();
        formData.append('email', resetEmail);
        
        fetch('./application/config/forgot_password.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            
            if (data.success) {
                showPopup(data.message, true);
            } else {
                showPopup(data.message, false);
            }
            
            forgotPasswordPopup.classList.remove('active');
            forgotPasswordForm.reset();
        })
        .catch(error => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            showPopup('Erreur lors de l\'envoi du lien de réinitialisation', false);
        });
    }
});
// Form submission pour la connexion
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    // Validation côté client
    if (!email || !password) {
        showPopup('Veuillez remplir tous les champs', false);
        return;
    }
    
    // Validation de l'email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showPopup('Veuillez entrer une adresse email valide', false);
        return;
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion en cours...';
    
    // Créer FormData pour envoyer les données
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    
    // Envoyer les données au serveur via AJAX
    fetch('./application/config/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur réseau');
        }
        return response.json();
    })
    .then(data => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        if (data.success) {
            // Stocker les informations dans sessionStorage pour un usage client
            sessionStorage.setItem('userEmail', email);
            sessionStorage.setItem('isLoggedIn', 'true');
            sessionStorage.setItem('loginTime', new Date().toISOString());
            sessionStorage.setItem('userType', data.user_type);
            sessionStorage.setItem('userId', data.user_id);
            
            // Afficher le popup de succès avec redirection automatique
            showPopup(data.message, true, data.redirect_url);
        } else {
            showPopup(data.message, false);
        }
    })
    .catch(error => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        console.error('Erreur:', error);
        showPopup('Une erreur est survenue lors de la connexion. Veuillez réessayer.', false);
    });
});
// Fermer les popups avec la touche Échap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (forgotPasswordPopup.classList.contains('active')) {
            forgotPasswordPopup.classList.remove('active');
        }
    }
});