// produit.js - Gestion de la page produit

class ProductPageManager {
    constructor() {
        this.productId = this.getProductId();
        this.selectedOptions = {
            taille: null,
            couleur: null,
            quantity: 1
        };
        this.zoomLevel = 1;
        this.maxZoom = 3;
        this.init();
    }

    init() {
        this.initImageGallery();
        this.initProductOptions();
        this.initQuantitySelector();
        this.initAddToCart();
        this.initWishlist();
        this.initTabs();
        this.initReviewSystem();
        this.initShareSystem();
        this.initProductZoom();
        this.initAccordion();
        this.initStockNotification();
        this.initPriceAlert();
        this.initSocialProof();
    }

    getProductId() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('id') || document.querySelector('[data-product-id]')?.dataset.productId;
    }

    initImageGallery(){
        this.setupMainImage();
        this.setupThumbnails();
        this.setupGalleryNavigation();
        this.setupFullscreenMode();
    }

    setupMainImage() {
        this.mainImage = document.getElementById('mainProductImage');
        if (!this.mainImage) return;

        // Zoom au survol
        this.mainImage.addEventListener('mousemove', (e) => {
            this.handleImageZoom(e);
        });

        this.mainImage.addEventListener('mouseleave', () => {
            this.resetZoom();
        });

        // Clic pour zoom
        this.mainImage.addEventListener('click', () => {
            this.toggleZoom();
        });
    }

    setupThumbnails() {
        const thumbnails = document.querySelectorAll('.product-thumbnail');
        
        thumbnails.forEach(thumbnail => {
            thumbnail.addEventListener('click', () => {
                this.changeMainImage(thumbnail);
            });

            thumbnail.addEventListener('mouseenter', () => {
                this.previewImage(thumbnail);
            });
        });
    }

    changeMainImage(thumbnail) {
        const newImageSrc = thumbnail.dataset.image || thumbnail.src;
        const mainImage = this.mainImage;
        
        // Animation de transition
        mainImage.style.opacity = '0';
        
        setTimeout(() => {
            mainImage.src = newImageSrc;
            mainImage.style.opacity = '1';
            
            // Mettre à jour les thumbnails actifs
            document.querySelectorAll('.product-thumbnail').forEach(t => {
                t.classList.remove('active');
            });
            thumbnail.classList.add('active');
            
            // Réinitialiser le zoom
            this.resetZoom();
        }, 200);
    }

    previewImage(thumbnail) {
        // Aperçu au survol (optionnel)
        if (this.autoPreview) {
            const previewImage = thumbnail.dataset.image || thumbnail.src;
            this.mainImage.style.opacity = '0.7';
            
            setTimeout(() => {
                if (thumbnail.matches(':hover')) {
                    this.mainImage.src = previewImage;
                    this.mainImage.style.opacity = '1';
                }
            }, 100);
        }
    }

    setupGalleryNavigation() {
        const prevBtn = document.querySelector('.gallery-prev');
        const nextBtn = document.querySelector('.gallery-next');
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => this.navigateGallery(-1));
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => this.navigateGallery(1));
        }
        
        // Navigation au clavier
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') this.navigateGallery(-1);
            if (e.key === 'ArrowRight') this.navigateGallery(1);
            if (e.key === 'Escape') this.exitFullscreen();
        });
    }

    navigateGallery(direction) {
        const thumbnails = Array.from(document.querySelectorAll('.product-thumbnail'));
        const currentIndex = thumbnails.findIndex(thumb => thumb.classList.contains('active'));
        let newIndex = currentIndex + direction;
        
        if (newIndex < 0) newIndex = thumbnails.length - 1;
        if (newIndex >= thumbnails.length) newIndex = 0;
        
        this.changeMainImage(thumbnails[newIndex]);
    }

    setupFullscreenMode() {
        const fullscreenBtn = document.querySelector('.gallery-fullscreen');
        
        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', () => {
                this.toggleFullscreen();
            });
        }
    }

    toggleFullscreen() {
        const gallery = document.querySelector('.product-gallery');
        
        if (!document.fullscreenElement) {
            gallery.requestFullscreen().catch(err => {
                console.error('Erreur fullscreen:', err);
            });
        } else {
            document.exitFullscreen();
        }
    }

    exitFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        }
    }

    initProductZoom() {
        this.setupZoomControls();
        this.setupPinchZoom();
    }

    setupZoomControls() {
        const zoomIn = document.querySelector('.zoom-in');
        const zoomOut = document.querySelector('.zoom-out');
        const zoomReset = document.querySelector('.zoom-reset');
        
        if (zoomIn) {
            zoomIn.addEventListener('click', () => this.zoom(0.2));
        }
        
        if (zoomOut) {
            zoomOut.addEventListener('click', () => this.zoom(-0.2));
        }
        
        if (zoomReset) {
            zoomReset.addEventListener('click', () => this.resetZoom());
        }
    }

    setupPinchZoom() {
        let initialDistance = null;
        
        this.mainImage.addEventListener('touchstart', (e) => {
            if (e.touches.length === 2) {
                initialDistance = this.getDistance(e.touches[0], e.touches[1]);
            }
        });
        
        this.mainImage.addEventListener('touchmove', (e) => {
            if (e.touches.length === 2) {
                e.preventDefault();
                const currentDistance = this.getDistance(e.touches[0], e.touches[1]);
                
                if (initialDistance !== null) {
                    const scale = currentDistance / initialDistance;
                    this.zoom((scale - 1) * 2);
                }
                
                initialDistance = currentDistance;
            }
        });
        
        this.mainImage.addEventListener('touchend', () => {
            initialDistance = null;
        });
    }

    getDistance(touch1, touch2) {
        return Math.hypot(
            touch2.clientX - touch1.clientX,
            touch2.clientY - touch1.clientY
        );
    }

    zoom(delta) {
        this.zoomLevel = Math.max(1, Math.min(this.maxZoom, this.zoomLevel + delta));
        this.applyZoom();
    }

    resetZoom() {
        this.zoomLevel = 1;
        this.applyZoom();
    }

    applyZoom() {
        if (this.mainImage) {
            this.mainImage.style.transform = `scale(${this.zoomLevel})`;
            
            // Mettre à jour les contrôles de zoom
            this.updateZoomControls();
        }
    }

    updateZoomControls() {
        const zoomLevelDisplay = document.querySelector('.zoom-level');
        if (zoomLevelDisplay) {
            zoomLevelDisplay.textContent = `${Math.round(this.zoomLevel * 100)}%`;
        }
        
        const zoomOut = document.querySelector('.zoom-out');
        const zoomIn = document.querySelector('.zoom-in');
        
        if (zoomOut) zoomOut.disabled = this.zoomLevel <= 1;
        if (zoomIn) zoomIn.disabled = this.zoomLevel >= this.maxZoom;
    }

    handleImageZoom(e) {
        if (this.zoomLevel <= 1) return;
        
        const rect = this.mainImage.getBoundingClientRect();
        const x = (e.clientX - rect.left) / this.zoomLevel;
        const y = (e.clientY - rect.top) / this.zoomLevel;
        
        this.mainImage.style.transformOrigin = `${x}px ${y}px`;
    }

    toggleZoom() {
        if (this.zoomLevel === 1) {
            this.zoom(1);
        } else {
            this.resetZoom();
        }
    }

    initProductOptions() {
        this.initSizeSelection();
        this.initColorSelection();
        this.initVariantUpdates();
    }

    initSizeSelection() {
        const sizeOptions = document.querySelectorAll('.size-option input');
        
        sizeOptions.forEach(option => {
            option.addEventListener('change', (e) => {
                this.selectedOptions.taille = e.target.value;
                this.onOptionChange();
                this.updateSizeGuide();
            });
        });
    }

    initColorSelection() {
        const colorOptions = document.querySelectorAll('.color-option input');
        
        colorOptions.forEach(option => {
            option.addEventListener('change', (e) => {
                this.selectedOptions.couleur = e.target.value;
                this.onOptionChange();
                this.updateColorImages();
            });
        });
    }

    initVariantUpdates() {
        // Mettre à jour le prix et la disponibilité selon les options
        this.updateVariantInfo();
    }

    onOptionChange() {
        this.updateAddToCartButton();
        this.updateVariantInfo();
        this.checkVariantAvailability();
    }

    updateAddToCartButton() {
        const button = document.querySelector('.btn-add-to-cart');
        const isComplete = this.selectedOptions.taille && this.selectedOptions.couleur;
        
        if (button) {
            button.disabled = !isComplete;
            
            if (isComplete) {
                button.textContent = 'Ajouter au panier';
            } else {
                button.textContent = 'Choisissez les options';
            }
        }
    }

    updateVariantInfo() {
        // Simulation de mise à jour des informations selon les variantes
        // En réalité, cela ferait une requête AJAX
        console.log('Options sélectionnées:', this.selectedOptions);
    }

    checkVariantAvailability() {
        // Vérifier la disponibilité de la variante sélectionnée
        const stockInfo = document.querySelector('.stock-info');
        
        if (stockInfo) {
            // Simulation de vérification de stock
            const isAvailable = Math.random() > 0.3; // 70% de chance d'être disponible
            
            if (isAvailable) {
                stockInfo.innerHTML = '<i class="fas fa-check"></i> En stock';
                stockInfo.className = 'stock-info in-stock';
            } else {
                stockInfo.innerHTML = '<i class="fas fa-times"></i> Rupture de stock';
                stockInfo.className = 'stock-info out-of-stock';
            }
        }
    }

    updateSizeGuide() {
        // Mettre à jour le guide des tailles selon la sélection
        const sizeGuide = document.querySelector('.size-guide-content');
        if (sizeGuide && this.selectedOptions.taille) {
            // Simulation de mise à jour du guide
            console.log('Guide des tailles mis à jour pour:', this.selectedOptions.taille);
        }
    }

    updateColorImages() {
        // Changer les images selon la couleur sélectionnée
        if (this.selectedOptions.couleur) {
            const color = this.selectedOptions.couleur.toLowerCase();
            const newImage = `images/produits/${this.productId}-${color}.jpg`;
            
            // Simulation de changement d'image
            this.mainImage.style.opacity = '0';
            
            setTimeout(() => {
                this.mainImage.src = newImage;
                this.mainImage.style.opacity = '1';
            }, 300);
        }
    }

    initQuantitySelector() {
        const minusBtn = document.querySelector('.quantity-minus');
        const plusBtn = document.querySelector('.quantity-plus');
        const quantityInput = document.querySelector('.quantity-input');
        
        if (minusBtn) {
            minusBtn.addEventListener('click', () => this.changeQuantity(-1));
        }
        
        if (plusBtn) {
            plusBtn.addEventListener('click', () => this.changeQuantity(1));
        }
        
        if (quantityInput) {
            quantityInput.addEventListener('change', (e) => {
                this.setQuantity(parseInt(e.target.value));
            });
            
            quantityInput.addEventListener('blur', (e) => {
                this.validateQuantity(e.target);
            });
        }
    }

    changeQuantity(delta) {
        const input = document.querySelector('.quantity-input');
        const currentValue = parseInt(input.value) || 1;
        const newValue = Math.max(1, currentValue + delta);
        
        this.setQuantity(newValue);
    }

    setQuantity(quantity) {
        const input = document.querySelector('.quantity-input');
        const maxStock = parseInt(input.max) || 10;
        
        const validQuantity = Math.max(1, Math.min(quantity, maxStock));
        input.value = validQuantity;
        this.selectedOptions.quantity = validQuantity;
        
        this.updateQuantityControls();
    }

    validateQuantity(input) {
        let value = parseInt(input.value);
        
        if (isNaN(value) || value < 1) {
            value = 1;
        }
        
        const maxStock = parseInt(input.max) || 10;
        if (value > maxStock) {
            value = maxStock;
            this.showNotification(`Quantité maximale: ${maxStock}`, 'warning');
        }
        
        input.value = value;
        this.selectedOptions.quantity = value;
    }

    updateQuantityControls() {
        const input = document.querySelector('.quantity-input');
        const minusBtn = document.querySelector('.quantity-minus');
        const plusBtn = document.querySelector('.quantity-plus');
        const maxStock = parseInt(input.max) || 10;
        
        if (minusBtn) {
            minusBtn.disabled = input.value <= 1;
        }
        
        if (plusBtn) {
            plusBtn.disabled = input.value >= maxStock;
        }
    }

    initAddToCart() {
        const addToCartForm = document.querySelector('.add-to-cart-form');
        
        if (addToCartForm) {
            addToCartForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.addToCart();
            });
        }
        
        // Bouton d'achat direct
        const buyNowBtn = document.querySelector('.btn-buy-now');
        if (buyNowBtn) {
            buyNowBtn.addEventListener('click', () => {
                this.buyNow();
            });
        }
    }

    addToCart() {
        if (!this.validateOptions()) {
            this.showNotification('Veuillez sélectionner toutes les options', 'error');
            return;
        }
        
        const button = document.querySelector('.btn-add-to-cart');
        const originalText = button.innerHTML;
        
        // Animation du bouton
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Simulation d'ajout au panier
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
            button.classList.add('added');
            
            this.showNotification('Produit ajouté au panier!', 'success');
            this.updateCartCounter();
            this.triggerAddToCartAnimation();
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.classList.remove('added');
                button.disabled = false;
            }, 2000);
        }, 1000);
    }

    buyNow() {
        if (!this.validateOptions()) {
            this.showNotification('Veuillez sélectionner toutes les options', 'error');
            return;
        }
        
        this.addToCart();
        
        // Redirection vers le panier après un délai
        setTimeout(() => {
            window.location.href = 'panier.php';
        }, 1500);
    }

    validateOptions() {
        return this.selectedOptions.taille && this.selectedOptions.couleur;
    }

    updateCartCounter() {
        const cartCounter = document.querySelector('.cart-count');
        if (cartCounter) {
            const currentCount = parseInt(cartCounter.textContent) || 0;
            cartCounter.textContent = currentCount + this.selectedOptions.quantity;
            cartCounter.style.display = 'flex';
        }
    }

    triggerAddToCartAnimation() {
        // Animation d'ajout au panier
        const productImage = this.mainImage.cloneNode();
        productImage.style.position = 'fixed';
        productImage.style.width = '50px';
        productImage.style.height = '50px';
        productImage.style.borderRadius = '8px';
        productImage.style.objectFit = 'cover';
        productImage.style.zIndex = '10000';
        productImage.style.transition = 'all 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
        
        const rect = this.mainImage.getBoundingClientRect();
        productImage.style.left = `${rect.left}px`;
        productImage.style.top = `${rect.top}px`;
        
        document.body.appendChild(productImage);
        
        // Animation vers le panier
        setTimeout(() => {
            const cartIcon = document.querySelector('.cart-icon');
            if (cartIcon) {
                const cartRect = cartIcon.getBoundingClientRect();
                
                productImage.style.left = `${cartRect.left}px`;
                productImage.style.top = `${cartRect.top}px`;
                productImage.style.transform = 'scale(0.1)';
                productImage.style.opacity = '0';
            }
        }, 10);
        
        // Nettoyage
        setTimeout(() => {
            if (productImage.parentNode) {
                productImage.parentNode.removeChild(productImage);
            }
        }, 800);
    }

    initWishlist() {
        const wishlistBtn = document.querySelector('.btn-wishlist');
        
        if (wishlistBtn) {
            wishlistBtn.addEventListener('click', () => {
                this.toggleWishlist(wishlistBtn);
            });
        }
    }

    toggleWishlist(button) {
        const icon = button.querySelector('i');
        const isInWishlist = icon.classList.contains('fas');
        
        if (isInWishlist) {
            icon.classList.replace('fas', 'far');
            this.showNotification('Retiré des favoris', 'info');
        } else {
            icon.classList.replace('far', 'fas');
            this.showNotification('Ajouté aux favoris!', 'success');
        }
        
        // Animation du bouton
        button.classList.add('animating');
        setTimeout(() => {
            button.classList.remove('animating');
        }, 600);
        
        // Sauvegarder l'état (simulation)
        this.saveWishlistState(!isInWishlist);
    }

    saveWishlistState(inWishlist) {
        // Simulation de sauvegarde en base de données
        console.log('Wishlist state:', inWishlist);
    }

    initTabs() {
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabPanes = document.querySelectorAll('.tab-pane');
        
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                const tabId = button.dataset.tab;
                
                // Mettre à jour les boutons actifs
                tabButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');
                
                // Mettre à jour les panneaux actifs
                tabPanes.forEach(pane => pane.classList.remove('active'));
                document.getElementById(tabId).classList.add('active');
                
                // Chargement paresseux du contenu
                this.lazyLoadTabContent(tabId);
            });
        });
    }

    lazyLoadTabContent(tabId) {
        // Chargement paresseux du contenu des onglets
        const tabContent = document.getElementById(tabId);
        
        if (tabContent && !tabContent.dataset.loaded) {
            // Simulation de chargement de contenu
            setTimeout(() => {
                tabContent.dataset.loaded = 'true';
                
                if (tabId === 'reviews') {
                    this.loadReviews();
                } else if (tabId === 'specifications') {
                    this.loadSpecifications();
                }
            }, 300);
        }
    }

    loadReviews() {
        // Chargement des avis
        const reviewsContainer = document.querySelector('#reviews .reviews-list');
        if (reviewsContainer && !reviewsContainer.innerHTML.trim()) {
            // Simulation de chargement d'avis
            reviewsContainer.innerHTML = '<div class="loading">Chargement des avis...</div>';
            
            setTimeout(() => {
                reviewsContainer.innerHTML = this.generateSampleReviews();
            }, 1000);
        }
    }

    generateSampleReviews() {
        return `
            <div class="review-item">
                <div class="review-header">
                    <div class="reviewer">Jean D.</div>
                    <div class="review-rating">★★★★★</div>
                    <div class="review-date">15/03/2024</div>
                </div>
                <div class="review-title">Excellent produit !</div>
                <div class="review-content">Très confortable et bonne qualité. Je recommande !</div>
            </div>
        `;
    }

    loadSpecifications() {
        // Chargement des spécifications détaillées
        console.log('Chargement des spécifications...');
    }

    initReviewSystem() {
        this.initReviewForm();
        this.initReviewFilters();
        this.initReviewHelpfulness();
    }

    initReviewForm() {
        const reviewForm = document.querySelector('.review-form');
        if (reviewForm) {
            reviewForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitReview(reviewForm);
            });
        }
        
        // Notation par étoiles
        this.initStarRating();
    }

    initStarRating() {
        const starInputs = document.querySelectorAll('.star-rating input');
        
        starInputs.forEach((input, index) => {
            input.addEventListener('change', () => {
                this.updateStarDisplay(index + 1);
            });
        });
    }

    updateStarDisplay(rating) {
        const stars = document.querySelectorAll('.star-rating .star');
        
        stars.forEach((star, index) => {
            if (index < rating) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }

    submitReview(form) {
        const formData = new FormData(form);
        const button = form.querySelector('button[type="submit"]');
        const originalText = button.textContent;
        
        button.textContent = 'Envoi en cours...';
        button.disabled = true;
        
        // Simulation d'envoi
        setTimeout(() => {
            button.textContent = 'Avis envoyé !';
            this.showNotification('Merci pour votre avis!', 'success');
            
            setTimeout(() => {
                form.reset();
                button.textContent = originalText;
                button.disabled = false;
                this.updateStarDisplay(0);
            }, 2000);
        }, 1500);
    }

    initReviewFilters() {
        const filterButtons = document.querySelectorAll('.review-filter');
        
        filterButtons.forEach(button => {
            button.addEventListener('click', () => {
                const filter = button.dataset.filter;
                this.filterReviews(filter);
            });
        });
    }

    filterReviews(filter) {
        // Filtrage des avis
        console.log('Filtrage des avis par:', filter);
    }

    initReviewHelpfulness() {
        const helpfulButtons = document.querySelectorAll('.helpful-btn');
        
        helpfulButtons.forEach(button => {
            button.addEventListener('click', () => {
                this.markHelpful(button);
            });
        });
    }

    markHelpful(button) {
        const countElement = button.querySelector('.helpful-count');
        let count = parseInt(countElement.textContent) || 0;
        
        if (!button.classList.contains('voted')) {
            count++;
            countElement.textContent = count;
            button.classList.add('voted');
            this.showNotification('Merci pour votre feedback!', 'success');
        }
    }

    initShareSystem() {
        const shareBtn = document.querySelector('.btn-share');
        
        if (shareBtn) {
            shareBtn.addEventListener('click', () => {
                this.shareProduct();
            });
        }
    }

    shareProduct() {
        const shareData = {
            title: document.title,
            text: 'Découvrez ce produit sur ChaussuresStore!',
            url: window.location.href
        };
        
        if (navigator.share) {
            navigator.share(shareData)
                .then(() => this.showNotification('Produit partagé!', 'success'))
                .catch(() => this.showShareModal());
        } else {
            this.showShareModal();
        }
    }

    showShareModal() {
        // Modal de partage fallback
        console.log('Ouvrir modal de partage');
    }

    initAccordion() {
        const accordionHeaders = document.querySelectorAll('.accordion-header');
        
        accordionHeaders.forEach(header => {
            header.addEventListener('click', () => {
                this.toggleAccordion(header);
            });
        });
    }

    toggleAccordion(header) {
        const content = header.nextElementSibling;
        const isOpen = header.classList.contains('active');
        
        // Fermer tous les autres
        document.querySelectorAll('.accordion-header').forEach(h => {
            if (h !== header) {
                h.classList.remove('active');
                h.nextElementSibling.style.maxHeight = '0';
            }
        });
        
        // Basculer l'actuel
        header.classList.toggle('active');
        
        if (isOpen) {
            content.style.maxHeight = '0';
        } else {
            content.style.maxHeight = content.scrollHeight + 'px';
        }
    }

    initStockNotification() {
        const notifyBtn = document.querySelector('.btn-stock-notify');
        
        if (notifyBtn) {
            notifyBtn.addEventListener('click', () => {
                this.setupStockNotification();
            });
        }
    }

    setupStockNotification() {
        const email = prompt('Entrez votre email pour être notifié du retour en stock:');
        
        if (email && this.validateEmail(email)) {
            this.showNotification('Vous serez notifié du retour en stock!', 'success');
            // Enregistrer l'email (simulation)
            console.log('Email enregistré pour notification:', email);
        } else if (email) {
            this.showNotification('Email invalide', 'error');
        }
    }

    initPriceAlert() {
        const priceAlertBtn = document.querySelector('.btn-price-alert');
        
        if (priceAlertBtn) {
            priceAlertBtn.addEventListener('click', () => {
                this.setupPriceAlert();
            });
        }
    }

    setupPriceAlert() {
        const targetPrice = prompt('À quel prix souhaitez-vous être alerté?');
        
        if (targetPrice && !isNaN(targetPrice)) {
            this.showNotification('Alerte prix configurée!', 'success');
            // Enregistrer l'alerte (simulation)
            console.log('Alerte prix:', targetPrice);
        } else if (targetPrice) {
            this.showNotification('Prix invalide', 'error');
        }
    }

    initSocialProof() {
        this.showRecentSales();
        this.showPopularityIndicator();
    }

    showRecentSales() {
        // Afficher les ventes récentes (simulation)
        setTimeout(() => {
            const salesElement = document.querySelector('.recent-sales');
            if (salesElement) {
                const randomSales = Math.floor(Math.random() * 10) + 1;
                salesElement.textContent = `${randomSales} personnes ont acheté ce produit récemment`;
            }
        }, 2000);
    }

    showPopularityIndicator() {
        // Indicateur de popularité
        const popularity = document.querySelector('.popularity-indicator');
        if (popularity) {
            const width = Math.floor(Math.random() * 80) + 20;
            popularity.style.width = `${width}%`;
        }
    }

    validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    showNotification(message, type = 'info') {
        // Implémentation de notification (similaire à confirmation.js)
        console.log(`[${type.toUpperCase()}] ${message}`);
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    window.productPage = new ProductPageManager();
});