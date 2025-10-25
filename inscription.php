<?php
$page_title = "Créer votre compte";
$page_description = "Rejoignez ChaussuresStore et profitez d'avantages exclusifs, suivez vos commandes et enregistrez vos favoris.";
$page_scripts = ['auth.js', 'inscription.js'];

include 'includes/header.php';

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $nom = secure_data($_POST['nom']);
    $prenom = secure_data($_POST['prenom']);
    $email = secure_data($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $telephone = secure_data($_POST['telephone'] ?? '');
    $newsletter = isset($_POST['newsletter']);
    $accept_terms = isset($_POST['accept_terms']);
    
    $errors = [];
    
    // Validation
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire";
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Veuillez entrer une adresse email valide";
    }
    
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire";
    } elseif (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre";
    }
    
    if ($password !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    if (!$accept_terms) {
        $errors[] = "Vous devez accepter les conditions d'utilisation";
    }
    
    if (empty($errors)) {
        $result = register_client($nom, $email, $password, $telephone);
        
        if ($result === true) {
            // Inscription réussie
            if ($newsletter) {
                // Abonner à la newsletter
                $stmt = $pdo->prepare("UPDATE clients SET newsletter = 1 WHERE id = ?");
                $stmt->execute([$_SESSION['client_id']]);
            }
            
            $_SESSION['message'] = "Compte créé avec succès! Bienvenue " . $prenom . "!";
            header('Location: mon-compte.php');
            exit;
        } else {
            $errors[] = $result; // Le message d'erreur de la fonction register_client
        }
    }
}

// Vérifier si l'utilisateur est déjà connecté
if (is_client_logged_in()) {
    header('Location: mon-compte.php');
    exit;
}
?>

<div class="auth-page">
    <div class="container">
        <div class="auth-container">
            <div class="auth-form-container">
                <div class="auth-form-wrapper">
                    <div class="auth-header">
                        <h2>Créer un compte</h2>
                        <p>Déjà inscrit ? <a href="connexion.php" class="auth-link">Se connecter</a></p>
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

                    <form method="POST" class="auth-form" id="registerForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prenom" class="form-label">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" 
                                       value="<?php echo $_POST['prenom'] ?? ''; ?>" 
                                       class="form-input" 
                                       placeholder="Votre prénom"
                                       required>
                                <div class="form-feedback" id="prenomFeedback"></div>
                            </div>
                            <div class="form-group">
                                <label for="nom" class="form-label">Nom *</label>
                                <input type="text" id="nom" name="nom" 
                                       value="<?php echo $_POST['nom'] ?? ''; ?>" 
                                       class="form-input" 
                                       placeholder="Votre nom"
                                       required>
                                <div class="form-feedback" id="nomFeedback"></div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Adresse email *</label>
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
                            <label for="telephone" class="form-label">Téléphone</label>
                            <div class="input-with-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="telephone" name="telephone" 
                                       value="<?php echo $_POST['telephone'] ?? ''; ?>" 
                                       class="form-input" 
                                       placeholder="+237 6XX XX XX XX">
                            </div>
                            <div class="form-feedback" id="telephoneFeedback"></div>
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Mot de passe *</label>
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
                            <div class="password-strength" id="passwordStrength">
                                <div class="strength-bar"></div>
                                <div class="strength-text"></div>
                            </div>
                            <div class="form-feedback" id="passwordFeedback"></div>
                        </div>

                        <div class="form-group">
                            <label for="password_confirm" class="form-label">Confirmer le mot de passe *</label>
                            <div class="input-with-icon password-toggle">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password_confirm" name="password_confirm" 
                                       class="form-input" 
                                       placeholder="Confirmez votre mot de passe"
                                       required>
                                <button type="button" class="password-toggle-btn">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-feedback" id="passwordConfirmFeedback"></div>
                        </div>

                        <div class="form-options">
                            <label class="checkbox-label">
                                <input type="checkbox" name="newsletter" id="newsletter" 
                                       <?php echo isset($_POST['newsletter']) ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                M'abonner à la newsletter pour recevoir les offres exclusives
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="accept_terms" id="accept_terms" 
                                       <?php echo isset($_POST['accept_terms']) ? 'checked' : ''; ?> required>
                                <span class="checkmark"></span>
                                J'accepte les <a href="conditions.php" target="_blank">conditions d'utilisation</a> 
                                et la <a href="confidentialite.php" target="_blank">politique de confidentialité</a> *
                            </label>
                        </div>

                        <button type="submit" name="register" class="btn btn-primary btn-auth">
                            <i class="fas fa-user-plus"></i>
                            Créer mon compte
                        </button>

                        <div class="auth-divider">
                            <span>Ou inscrivez-vous avec</span>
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

                    <div class="auth-benefits">
                        <h3>Avantages de créer un compte</h3>
                        <div class="benefits-grid">
                            <div class="benefit">
                                <i class="fas fa-shopping-bag"></i>
                                <div>
                                    <strong>Suivi des commandes</strong>
                                    <p>Suivez l'état de vos commandes en temps réel</p>
                                </div>
                            </div>
                            <div class="benefit">
                                <i class="fas fa-heart"></i>
                                <div>
                                    <strong>Liste de souhaits</strong>
                                    <p>Enregistrez vos produits favoris</p>
                                </div>
                            </div>
                            <div class="benefit">
                                <i class="fas fa-tag"></i>
                                <div>
                                    <strong>Offres exclusives</strong>
                                    <p>Recevez des promotions personnalisées</p>
                                </div>
                            </div>
                            <div class="benefit">
                                <i class="fas fa-clock"></i>
                                <div>
                                    <strong>Paiement rapide</strong>
                                    <p>Enregistrez vos moyens de paiement</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Illustration côté droit -->
            <div class="auth-hero">
                <div class="hero-content">
                    <h1>Rejoignez notre communauté !</h1>
                    <p>Créez votre compte et découvrez tous les avantages réservés à nos membres.</p>
                    
                    <div class="stats">
                        <div class="stat">
                            <div class="stat-number">50K+</div>
                            <div class="stat-label">Clients satisfaits</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">10K+</div>
                            <div class="stat-label">Produits disponibles</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">24/7</div>
                            <div class="stat-label">Support client</div>
                        </div>
                    </div>
                </div>
                <div class="hero-image">
                    <img src="images/auth/register-hero.jpg" alt="Inscription ChaussuresStore">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const registerManager = new RegisterManager();
    registerManager.init();
});

class RegisterManager {
    constructor() {
        this.form = document.getElementById('registerForm');
        this.passwordInput = document.getElementById('password');
        this.passwordConfirmInput = document.getElementById('password_confirm');
        this.emailInput = document.getElementById('email');
        this.strengthMeter = document.getElementById('passwordStrength');
    }

    init() {
        this.initPasswordToggle();
        this.initPasswordStrength();
        this.initFormValidation();
        this.initSocialAuth();
        this.initRealTimeValidation();
    }

    initPasswordToggle() {
        const toggleBtns = document.querySelectorAll('.password-toggle-btn');
        
        toggleBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        });
    }

    initPasswordStrength() {
        this.passwordInput.addEventListener('input', () => {
            this.updatePasswordStrength();
        });
    }

    updatePasswordStrength() {
        const password = this.passwordInput.value;
        const strength = this.calculatePasswordStrength(password);
        
        const strengthBar = this.strengthMeter.querySelector('.strength-bar');
        const strengthText = this.strengthMeter.querySelector('.strength-text');
        
        strengthBar.className = 'strength-bar ' + strength.class;
        strengthBar.style.width = strength.percentage + '%';
        strengthText.textContent = strength.text;
        strengthText.className = 'strength-text ' + strength.class;
    }

    calculatePasswordStrength(password) {
        let score = 0;
        
        if (password.length >= 8) score += 25;
        if (/[a-z]/.test(password)) score += 25;
        if (/[A-Z]/.test(password)) score += 25;
        if (/[0-9]/.test(password)) score += 15;
        if (/[^A-Za-z0-9]/.test(password)) score += 10;
        
        if (score >= 80) {
            return { class: 'strong', text: 'Fort', percentage: 100 };
        } else if (score >= 60) {
            return { class: 'good', text: 'Bon', percentage: 75 };
        } else if (score >= 40) {
            return { class: 'fair', text: 'Moyen', percentage: 50 };
        } else if (score >= 20) {
            return { class: 'weak', text: 'Faible', percentage: 25 };
        } else {
            return { class: 'very-weak', text: 'Très faible', percentage: 10 };
        }
    }

    initFormValidation() {
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
    }

    initRealTimeValidation() {
        // Validation en temps réel pour tous les champs
        const fields = ['prenom', 'nom', 'email', 'password', 'password_confirm'];
        
        fields.forEach(field => {
            const input = document.getElementById(field);
            input.addEventListener('blur', () => this.validateField(field));
        });
        
        // Validation spéciale pour la confirmation de mot de passe
        this.passwordConfirmInput.addEventListener('input', () => {
            this.validatePasswordConfirm();
        });
    }

    validateField(fieldName) {
        const input = document.getElementById(fieldName);
        const value = input.value.trim();
        const feedback = document.getElementById(fieldName + 'Feedback');
        
        switch(fieldName) {
            case 'prenom':
            case 'nom':
                if (!value) {
                    this.showFeedback(feedback, 'Ce champ est obligatoire', 'error');
                    return false;
                }
                this.showFeedback(feedback, 'Valide', 'success');
                return true;
                
            case 'email':
                if (!value) {
                    this.showFeedback(feedback, 'L\'email est obligatoire', 'error');
                    return false;
                }
                if (!this.isValidEmail(value)) {
                    this.showFeedback(feedback, 'Format d\'email invalide', 'error');
                    return false;
                }
                this.showFeedback(feedback, 'Email valide', 'success');
                return true;
                
            case 'password':
                return this.validatePassword();
                
            case 'password_confirm':
                return this.validatePasswordConfirm();
        }
    }

    validatePassword() {
        const password = this.passwordInput.value;
        const feedback = document.getElementById('passwordFeedback');
        
        if (!password) {
            this.showFeedback(feedback, 'Le mot de passe est obligatoire', 'error');
            return false;
        }
        
        if (password.length < 8) {
            this.showFeedback(feedback, 'Le mot de passe doit contenir au moins 8 caractères', 'error');
            return false;
        }
        
        if (!/(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])/.test(password)) {
            this.showFeedback(feedback, 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre', 'error');
            return false;
        }
        
        this.showFeedback(feedback, 'Mot de passe valide', 'success');
        return true;
    }

    validatePasswordConfirm() {
        const password = this.passwordInput.value;
        const confirm = this.passwordConfirmInput.value;
        const feedback = document.getElementById('passwordConfirmFeedback');
        
        if (!confirm) {
            this.showFeedback(feedback, 'Veuillez confirmer votre mot de passe', 'error');
            return false;
        }
        
        if (password !== confirm) {
            this.showFeedback(feedback, 'Les mots de passe ne correspondent pas', 'error');
            return false;
        }
        
        this.showFeedback(feedback, 'Les mots de passe correspondent', 'success');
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
        
        // Valider tous les champs
        const fields = ['prenom', 'nom', 'email', 'password', 'password_confirm'];
        let isValid = true;
        
        fields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        // Vérifier les conditions
        const termsChecked = document.getElementById('accept_terms').checked;
        if (!termsChecked) {
            this.showNotification('Vous devez accepter les conditions d\'utilisation', 'error');
            isValid = false;
        }
        
        if (!isValid) {
            this.showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
            return;
        }
        
        // Vérifier si l'email existe déjà
        const email = this.emailInput.value;
        const emailExists = await this.checkEmailExists(email);
        
        if (emailExists) {
            this.showFeedback(document.getElementById('emailFeedback'), 'Cet email est déjà utilisé', 'error');
            this.showNotification('Un compte existe déjà avec cet email', 'error');
            return;
        }
        
        // Soumettre le formulaire
        this.form.submit();
    }

    async checkEmailExists(email) {
        try {
            const response = await fetch('/api/check-email.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            });
            
            const data = await response.json();
            return data.exists;
        } catch (error) {
            console.error('Erreur de vérification email:', error);
            return false;
        }
    }

    initSocialAuth() {
        const googleBtn = document.querySelector('.btn-google');
        const facebookBtn = document.querySelector('.btn-facebook');
        
        googleBtn?.addEventListener('click', () => this.socialRegister('google'));
        facebookBtn?.addEventListener('click', () => this.socialRegister('facebook'));
    }

    socialRegister(provider) {
        // Redirection vers l'inscription sociale
        const url = `api/auth/${provider}-register.php`;
        window.location.href = url;
    }

    showNotification(message, type) {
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
/* Styles spécifiques à l'inscription */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.password-strength {
    margin-top: 0.5rem;
}

.strength-bar {
    height: 4px;
    border-radius: 2px;
    transition: all 0.3s ease;
    margin-bottom: 0.25rem;
}

.strength-bar.very-weak {
    background: #e53e3e;
    width: 20%;
}

.strength-bar.weak {
    background: #dd6b20;
    width: 40%;
}

.strength-bar.fair {
    background: #d69e2e;
    width: 60%;
}

.strength-bar.good {
    background: #38a169;
    width: 80%;
}

.strength-bar.strong {
    background: #25855a;
    width: 100%;
}

.strength-text {
    font-size: 0.75rem;
    font-weight: 600;
}

.strength-text.very-weak { color: #e53e3e; }
.strength-text.weak { color: #dd6b20; }
.strength-text.fair { color: #d69e2e; }
.strength-text.good { color: #38a169; }
.strength-text.strong { color: #25855a; }

.auth-benefits {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #e2e8f0;
}

.auth-benefits h3 {
    text-align: center;
    margin-bottom: 1.5rem;
    color: #2d3748;
}

.benefits-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.benefit {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.benefit i {
    color: #667eea;
    font-size: 1.25rem;
    margin-top: 0.25rem;
}

.benefit strong {
    display: block;
    font-size: 0.875rem;
    color: #2d3748;
}

.benefit p {
    margin: 0;
    font-size: 0.75rem;
    color: #718096;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-top: 2rem;
}

.stat {
    text-align: center;
    padding: 1rem;
    background: rgba(255,255,255,0.1);
    border-radius: 8px;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.875rem;
    opacity: 0.9;
}

/* Responsive */
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .benefits-grid {
        grid-template-columns: 1fr;
    }
    
    .stats {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>