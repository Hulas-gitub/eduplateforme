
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
                btn.textContent = 'Redirection en cours...';
                btn.disabled = true;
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
                }
            });
        }

        // Form submission avec AJAX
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
            
    // Fermer après 2.5 secondes et rediriger si succès
    setTimeout(() => {
        overlay.style.animation = 'fadeIn 0.3s ease reverse';
        setTimeout(() => {
            document.body.removeChild(overlay);
            if (isSuccess) {
                // Redirection vers la page index.php
                window.location.href = './application de prépas/index.php';
            }
        }, 300);
    }, 2500);
            try {
                // Créer FormData pour envoyer les données
                const formData = new FormData();
                formData.append('email', email);
                formData.append('password', password);
                
                // Envoyer les données au serveur via AJAX - CHEMIN CORRIGÉ
              fetch('./application/config/login.php', {
                 method: 'POST',
                 body: formData
                 })
                const data = await response.json();
                
                // Réactiver le bouton
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                
                if (data.success) {
                    // Succès - Sauvegarder les infos de session
                    sessionStorage.setItem('userEmail', email);
                    sessionStorage.setItem('isLoggedIn', 'true');
                    sessionStorage.setItem('userType', data.user_type);
                    sessionStorage.setItem('userId', data.user_id);
                    sessionStorage.setItem('loginTime', new Date().toISOString());
                    
                    // Afficher le popup de succès
                    await showNotificationPopup(data.message, true);
                    
                    // Redirection après 2 secondes
                    setTimeout(() => {
                        window.location.href = data.redirect_url;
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
                
                await showNotificationPopup('Une erreur est survenue. Veuillez réessayer.', false);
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
                
                // Simulation d'envoi (à remplacer par un appel AJAX réel si besoin)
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

        // Fermer les popups avec la touche Échap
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
