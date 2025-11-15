// Fichier : assets/javascript/nouveaumotdepasse.js

// ==========================================
// 🎯 DÉTECTION AUTOMATIQUE DU CHEMIN DE BASE
// ==========================================
function getBasePath() {
    // Si APP_BASE_PATH est défini par PHP
    if (typeof APP_BASE_PATH !== 'undefined') {
        console.log('✅ APP_BASE_PATH défini:', APP_BASE_PATH);
        return APP_BASE_PATH;
    }
    
    // Sinon, détecter automatiquement
    const currentPath = window.location.pathname;
    console.log('🔍 Chemin actuel:', currentPath);
    
    const pathParts = currentPath.split('/');
    if (pathParts[pathParts.length - 1].includes('.php')) {
        pathParts.pop(); // Enlever le fichier .php
    }
    
    const basePath = pathParts.join('/');
    console.log('✅ Chemin de base détecté:', basePath);
    return basePath;
}

const BASE_PATH = getBasePath();
console.log('📁 BASE_PATH:', BASE_PATH);

// --- 1. FONCTIONS UTILES ---

/**
 * Récupère les paramètres de l'URL (id et type).
 */
function getUrlParameter(name) {
    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
    const regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    const results = regex.exec(location.search);
    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
}

/**
 * Affiche un popup de notification pour le succès ou l'échec de la réinitialisation.
 */
function showNotificationPopup(message, isSuccess, titleText = 'Succès') {
    let popup = document.getElementById('resetNotificationPopup');
    if (!popup) {
        // Créer l'élément popup s'il n'existe pas
        popup = document.createElement('div');
        popup.id = 'resetNotificationPopup';
        popup.className = 'popup-overlay';
        popup.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        popup.innerHTML = `
            <div class="popup-content" id="popupContentBox" style="max-width: 400px; text-align: center; padding: 2rem; border-radius: 1rem; box-shadow: 0 10px 40px rgba(0,0,0,0.2); transition: all 0.3s ease;">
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
    
    // Adapter le popup au thème actuel
    const popupContent = popup.querySelector('#popupContentBox');
    const isLightMode = document.body.classList.contains('light-mode');
    
    if (isLightMode) {
        // Mode clair
        popupContent.style.background = '#ffffff';
        popupContent.style.color = '#1f2937';
    } else {
        // Mode sombre
        popupContent.style.background = '#1f2937';
        popupContent.style.color = '#f9fafb';
    }
    
    const icon = popup.querySelector('#notificationIcon i');
    const title = popup.querySelector('#notificationTitle');
    const messageEl = popup.querySelector('#notificationMessage');
    const btn = popup.querySelector('#notificationBtn');
    
    if (isSuccess) {
        icon.className = 'fas fa-check-circle';
        icon.style.color = '#10b981'; // Vert
        title.textContent = titleText;
        btn.textContent = 'Redirection en cours...';
        btn.disabled = true;
        btn.style.cursor = 'not-allowed';
        btn.style.opacity = '0.7';
        
        // ✅ CORRECTION : Utiliser BASE_PATH pour la redirection
        const redirectUrl = BASE_PATH + '/index.php';
        console.log('🔄 Redirection vers:', redirectUrl);
        
        setTimeout(() => {
            window.location.href = redirectUrl;
        }, 2000);
    } else {
        icon.className = 'fas fa-times-circle';
        icon.style.color = '#ef4444'; // Rouge
        title.textContent = 'Erreur';
        btn.textContent = 'Fermer';
        btn.disabled = false;
        btn.style.cursor = 'pointer';
        btn.style.opacity = '1';
        btn.onclick = function() {
            popup.style.opacity = '0';
            setTimeout(() => {
                popup.remove();
            }, 300);
        };
    }
    
    messageEl.textContent = message;
    
    // Afficher le popup avec animation
    setTimeout(() => {
        popup.style.opacity = '1';
    }, 10);
}


// --- 2. LOGIQUE PRINCIPALE DU DOM ET VALIDATION ---

document.addEventListener('DOMContentLoaded', function() {
    
    // Récupération des paramètres d'URL
    const userId = getUrlParameter('id');
    const userType = getUrlParameter('type');
    
    // Si les paramètres cruciaux manquent, bloquer et notifier l'utilisateur
    if (!userId || !userType) {
        showNotificationPopup('Lien de réinitialisation incomplet ou invalide. Veuillez recommencer le processus.', false, 'Accès Refusé');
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

    // Gestion du thème clair/sombre
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    
    // Charger le thème sauvegardé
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
    
    // Toggle visibilité mot de passe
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
    
    // Fonction pour mettre à jour un critère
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
    
    // Fonction pour évaluer la force du mot de passe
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
    
    // Fonction pour vérifier la correspondance des mots de passe
    function checkPasswordMatch() {
        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        if (confirmPassword.length === 0) {
            matchMessage.textContent = '';
            matchMessage.className = 'match-message'; 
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
    
    // Fonction pour valider le formulaire
    function validateForm() {
        const isPasswordValid = evaluatePassword(newPasswordInput.value);
        const doPasswordsMatch = checkPasswordMatch();
        
        submitBtn.disabled = !(isPasswordValid && doPasswordsMatch);
    }
    
    // Écouteurs d'événements pour la validation en temps réel
    newPasswordInput.addEventListener('input', validateForm);
    confirmPasswordInput.addEventListener('input', validateForm);
    
    // Initialiser le formulaire au chargement
    validateForm(); 
    
    // 3. SOUMISSION DU FORMULAIRE (AJAX)
    resetPasswordForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (submitBtn.disabled) return;
        
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Réinitialisation...';

        try {
            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('user_type', userType);
            formData.append('newPassword', newPasswordInput.value);

            // ✅ CORRECTION : Utiliser BASE_PATH pour le fetch
            const apiUrl = BASE_PATH + '/config/reset-password.php';
            console.log('📡 Envoi vers:', apiUrl);
            console.log('📦 Données:', {
                user_id: userId,
                user_type: userType,
                newPassword: '********'
            });

            const response = await fetch(apiUrl, {
                method: 'POST',
                body: formData
            });

            console.log('📥 Réponse - Status:', response.status);

            // Gérer les erreurs de réponse HTTP (ex: 404 Not Found)
            if (!response.ok) {
                const errorText = await response.text();
                console.error('❌ Erreur HTTP. Réponse:', errorText);
                throw new Error(`Erreur HTTP: ${response.status}. Vérifiez le chemin du script PHP.`);
            }

            const data = await response.json();
            console.log('✅ Réponse JSON:', data);

            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;

            if (data.success) {
                // SUCCESS: Affichage du popup et redirection automatique
                showNotificationPopup(data.message, true, 'Mot de passe mis à jour !');
                resetPasswordForm.reset(); 
                validateForm(); 
            } else {
                // Échec PHP: Affiche l'erreur renvoyée par le serveur
                showNotificationPopup(data.message, false);
            }

        } catch (error) {
            console.error('💥 Erreur lors de la réinitialisation:', error);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            showNotificationPopup('Erreur: Impossible de communiquer avec le serveur. Vérifiez la console pour plus de détails.', false);
        }
    });

    // Événement de retour à la connexion
    const backToLoginLink = document.getElementById('backToLogin');
    if (backToLoginLink) {
        backToLoginLink.addEventListener('click', function(e) {
            e.preventDefault();
            const loginUrl = BASE_PATH + '/index.php';
            console.log('🔙 Retour vers:', loginUrl);
            window.location.href = loginUrl;
        });
    }

    // Animation au chargement
    const loginCard = document.querySelector('.login-card');
    if (loginCard) {
        loginCard.style.opacity = '0';
        loginCard.style.transform = 'translateY(20px)';
        setTimeout(() => {
            loginCard.style.transition = 'all 0.5s ease';
            loginCard.style.opacity = '1';
            loginCard.style.transform = 'translateY(0)';
        }, 100);
    }
    
    console.log('✅ Script nouveaumotdepasse.js initialisé');
});