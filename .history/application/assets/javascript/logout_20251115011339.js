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
            width: 90%;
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
                    padding: 12px 24px;
                    border-radius: 8px;
                    border: 1px solid ${borderColor};
                    background: ${bgPrimary};
                    color: ${textPrimary};
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s ease;
                    flex: 1;
                    max-width: 150px;
                ">
                    Annuler
                </button>
                <button id="confirmLogout" style="
                    padding: 12px 24px;
                    border-radius: 8px;
                    border: none;
                    background: #ef4444;
                    color: white;
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s ease;
                    flex: 1;
                    max-width: 150px;
                ">
                    <span id="logoutBtnText">Se déconnecter</span>
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(popup);
    return popup;
}

// Fonction pour afficher un popup de notification après déconnexion
function showLogoutNotification(message, isSuccess) {
    const popup = document.createElement('div');
    popup.id = 'logoutNotificationPopup';
    popup.style.cssText = `
        display: flex;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 2001;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
    `;
    
    const isDarkMode = document.body.classList.contains('dark-mode');
    const bgCard = isDarkMode ? 'rgba(20, 20, 20, 0.95)' : 'rgba(255, 255, 255, 0.98)';
    const borderColor = isDarkMode ? 'rgba(60, 60, 60, 0.5)' : 'rgba(200, 200, 200, 0.5)';
    const textPrimary = isDarkMode ? '#fff' : '#1a1a1a';
    const textMuted = isDarkMode ? 'rgba(255, 255, 255, 0.5)' : 'rgba(0, 0, 0, 0.5)';
    
    const iconColor = isSuccess ? '#10b981' : '#ef4444';
    const iconClass = isSuccess ? 'fa-check-circle' : 'fa-times-circle';
    const title = isSuccess ? 'Déconnexion réussie !' : 'Erreur';
    
    popup.innerHTML = `
        <div style="
            background: ${bgCard};
            border: 1px solid ${borderColor};
            border-radius: 16px;
            padding: 40px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            color: ${textPrimary};
        ">
            <div style="margin-bottom: 20px;">
                <i class="fas ${iconClass}" style="font-size: 4rem; color: ${iconColor};"></i>
            </div>
            <h3 style="font-weight: 700; margin-bottom: 10px; color: ${textPrimary};">${title}</h3>
            <p style="color: ${textMuted}; margin-bottom: 20px;">${message}</p>
            ${isSuccess ? '<p style="color: ' + textMuted + '; font-size: 14px;"><i class="fas fa-spinner fa-spin"></i> Redirection en cours...</p>' : ''}
        </div>
    `;
    
    document.body.appendChild(popup);
    return popup;
}

// Fonction pour détecter le chemin du fichier logout.php
function getLogoutPath() {
    // Récupérer le chemin actuel de la page
    const currentPath = window.location.pathname;
    
    console.log('🔍 Chemin actuel:', currentPath);
    
    // Déterminer le chemin vers logout.php selon la page actuelle
    // Si on est dans un sous-dossier (élève, prof, admin, etc.)
    if (currentPath.includes('/eleve/') || 
        currentPath.includes('/professeur/') || 
        currentPath.includes('/chef-de-departement/') ||
        currentPath.includes('/admin/')) {
        return '../config/logout.php';
    }
    
    // Si on est à la racine
    return 'config/logout.php';
}

// Fonction pour détecter le chemin vers index.php
function getIndexPath() {
    const currentPath = window.location.pathname;
    
    console.log('🔍 Détection du chemin pour redirection...');
    
    // Si on est dans un sous-dossier (élève, prof, admin, etc.)
    if (currentPath.includes('/eleve/') || 
        currentPath.includes('/professeur/') || 
        currentPath.includes('/chef-de-departement/') ||
        currentPath.includes('/admin/')) {
        console.log('✅ Sous-dossier détecté - Redirection vers: ../index.php');
        return '../index.php';
    }
    
    // Si on est à la racine
    console.log('✅ Racine détectée - Redirection vers: index.php');
    return 'index.php';
}

// Vérifier que le bouton existe avant d'ajouter l'événement
if (logoutBtn) {
    console.log('✅ Bouton de déconnexion trouvé');
    
    // Ouvrir le popup de confirmation
    logoutBtn.addEventListener('click', function(e) {
        e.preventDefault();
        console.log('🔘 Clic sur le bouton de déconnexion');
        
        let logoutPopup = document.getElementById('logoutPopup');
        if (!logoutPopup) {
            logoutPopup = createLogoutPopup();
            
            // Gérer l'annulation
            document.getElementById('cancelLogout').addEventListener('click', () => {
                console.log('❌ Déconnexion annulée');
                logoutPopup.style.display = 'none';
            });
            
            // Gérer la confirmation avec AJAX
            document.getElementById('confirmLogout').addEventListener('click', async function() {
                const confirmBtn = this;
                const btnText = document.getElementById('logoutBtnText');
                const originalText = btnText.textContent;
                
                console.log('⏳ Début de la déconnexion...');
                
                // Désactiver le bouton et afficher le loader
                confirmBtn.disabled = true;
                confirmBtn.style.opacity = '0.7';
                confirmBtn.style.cursor = 'not-allowed';
                btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Déconnexion...';
                
                try {
                    // Obtenir le bon chemin pour logout.php
                    const logoutPath = getLogoutPath();
                    console.log('📡 Envoi de la requête vers:', logoutPath);
                    
                    // Envoyer la requête de déconnexion au serveur
                    const response = await fetch(logoutPath, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        }
                    });
                    
                    console.log('📥 Réponse reçue - Status:', response.status);
                    
                    // Vérifier si la réponse est ok
                    if (!response.ok) {
                        throw new Error(`Erreur HTTP: ${response.status}`);
                    }
                    
                    // Récupérer la réponse JSON
                    const data = await response.json();
                    console.log('📦 Données reçues:', data);
                    
                    // Fermer le popup de confirmation
                    logoutPopup.style.display = 'none';
                    
                    if (data.success) {
                        console.log('✅ Déconnexion réussie');
                        
                        // Nettoyer le localStorage
                        localStorage.clear();
                        sessionStorage.clear();
                        console.log('🗑️ LocalStorage et SessionStorage nettoyés');
                        
                        // Afficher le popup de succès
                        showLogoutNotification(data.message, true);
                        
                        // Obtenir le bon chemin de redirection
                        const indexPath = getIndexPath();
                        console.log('🔄 Redirection vers:', indexPath);
                        
                        // Rediriger après 2 secondes
                        setTimeout(() => {
                            console.log('➡️ Redirection en cours...');
                            window.location.href = indexPath;
                        }, 2000);
                    } else {
                        console.error('❌ Échec de la déconnexion:', data.message);
                        
                        // Afficher le message d'erreur
                        showLogoutNotification(data.message, false);
                        
                        // Fermer après 3 secondes
                        setTimeout(() => {
                            const notifPopup = document.getElementById('logoutNotificationPopup');
                            if (notifPopup) {
                                notifPopup.remove();
                            }
                        }, 3000);
                        
                        // Réactiver le bouton
                        confirmBtn.disabled = false;
                        confirmBtn.style.opacity = '1';
                        confirmBtn.style.cursor = 'pointer';
                        btnText.textContent = originalText;
                    }
                    
                } catch (error) {
                    console.error('💥 Erreur lors de la déconnexion:', error);
                    
                    // Fermer le popup de confirmation
                    logoutPopup.style.display = 'none';
                    
                    // Afficher un message d'erreur
                    showLogoutNotification('Une erreur est survenue lors de la déconnexion. Veuillez réessayer.', false);
                    
                    // Fermer après 3 secondes
                    setTimeout(() => {
                        const notifPopup = document.getElementById('logoutNotificationPopup');
                        if (notifPopup) {
                            notifPopup.remove();
                        }
                    }, 3000);
                    
                    // Réactiver le bouton
                    confirmBtn.disabled = false;
                    confirmBtn.style.opacity = '1';
                    confirmBtn.style.cursor = 'pointer';
                    btnText.textContent = originalText;
                }
            });
            
            // Fermer avec l'overlay
            logoutPopup.addEventListener('click', function(e) {
                if (e.target === logoutPopup) {
                    console.log('❌ Popup fermé (clic sur overlay)');
                    logoutPopup.style.display = 'none';
                }
            });
        }
        
        logoutPopup.style.display = 'flex';
    });
} else {
    console.warn('⚠️ Bouton de déconnexion introuvable (ID: logoutBtn)');
}

// Fermer avec Échap
document.addEventListener('keydown', function(e) {
    const logoutPopup = document.getElementById('logoutPopup');
    if (e.key === 'Escape' && logoutPopup && logoutPopup.style.display === 'flex') {
        console.log('❌ Popup fermé (touche Échap)');
        logoutPopup.style.display = 'none';
    }
});

console.log('✅ Script logout.js chargé avec succès');