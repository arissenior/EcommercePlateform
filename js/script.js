// Script principal du site e-commerce

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des composants
    initMobileMenu();
    initHeroCarousel();
    initQuickView();
    initAddToCart();
    initWishlist();
    initNewsletter();
    initFlashMessages();
    initProductFilters();
});

// ===== MENU MOBILE =====
function initMobileMenu() {
    const menuBtn = document.querySelector('.mobile-menu-btn');
    const mobileMenu = document.querySelector('.mobile-menu');
    const overlay = document.createElement('div');
    
    overlay.className = 'mobile-menu-overlay';
    document.body.appendChild(overlay);
    
    function openMenu() {
        mobileMenu.classList.add('active');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeMenu() {
        mobileMenu.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    menuBtn?.addEventListener('click', openMenu);
    overlay.addEventListener('click', closeMenu);
    
    // Fermer le menu en cliquant sur un lien
    mobileMenu?.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMenu);
    });
}

// ===== CAROUSEL HERO =====
function initHeroCarousel() {
    const carousel = document.querySelector('.hero-carousel');
    if (!carousel) return;
    
    const slides = carousel.querySelectorAll('.hero-slide');
    const indicators = document.querySelectorAll('.hero-indicators span');
    const prevBtn = document.querySelector('.hero-prev');
    const nextBtn = document.querySelector('.hero-next');
    
    let currentSlide = 0;
    let slideInterval;
    
    function showSlide(index) {
        // Masquer toutes les slides
        slides.forEach(slide => slide.classList.remove('active'));
        indicators.forEach(indicator => indicator.classList.remove('active'));
        
        // Afficher la slide courante
        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
        indicators[currentSlide].classList.add('active');
    }
    
    function nextSlide() {
        showSlide(currentSlide + 1);
    }
    
    function prevSlide() {
        showSlide(currentSlide - 1);
    }
    
    // Événements des boutons
    nextBtn?.addEventListener('click', nextSlide);
    prevBtn?.addEventListener('click', prevSlide);
    
    // Événements des indicateurs
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => showSlide(index));
    });
    
    // Auto-play
    function startAutoPlay() {
        slideInterval = setInterval(nextSlide, 5000);
    }
    
    function stopAutoPlay() {
        clearInterval(slideInterval);
    }
    
    // Pause auto-play au hover
    carousel.addEventListener('mouseenter', stopAutoPlay);
    carousel.addEventListener('mouseleave', startAutoPlay);
    
    // Navigation au clavier
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') prevSlide();
        if (e.key === 'ArrowRight') nextSlide();
    });
    
    // Démarrer l'auto-play
    startAutoPlay();
}

// ===== VUE RAPIDE =====
function initQuickView() {
    const quickViewBtns = document.querySelectorAll('.quick-view');
    const modal = document.getElementById('quickViewModal');
    const closeBtn = modal?.querySelector('.close-modal');
    
    if (!modal) return;
    
    quickViewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            openQuickView(productId);
        });
    });
    
    closeBtn?.addEventListener('click', closeQuickView);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeQuickView();
    });
    
    function openQuickView(productId) {
        // Afficher un loader
        modal.querySelector('#quickViewContent').innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement...</p>
            </div>
        `;
        
        modal.classList.add('active');
        
        // Charger les données du produit via AJAX
        fetch(`api/quick-view.php?id=${productId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayQuickView(data.product);
                } else {
                    showError('Erreur lors du chargement du produit');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Erreur de connexion');
            });
    }
    
    function closeQuickView() {
        modal.classList.remove('active');
    }
    
    function displayQuickView(product) {
        const content = `
            <div class="quick-view-content">
                <div class="quick-view-images">
                    <img src="images/produits/${product.image}" alt="${product.nom}">
                </div>
                <div class="quick-view-info">
                    <h2>${product.nom}</h2>
                    <p class="product-category">${product.categorie_nom}</p>
                    <div class="product-price">
                        ${product.promotion > 0 ? `
                            <span class="current-price">${formatPrice(product.prix * (1 - product.promotion / 100))}</span>
                            <span class="old-price">${formatPrice(product.prix)}</span>
                        ` : `
                            <span class="current-price">${formatPrice(product.prix)}</span>
                        `}
                    </div>
                    <div class="product-rating">
                        <div class="stars">
                            ${generateStars(product.avg_rating || 0)}
                            <span>(${product.review_count || 0} avis)</span>
                        </div>
                    </div>
                    <p class="product-description">${product.description}</p>
                    
                    <form class="add-to-cart-form">
                        <input type="hidden" name="product_id" value="${product.id}">
                        <div class="form-group">
                            <label>Taille:</label>
                            <select name="taille" required>
                                <option value="">Choisir une taille</option>
                                ${product.tailles ? JSON.parse(product.tailles).map(taille => 
                                    `<option value="${taille}">${taille}</option>`
                                ).join('') : ''}
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Couleur:</label>
                            <select name="couleur" required>
                                <option value="">Choisir une couleur</option>
                                ${product.couleurs ? JSON.parse(product.couleurs).map(couleur => 
                                    `<option value="${couleur}">${couleur}</option>`
                                ).join('') : ''}
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantité:</label>
                            <input type="number" name="quantity" value="1" min="1" max="${product.stock}">
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-shopping-cart"></i>
                            Ajouter au panier
                        </button>
                    </form>
                </div>
            </div>
        `;
        
        modal.querySelector('#quickViewContent').innerHTML = content;
        
        // Initialiser le formulaire d'ajout au panier
        const form = modal.querySelector('.add-to-cart-form');
        form?.addEventListener('submit', function(e) {
            e.preventDefault();
            addToCartFromForm(this);
        });
    }
    
    function showError(message) {
        modal.querySelector('#quickViewContent').innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <p>${message}</p>
                <button class="btn btn-secondary" onclick="closeQuickView()">Fermer</button>
            </div>
        `;
    }
}

// ===== AJOUT AU PANIER =====
function initAddToCart() {
    // Boutons "Ajouter au panier" sur les cartes produits
    const addToCartBtns = document.querySelectorAll('.add-to-cart-btn');
    
    addToCartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            addToCart(productId, 1);
        });
    });
    
    // Formulaires d'ajout au panier
    const addToCartForms = document.querySelectorAll('.add-to-cart-form');
    addToCartForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            addToCartFromForm(this);
        });
    });
}

function addToCart(productId, quantity = 1, options = {}) {
    // Animation du bouton
    const btn = event?.target || document.querySelector(`[data-product-id="${productId}"]`);
    if (btn) {
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
        btn.classList.add('added');
        
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('added');
        }, 2000);
    }
    
    // Envoyer la requête AJAX
    fetch('api/add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: quantity,
            options: options
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartCount(data.cart_count);
            showNotification('Produit ajouté au panier !', 'success');
        } else {
            showNotification(data.message || 'Erreur lors de l\'ajout au panier', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Erreur de connexion', 'error');
    });
}

function addToCartFromForm(form) {
    const formData = new FormData(form);
    const productId = formData.get('product_id');
    const quantity = parseInt(formData.get('quantity'));
    const options = {
        taille: formData.get('taille'),
        couleur: formData.get('couleur')
    };
    
    addToCart(productId, quantity, options);
}

function updateCartCount(count) {
    const cartCount = document.querySelector('.cart-count');
    const cartIcon = document.querySelector('.cart-icon');
    
    if (count > 0) {
        if (cartCount) {
            cartCount.textContent = count;
        } else {
            const countBadge = document.createElement('span');
            countBadge.className = 'cart-count';
            countBadge.textContent = count;
            cartIcon.appendChild(countBadge);
        }
    } else {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            cartCount.remove();
        }
    }
}

// ===== WISHLIST =====
function initWishlist() {
    const wishlistBtns = document.querySelectorAll('.add-to-wishlist');
    
    wishlistBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            toggleWishlist(productId, this);
        });
    });
}

function toggleWishlist(productId, btn) {
    // Vérifier si l'utilisateur est connecté
    if (!isUserLoggedIn()) {
        showNotification('Veuillez vous connecter pour ajouter aux favoris', 'warning');
        return;
    }
    
    // Animation du bouton
    const icon = btn.querySelector('i');
    icon.classList.toggle('far');
    icon.classList.toggle('fas');
    icon.classList.toggle('fa-heart');
    
    // Envoyer la requête AJAX
    fetch('api/toggle-wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const message = data.in_wishlist ? 
                'Produit ajouté aux favoris !' : 
                'Produit retiré des favoris';
            showNotification(message, 'success');
        } else {
            showNotification(data.message || 'Erreur', 'error');
            // Revert animation
            const icon = btn.querySelector('i');
            icon.classList.toggle('far');
            icon.classList.toggle('fas');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Erreur de connexion', 'error');
        // Revert animation
        const icon = btn.querySelector('i');
        icon.classList.toggle('far');
        icon.classList.toggle('fas');
    });
}

// ===== NEWSLETTER =====
function initNewsletter() {
    const newsletterForms = document.querySelectorAll('.newsletter-form');
    
    newsletterForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            subscribeToNewsletter(email, this);
        });
    });
}

function subscribeToNewsletter(email, form) {
    fetch('api/newsletter-subscribe.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            email: email
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Merci pour votre inscription !', 'success');
            form.reset();
        } else {
            showNotification(data.message || 'Erreur lors de l\'inscription', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Erreur de connexion', 'error');
    });
}

// ===== FILTRES PRODUITS =====
function initProductFilters() {
    const filterForm = document.getElementById('filtersForm');
    const clearFiltersBtn = document.querySelector('.clear-filters');
    const viewToggles = document.querySelectorAll('.view-toggle');
    const sortSelect = document.getElementById('sortSelect');
    
    // Effacer les filtres
    clearFiltersBtn?.addEventListener('click', function() {
        filterForm.reset();
        filterForm.submit();
    });
    
    // Changement de vue (grille/liste)
    viewToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const view = this.dataset.view;
            toggleView(view);
        });
    });
    
    // Tri des produits
    sortSelect?.addEventListener('change', function() {
        filterForm.submit();
    });
}

function toggleView(view) {
    const productsGrid = document.getElementById('productsGrid');
    const viewToggles = document.querySelectorAll('.view-toggle');
    
    // Mettre à jour les boutons
    viewToggles.forEach(toggle => {
        toggle.classList.toggle('active', toggle.dataset.view === view);
    });
    
    // Changer la vue
    productsGrid.className = `products-grid view-${view}`;
    
    // Sauvegarder la préférence
    localStorage.setItem('productView', view);
}

// ===== MESSAGES FLASH =====
function initFlashMessages() {
    const flashMessages = document.querySelectorAll('.flash-message');
    const closeButtons = document.querySelectorAll('.close-flash');
    
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.flash-message').remove();
        });
    });
    
    // Auto-hide après 5 secondes
    flashMessages.forEach(message => {
        setTimeout(() => {
            if (message.parentNode) {
                message.remove();
            }
        }, 5000);
    });
}

// ===== FONCTIONS UTILITAIRES =====
function showNotification(message, type = 'info') {
    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        </div>
    `;
    
    // Styles de la notification
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        background: ${getNotificationColor(type)};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        z-index: 10000;
        max-width: 400px;
        animation: slideInRight 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    // Fermer la notification
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.remove();
    });
    
    // Auto-remove après 5 secondes
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-triangle',
        warning: 'exclamation-circle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

function getNotificationColor(type) {
    const colors = {
        success: '#27ae60',
        error: '#e74c3c',
        warning: '#f39c12',
        info: '#3498db'
    };
    return colors[type] || '#3498db';
}

function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price) + ' FCFA';
}

function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const halfStar = rating - fullStars >= 0.5;
    const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
    
    let stars = '';
    
    // Étoiles pleines
    for (let i = 0; i < fullStars; i++) {
        stars += '<i class="fas fa-star"></i>';
    }
    
    // Demi-étoile
    if (halfStar) {
        stars += '<i class="fas fa-star-half-alt"></i>';
    }
    
    // Étoiles vides
    for (let i = 0; i < emptyStars; i++) {
        stars += '<i class="far fa-star"></i>';
    }
    
    return stars;
}

function isUserLoggedIn() {
    // Vérifier si l'utilisateur est connecté
    // Cette fonction devrait vérifier dans les cookies ou le localStorage
    return document.body.classList.contains('user-logged-in');
}

// ===== ANIMATIONS CSS =====
const style = document.createElement('style');
style.textContent = `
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
    
    .loading-spinner {
        text-align: center;
        padding: 2rem;
        color: var(--text-light);
    }
    
    .loading-spinner i {
        font-size: 2rem;
        margin-bottom: 1rem;
    }
    
    .error-message {
        text-align: center;
        padding: 2rem;
        color: var(--error-color);
    }
    
    .error-message i {
        font-size: 3rem;
        margin-bottom: 1rem;
    }
    
    .notification-close {
        background: none;
        border: none;
        color: white;
        font-size: 1.2rem;
        cursor: pointer;
        margin-left: 1rem;
    }
`;
document.head.appendChild(style);