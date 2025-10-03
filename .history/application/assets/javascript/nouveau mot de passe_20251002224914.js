    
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
            // Critères de validation
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);
            
            // Mise à jour des critères visuels
            updateCriteria(criteriaLength, hasLength);
            updateCriteria(criteriaUppercase, hasUppercase);
            updateCriteria(criteriaLowercase, hasLowercase);
            updateCriteria(criteriaNumber, hasNumber);
            
            // Calcul du score
            let score = 0;
            if (hasLength) score += 25;
            if (hasUppercase) score += 25;
            if (hasLowercase) score += 25;
            if (hasNumber) score += 25;
            
            // Mise à jour de la barre de progression
            strengthBar.className = 'strength-bar-fill';
            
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
            
            // Retourner si tous les critères sont valides
            return hasLength && hasUppercase && hasLowercase && hasNumber;
        }
        
        // Fonction pour vérifier la correspondance des mots de passe
        function checkPasswordMatch() {
            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (confirmPassword.length === 0) {
                matchMessage.textContent = '';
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
            
            // Activer/désactiver le bouton
            submitBtn.disabled = !(isPasswordValid && doPasswordsMatch);
        }
        
        // Écouteurs d'événements
        newPasswordInput.addEventListener('input', validateForm);
        confirmPasswordInput.addEventListener('input', validateForm);
        
        // Soumission du formulaire
        resetPasswordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (newPassword && confirmPassword && newPassword === confirmPassword) {
                // Simuler la réinitialisation
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Réinitialisation...';
                
                setTimeout(() => {
                    alert('Mot de passe réinitialisé avec succès !\nVous pouvez maintenant vous connecter avec votre nouveau mot de passe.');
                    // Redirection vers la page de connexion
                    // window.location.href = 'login.html';
                    
                    // Réinitialiser le formulaire pour la démo
                    resetPasswordForm.reset();
                    strengthBar.className = 'strength-bar-fill';
                    strengthBar.style.width = '0%';
                    strengthText.textContent = '';
                    matchMessage.textContent = '';
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = 'Réinitialiser le mot de passe';
                    
                    // Réinitialiser les critères
                    updateCriteria(criteriaLength, false);
                    updateCriteria(criteriaUppercase, false);
                    updateCriteria(criteriaLowercase, false);
                    updateCriteria(criteriaNumber, false);
                }, 2000);
            }
        });
        
        // Retour à la connexion
        document.getElementById('backToLogin').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Redirection vers la page de connexion...');
            // window.location.href = 'login.html';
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
    