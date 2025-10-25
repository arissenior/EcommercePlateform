/**
 * connexion.js - Gestionnaire de la page de connexion
 * Logique spécifique au formulaire de connexion
 */

class LoginManager {
    constructor() {
        this.form = document.getElementById('loginForm');
        this.emailInput = document.getElementById('email');
        this.passwordInput = document.getElementById('password');
        this.rememberCheckbox = document.getElementById('remember');
        this.submitBtn = this.form?.querySelector('button[type="submit"]');
        
        this.attempts = parseInt(sessionStorage.getItem('login_attempts') || '0');
        this.lastAttemptTime = parseInt(sessionStorage.getItem('last_attempt_time') || '0');
        
        this.init();
    }

    init() {
        if (!this.form) return;
        
        this.initPasswordToggle();
        this.initFormValidation();
        this.initSocialAuth();
        this.initSecurityChecks();
        this.initAutoFillDetection();
        this.initRateLimiting();
        
        // Restaurer l'email si "Se souvenir de moi" était coché
        this.restoreSavedEmail();
    }

    /**
     * Basculer la visibilité du mot de passe
     */
    initPasswordToggle() {
        const toggleBtns = document.querySelectorAll('.password-toggle-btn');
        
        toggleBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const input = btn.closest('.password-toggle').querySelector('input');
                const icon = btn.querySelector('i');
                
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
                
                // Accessibilité
                const label = type === 'password' ? 'Afficher le mot de passe' : 'Masquer le mot de passe';
                btn.setAttribute('aria-label', label);
            });
        });
    }

    /**
     * Validation du formulaire
     */
    initFormValidation() {
        // Validation en temps réel
        this.emailInput.addEventListener('blur', () => this.validateEmail());
        this.passwordInput.addEventListener('blur', () => this.validatePassword());
        
        // Validation à la saisie
        this.emailInput.addEventListener('input', this.debounce(() => {
            this.validateEmail();
        }, 300));
        
        this.passwordInput.addEventListener('input', this.debounce(() => {
            this.validatePassword();
        }, 300));
        
        // Validation à la soumission
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
    }

    /**
     * Validation de l'email
     */
    validateEmail() {
        const email = this.emailInput.value.trim();
        const feedback = document.getElementById('emailFeedback');
        
        if (!email) {
            this.showFieldFeedback(feedback, 'Veuillez entrer votre email', 'error');
            return false;
        }
        
        if (!window.authManager.isValidEmail(email)) {
            this.showFieldFeedback(feedback, 'Format d\'email invalide', 'error');
            return false;
        }
        
        // Vérification supplémentaire des domaines suspects
        if (this.isSuspiciousEmail(email)) {
            this.showFieldFeedback(feedback, 'Veuillez utiliser une adresse email valide', 'warning');
            return false;
        }
        
        this.showFieldFeedback(feedback, 'Email valide', 'success');
        return true;
    }

    /**
     * Validation du mot de passe
     */
    validatePassword() {
        const password = this.passwordInput.value;
        const feedback = document.getElementById('passwordFeedback');
        
        if (!password) {
            this.showFieldFeedback(feedback, 'Veuillez entrer votre mot de passe', 'error');
            return false;
        }
        
        if (password.length < 6) {
            this.showFieldFeedback(feedback, 'Le mot de passe doit contenir au moins 6 caractères', 'error');
            return false;
        }
        
        this.showFieldFeedback(feedback, 'Mot de passe valide', 'success');
        return true;
    }

    /**
     * Vérification des emails suspects
     */
    isSuspiciousEmail(email) {
        const suspiciousDomains = [
            'tempmail.com', 'throwaway.com', 'fakeinbox.com',
            'guerrillamail.com', 'mailinator.com', '10minutemail.com'
        ];
        
        const domain = email.split('@')[1];
        return suspiciousDomains.includes(domain);
    }

    /**
     * Affichage du feedback de champ
     */
    showFieldFeedback(element, message, type) {
        if (!element) return;
        
        element.textContent = message;
        element.className = `form-feedback ${type}`;
        
        // Mise à jour visuelle du champ
        const input = element.closest('.form-group')?.querySelector('input');
        if (input) {
            input.classList.remove('input-success', 'input-error', 'input-warning');
            if (type !== 'success') {
                input.classList.add(`input-${type}`);
            }
        }
    }

    /**
     * Gestion de la soumission du formulaire
     */
    async handleSubmit(e) {
        e.preventDefault();
        
        // Vérification du rate limiting
        if (this.isRateLimited()) {
            window.authManager.showNotification('Trop de tentatives. Veuillez réessayer dans quelques minutes.', 'error');
            return;
        }
        
        // Validation des champs
        const isEmailValid = this.validateEmail();
        const isPasswordValid = this.validatePassword();
        
        if (!isEmailValid || !isPasswordValid) {
            window.authManager.showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
            return;
        }
        
        // Vérifications de sécurité
        const securityCheck = await this.performSecurityCheck();
        if (!securityCheck.secure) {
            window.authManager.showNotification(securityCheck.message, 'warning');
            return;
        }
        
        // Tentative de connexion
        await this.attemptLogin();
    }

    /**
     * Vérification du rate limiting
     */
    isRateLimited() {
        const now = Date.now();
        const timeSinceLastAttempt = now - this.lastAttemptTime;
        
        // Réinitialiser après 15 minutes
        if (timeSinceLastAttempt > 15 * 60 * 1000) {
            this.attempts = 0;
            this.lastAttemptTime = 0;
            sessionStorage.removeItem('login_attempts');
            sessionStorage.removeItem('last_attempt_time');
            return false;
        }
        
        // Bloquer après 5 tentatives
        return this.attempts >= 5;
    }

    /**
     * Vérifications de sécurité avant connexion
     */
    async performSecurityCheck() {
        this.showSecurityModal();
        
        try {
            const checks = await Promise.allSettled([
                this.checkIPReputation(),
                this.checkBrowserFingerprint(),
                this.checkTimePattern()
            ]);
            
            const results = checks.map(check => 
                check.status === 'fulfilled' ? check.value : { secure: false, reason: 'check_failed' }
            );
            
            const insecureChecks = results.filter(result => !result.secure);
            
            if (insecureChecks.length > 0) {
                return {
                    secure: false,
                    message: 'Problème de sécurité détecté. Veuillez réessayer.'
                };
            }
            
            return { secure: true };
            
        } catch (error) {
            console.error('Erreur vérification sécurité:', error);
            return { secure: true }; // Laisser passer en cas d'erreur
        } finally {
            this.hideSecurityModal();
        }
    }

    /**
     * Vérification de la réputation IP
     */
    async checkIPReputation() {
        // En production, faire une requête vers un service de réputation
        // Pour l'instant, simulation
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({ secure: true });
            }, 500);
        });
    }

    /**
     * Vérification de l'empreinte navigateur
     */
    async checkBrowserFingerprint() {
        const fingerprint = this.generateBrowserFingerprint();
        
        // Vérifier contre les empreintes connues comme suspectes
        const suspiciousPatterns = [
            'automated_browser',
            'headless_chrome'
        ];
        
        const isSuspicious = suspiciousPatterns.some(pattern => 
            fingerprint.includes(pattern)
        );
        
        return { secure: !isSuspicious };
    }

    /**
     * Génération d'empreinte navigateur simplifiée
     */
    generateBrowserFingerprint() {
        const components = [
            navigator.userAgent,
            navigator.language,
            screen.width + 'x' + screen.height,
            navigator.platform,
            !!window.chrome,
            !!window.opr,
            !!window.safari
        ];
        
        return components.join('|');
    }

    /**
     * Vérification du pattern temporel
     */
    async checkTimePattern() {
        const now = new Date();
        const hour = now.getHours();
        
        // Connexions très tardives ou très matinales considérées comme suspectes
        const isSuspiciousTime = hour < 6 || hour > 23;
        
        return { secure: !isSuspiciousTime };
    }

    /**
     * Tentative de connexion
     */
    async attemptLogin() {
        const formData = new FormData(this.form);
        const originalBtnText = this.submitBtn.innerHTML;
        
        // État de chargement
        this.submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion...';
        this.submitBtn.disabled = true;
        
        try {
            // Journaliser la tentative
            this.recordLoginAttempt(formData.get('email'));
            
            const response = await fetch(this.form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.handleLoginSuccess(result);
            } else {
                this.handleLoginError(result);
            }
            
        } catch (error) {
            this.handleLoginError({ 
                message: 'Erreur de connexion au serveur',
                error: error.message 
            });
        } finally {
            this.submitBtn.innerHTML = originalBtnText;
            this.submitBtn.disabled = false;
        }
    }

    /**
     * Journalisation des tentatives de connexion
     */
    recordLoginAttempt(email) {
        this.attempts++;
        this.lastAttemptTime = Date.now();
        
        sessionStorage.setItem('login_attempts', this.attempts.toString());
        sessionStorage.setItem('last_attempt_time', this.lastAttemptTime.toString());
        
        // Envoyer au serveur en production
        window.authManager.logSecurityEvent('login_attempt', { 
            email: this.maskEmail(email),
            attempts: this.attempts,
            timestamp: new Date().toISOString()
        });
    }

    /**
     * Masquage de l'email pour la journalisation
     */
    maskEmail(email) {
        const [local, domain] = email.split('@');
        const maskedLocal = local.length > 2 ? 
            local[0] + '*'.repeat(local.length - 2) + local[local.length - 1] : 
            '*'.repeat(local.length);
        return `${maskedLocal}@${domain}`;
    }

    /**
     * Gestion de la connexion réussie
     */
    handleLoginSuccess(result) {
        window.authManager.showNotification('Connexion réussie! Redirection...', 'success');
        
        // Journaliser la connexion réussie
        window.authManager.logSecurityEvent('login_success', {
            timestamp: new Date().toISOString()
        });
        
        // Redirection
        setTimeout(() => {
            window.location.href = result.redirect || '/mon-compte.php';
        }, 1500);
    }

    /**
     * Gestion des erreurs de connexion
     */
    handleLoginError(error) {
        window.authManager.handleAuthError(error, 'login');
        
        // Effet visuel d'erreur
        this.form.classList.add('form-error');
        setTimeout(() => {
            this.form.classList.remove('form-error');
        }, 2000);
        
        // Augmenter le compteur de tentatives
        this.recordLoginAttempt(this.emailInput.value);
        
        // Afficher les tentatives restantes
        const remainingAttempts = 5 - this.attempts;
        if (remainingAttempts > 0 && remainingAttempts <= 3) {
            window.authManager.showNotification(
                `${remainingAttempts} tentative(s) restante(s) avant blocage temporaire`,
                'warning',
                3000
            );
        }
    }

    /**
     * Authentification sociale
     */
    initSocialAuth() {
        const googleBtn = document.querySelector('.btn-google');
        const facebookBtn = document.querySelector('.btn-facebook');
        
        googleBtn?.addEventListener('click', () => this.socialLogin('google'));
        facebookBtn?.addEventListener('click', () => this.socialLogin('facebook'));
    }

    /**
     * Connexion via réseaux sociaux
     */
    async socialLogin(provider) {
        try {
            // Ouvrir la fenêtre d'authentification
            const authWindow = window.open(
                `/api/auth/${provider}.php`,
                `${provider}Login`,
                'width=600,height=600'
            );
            
            // Écouter la réponse
            const checkAuth = setInterval(() => {
                if (authWindow.closed) {
                    clearInterval(checkAuth);
                    this.checkSocialAuthStatus(provider);
                }
            }, 500);
            
        } catch (error) {
            window.authManager.showNotification(`Erreur avec ${provider}`, 'error');
        }
    }

    /**
     * Vérification du statut d'authentification sociale
     */
    async checkSocialAuthStatus(provider) {
        try {
            const response = await fetch(`/api/auth/${provider}-status.php`);
            const result = await response.json();
            
            if (result.success) {
                window.authManager.showNotification(`Connexion ${provider} réussie!`, 'success');
                window.location.href = result.redirect || '/mon-compte.php';
            } else {
                window.authManager.showNotification(`Échec de connexion ${provider}`, 'error');
            }
        } catch (error) {
            window.authManager.showNotification('Erreur de vérification', 'error');
        }
    }

    /**
     * Vérifications de sécurité supplémentaires
     */
    initSecurityChecks() {
        this.checkReferrer();
        this.checkForMaliciousScripts();
        this.initCaptchaIfNeeded();
    }

    /**
     * Vérification du referrer
     */
    checkReferrer() {
        const referrer = document.referrer;
        const allowedDomains = [window.location.origin, ''];
        
        if (!allowedDomains.some(domain => referrer.startsWith(domain))) {
            window.authManager.logSecurityEvent('suspicious_referrer', { referrer });
        }
    }

    /**
     * Détection de scripts malveillants
     */
    checkForMaliciousScripts() {
        // Vérifier les scripts non autorisés
        const scripts = document.querySelectorAll('script[src]');
        scripts.forEach(script => {
            const src = script.getAttribute('src');
            if (src && !this.isAllowedScript(src)) {
                window.authManager.logSecurityEvent('suspicious_script', { src });
            }
        });
    }

    /**
     * Vérification des scripts autorisés
     */
    isAllowedScript(src) {
        const allowedDomains = [
            window.location.origin,
            'https://cdnjs.cloudflare.com',
            'https://fonts.googleapis.com',
            'https://kit.fontawesome.com'
        ];
        
        return allowedDomains.some(domain => src.startsWith(domain));
    }

    /**
     * Initialisation du CAPTCHA si nécessaire
     */
    initCaptchaIfNeeded() {
        if (this.attempts >= 3) {
            this.loadCaptcha();
        }
    }

    /**
     * Chargement du CAPTCHA
     */
    loadCaptcha() {
        // Implémentation du CAPTCHA
        const captchaContainer = document.getElementById('captcha-container');
        if (captchaContainer && !captchaContainer.innerHTML) {
            captchaContainer.innerHTML = `
                <div class="captcha">
                    <label for="captcha">Vérification de sécurité</label>
                    <div class="captcha-challenge">
                        <span id="captcha-text">2 + 3 = </span>
                        <input type="text" id="captcha" name="captcha" required maxlength="2">
                    </div>
                </div>
            `;
            
            this.generateCaptcha();
        }
    }

    /**
     * Génération du CAPTCHA
     */
    generateCaptcha() {
        const num1 = Math.floor(Math.random() * 10);
        const num2 = Math.floor(Math.random() * 10);
        const captchaText = document.getElementById('captcha-text');
        
        if (captchaText) {
            captchaText.textContent = `${num1} + ${num2} = `;
            sessionStorage.setItem('captcha_answer', (num1 + num2).toString());
        }
    }

    /**
     * Détection de l'auto-remplissage
     */
    initAutoFillDetection() {
        let filled = false;
        
        const checkAutoFill = setInterval(() => {
            if (this.emailInput.value && this.passwordInput.value && !filled) {
                filled = true;
                window.authManager.logSecurityEvent('autofill_detected', {
                    field: 'login_form'
                });
            }
        }, 100);
        
        // Nettoyer après 5 secondes
        setTimeout(() => {
            clearInterval(checkAutoFill);
        }, 5000);
    }

    /**
     * Restaurer l'email sauvegardé
     */
    restoreSavedEmail() {
        try {
            const savedEmail = localStorage.getItem('remembered_email');
            if (savedEmail && this.emailInput && !this.emailInput.value) {
                this.emailInput.value = savedEmail;
                this.rememberCheckbox.checked = true;
            }
        } catch (error) {
            console.warn('Impossible de restaurer l\'email:', error);
        }
    }

    /**
     * Modal de sécurité
     */
    showSecurityModal() {
        let modal = document.getElementById('securityModal');
        
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'securityModal';
            modal.className = 'modal security-modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>🔒 Vérification de sécurité</h3>
                    </div>
                    <div class="modal-body">
                        <div class="security-check">
                            <i class="fas fa-shield-check"></i>
                            <p>Nous vérifions la sécurité de votre connexion...</p>
                            <div class="security-steps">
                                <div class="step active">Vérification du navigateur</div>
                                <div class="step">Analyse des données</div>
                                <div class="step">Validation finale</div>
                            </div>
                            <div class="loading-spinner"></div>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        
        modal.classList.add('active');
    }

    /**
     * Masquer le modal de sécurité
     */
    hideSecurityModal() {
        const modal = document.getElementById('securityModal');
        if (modal) {
            modal.classList.remove('active');
        }
    }

    /**
     * Fonction debounce
     */
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier si nous sommes sur la page de connexion
    if (document.getElementById('loginForm')) {
        window.loginManager = new LoginManager();
    }
    
    // Gestion de la redirection après connexion
    const redirectReason = sessionStorage.getItem('login_redirect_reason');
    if (redirectReason) {
        window.authManager?.showNotification(redirectReason, 'info');
        sessionStorage.removeItem('login_redirect_reason');
    }
});

// Gestion des erreurs globales
window.addEventListener('error', function(e) {
    window.authManager?.logSecurityEvent('global_error', {
        message: e.message,
        filename: e.filename,
        lineno: e.lineno,
        colno: e.colno
    });
});

// Gestion des promesses rejetées
window.addEventListener('unhandledrejection', function(e) {
    window.authManager?.logSecurityEvent('unhandled_promise_rejection', {
        reason: e.reason?.message || e.reason
    });
});