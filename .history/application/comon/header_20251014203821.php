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
            <span class="notification-badge">5</span>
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

 <div class="notification-popup" id="notificationPopup">
        <div class="notification-header">
            <h3>Notifications</h3>
            <span class="mark-read-btn">Tout marquer lu</span>
        </div>
        <div class="notification-list">
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(79, 124, 255, 0.1); color: #4F7CFF;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="notification-content">
                    <h4>Nouveau devoir disponible</h4>
                    <p>Mathématiques - Exercices sur les dérivées</p>
                    <span class="notification-time">Il y a 2 jours</span>
                </div>
            </div>
            <div class="notification-item unread">
                <div class="notification-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir à rendre</h4>
                    <p>Votre devoir de Français est à rendre demain</p>
                    <span class="notification-time">Il y a 1 jour</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="notification-content">
                    <h4>Rappel de devoir</h4>
                    <p>Vous avez un devoir de Physique à rendre dans 3 jours</p>
                    <span class="notification-time">Il y a 3 jours</span>
                </div>
            </div>
            <div class="notification-item">
                <div class="notification-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="notification-content">
                    <h4>Devoir corrigé</h4>
                    <p>Votre devoir d'Histoire a été corrigé</p>
                    <span class="notification-time">Il y a 5 jours</span>
                </div>
            </div>
        </div>
    </div>
 