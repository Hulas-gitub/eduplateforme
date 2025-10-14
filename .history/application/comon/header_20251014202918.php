<?php
$user = getUserInfo();

// Préparer les variables pour l'affichage
$nom = htmlspecialchars($user['nom'] ?? '');
$prenom = htmlspecialchars($user['prenom'] ?? '');
$fullName = htmlspecialchars($prenom . ' ' . $nom);
$photo = $user['photo'] ?? null;
$userType = $user['user_type'] ?? '';

// Définir le rôle selon le type d'utilisateur
if ($userType === 'eleve') {
    $role = htmlspecialchars($user['niveau_etude'] ?? '');
} else {
    $role = 'Professeur';
}

// Générer les initiales (2 premières lettres du prénom et nom)
$initiales = '';
if (!empty($prenom) && !empty($nom)) {
    $initiales = strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1));
}
?>

<!-- Header -->
<header class="header" id="header">
    <div class="header-left">
        <i class="fas fa-bars hamburger d-md-none" id="hamburger"></i>
    </div>
    
    <div class="header-right">
        <!-- Bouton de changement de thème -->
        <div class="theme-toggle" id="themeToggle">
            <i class="fas fa-moon" id="themeIcon"></i>
        </div>
        
        <!-- Bouton de notifications -->
        <div class="notification-btn" id="notificationBtn">
            <i class="fas fa-bell"></i>
            <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>
        </div>
        
        <!-- Profil utilisateur dynamique -->
        <div class="user-profile">
            <?php if (!empty($photo) && file_exists($photo)): ?>
                <!-- Si l'utilisateur a une photo de profil -->
                <img src="<?php echo htmlspecialchars($photo); ?>" 
                     alt="<?php echo $fullName; ?>" 
                     class="user-avatar-img">
            <?php else: ?>
                <!-- Sinon afficher les initiales par défaut -->
                <div class="user-avatar">
                    <?php echo $initiales; ?>
                </div>
            <?php endif; ?>
            
            <div class="user-info d-none d-md-block">
                <div class="user-name">
                    <?php echo $fullName; ?>
                </div>
                <div class="user-role">
                    <?php echo $role; ?>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Popup des notifications -->
<div class="notification-popup" id="notificationPopup">
    <div class="notification-header">
        <h3>Notifications</h3>
        <span class="mark-read-btn" id="markReadBtn">Tout marquer lu</span>
    </div>
    <div class="notification-list" id="notificationList">
        <!-- Les notifications seront chargées ici dynamiquement via JavaScript -->
        <div class="notification-item" style="text-align: center; padding: 40px 20px;">
            <div class="notification-icon" style="background: rgba(108, 117, 125, 0.1); color: #6c757d; margin: 0 auto 15px;">
                <i class="fas fa-spinner fa-spin"></i>
            </div>
            <p style="color: #6c757d; margin: 0;">Chargement des notifications...</p>
        </div>
    </div>
</div>

<script>
// ===== SYSTÈME DE NOTIFICATIONS DYNAMIQUES =====

let notificationRefreshInterval;

// Charger les notifications au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Charger les notifications immédiatement
    loadNotifications();
    
    // Rafraîchir les notifications toutes les 30 secondes
    notificationRefreshInterval = setInterval(loadNotifications, 30000);
    
    // Gestion du clic sur le bouton notifications
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationPopup = document.getElementById('notificationPopup');
    
    if (notificationBtn && notificationPopup) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationPopup.classList.toggle('show');
        });
        
        // Fermer le popup si on clique ailleurs
        document.addEventListener('click', function(e) {
            if (!notificationPopup.contains(e.target) && !notificationBtn.contains(e.target)) {
                notificationPopup.classList.remove('show');
            }
        });
        
        // Empêcher la fermeture si on clique dans le popup
        notificationPopup.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    // Bouton "Tout marquer lu"
    const markReadBtn = document.getElementById('markReadBtn');
    if (markReadBtn) {
        markReadBtn.addEventListener('click', function() {
            markAllNotificationsAsRead();
        });
    }
});

// Fonction pour charger les notifications
function loadNotifications() {
    fetch('/application de prépas/config/get_notification.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur réseau');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                displayNotifications(data.notifications);
                updateNotificationCount(data.count);
            } else {
                console.error('Erreur:', data.message);
                showNotificationError('Impossible de charger les notifications');
            }
        })
        .catch(error => {
            console.error('Erreur lors du chargement des notifications:', error);
            showNotificationError('Erreur de connexion');
        });
}

// Fonction pour afficher les notifications dans le popup
function displayNotifications(notifications) {
    const notificationList = document.getElementById('notificationList');
    
    if (!notificationList) {
        console.error('Element #notificationList non trouvé');
        return;
    }
    
    if (notifications.length === 0) {
        notificationList.innerHTML = `
            <div class="notification-item" style="text-align: center; padding: 40px 20px; cursor: default;">
                <div class="notification-icon" style="background: rgba(108, 117, 125, 0.1); color: #6c757d; margin: 0 auto 15px;">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <p style="color: #6c757d; margin: 0;">Aucune notification</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    notifications.forEach(notification => {
        const unreadClass = notification.unread ? 'unread' : '';
        html += `
            <div class="notification-item ${unreadClass}" onclick="navigateToNotification('${notification.link}')">
                <div class="notification-icon" style="background: ${notification.iconBg}; color: ${notification.iconColor};">
                    <i class="fas ${notification.icon}"></i>
                </div>
                <div class="notification-content">
                    <h4>${escapeHtml(notification.title)}</h4>
                    <p>${escapeHtml(notification.message)}</p>
                    <span class="notification-time">${escapeHtml(notification.time)}</span>
                </div>
            </div>
        `;
    });
    
    notificationList.innerHTML = html;
}

// Fonction pour mettre à jour le compteur de notifications
function updateNotificationCount(count) {
    const badge = document.getElementById('notificationBadge');
    
    if (!badge) {
        console.error('Element #notificationBadge non trouvé');
        return;
    }
    
    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.style.display = 'inline-block';
    } else {
        badge.textContent = '0';
        badge.style.display = 'none';
    }
}

// Fonction pour naviguer vers une notification
function navigateToNotification(link) {
    if (link && link !== 'undefined' && link !== '') {
        window.location.href = link;
    }
}

// Fonction pour marquer toutes les notifications comme lues
function markAllNotificationsAsRead() {
    const notificationItems = document.querySelectorAll('.notification-item.unread');
    notificationItems.forEach(item => {
        item.classList.remove('unread');
    });
    updateNotificationCount(0);
}

// Fonction pour afficher une erreur dans les notifications
function showNotificationError(message) {
    const notificationList = document.getElementById('notificationList');
    if (notificationList) {
        notificationList.innerHTML = `
            <div class="notification-item" style="text-align: center; padding: 40px 20px; cursor: default;">
                <div class="notification-icon" style="background: rgba(220, 53, 69, 0.1); color: #dc3545; margin: 0 auto 15px;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p style="color: #dc3545; margin: 0;">${escapeHtml(message)}</p>
            </div>
        `;
    }
}

// Fonction utilitaire pour échapper le HTML et éviter les failles XSS
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Nettoyer l'intervalle quand on quitte la page
window.addEventListener('beforeunload', function() {
    if (notificationRefreshInterval) {
        clearInterval(notificationRefreshInterval);
    }
});
</script>