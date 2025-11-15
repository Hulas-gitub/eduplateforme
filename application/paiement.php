<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform - Paiement</title>
        <link rel="icon" type="image/png" href="assets/images/logo.png ">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #0a0e27;
            --bg-secondary: #1a1f3a;
            --bg-card: #141829;
            --text-primary: #ffffff;
            --text-secondary: #94a3b8;
            --border-color: #2d3250;
            --accent-color: #4F7CFF;
            --accent-hover: #3D6AE8;
            --card-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --purple-color: #8b5cf6;
            --highlight-color: #FFD700;
            --input-bg: #0f1323;
            --hover-bg: rgba(79, 124, 255, 0.1);
        }

        [data-theme="light"] {
            --bg-primary: #f8f9fa;
            --bg-secondary: #ffffff;
            --bg-card: #ffffff;
            --text-primary: #1a1a1a;
            --text-secondary: #6c757d;
            --border-color: #e9ecef;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            --input-bg: #f8f9fa;
            --hover-bg: rgba(79, 124, 255, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, var(--bg-primary) 0%, #1a1f3a 100%);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 20px;
            margin: 0;
            transition: all 0.3s ease;
        }

        [data-theme="light"] body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .header-controls {
            position: fixed;
            top: 20px;
            left: 20px;
            right: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
        }

        .back-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .back-btn:hover {
            background: var(--accent-color);
            transform: translateX(-3px);
        }

        .theme-toggle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 20px;
        }

        .theme-toggle:hover {
            background: var(--accent-color);
            transform: scale(1.1);
        }

        .main-container {
            max-width: 1200px;
            margin: 100px auto 40px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeInDown 0.6s ease;
        }

        .page-title h1 {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--accent-color), var(--purple-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .page-title p {
            color: var(--text-secondary);
            font-size: 16px;
        }

        .checkout-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            animation: fadeInUp 0.6s ease;
        }

        @media (min-width: 968px) {
            .checkout-container {
                grid-template-columns: 1fr 400px;
            }
        }

        .checkout-form {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--card-shadow);
        }

        .checkout-form h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .checkout-form h2 i {
            color: var(--success-color);
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .payment-method {
            padding: 20px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: var(--input-bg);
            position: relative;
            overflow: hidden;
        }

        .payment-method::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(79, 124, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .payment-method:hover::before {
            left: 100%;
        }

        .payment-method:hover {
            border-color: var(--accent-color);
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(79, 124, 255, 0.3);
        }

        .payment-method.selected {
            border-color: var(--accent-color);
            background: var(--hover-bg);
            box-shadow: 0 0 0 3px rgba(79, 124, 255, 0.2);
        }

        .payment-method.selected::after {
            content: '✓';
            position: absolute;
            top: 8px;
            right: 8px;
            width: 24px;
            height: 24px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }

        .payment-method img {
            width: 90px;
            height: 45px;
            object-fit: contain;
            filter: brightness(0.9);
            transition: filter 0.3s ease;
        }

        [data-theme="light"] .payment-method img {
            filter: brightness(1);
        }

        .payment-method:hover img {
            filter: brightness(1.1);
        }

        .payment-method[data-method="mobicash"] img,
        .payment-method[data-method="airtel"] img {
            width: 100px;
            height: 50px;
        }

        .payment-form {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .payment-form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-group label i {
            color: var(--accent-color);
            font-size: 12px;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(79, 124, 255, 0.1);
        }

        .form-group input::placeholder {
            color: var(--text-secondary);
        }

        .card-icons {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-top: 10px;
        }

        .card-icons img {
            height: 28px;
            width: auto;
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }

        .card-icons img:hover {
            opacity: 1;
        }

        .pay-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #FF9500, #FFB84D);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            margin: 25px 0 15px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(255, 149, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .pay-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.5s ease, height 0.5s ease;
        }

        .pay-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .pay-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(255, 149, 0, 0.4);
        }

        .pay-btn:active {
            transform: translateY(0);
        }

        .security-note {
            font-size: 13px;
            color: var(--text-secondary);
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .checkout-summary {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--card-shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .summary-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .summary-header i {
            font-size: 48px;
            color: var(--accent-color);
            margin-bottom: 15px;
        }

        .summary-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .summary-header p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .summary-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-color), transparent);
            margin: 25px 0;
        }

        .summary-total {
            text-align: center;
            padding: 25px;
            background: var(--hover-bg);
            border-radius: 16px;
            border: 2px solid var(--accent-color);
        }

        .summary-total-label {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .summary-total-amount {
            font-size: 36px;
            font-weight: 800;
            color: var(--highlight-color);
            text-shadow: 0 0 20px rgba(255, 215, 0, 0.3);
        }

        .summary-features {
            margin-top: 25px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            color: var(--text-secondary);
            font-size: 14px;
        }

        .feature-item i {
            color: var(--success-color);
            font-size: 16px;
        }

        .popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90%;
            max-width: 420px;
            background: var(--bg-card);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            padding: 40px;
            text-align: center;
            z-index: 1002;
            animation: popupIn 0.4s ease;
        }

        .popup.active {
            display: block;
        }

        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1001;
        }

        .popup-overlay.active {
            display: block;
        }

        .popup i {
            font-size: 64px;
            color: var(--success-color);
            margin-bottom: 20px;
            animation: checkmark 0.6s ease;
        }

        .popup h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .popup p {
            color: var(--text-secondary);
            margin-bottom: 25px;
            font-size: 15px;
        }

        .popup-btn {
            padding: 14px 32px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .popup-btn:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes popupIn {
            from {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.8);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }

        @keyframes checkmark {
            0% {
                transform: scale(0) rotate(-45deg);
            }
            50% {
                transform: scale(1.2) rotate(0deg);
            }
            100% {
                transform: scale(1) rotate(0deg);
            }
        }

        @media (max-width: 768px) {
            .header-controls {
                flex-direction: row;
            }

            .main-container {
                margin-top: 100px;
            }

            .checkout-form, .checkout-summary {
                padding: 25px;
            }

            .page-title h1 {
                font-size: 24px;
            }

            .payment-methods {
                grid-template-columns: repeat(2, 1fr);
            }

            .summary-total-amount {
                font-size: 28px;
            }
        }
    </style>
</head>
<body data-theme="dark">
    <!-- Contrôles en-tête -->
    <div class="header-controls">
        <a href="#" onclick="goBack()" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Retour
        </a>
        <div class="theme-toggle" onclick="toggleTheme()">
            <i class="fas fa-moon" id="themeIcon"></i>
        </div>
    </div>

    <div class="main-container">
        <!-- Titre de la page -->
        <div class="page-title">
            <h1><i class="fas fa-shield-alt"></i> Paiement Sécurisé</h1>
            <p>Complétez votre inscription en toute sécurité</p>
        </div>

        <div class="checkout-container">
            <!-- Formulaire de paiement -->
            <div class="checkout-form">
                <h2><i class="fas fa-credit-card"></i> Choisissez votre méthode de paiement</h2>

                <div class="payment-methods" id="paymentMethods">
                    <div class="payment-method" data-method="mobicash">
                        <img src="assets/images/mobicash.png" alt="Mobicash">
                    </div>
                    <div class="payment-method" data-method="airtel">
                        <img src="assets/images/airtel.png" alt="Airtel Money">
                    </div>
                    <div class="payment-method" data-method="visa">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/1200px-Visa_Inc._logo.svg.png" alt="Visa">
                    </div>
                    <div class="payment-method" data-method="mastercard">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1200px-Mastercard-logo.svg.png" alt="Mastercard">
                    </div>
                    <div class="payment-method" data-method="discover">
                        <img src="assets/images/discover.png" alt="Discover">
                    </div>
                    <div class="payment-method" data-method="paypal">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/1200px-PayPal.svg.png" alt="PayPal">
                    </div>
                </div>

                <!-- Formulaire Mobicash -->
                <form class="payment-form" id="mobicashForm">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Numéro de téléphone</label>
                        <input type="tel" placeholder="Ex: 070000000" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Code secret</label>
                        <input type="password" placeholder="****" required>
                    </div>
                    <button type="button" class="pay-btn" onclick="validatePayment()">
                        <i class="fas fa-check-circle"></i> Net à payer 25000 XAF
                    </button>
                    <p class="security-note"><i class="fas fa-shield-alt"></i> Paiement sécurisé à 100%</p>
                </form>

                <!-- Formulaire Airtel Money -->
                <form class="payment-form" id="airtelForm">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Numéro de téléphone</label>
                        <input type="tel" placeholder="Ex: 060000000" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Code secret</label>
                        <input type="password" placeholder="****" required>
                    </div>
                    <button type="button" class="pay-btn" onclick="validatePayment()">
                        <i class="fas fa-check-circle"></i> Net à payer 25000 XAF
                    </button>
                    <p class="security-note"><i class="fas fa-shield-alt"></i> Paiement sécurisé à 100%</p>
                </form>

                <!-- Formulaire Carte (Visa, Mastercard, Discover) -->
                <form class="payment-form" id="cardForm">
                    <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Numéro de carte</label>
                        <input type="text" placeholder="1234 1234 1234 1234" required>
                        <div class="card-icons">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/1200px-Visa_Inc._logo.svg.png" alt="Visa">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1200px-Mastercard-logo.svg.png" alt="Mastercard">
                            <img src="assets/images/discover.png" alt="Discover">
                        </div>
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <div class="form-group" style="flex: 1;">
                            <label><i class="fas fa-calendar"></i> Expiration</label>
                            <input type="text" placeholder="MM / YY" required>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label><i class="fas fa-key"></i> CVC</label>
                            <input type="text" placeholder="CVC" required>
                        </div>
                    </div>
                    <button type="button" class="pay-btn" onclick="validatePayment()">
                        <i class="fas fa-check-circle"></i> Net à payer 25000 XAF
                    </button>
                    <p class="security-note"><i class="fas fa-shield-alt"></i> Paiement sécurisé par Stripe</p>
                </form>

                <!-- Formulaire PayPal -->
                <form class="payment-form" id="paypalForm">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email PayPal</label>
                        <input type="email" placeholder="exemple@domaine.com" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Mot de passe</label>
                        <input type="password" placeholder="********" required>
                    </div>
                    <button type="button" class="pay-btn" onclick="validatePayment()">
                        <i class="fas fa-check-circle"></i> Net à payer 25000 XAF
                    </button>
                    <p class="security-note"><i class="fas fa-shield-alt"></i> Paiement sécurisé par PayPal</p>
                </form>
            </div>

            <!-- Récapitulatif -->
            <div class="checkout-summary">
                <div class="summary-header">
                    <i class="fas fa-receipt"></i>
                    <h3>Récapitulatif</h3>
                    <p>Détails de votre paiement en fonction du nombre de matère choisies</p>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <div class="summary-total-label">Total à payer</div>
                    <div class="summary-total-amount">25000 XAF</div>
                </div>

                <div class="summary-features">
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Accès complet aux cours</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Support 24/7</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay pour popup -->
    <div class="popup-overlay" id="popupOverlay"></div>

    <!-- Popup de succès -->
    <div class="popup" id="successPopup">
        <i class="fas fa-check-circle"></i>
        <h3>Paiement réussi !</h3>
        <p>Votre paiement a été validé avec succès. Vous allez être redirigé vers votre tableau de bord.</p>
        <button class="popup-btn" onclick="redirectToDashboard()">
            <i class="fas fa-arrow-right"></i> Accéder au tableau de bord
        </button>
    </div>

    <script>
        // Gestion du thème
        function toggleTheme() {
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const currentTheme = body.getAttribute('data-theme');
            
            if (currentTheme === 'dark') {
                body.setAttribute('data-theme', 'light');
                themeIcon.className = 'fas fa-sun';
            } else {
                body.setAttribute('data-theme', 'dark');
                themeIcon.className = 'fas fa-moon';
            }
        }

        // Bouton retour
        function goBack() {
            window.history.back();
        }

        // Sélection de la méthode de paiement
        const paymentMethods = document.querySelectorAll('.payment-method');
        const paymentForms = document.querySelectorAll('.payment-form');

        paymentMethods.forEach(method => {
            method.addEventListener('click', () => {
                paymentMethods.forEach(m => m.classList.remove('selected'));
                paymentForms.forEach(f => f.classList.remove('active'));

                method.classList.add('selected');
                const methodId = method.getAttribute('data-method');
                if (methodId === 'visa' || methodId === 'mastercard' || methodId === 'discover') {
                    document.getElementById('cardForm').classList.add('active');
                } else {
                    document.getElementById(`${methodId}Form`).classList.add('active');
                }
            });
        });

        // Validation de paiement
        function validatePayment() {
            setTimeout(() => {
                document.getElementById('popupOverlay').classList.add('active');
                document.getElementById('successPopup').classList.add('active');
            }, 1500);
        }

        // Redirection après succès
        function redirectToDashboard() {
            window.location.href = 'tableau-de-bord-eleve.php';
        }
    </script>
</body>
</html>