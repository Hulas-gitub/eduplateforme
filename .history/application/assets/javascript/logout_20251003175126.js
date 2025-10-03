// Gestion du popup de déconnexion
const logoutBtn = document.getElementById('logoutBtn');

// Créer le popup de déconnexion
function createLogoutPopup() {
    const popup = document.createElement('div');
    popup.id = 'logoutPopup';
    popup.style.cssText = `
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
    `;
    
    const isDarkMode = document.body.classList.contains('dark-mode');
    const bgCard = isDarkMode ? 'rgba(20, 20, 20, 0.95)' : 'rgba(255, 255, 255, 0.98)';
    const borderColor = isDarkMode ? 'rgba(60, 60, 60, 0.5)' : 'rgba(200, 200, 200, 0.5)';
    const textPrimary = isDarkMode ? '#fff' : '#1a1a1a';
    const textMuted = isDarkMode ? 'rgba(255, 255, 255, 0.5)' : 'rgba(0, 0, 0, 0.5)';
    const bgPrimary = isDarkMode ? '#000' : '#f5f5f5';
    
    popup.innerHTML = `
        <div style="
            background: ${bgCard};
            border: 1px solid ${borderColor};
            border-radius: 16px;
            padding: 40px;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            color: ${textPrimary};
        ">
            <div style="margin-bottom: 20px;">
                <i class="fas fa-sign-out-alt" style="font-size: 3.5rem; color: #f59e0b;"></i>
            </div>
            <h3 style="font-weight: 700; margin-bottom: 10px; color: ${textPrimary};">Confirmer la déconnexion</h3>
            <p style="color: ${textMuted}; margin-bottom: 30px;">Êtes-vous sûr de vouloir vous déconnecter ?</p>
            <div style="display: flex; gap: 12px; justify-content: center;">
                <button id="cancelLogout" style="
                    padding: 10px 24px;
                    border-radius: 8px;
                    border: 1px solid ${borderColor};
                    background: ${bgPrimary};
                    color: ${textPrimary};
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s ease;
                ">
                    Annuler
                </button>
                <button id="confirmLogout" style="
                    padding: 10px 24px;
                    border-radius: 8px;
                    border: none;
                    background: #ef4444;
                    color: white;
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s ease;
                ">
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
            logoutPopup.style.display = 'none';
        });
        
        // Gérer la confirmation
        document.getElementById('confirmLogout').addEventListener('click', () => {
            sessionStorage.clear();
            localStorage.clear();
            window.location.href = '../index.html';
        });
        
        // Fermer avec l'overlay
        logoutPopup.addEventListener('click', function(e) {
            if (e.target === logoutPopup) {
                logoutPopup.style.display = 'none';
            }
        });
    }
    
    logoutPopup.style.display = 'flex';
});

// Fermer avec Échap
document.addEventListener('keydown', function(e) {
    const logoutPopup = document.getElementById('logoutPopup');
    if (e.key === 'Escape' && logoutPopup && logoutPopup.style.display === 'flex') {
        logoutPopup.style.display = 'none';
    }
});