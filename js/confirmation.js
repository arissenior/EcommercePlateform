// confirmation.js - Gestion de la page de confirmation de commande

class ConfirmationManager {
    constructor() {
        this.orderId = this.getOrderIdFromUrl();
        this.init();
    }

    init() {
        this.initAnimations();
        this.initDownloadButtons();
        this.initShareFunctionality();
        this.initOrderTracking();
        this.initRecommendedProducts();
        this.initCountdownTimer();
    }

    getOrderIdFromUrl() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('id') || this.getOrderIdFromSession();
    }

    getOrderIdFromSession() {
        // Récupérer l'ID de commande depuis les données de la page
        const orderElement = document.querySelector('[data-order-id]');
        return orderElement ? orderElement.dataset.orderId : null;
    }

    initAnimations() {
        // Animation d'entrée des éléments
        const animatedElements = document.querySelectorAll(
            '.confirmation-header, .order-summary-card, .timeline-step, .support-card'
        );

        animatedElements.forEach((element, index) => {
            element.style.setProperty('--animation-delay', `${index * 0.1}s`);
            element.classList.add('animate-in');
        });

        // Animation de la timeline
        this.animateTimeline();
    }

    animateTimeline() {
        const timelineSteps = document.querySelectorAll('.timeline-step');
        
        timelineSteps.forEach((step, index) => {
            setTimeout(() => {
                if (step.classList.contains('active')) {
                    step.style.opacity = '1';
                    step.style.transform = 'translateX(0)';
                    
                    // Animation de l'icône
                    const icon = step.querySelector('.step-icon');
                    if (icon) {
                        icon.classList.add('pulse');
                    }
                }
            }, index * 300);
        });
    }

    initDownloadButtons() {
        // Gestion des téléchargements de documents
        const downloadButtons = document.querySelectorAll('.btn-download, [data-download]');
        
        downloadButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const type = button.dataset.type || 
                            (button.textContent.includes('Facture') ? 'invoice' : 'receipt');
                this.downloadDocument(type);
            });
        });

        // Téléchargement automatique optionnel
        this.handleAutoDownload();
    }

    downloadDocument(type) {
        const modal = this.showDownloadModal(type);
        
        // Simulation de progression
        this.simulateDownloadProgress(modal, type)
            .then(() => {
                this.completeDownload(modal, type);
            })
            .catch(error => {
                this.handleDownloadError(modal, error);
            });
    }

    showDownloadModal(type) {
        const modal = document.getElementById('downloadModal') || this.createDownloadModal();
        const title = type === 'invoice' ? 'Facture' : 'Reçu';
        
        modal.querySelector('#downloadTitle').textContent = `Téléchargement ${title}`;
        modal.querySelector('#downloadMessage').textContent = 'Préparation du document...';
        
        modal.classList.add('active');
        return modal;
    }

    createDownloadModal() {
        const modalHTML = `
            <div id="downloadModal" class="modal">
                <div class="modal-content download-modal">
                    <div class="modal-header">
                        <h3 id="downloadTitle">Téléchargement</h3>
                        <button class="close-modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="download-progress">
                            <div class="progress-info">
                                <span class="progress-percentage">0%</span>
                                <span class="file-size">Taille estimée: 250KB</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" id="downloadProgress"></div>
                            </div>
                            <p id="downloadMessage">Préparation du document...</p>
                        </div>
                        <div class="download-details">
                            <div class="detail-item">
                                <i class="fas fa-file-pdf"></i>
                                <span>Format: PDF</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-shield-alt"></i>
                                <span>Document sécurisé</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        this.initDownloadModalEvents();
        return document.getElementById('downloadModal');
    }

    initDownloadModalEvents() {
        const modal = document.getElementById('downloadModal');
        const closeBtn = modal.querySelector('.close-modal');
        
        closeBtn.addEventListener('click', () => {
            modal.classList.remove('active');
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
            }
        });
    }

    simulateDownloadProgress(modal, type) {
        return new Promise((resolve) => {
            const progressBar = modal.querySelector('#downloadProgress');
            const percentage = modal.querySelector('.progress-percentage');
            const message = modal.querySelector('#downloadMessage');
            
            let progress = 0;
            const steps = [
                { percent: 30, message: 'Génération du document...' },
                { percent: 60, message: 'Application de la mise en forme...' },
                { percent: 85, message: 'Chiffrement des données...' },
                { percent: 95, message: 'Finalisation...' },
                { percent: 100, message: 'Téléchargement prêt!' }
            ];
            
            const interval = setInterval(() => {
                const currentStep = steps.find(step => step.percent > progress);
                if (currentStep) {
                    progress = Math.min(progress + 2, currentStep.percent);
                    progressBar.style.width = `${progress}%`;
                    percentage.textContent = `${progress}%`;
                    
                    if (currentStep.message !== message.textContent) {
                        message.textContent = currentStep.message;
                    }
                    
                    if (progress >= 100) {
                        clearInterval(interval);
                        setTimeout(resolve, 500);
                    }
                }
            }, 50);
        });
    }

    completeDownload(modal, type) {
        // Créer et déclencher le téléchargement
        const fileName = type === 'invoice' ? `facture-${this.orderId}.pdf` : `recu-${this.orderId}.pdf`;
        
        // Simulation de génération de PDF
        this.generatePDF(fileName, type)
            .then(() => {
                modal.querySelector('#downloadMessage').textContent = 'Téléchargement terminé!';
                this.showNotification('Document téléchargé avec succès!', 'success');
                
                setTimeout(() => {
                    modal.classList.remove('active');
                }, 1500);
            })
            .catch(error => {
                this.handleDownloadError(modal, error);
            });
    }

    generatePDF(fileName, type) {
        return new Promise((resolve) => {
            // Simulation de génération de PDF
            const content = type === 'invoice' ? this.generateInvoiceContent() : this.generateReceiptContent();
            const blob = new Blob([content], { type: 'application/pdf' });
            const url = URL.createObjectURL(blob);
            
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            // Enregistrer le téléchargement en base de données (simulation)
            this.logDownload(type);
            
            resolve();
        });
    }

    generateInvoiceContent() {
        // Simulation de contenu de facture
        return `FACTURE - Commande ${this.orderId}\n\nMerci pour votre achat!`;
    }

    generateReceiptContent() {
        // Simulation de contenu de reçu
        return `REÇU - Commande ${this.orderId}\n\nReçu de paiement.`;
    }

    logDownload(type) {
        // Enregistrer le téléchargement (simulation)
        console.log(`Document ${type} téléchargé pour la commande ${this.orderId}`);
        
        // Ici, on pourrait envoyer une requête au serveur
        fetch('/api/log-download', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                orderId: this.orderId,
                documentType: type,
                timestamp: new Date().toISOString()
            })
        }).catch(console.error);
    }

    handleDownloadError(modal, error) {
        console.error('Erreur de téléchargement:', error);
        modal.querySelector('#downloadMessage').textContent = 'Erreur lors du téléchargement';
        modal.querySelector('#downloadProgress').style.backgroundColor = '#e74c3c';
        
        this.showNotification('Erreur lors du téléchargement', 'error');
        
        setTimeout(() => {
            modal.classList.remove('active');
        }, 3000);
    }

    handleAutoDownload() {
        // Téléchargement automatique optionnel
        const autoDownload = document.querySelector('[data-auto-download]');
        if (autoDownload && autoDownload.dataset.autoDownload === 'true') {
            setTimeout(() => {
                this.downloadDocument('invoice');
            }, 2000);
        }
    }

    initShareFunctionality() {
        // Partage de la confirmation de commande
        const shareButtons = document.querySelectorAll('[data-share]');
        
        shareButtons.forEach(button => {
            button.addEventListener('click', () => {
                this.shareOrder();
            });
        });

        // Partage via les réseaux sociaux
        this.initSocialSharing();
    }

    shareOrder() {
        const shareData = {
            title: 'Ma commande ChaussuresStore',
            text: `Je viens de passer commande sur ChaussuresStore ! Référence: ${this.orderId}`,
            url: window.location.href
        };

        if (navigator.share) {
            navigator.share(shareData)
                .then(() => this.showNotification('Commande partagée avec succès!', 'success'))
                .catch(error => {
                    if (error.name !== 'AbortError') {
                        this.fallbackShare(shareData);
                    }
                });
        } else {
            this.fallbackShare(shareData);
        }
    }

    fallbackShare(shareData) {
        // Fallback pour les navigateurs sans support de l'API Share
        const shareModal = this.createShareModal(shareData);
        shareModal.classList.add('active');
    }

    createShareModal(shareData) {
        let modal = document.getElementById('shareModal');
        
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'shareModal';
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Partager la commande</h3>
                        <button class="close-modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="share-options">
                            <button class="share-option" data-platform="copy">
                                <i class="fas fa-link"></i>
                                <span>Copier le lien</span>
                            </button>
                            <button class="share-option" data-platform="whatsapp">
                                <i class="fab fa-whatsapp"></i>
                                <span>WhatsApp</span>
                            </button>
                            <button class="share-option" data-platform="facebook">
                                <i class="fab fa-facebook"></i>
                                <span>Facebook</span>
                            </button>
                            <button class="share-option" data-platform="twitter">
                                <i class="fab fa-twitter"></i>
                                <span>Twitter</span>
                            </button>
                            <button class="share-option" data-platform="email">
                                <i class="fas fa-envelope"></i>
                                <span>Email</span>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            this.initShareModalEvents(modal, shareData);
        }
        
        return modal;
    }

    initShareModalEvents(modal, shareData) {
        const closeBtn = modal.querySelector('.close-modal');
        const shareOptions = modal.querySelectorAll('.share-option');
        
        closeBtn.addEventListener('click', () => {
            modal.classList.remove('active');
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
            }
        });
        
        shareOptions.forEach(option => {
            option.addEventListener('click', () => {
                const platform = option.dataset.platform;
                this.shareToPlatform(platform, shareData);
                modal.classList.remove('active');
            });
        });
    }

    shareToPlatform(platform, shareData) {
        const url = encodeURIComponent(shareData.url);
        const text = encodeURIComponent(shareData.text);
        
        let shareUrl = '';
        
        switch (platform) {
            case 'copy':
                navigator.clipboard.writeText(shareData.url)
                    .then(() => this.showNotification('Lien copié dans le presse-papier!', 'success'))
                    .catch(() => this.copyToClipboardFallback(shareData.url));
                break;
                
            case 'whatsapp':
                shareUrl = `https://wa.me/?text=${text}`;
                window.open(shareUrl, '_blank');
                break;
                
            case 'facebook':
                shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                window.open(shareUrl, '_blank', 'width=600,height=400');
                break;
                
            case 'twitter':
                shareUrl = `https://twitter.com/intent/tweet?text=${text}&url=${url}`;
                window.open(shareUrl, '_blank', 'width=600,height=400');
                break;
                
            case 'email':
                shareUrl = `mailto:?subject=${encodeURIComponent(shareData.title)}&body=${text}`;
                window.location.href = shareUrl;
                break;
        }
        
        if (shareUrl && platform !== 'copy' && platform !== 'email') {
            this.logShare(platform);
        }
    }

    copyToClipboardFallback(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        this.showNotification('Lien copié dans le presse-papier!', 'success');
    }

    logShare(platform) {
        // Enregistrer le partage (simulation)
        fetch('/api/log-share', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                orderId: this.orderId,
                platform: platform,
                timestamp: new Date().toISOString()
            })
        }).catch(console.error);
    }

    initSocialSharing() {
        // Boutons de partage spécifiques aux réseaux sociaux
        const socialButtons = document.querySelectorAll('.social-share');
        
        socialButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const platform = button.dataset.social;
                this.shareToSocialMedia(platform);
            });
        });
    }

    shareToSocialMedia(platform) {
        const shareUrl = window.location.href;
        const shareText = `Je viens de passer commande sur ChaussuresStore ! Référence: ${this.orderId}`;
        
        const platforms = {
            facebook: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`,
            twitter: `https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(shareUrl)}`,
            linkedin: `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl)}`
        };
        
        if (platforms[platform]) {
            window.open(platforms[platform], '_blank', 'width=600,height=400');
            this.logShare(platform);
        }
    }

    initOrderTracking() {
        // Initialisation du suivi de commande en temps réel
        this.startOrderTracking();
        this.initTrackingMap();
    }

    startOrderTracking() {
        if (!this.orderId) return;
        
        // Simulation de mise à jour du statut en temps réel
        setInterval(() => {
            this.checkOrderStatus();
        }, 30000); // Toutes les 30 secondes
        
        // Vérification initiale
        this.checkOrderStatus();
    }

    checkOrderStatus() {
        fetch(`/api/order-status/${this.orderId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateOrderStatus(data.status);
                    this.updateTimeline(data.status);
                }
            })
            .catch(error => {
                console.error('Erreur de suivi de commande:', error);
            });
    }

    updateOrderStatus(status) {
        const statusElement = document.querySelector('.order-status');
        if (statusElement) {
            statusElement.textContent = this.formatStatus(status);
            statusElement.className = `order-status status-${status}`;
        }
    }

    updateTimeline(status) {
        const timelineSteps = document.querySelectorAll('.timeline-step');
        const statusOrder = ['confirmed', 'preparing', 'shipped', 'delivered'];
        
        timelineSteps.forEach((step, index) => {
            const stepStatus = statusOrder[index];
            if (statusOrder.indexOf(status) >= index) {
                step.classList.add('active');
                step.classList.add('completed');
            } else {
                step.classList.remove('active', 'completed');
            }
        });
    }

    formatStatus(status) {
        const statusMap = {
            'confirmed': 'Confirmée',
            'preparing': 'En préparation',
            'shipped': 'Expédiée',
            'delivered': 'Livrée'
        };
        return statusMap[status] || status;
    }

    initTrackingMap() {
        // Initialisation d'une carte de suivi (simulation)
        const mapElement = document.getElementById('trackingMap');
        if (mapElement) {
            this.renderTrackingMap(mapElement);
        }
    }

    renderTrackingMap(container) {
        // Simulation d'une carte de suivi
        container.innerHTML = `
            <div class="tracking-map">
                <div class="map-points">
                    <div class="map-point start active">
                        <div class="point-marker"></div>
                        <div class="point-label">Entrepôt</div>
                    </div>
                    <div class="map-point transit">
                        <div class="point-marker"></div>
                        <div class="point-label">En transit</div>
                    </div>
                    <div class="map-point destination">
                        <div class="point-marker"></div>
                        <div class="point-label">Votre adresse</div>
                    </div>
                </div>
                <div class="map-route">
                    <div class="route-progress"></div>
                </div>
            </div>
        `;
    }

    initRecommendedProducts() {
        // Gestion des produits recommandés
        this.initAddToCartFromRecommendations();
        this.initProductQuickView();
    }

    initAddToCartFromRecommendations() {
        const addToCartButtons = document.querySelectorAll('.recommended-product .add-to-cart');
        
        addToCartButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const productId = button.dataset.productId;
                this.addToCartFromRecommendation(productId, button);
            });
        });
    }

    addToCartFromRecommendation(productId, button) {
        const originalText = button.innerHTML;
        
        // Animation du bouton
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Simulation d'ajout au panier
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
            button.classList.add('added');
            
            this.showNotification('Produit ajouté au panier!', 'success');
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.classList.remove('added');
                button.disabled = false;
            }, 2000);
        }, 1000);
    }

    initProductQuickView() {
        const quickViewButtons = document.querySelectorAll('.quick-view-product');
        
        quickViewButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const productId = button.dataset.productId;
                this.showProductQuickView(productId);
            });
        });
    }

    showProductQuickView(productId) {
        // Simulation de vue rapide
        console.log('Vue rapide du produit:', productId);
        this.showNotification('Fonctionnalité de vue rapide', 'info');
    }

    initCountdownTimer() {
        // Compte à rebours pour la livraison estimée
        const countdownElement = document.querySelector('.delivery-countdown');
        if (countdownElement) {
            this.startDeliveryCountdown(countdownElement);
        }
    }

    startDeliveryCountdown(container) {
        const deliveryDate = new Date();
        deliveryDate.setDate(deliveryDate.getDate() + 3); // Livraison dans 3 jours
        
        const updateCountdown = () => {
            const now = new Date();
            const diff = deliveryDate - now;
            
            if (diff <= 0) {
                container.innerHTML = '<span class="delivered">Livré!</span>';
                return;
            }
            
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            
            container.innerHTML = `
                <div class="countdown-timer">
                    <div class="countdown-item">
                        <span class="countdown-value">${days}</span>
                        <span class="countdown-label">jours</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-value">${hours}</span>
                        <span class="countdown-label">heures</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-value">${minutes}</span>
                        <span class="countdown-label">minutes</span>
                    </div>
                </div>
            `;
        };
        
        updateCountdown();
        setInterval(updateCountdown, 60000); // Mise à jour chaque minute
    }

    showNotification(message, type = 'info') {
        // Créer une notification
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span>${message}</span>
                <button class="notification-close">&times;</button>
            </div>
        `;
        
        // Styles de base pour la notification
        Object.assign(notification.style, {
            position: 'fixed',
            top: '20px',
            right: '20px',
            background: this.getNotificationColor(type),
            color: 'white',
            padding: '1rem 1.5rem',
            borderRadius: '8px',
            boxShadow: '0 5px 15px rgba(0,0,0,0.2)',
            zIndex: '10000',
            maxWidth: '400px',
            animation: 'slideInRight 0.3s ease'
        });
        
        document.body.appendChild(notification);
        
        // Fermeture de la notification
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            notification.remove();
        });
        
        // Auto-suppression après 5 secondes
        setTimeout(() => {
            if (notification.parentNode) {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    getNotificationColor(type) {
        const colors = {
            success: '#27ae60',
            error: '#e74c3c',
            warning: '#f39c12',
            info: '#3498db'
        };
        return colors[type] || '#3498db';
    }
}

// Initialisation lorsque le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    window.confirmationManager = new ConfirmationManager();
});

// Styles CSS dynamiques
const confirmationStyles = `
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.animate-in {
    animation: slideInUp 0.6s ease var(--animation-delay, 0s) forwards;
    opacity: 0;
    transform: translateY(30px);
}

.timeline-step {
    opacity: 0;
    transform: translateX(-20px);
    transition: all 0.5s ease;
}

.timeline-step.active {
    opacity: 1;
    transform: translateX(0);
}

.step-icon.pulse {
    animation: pulse 1s ease;
}

.countdown-timer {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.countdown-item {
    text-align: center;
    background: #f8f9fa;
    padding: 0.5rem;
    border-radius: 8px;
    min-width: 60px;
}

.countdown-value {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #e74c3c;
}

.countdown-label {
    display: block;
    font-size: 0.8rem;
    color: #6c757d;
    text-transform: uppercase;
}

.download-modal .progress-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.download-modal .file-size {
    font-size: 0.9rem;
    color: #6c757d;
}

.download-modal .download-details {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
}

.download-modal .detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.share-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
}

.share-option {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    padding: 1rem;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    background: white;
    cursor: pointer;
    transition: all 0.3s ease;
}

.share-option:hover {
    border-color: #3498db;
    transform: translateY(-2px);
}

.share-option i {
    font-size: 1.5rem;
}

.share-option[data-platform="copy"] i { color: #6c757d; }
.share-option[data-platform="whatsapp"] i { color: #25D366; }
.share-option[data-platform="facebook"] i { color: #1877F2; }
.share-option[data-platform="twitter"] i { color: #1DA1F2; }
.share-option[data-platform="email"] i { color: #EA4335; }
`;

// Injection des styles
const styleSheet = document.createElement('style');
styleSheet.textContent = confirmationStyles;
document.head.appendChild(styleSheet);