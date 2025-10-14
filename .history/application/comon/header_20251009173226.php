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
