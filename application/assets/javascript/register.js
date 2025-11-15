// ==========================================
// 🎯 DÉTECTION AUTOMATIQUE DU CHEMIN DE BASE
// ==========================================
function getBasePath() {
    // Récupérer le chemin complet de la page actuelle
    const path = window.location.pathname;
    
    // Extraire le répertoire (enlever le fichier .php)
    const directory = path.substring(0, path.lastIndexOf('/'));
    
    console.log('📍 Chemin actuel:', path);
    console.log('📁 Répertoire détecté:', directory);
    
    return directory;
}

const BASE_PATH = getBasePath();
console.log('✅ BASE_PATH final:', BASE_PATH);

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
const passwordInput = document.getElementById('mot_de_passe');

togglePassword.addEventListener('click', function() {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
const confirmPasswordInput = document.getElementById('confirm_password');

toggleConfirmPassword.addEventListener('click', function() {
    const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    confirmPasswordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

// Fonction pour afficher un popup personnalisé
function showPopup(message, isSuccess) {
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
    
    // ✅ CORRECTION : Redirection intelligente
    setTimeout(() => {
        overlay.style.animation = 'fadeIn 0.3s ease reverse';
        setTimeout(() => {
            document.body.removeChild(overlay);
            if (isSuccess) {
                // ✅ Construire l'URL de redirection avec BASE_PATH
                const redirectUrl = BASE_PATH + '/index.php';
                console.log('🔄 Redirection vers:', redirectUrl);
                window.location.href = redirectUrl;
            }
        }, 300);
    }, 2500);
}

// Form submission
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const nom = document.getElementById('nom_eleve').value;
    const prenom = document.getElementById('prenom_eleve').value;
    const email = document.getElementById('email_eleve').value;
    const telephone = document.getElementById('telephone').value;
    const dateNaissance = document.getElementById('date_naissance').value;
    const niveauEtude = document.getElementById('niveau_etude').value;
    const sexe = document.querySelector('input[name="sexe"]:checked')?.value;
    const password = document.getElementById('mot_de_passe').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Validation côté client
    if (!sexe) {
        showPopup('Veuillez sélectionner votre sexe', false);
        return;
    }
    
    if (password !== confirmPassword) {
        showPopup('Les mots de passe ne correspondent pas !', false);
        return;
    }
    
    if (password.length < 6) {
        showPopup('Le mot de passe doit contenir au moins 6 caractères !', false);
        return;
    }
    
    // Désactiver le bouton de soumission
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription en cours...';
    
    // Créer FormData pour envoyer les données
    const formData = new FormData();
    formData.append('nom_eleve', nom);
    formData.append('prenom_eleve', prenom);
    formData.append('email_eleve', email);
    formData.append('telephone', telephone);
    formData.append('date_naissance', dateNaissance);
    formData.append('niveau_etude', niveauEtude);
    formData.append('sexe', sexe);
    formData.append('mot_de_passe', password);
    formData.append('confirm_password', confirmPassword);
    
    // ✅ Construire l'URL de l'API avec BASE_PATH
    const apiUrl = BASE_PATH + '/config/registration.php';
    console.log('📡 Envoi vers:', apiUrl);
    
    // Envoyer les données au serveur via AJAX
    fetch(apiUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        if (data.success) {
            showPopup(data.message, true);
        } else {
            showPopup(data.message, false);
        }
    })
    .catch(error => {
        // Réactiver le bouton
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        console.error('Erreur:', error);
        showPopup('Une erreur est survenue lors de l\'inscription. Veuillez réessayer.', false);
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