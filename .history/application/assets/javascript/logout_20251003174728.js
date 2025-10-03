// Gestion du popup de déconnexion
const logoutBtn = document.getElementById('logoutBtn'); // Utiliser l'ID au lieu de la classe

// Créer le popup de déconnexion
function createLogoutPopup() {
    const popup = document.createElement('div');
    popup.id = 'logoutPopup';
    popup.className = 'popup-overlay';
    popup.innerHTML = `
        <div class="popup-content" style="max-width: 400px; text-align: center;">
            <div class="logout-icon mb-3">
                <i class="fas fa-sign-out-alt" style="font-size: 3.5rem; color: #f59e0b;"></i>
            </div>
            <h3 class="fw-bold mb-2">Confirmer la déconnexion</h3>
            <p class="text-muted-custom mb-4">Êtes-vous sûr de vouloir vous déconnecter ?</p>
            <div style="display: flex; gap: 12px; justify-content: center;">
                <button class="btn-cancel" id="cancelLogout" style="padding: 10px 24px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-primary); color: var(--text-primary); cursor: pointer; font-weight: 600; transition: all 0.2s ease;">
                    Annuler
                </button>
                <button class="btn-logout" id="confirmLogout" style="padding: 10px 24px; border-radius: 8px; border: none; background: #ef4444; color: white; cursor: pointer; font-weight: 600; transition: all 0.2s ease;">
                    Se déconnecter
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(popup);
    return popup;
}

// Ouvrir le popup
logoutBtn.addEventListener('click', function(e) {
    e.preventDefault();
    
    let logoutPopup = document.getElementById('logoutPopup');
    if (!logoutPopup) {
        logoutPopup = createLogoutPopup();
        
        // Gérer l'annulation
        document.getElementById('cancelLogout').addEventListener('click', () => {
            logoutPopup.classList.remove('active');
        });
        
        // Gérer la confirmation
        document.getElementById('confirmLogout').addEventListener('click', () => {
            // Nettoyer la session
            sessionStorage.clear();
            localStorage.clear();
            
            // Rediriger vers la page de connexion (ajustez le chemin selon votre structure)
            window.location.href = '../index.html';
        });
        
        // Fermer avec l'overlay
        logoutPopup.addEventListener('click', function(e) {
            if (e.target === logoutPopup) {
                logoutPopup.classList.remove('active');
            }
        });
    }
    
    logoutPopup.classList.add('active');
});

// Fermer avec Échap
document.addEventListener('keydown', function(e) {
    const logoutPopup = document.getElementById('logoutPopup');
    if (e.key === 'Escape' && logoutPopup && logoutPopup.classList.contains('active')) {
        logoutPopup.classList.remove('active');
    }
});