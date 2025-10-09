// Fichier : assets/javascript/nouveaumotdepasse.js

// --- 1. FONCTIONS UTILES ---

/**
 * Récupère les paramètres de l'URL (id et type).
 * @param {string} name Le nom du paramètre (ex: 'id' ou 'type').
 * @returns {string} La valeur du paramètre ou une chaîne vide.
 */
function getUrlParameter(name) {
    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
    const regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    const results = regex.exec(location.search);
    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
}

/**
 * Affiche un popup de notification pour le succès ou l'échec de la réinitialisation.
 * (Ceci est une version simplifiée, assurez-vous que le CSS pour .popup-overlay et .popup-content existe)
 * @param {string} message Le message à afficher.
 * @param {boolean} isSuccess Indique si c'est un succès (true) ou une erreur (false).
 * @param {string} titleText Le titre du popup.
 */
function showNotificationPopup(message, isSuccess, titleText = 'Succès') {
    let popup = document.getElementById('resetNotificationPopup');
    if (!popup) {
        // Créer l'élément popup s'il n'existe pas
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
        icon.style.color = '#10b981'; // Couleur verte
        title.textContent = titleText;
        btn.textContent = 'Se connecter';
        btn.onclick = function() {
            window.location.href = '../index.php'; // Redirection vers la page de connexion
        };
    } else {
        icon.className = 'fas fa-times-circle';
        icon.style.color = '#ef4444'; // Couleur rouge
        title.textContent = 'Erreur';
        btn.textContent = 'Fermer';
        btn.onclick = function() {
            popup.classList.remove('active');
        };
    }
    
    messageEl.textContent = message;
    popup.classList.add('active'); // Assurez-vous que le CSS affiche le popup lorsque la classe 'active' est présente
}


// --- 2. LOGIQUE PRINCIPALE DU DOM ET VALDIATION ---

document.addEventListener('DOMContentLoaded', function() {
    
    // Récupération des paramètres d'URL
    const userId = getUrlParameter('id');
    const userType = getUrlParameter('type');
    
    // Si les paramètres cruciaux manquent, bloquer et notifier l'utilisateur
    if (!userId || !userType) {
        showNotificationPopup('Lien de réinitialisation incomplet ou invalide. Veuillez recommencer le processus.', false, 'Accès Refusé');
        // Optionnel: Désactiver le formulaire pour empêcher toute soumission
        const form = document.getElementById('resetPasswordForm');
        if(form) form.style.display = 'none'; 
        return; 
    }

    // Éléments du DOM
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const matchMessage = document.getElementById('matchMessage');
    const submitBtn = document.getElementById('submitBtn');
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    
    // Éléments de critères
    const criteriaLength = document.getElementById('criteriaLength');
    const criteriaUppercase = document.getElementById('criteriaUppercase');
    const criteriaLowercase = document.getElementById('criteriaLowercase');
    const criteriaNumber = document.getElementById('criteriaNumber');

    // Gestion du thème (conservée)
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    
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
    
    // Toggle visibilité mot de passe (conservée)
    toggleNewPassword.addEventListener('click', function() {
        const type = newPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        newPasswordInput.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
    
    toggleConfirmPassword.addEventListener('click', function() {
        const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPasswordInput.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
    
    // Fonction pour mettre à jour un critère (conservée)
    function updateCriteria(element, isValid) {
        const icon = element.querySelector('i');
        if (isValid) {
            element.classList.remove('criteria-invalid');
            element.classList.add('criteria-valid');
            icon.classList.remove('fa-times');
            icon.classList.add('fa-check');
        } else {
            element.classList.remove('criteria-valid');
            element.classList.add('criteria-invalid');
            icon.classList.remove('fa-check');
            icon.classList.add('fa-times');
        }
    }
    
    // Fonction pour évaluer la force du mot de passe (conservée)
    function evaluatePassword(password) {
        const hasLength = password.length >= 8;
        const hasUppercase = /[A-Z]/.test(password);
        const hasLowercase = /[a-z]/.test(password);
        const hasNumber = /\d/.test(password);
        
        updateCriteria(criteriaLength, hasLength);
        updateCriteria(criteriaUppercase, hasUppercase);
        updateCriteria(criteriaLowercase, hasLowercase);
        updateCriteria(criteriaNumber, hasNumber);
        
        let score = 0;
        if (hasLength) score += 25;
        if (hasUppercase) score += 25;
        if (hasLowercase) score += 25;
        if (hasNumber) score += 25;
        
        strengthBar.className = 'strength-bar-fill';
        strengthBar.style.width = `${score}%`;
        
        if (score < 50) {
            strengthBar.classList.add('strength-weak');
            strengthText.textContent = 'Faible';
            strengthText.style.color = '#ef4444';
        } else if (score < 100) {
            strengthBar.classList.add('strength-medium');
            strengthText.textContent = 'Moyen';
            strengthText.style.color = '#f59e0b';
        } else {
            strengthBar.classList.add('strength-strong');
            strengthText.textContent = 'Fort';
            strengthText.style.color = '#10b981';
        }
        
        return hasLength && hasUppercase && hasLowercase && hasNumber;
    }
    
    // Fonction pour vérifier la correspondance des mots de passe (conservée)
    function checkPasswordMatch() {
        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        if (confirmPassword.length === 0) {
            matchMessage.textContent = '';
            matchMessage.className = 'match-message'; // Réinitialiser la classe
            return false;
        }
        
        if (newPassword === confirmPassword) {
            matchMessage.textContent = '✓ Les mots de passe correspondent';
            matchMessage.className = 'match-message match-success';
            return true;
        } else {
            matchMessage.textContent = '✗ Les mots de passe ne correspondent pas';
            matchMessage.className = 'match-message match-error';
            return false;
        }
    }
    
    // Fonction pour valider le formulaire (conservée)
    function validateForm() {
        const isPasswordValid = evaluatePassword(newPasswordInput.value);
        const doPasswordsMatch = checkPasswordMatch();
        
        submitBtn.disabled = !(isPasswordValid && doPasswordsMatch);
    }
    
    // Écouteurs d'événements pour la validation en temps réel (conservés)
    newPasswordInput.addEventListener('input', validateForm);
    confirmPasswordInput.addEventListener('input', validateForm);
    
    // Initialiser le formulaire au chargement
    validateForm(); 
    
    // 3. SOUMISSION DU FORMULAIRE (AJAX)
    resetPasswordForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Double vérification
        if (submitBtn.disabled) return;
        
        // Afficher l'état de chargement
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Réinitialisation...';

        try {
            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('user_type', userType);
            formData.append('newPassword', newPasswordInput.value);

            // Envoi de la requête au script PHP de réinitialisation
            const response = await fetch('./config/reset-password.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }

            const data = await response.json();

            // Réinitialiser le bouton
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;

            if (data.success) {
                // Succès : Affiche le popup qui redirige à la connexion au clic
                showNotificationPopup(data.message, true, 'Mot de passe mis à jour !');
                resetPasswordForm.reset(); // Vider les champs
                validateForm(); // Mettre à jour les indicateurs
            } else {
                // Échec : Affiche l'erreur
                showNotificationPopup(data.message, false);
            }

        } catch (error) {
            console.error('Erreur lors de la réinitialisation:', error);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            showNotificationPopup('Une erreur de connexion est survenue. Veuillez réessayer.', false);
        }
    });

    // Événement de retour à la connexion (mise à jour du sélecteur)
    const backToLoginLink = document.querySelector('a[href="/Application de prépas/index.php"]');
    if (backToLoginLink) {
        backToLoginLink.addEventListener('click', function(e) {
            // Pas besoin d'e.preventDefault() si vous voulez que le lien fonctionne normalement
            // Laissez le navigateur faire la redirection
        });
    }

    // Animation au chargement (conservée)
    const loginCard = document.querySelector('.login-card');
    loginCard.style.opacity = '0';
    loginCard.style.transform = 'translateY(20px)';
    setTimeout(() => {
        loginCard.style.transition = 'all 0.5s ease';
        loginCard.style.opacity = '1';
        loginCard.style.transform = 'translateY(0)';
    }, 100);
});