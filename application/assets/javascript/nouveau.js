// Fichier : assets/javascript/nouveau.js

// --- 1. FONCTIONS ET INITIALISATION ---

// Fonction pour récupérer les paramètres de l'URL
function getUrlParameter(name) {
    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
    const regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    const results = regex.exec(location.search);
    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
}

// Fonction pour évaluer la force du mot de passe
function checkPasswordStrength(password) {
    let strength = 0;
    const criteria = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password)
    };

    if (criteria.length) strength++;
    if (criteria.uppercase) strength++;
    if (criteria.lowercase) strength++;
    if (criteria.number) strength++;

    return { strength, criteria };
}

// Fonction pour mettre à jour l'affichage de la force
function updateStrengthDisplay(password) {
    const { strength, criteria } = checkPasswordStrength(password);
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const submitBtn = document.getElementById('submitBtn');

    // Mettre à jour les critères
    document.getElementById('criteriaLength').className = criteria.length ? 'criteria-item criteria-valid' : 'criteria-item criteria-invalid';
    document.getElementById('criteriaUppercase').className = criteria.uppercase ? 'criteria-item criteria-valid' : 'criteria-item criteria-invalid';
    document.getElementById('criteriaLowercase').className = criteria.lowercase ? 'criteria-item criteria-valid' : 'criteria-item criteria-invalid';
    document.getElementById('criteriaNumber').className = criteria.number ? 'criteria-item criteria-valid' : 'criteria-item criteria-invalid';

    // Mettre à jour la barre et le texte
    let barColor = 'red';
    let text = 'Faible';
    let width = strength * 25;

    if (strength === 4) {
        barColor = '#10b981'; // Vert
        text = 'Très Fort';
    } else if (strength === 3) {
        barColor = '#f59e0b'; // Orange
        text = 'Moyen';
    }

    strengthBar.style.width = `${width}%`;
    strengthBar.style.backgroundColor = barColor;
    strengthText.textContent = text;
    strengthText.style.color = barColor;
    strengthText.style.display = password.length > 0 ? 'block' : 'none';
}

// Fonction pour vérifier la correspondance des mots de passe
function checkPasswordMatch() {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const matchMessage = document.getElementById('matchMessage');
    const submitBtn = document.getElementById('submitBtn');
    
    const { strength, criteria } = checkPasswordStrength(newPassword);
    const isStrongEnough = strength === 4;
    
    if (newPassword.length > 0 && confirmPassword.length > 0) {
        if (newPassword === confirmPassword) {
            matchMessage.textContent = 'Les mots de passe correspondent.';
            matchMessage.style.color = '#10b981'; // Vert
            
            // Activer le bouton si les deux correspondent ET la force est suffisante
            submitBtn.disabled = !(isStrongEnough);
        } else {
            matchMessage.textContent = 'Les mots de passe ne correspondent pas.';
            matchMessage.style.color = '#ef4444'; // Rouge
            submitBtn.disabled = true;
        }
        matchMessage.style.display = 'block';
    } else {
        matchMessage.style.display = 'none';
        submitBtn.disabled = true;
    }
}

// Fonction de notification (copiée de index.php)
function showNotificationPopup(message, isSuccess, titleText = 'Succès') {
    let popup = document.getElementById('resetNotificationPopup');
    if (!popup) {
        popup = document.createElement('div');
        popup.id = 'resetNotificationPopup';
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
        title.textContent = titleText;
        btn.textContent = 'Se connecter';
        btn.disabled = false;
        btn.onclick = function() {
            // ✅ CORRECTION : Chemin absolu depuis la racine
            window.location.href = '/index.php';
        };
    } else {
        icon.className = 'fas fa-times-circle';
        icon.style.color = '#ef4444';
        title.textContent = 'Erreur';
        btn.textContent = 'Réessayer';
        btn.disabled = false;
        btn.onclick = function() {
            popup.classList.remove('active');
        };
    }
    
    messageEl.textContent = message;
    popup.classList.add('active');
    
    return new Promise((resolve) => {
        // Pour les erreurs, on attend le clic. Pour les succès, le clic redirige déjà.
        if (!isSuccess) {
             btn.onclick = function() {
                 popup.classList.remove('active');
                 resolve(false);
             };
        } else {
            // Pas de résolution automatique pour un succès, on attend le clic pour la redirection
            resolve(true); 
        }
    });
}

// --- 2. GESTION DES ÉVÉNEMENTS ---

document.addEventListener('DOMContentLoaded', function() {
    const userId = getUrlParameter('id');
    const userType = getUrlParameter('type');
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');

    // Vérification de la présence des paramètres ID et Type
    if (!userId || !userType) {
        // Redirection si les paramètres manquent (sécurité de base)
        showNotificationPopup('Lien de réinitialisation incomplet ou invalide.', false, 'Erreur');
        // On ne redirige pas immédiatement, on laisse l'utilisateur cliquer sur "Réessayer"
        return; 
    }

    // Gestion du thème clair/sombre (INCHANGÉ)
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    const themeIcon = document.getElementById('themeIcon');
    const currentTheme = localStorage.getItem('theme') || 'dark';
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
            localStorage.setItem('theme', 'light');
        } else {
            themeIcon.classList.remove('fa-sun');
            themeIcon.classList.add('fa-moon');
            localStorage.setItem('theme', 'dark');
        }
    });

    // Gestion de la visibilité des mots de passe
    function togglePasswordVisibility(toggleElement, inputElement) {
        const type = inputElement.getAttribute('type') === 'password' ? 'text' : 'password';
        inputElement.setAttribute('type', type);
        toggleElement.classList.toggle('fa-eye');
        toggleElement.classList.toggle('fa-eye-slash');
    }

    toggleNewPassword.addEventListener('click', () => togglePasswordVisibility(toggleNewPassword, newPasswordInput));
    toggleConfirmPassword.addEventListener('click', () => togglePasswordVisibility(toggleConfirmPassword, confirmPasswordInput));

    // Écouteurs pour la validation en temps réel
    newPasswordInput.addEventListener('input', function() {
        updateStrengthDisplay(this.value);
        checkPasswordMatch();
    });
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);

    // Soumission du formulaire
    resetPasswordForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Double vérification
        if (document.getElementById('submitBtn').disabled) return;
        
        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Réinitialisation...';

        try {
            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('user_type', userType);
            formData.append('newPassword', newPasswordInput.value);

            // ✅ CORRECTION : Chemin absolu depuis la racine
            const response = await fetch('/config/reset-password.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }

            const data = await response.json();

            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;

            if (data.success) {
                // Succès : Affiche le popup qui redirige au clic
                await showNotificationPopup(data.message, true, 'Mot de passe mis à jour !');
            } else {
                // Échec : Affiche l'erreur
                await showNotificationPopup(data.message, false);
            }

        } catch (error) {
            console.error('Erreur lors de la réinitialisation:', error);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            await showNotificationPopup('Une erreur de connexion est survenue. Veuillez réessayer.', false);
        }
    });
});