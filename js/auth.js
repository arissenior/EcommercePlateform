/**
 * auth.js - Gestionnaire d'authentification global
 * Fonctions réutilisables pour la sécurité et l'authentification
 */

class AuthManager {
    constructor() {
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        this.init();
    }

    init() {
        this.setupSecurityHeaders();
        this.setupTokenRefresh();
        this.setupActivityTracking();
        this.setupAutoLogout();
    }

    /**
     * Configuration des en-têtes de sécurité pour les requêtes AJAX
     */
    setupSecurityHeaders() {
        // Intercepteur pour ajouter le token CSRF à toutes les requêtes AJAX
        const originalFetch = window.fetch;
        window.fetch = (...args) => {
            let [url, options = {}] = args;
            
            if (this.csrfToken && this.isSameOrigin(url)) {
                options.headers = {
                    ...options.headers,
                    'X-CSRF-TOKEN': this.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                };
            }
            
            return originalFetch(url, options);
        };
    }

    /**
     * Vérifie si une URL est de la même origine
     */
    isSameOrigin(url) {
        try {
            const urlObj = new URL(url, window.location.origin);
            return urlObj.origin === window.location.origin;
        } catch {
            return false;
        }
    }

    /**
     * Rafraîchissement automatique du token CSRF
     */
    setupTokenRefresh() {
        // Rafraîchir le token CSRF toutes les 30 minutes
        setInterval(() => {
            this.refreshCsrfToken();
        }, 30 * 60 * 1000);
    }

    /**
     * Rafraîchit le token CSRF
     */
    async refreshCsrfToken() {
        try {
            const response = await fetch('/api/refresh-csrf', {
                method: 'POST',
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                const data = await response.json();
                this.csrfToken = data.csrf_token;
                
                // Mettre à jour le meta tag
                const metaTag = document.querySelector('meta[name="csrf-token"]');
                if (metaTag) {
                    metaTag.setAttribute('content', data.csrf_token);
                }
            }
        } catch (error) {
            console.warn('Échec du rafraîchissement CSRF:', error);
        }
    }

    /**
     * Tracking d'activité utilisateur pour sécurité
     */
    setupActivityTracking() {
        const events = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'];
        
        events.forEach(event => {
            document.addEventListener(event, this.debounce(() => {
                this.recordUserActivity();
            }, 1000), { passive: true });
        });
    }

    /**
     * Fonction debounce pour limiter les appels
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

    /**
     * Enregistre l'activité utilisateur
     */
    async recordUserActivity() {
        // En production, envoyer au serveur pour tracking de sécurité
        sessionStorage.setItem('last_activity', Date.now());
    }

    /**
     * Déconnexion automatique après inactivité
     */
    setupAutoLogout() {
        const logoutTime = 60 * 60 * 1000; // 1 heure
        
        setInterval(() => {
            const lastActivity = sessionStorage.getItem('last_activity');
            if (lastActivity && (Date.now() - lastActivity > logoutTime)) {
                this.autoLogout();
            }
        }, 60000); // Vérifier toutes les minutes
    }

    /**
     * Déconnexion automatique
     */
    async autoLogout() {
        if (!this.isUserLoggedIn()) return;
        
        try {
            await fetch('/api/auto-logout', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Content-Type': 'application/json'
                }
            });
        } catch (error) {
            console.error('Erreur déconnexion auto:', error);
        } finally {
            this.redirectToLogin('inactivité');
        }
    }

    /**
     * Vérifie si l'utilisateur est connecté
     */
    isUserLoggedIn() {
        return document.body.classList.contains('user-logged-in') || 
               sessionStorage.getItem('user_logged_in') === 'true';
    }

    /**
     * Redirection vers la page de connexion
     */
    redirectToLogin(reason = 'session_expired') {
        const messages = {
            'inactivité': 'Déconnexion automatique pour inactivité',
            'session_expired': 'Votre session a expiré',
            'security_issue': 'Problème de sécurité détecté'
        };
        
        sessionStorage.setItem('login_redirect_reason', messages[reason] || reason);
        window.location.href = '/connexion.php?redirect=' + encodeURIComponent(window.location.pathname);
    }

    /**
     * Validation d'email robuste
     */
    isValidEmail(email) {
        const emailRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$/;
        return emailRegex.test(email);
    }

    /**
     * Vérification de force du mot de passe
     */
    checkPasswordStrength(password) {
        let score = 0;
        const feedback = [];
        
        // Longueur minimale
        if (password.length >= 8) score += 25;
        else feedback.push('Au moins 8 caractères');
        
        // Lettre minuscule
        if (/[a-z]/.test(password)) score += 25;
        else feedback.push('Une lettre minuscule');
        
        // Lettre majuscule
        if (/[A-Z]/.test(password)) score += 25;
        else feedback.push('Une lettre majuscule');
        
        // Chiffre
        if (/[0-9]/.test(password)) score += 15;
        else feedback.push('Un chiffre');
        
        // Caractère spécial
        if (/[^A-Za-z0-9]/.test(password)) score += 10;
        else feedback.push('Un caractère spécial');
        
        let strength;
        if (score >= 80) strength = { level: 'strong', text: 'Fort', percentage: 100 };
        else if (score >= 60) strength = { level: 'good', text: 'Bon', percentage: 75 };
        else if (score >= 40) strength = { level: 'fair', text: 'Moyen', percentage: 50 };
        else if (score >= 20) strength = { level: 'weak', text: 'Faible', percentage: 25 };
        else strength = { level: 'very-weak', text: 'Très faible', percentage: 10 };
        
        return { score, strength, feedback };
    }

    /**
     * Détection de comportement suspect
     */
    detectSuspiciousBehavior() {
        const suspiciousPatterns = [
            // Trop de requêtes rapides
            'rapid_requests',
            // Navigation étrange
            'unusual_navigation',
            // User agent suspect
            'suspicious_user_agent'
        ];
        
        // Implémentation de détection basique
        const requestCount = sessionStorage.getItem('request_count') || 0;
        if (requestCount > 100) {
            this.flagSuspiciousActivity('rapid_requests');
        }
        
        sessionStorage.setItem('request_count', parseInt(requestCount) + 1);
    }

    /**
     * Signaler une activité suspecte
     */
    async flagSuspiciousActivity(type, details = {}) {
        const activityData = {
            type,
            details,
            timestamp: new Date().toISOString(),
            userAgent: navigator.userAgent,
            url: window.location.href,
            ip: await this.getClientIP()
        };
        
        try {
            await fetch('/api/flag-suspicious-activity', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify(activityData)
            });
        } catch (error) {
            console.error('Erreur signalement activité suspecte:', error);
        }
    }

    /**
     * Obtenir l'IP du client (approximative)
     */
    async getClientIP() {
        try {
            const response = await fetch('https://api.ipify.org?format=json');
            const data = await response.json();
            return data.ip;
        } catch (error) {
            return 'unknown';
        }
    }

    /**
     * Gestion des erreurs d'authentification
     */
    handleAuthError(error, context = 'login') {
        console.error(`Erreur d'authentification (${context}):`, error);
        
        const errorMessages = {
            'invalid_credentials': 'Email ou mot de passe incorrect',
            'account_locked': 'Compte temporairement verrouillé',
            'account_inactive': 'Compte désactivé',
            'network_error': 'Erreur de connexion',
            'rate_limit': 'Trop de tentatives, veuillez réessayer plus tard',
            'default': 'Une erreur est survenue'
        };
        
        const message = errorMessages[error.code] || errorMessages.default;
        this.showNotification(message, 'error');
        
        // Journaliser l'erreur
        this.logSecurityEvent('auth_error', { context, error: error.message });
    }

    /**
     * Journalisation des événements de sécurité
     */
    logSecurityEvent(event, data = {}) {
        const eventData = {
            event,
            data,
            timestamp: new Date().toISOString(),
            page: window.location.pathname
        };
        
        // Envoyer au serveur en production
        if (window.ENV === 'production') {
            fetch('/api/log-security-event', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify(eventData)
            }).catch(console.error);
        }
        
        console.log(`[Security] ${event}:`, eventData);
    }

    /**
     * Affichage de notification
     */
    showNotification(message, type = 'info', duration = 5000) {
        // Supprimer les notifications existantes
        document.querySelectorAll('.global-notification').forEach(notification => {
            notification.remove();
        });
        
        const notification = document.createElement('div');
        notification.className = `global-notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span>${message}</span>
            </div>
            <button class="notification-close">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        document.body.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Fermeture automatique
        const timeout = setTimeout(() => {
            this.closeNotification(notification);
        }, duration);
        
        // Fermeture manuelle
        notification.querySelector('.notification-close').addEventListener('click', () => {
            clearTimeout(timeout);
            this.closeNotification(notification);
        });
        
        return notification;
    }

    /**
     * Fermeture de notification
     */
    closeNotification(notification) {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }

    /**
     * Icône de notification selon le type
     */
    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    /**
     * Vérification de la sécurité du navigateur
     */
    checkBrowserSecurity() {
        const securityChecks = {
            https: window.location.protocol === 'https:',
            cookies: navigator.cookieEnabled,
            localStorage: this.testLocalStorage(),
            sessionStorage: this.testSessionStorage(),
            secureContext: window.isSecureContext
        };
        
        const issues = Object.entries(securityChecks)
            .filter(([_, value]) => !value)
            .map(([key]) => key);
        
        if (issues.length > 0) {
            console.warn('Problèmes de sécurité navigateur:', issues);
            this.logSecurityEvent('browser_security_issues', { issues });
        }
        
        return securityChecks;
    }

    /**
     * Test du localStorage
     */
    testLocalStorage() {
        try {
            localStorage.setItem('test', 'test');
            localStorage.removeItem('test');
            return true;
        } catch {
            return false;
        }
    }

    /**
     * Test du sessionStorage
     */
    testSessionStorage() {
        try {
            sessionStorage.setItem('test', 'test');
            sessionStorage.removeItem('test');
            return true;
        } catch {
            return false;
        }
    }

    /**
     * Génération de mot de passe sécurisé
     */
    generateSecurePassword(length = 12) {
        const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
        let password = '';
        
        // Au moins un de chaque type
        password += 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)];
        password += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[Math.floor(Math.random() * 26)];
        password += '0123456789'[Math.floor(Math.random() * 10)];
        password += '!@#$%^&*()_+-=[]{}|;:,.<>?'[Math.floor(Math.random() * 28)];
        
        // Remplir le reste
        for (let i = password.length; i < length; i++) {
            password += charset[Math.floor(Math.random() * charset.length)];
        }
        
        // Mélanger
        return password.split('').sort(() => Math.random() - 0.5).join('');
    }

    /**
     * Validation de formulaire générique
     */
    validateForm(formData, rules) {
        const errors = {};
        
        for (const [field, rule] of Object.entries(rules)) {
            const value = formData.get(field);
            
            if (rule.required && (!value || value.trim() === '')) {
                errors[field] = rule.required;
                continue;
            }
            
            if (value && rule.pattern && !rule.pattern.test(value)) {
                errors[field] = rule.message;
                continue;
            }
            
            if (value && rule.minLength && value.length < rule.minLength) {
                errors[field] = `Doit contenir au moins ${rule.minLength} caractères`;
                continue;
            }
            
            if (value && rule.maxLength && value.length > rule.maxLength) {
                errors[field] = `Ne doit pas dépasser ${rule.maxLength} caractères`;
                continue;
            }
            
            if (value && rule.custom && !rule.custom(value)) {
                errors[field] = rule.customMessage;
                continue;
            }
        }
        
        return {
            isValid: Object.keys(errors).length === 0,
            errors
        };
    }
}

// Initialisation globale
document.addEventListener('DOMContentLoaded', function() {
    window.authManager = new AuthManager();
    
    // Vérification de sécurité au chargement
    window.authManager.checkBrowserSecurity();
    
    // Détection de comportement suspect
    window.authManager.detectSuspiciousBehavior();
});

// Export pour utilisation modular
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthManager;
}