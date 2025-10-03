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
    
    // Form submission
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        
        // Simulation de connexion
        if (email && password) {
            alert('Connexion réussie!\nEmail: ' + email);
            // Ici vous pouvez ajouter votre logique de connexion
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
        console.log('Popup ouvert'); // Pour déboguer
    });
    
    // Fermer le popup avec le bouton X
    closePopup.addEventListener('click', function() {
        forgotPasswordPopup.classList.remove('active');
        console.log('Popup fermé'); // Pour déboguer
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
        const resetEmail = document.getElementById('resetEmail').value;
        
        if (resetEmail) {
            alert('Un lien de réinitialisation a été envoyé à:\n' + resetEmail);
            forgotPasswordPopup.classList.remove('active');
            forgotPasswordForm.reset();
        }
    });
    
    // Fermer le popup avec la touche Échap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && forgotPasswordPopup.classList.contains('active')) {
            forgotPasswordPopup.classList.remove('active');
        }
    });
