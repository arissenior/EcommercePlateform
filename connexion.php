<?php
$page_title = "Connexion à votre compte";
$page_description = "Connectez-vous à votre compte ChaussuresStore pour accéder à vos commandes, favoris et préférences.";
$page_scripts = ['auth.js', 'connexion.js'];

include 'includes/header.php';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = secure_data($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    $errors = [];
    
    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Veuillez entrer une adresse email valide";
    }
    
    if (empty($password)) {
        $errors[] = "Veuillez entrer votre mot de passe";
    }
    
    if (empty($errors)) {
        if (login_client($email, $password)) {
            // Connexion réussie
            if ($remember) {
                // Créer un token de remember me
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 jours
                
                $stmt = $pdo->prepare("INSERT INTO remember_tokens (client_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['client_id'], $token, date('Y-m-d H:i:s', $expiry)]);
                
                setcookie('remember_token', $token, $expiry, '/', '', true, true);
            }
            
            // Redirection vers la page précédente ou l'accueil
            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            
            $_SESSION['message'] = "Connexion réussie!";
            header('Location: ' . $redirect);
            exit;
        } else {
            $errors[] = "Email ou mot de passe incorrect";
        }
    }
}

// Vérifier si l'utilisateur est déjà connecté
if (is_client_logged_in()) {
    header('Location: mon-compte.php');
    exit;
}

// Enregistrer la page actuelle pour redirection après connexion
if (!isset($_SESSION['redirect_after_login'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? 'index.php';
}
?>

<div class="auth-page">
    <div class="container">
        <div class="auth-container">
            <!-- Illustration ou bannière -->
            <div class="auth-hero">
                <div class="hero-content">
                    <h1>Content de vous revoir !</h1>
                    <p>Accédez à votre compte pour gérer vos commandes, favoris et préférences.</p>
                    <div class="hero-features">
                        <div class="feature">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Suivez vos commandes</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-heart"></i>
                            <span>Accédez à vos favoris</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-tag"></i>
                            <span>Bénéficiez d'offres exclusives</span>
                        </div>
                    </div>
                </div>
                <div class="hero-image">
                    <img src="images/auth/login-hero.jpg" alt="Connexion ChaussuresStore">
                </div>
            </div>

            <div class="auth-form-container">
                <div class="auth-form-wrapper">
                    <div class="auth-header">
                        <h2>Connexion</h2>
                        <p>Pas encore de compte ? <a href="inscription.php" class="auth-link">Créer un compte</a></p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="auth-form" id="loginForm">
                        <div class="form-group">
                            <label for="email" class="form-label">Adresse email</label>
                            <div class="input-with-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo $_POST['email'] ?? ''; ?>" 
                                       class="form-input" 
                                       placeholder="votre@email.com"
                                       required>
                            </div>
                            <div class="form-feedback" id="emailFeedback"></div>
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="input-with-icon password-toggle">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" 
                                       class="form-input" 
                                       placeholder="Votre mot de passe"
                                       required>
                                <button type="button" class="password-toggle-btn">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-feedback" id="passwordFeedback"></div>
                        </div>

                        <div class="form-options">
                            <label class="checkbox-label">
                                <input type="checkbox" name="remember" id="remember">
                                <span class="checkmark"></span>
                                Se souvenir de moi
                            </label>
                            <a href="mot-de-passe-oublie.php" class="forgot-password">Mot de passe oublié ?</a>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary btn-auth">
                            <i class="fas fa-sign-in-alt"></i>
                            Se connecter
                        </button>

                        <div class="auth-divider">
                            <span>Ou connectez-vous avec</span>
                        </div>

                        <div class="social-auth">
                            <button type="button" class="btn btn-social btn-google">
                                <i class="fab fa-google"></i>
                                Google
                            </button>
                            <button type="button" class="btn btn-social btn-facebook">
                                <i class="fab fa-facebook-f"></i>
                                Facebook
                            </button>
                        </div>
                    </form>

                    <div class="auth-security">
                        <div class="security-info">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <strong>Vos données sont sécurisées</strong>
                                <p>Nous protégeons vos informations personnelles</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de sécurité -->
<div id="securityModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Connexion sécurisée</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="security-check">
                <i class="fas fa-shield-check"></i>
                <p>Nous vérifions la sécurité de votre connexion...</p>
                <div class="loading-spinner"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginManager = new LoginManager();
    loginManager.init();
});

class LoginManager {
    constructor() {
        this.form = document.getElementById('loginForm');
        this.emailInput = document.getElementById('email');
        this.passwordInput = document.getElementById('password');
        this.submitBtn = this.form.querySelector('button[type="submit"]');
    }

    init() {
        this.initPasswordToggle();
        this.initFormValidation();
        this.initSocialAuth();
        this.initSecurityChecks();
    }

    initPasswordToggle() {
        const toggleBtn = document.querySelector('.password-toggle-btn');
        const passwordInput = this.passwordInput;

        toggleBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    }

    initFormValidation() {
        // Validation en temps réel
        this.emailInput.addEventListener('blur', () => this.validateEmail());
        this.passwordInput.addEventListener('blur', () => this.validatePassword());

        // Validation à la soumission
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
    }

    validateEmail() {
        const email = this.emailInput.value.trim();
        const feedback = document.getElementById('emailFeedback');
        
        if (!email) {
            this.showFeedback(feedback, 'Veuillez entrer votre email', 'error');
            return false;
        }
        
        if (!this.isValidEmail(email)) {
            this.showFeedback(feedback, 'Format d\'email invalide', 'error');
            return false;
        }
        
        this.showFeedback(feedback, 'Email valide', 'success');
        return true;
    }

    validatePassword() {
        const password = this.passwordInput.value;
        const feedback = document.getElementById('passwordFeedback');
        
        if (!password) {
            this.showFeedback(feedback, 'Veuillez entrer votre mot de passe', 'error');
            return false;
        }
        
        if (password.length < 6) {
            this.showFeedback(feedback, 'Le mot de passe doit contenir au moins 6 caractères', 'error');
            return false;
        }
        
        this.showFeedback(feedback, 'Mot de passe valide', 'success');
        return true;
    }

    isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    showFeedback(element, message, type) {
        element.textContent = message;
        element.className = `form-feedback ${type}`;
    }

    async handleSubmit(e) {
        e.preventDefault();
        
        const isEmailValid = this.validateEmail();
        const isPasswordValid = this.validatePassword();
        
        if (!isEmailValid || !isPasswordValid) {
            this.showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
            return;
        }

        // Afficher le modal de sécurité
        this.showSecurityModal();
        
        // Simulation de vérification de sécurité
        try {
            await this.performSecurityCheck();
            this.submitForm();
        } catch (error) {
            console.error('Erreur de sécurité:', error);
            this.hideSecurityModal();
            this.showNotification('Erreur de sécurité. Veuillez réessayer.', 'error');
        }
    }

    showSecurityModal() {
        const modal = document.getElementById('securityModal');
        modal.classList.add('active');
    }

    hideSecurityModal() {
        const modal = document.getElementById('securityModal');
        modal.classList.remove('active');
    }

    performSecurityCheck() {
        return new Promise((resolve) => {
            // Simulation de vérifications de sécurité
            setTimeout(() => {
                // Vérifier si l'email est suspect
                const email = this.emailInput.value;
                if (this.isSuspiciousEmail(email)) {
                    resolve(false);
                } else {
                    resolve(true);
                }
            }, 1500);
        });
    }

    isSuspiciousEmail(email) {
        // Liste de domaines suspects (exemple)
        const suspiciousDomains = ['tempmail.com', 'fakeemail.com'];
        const domain = email.split('@')[1];
        return suspiciousDomains.includes(domain);
    }

    submitForm() {
        this.hideSecurityModal();
        this.form.submit();
    }

    initSocialAuth() {
        const googleBtn = document.querySelector('.btn-google');
        const facebookBtn = document.querySelector('.btn-facebook');
        
        googleBtn?.addEventListener('click', () => this.socialLogin('google'));
        facebookBtn?.addEventListener('click', () => this.socialLogin('facebook'));
    }

    socialLogin(provider) {
        // Redirection vers l'authentification sociale
        const url = `api/auth/${provider}.php`;
        window.location.href = url;
    }

    initSecurityChecks() {
        // Vérifier si le navigateur est sécurisé
        this.checkBrowserSecurity();
        
        // Détection de comportement suspect
        this.detectSuspiciousBehavior();
    }

    checkBrowserSecurity() {
        if (!window.isSecureContext) {
            console.warn('Connexion non sécurisée: le contexte n\'est pas HTTPS');
        }
        
        // Vérifier les fonctionnalités de sécurité du navigateur
        if (!window.crypto || !window.crypto.subtle) {
            console.warn('Cryptographie non supportée');
        }
    }

    detectSuspiciousBehavior() {
        let failedAttempts = 0;
        const maxAttempts = 5;
        
        this.form.addEventListener('formdata', (e) => {
            const formData = e.formData;
            const email = formData.get('email');
            
            // Enregistrer la tentative (en production, envoyer au serveur)
            this.logLoginAttempt(email, 'attempt');
        });
    }

    logLoginAttempt(email, type) {
        // En production, envoyer ces données au serveur pour analyse
        console.log(`Tentative de connexion: ${email} - ${type}`);
        
        fetch('/api/log-login-attempt.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                email: email,
                type: type,
                timestamp: new Date().toISOString(),
                userAgent: navigator.userAgent,
                ip: '<?php echo $_SERVER["REMOTE_ADDR"]; ?>'
            })
        }).catch(console.error);
    }

    showNotification(message, type) {
        // Implémentation de notification (identique aux autres fichiers)
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-circle'
        };
        return icons[type] || 'info-circle';
    }
}
</script>

<style>
.auth-page {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 2rem 0;
}

.auth-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
}

.auth-hero {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    padding: 3rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.hero-content h1 {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}

.hero-features {
    margin-top: 2rem;
}

.feature {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.feature i {
    font-size: 1.2rem;
    width: 20px;
}

.hero-image img {
    width: 100%;
    border-radius: 10px;
    margin-top: 2rem;
}

.auth-form-container {
    padding: 3rem;
}

.auth-form-wrapper {
    max-width: 400px;
    margin: 0 auto;
}

.auth-header {
    text-align: center;
    margin-bottom: 2rem;
}

.auth-header h2 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.auth-link {
    color: #667eea;
    text-decoration: none;
    font-weight: 600;
}

.auth-link:hover {
    text-decoration: underline;
}

.auth-form .form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #2d3748;
}

.input-with-icon {
    position: relative;
}

.input-with-icon i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
}

.input-with-icon .form-input {
    padding-left: 3rem;
    padding-right: 3rem;
}

.password-toggle-btn {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #a0aec0;
    cursor: pointer;
}

.form-input {
    width: 100%;
    padding: 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-feedback {
    font-size: 0.875rem;
    margin-top: 0.5rem;
}

.form-feedback.success {
    color: #38a169;
}

.form-feedback.error {
    color: #e53e3e;
}

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.forgot-password {
    color: #667eea;
    text-decoration: none;
    font-size: 0.875rem;
}

.forgot-password:hover {
    text-decoration: underline;
}

.btn-auth {
    width: 100%;
    padding: 1rem;
    font-size: 1rem;
    margin-bottom: 1.5rem;
}

.auth-divider {
    text-align: center;
    margin: 2rem 0;
    position: relative;
}

.auth-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: #e2e8f0;
}

.auth-divider span {
    background: white;
    padding: 0 1rem;
    color: #a0aec0;
    font-size: 0.875rem;
}

.social-auth {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 2rem;
}

.btn-social {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    color: #4a5568;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-google:hover {
    border-color: #db4437;
    color: #db4437;
}

.btn-facebook:hover {
    border-color: #4267B2;
    color: #4267B2;
}

.auth-security {
    border-top: 1px solid #e2e8f0;
    padding-top: 1.5rem;
}

.security-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    color: #718096;
}

.security-info i {
    font-size: 1.5rem;
    color: #38a169;
}

.security-info strong {
    display: block;
    color: #2d3748;
}

.security-info p {
    margin: 0;
    font-size: 0.875rem;
}

/* Modal de sécurité */
.security-check {
    text-align: center;
    padding: 2rem;
}

.security-check i {
    font-size: 3rem;
    color: #38a169;
    margin-bottom: 1rem;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 1rem auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
    .auth-container {
        grid-template-columns: 1fr;
    }
    
    .auth-hero {
        display: none;
    }
    
    .auth-form-container {
        padding: 2rem 1rem;
    }
}
</style>

<?php include 'includes/footer.php'; ?>