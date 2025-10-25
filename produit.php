<?php
$page_title = "Détails du Produit";
$page_description = "Découvrez tous les détails de notre produit et commandez en ligne.";
$page_scripts = ['produit.js', 'zoom.js'];

include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: catalogue.php');
    exit;
}

$product_id = intval($_GET['id']);

// Récupérer les informations du produit
$stmt = $pdo->prepare("SELECT p.*, c.nom as categorie_nom, m.nom as marque_nom,
                      COALESCE(AVG(r.rating), 0) as avg_rating,
                      COUNT(r.id) as review_count
                      FROM produits p 
                      LEFT JOIN categories c ON p.categorie_id = c.id 
                      LEFT JOIN marques m ON p.marque_id = m.id
                      LEFT JOIN reviews r ON p.id = r.produit_id
                      WHERE p.id = ? AND p.actif = 1
                      GROUP BY p.id");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: catalogue.php');
    exit;
}

// Mettre à jour le compteur de vues
$stmt = $pdo->prepare("UPDATE produits SET vues = vues + 1 WHERE id = ?");
$stmt->execute([$product_id]);

// Récupérer les images supplémentaires
$images = [];
if (!empty($product['images'])) {
    $images = json_decode($product['images'], true);
}
array_unshift($images, $product['image']);

// Récupérer les tailles et couleurs disponibles
$tailles = !empty($product['tailles']) ? json_decode($product['tailles'], true) : ['38', '39', '40', '41', '42', '43'];
$couleurs = !empty($product['couleurs']) ? json_decode($product['couleurs'], true) : ['Noir', 'Blanc', 'Bleu', 'Rouge'];

// Récupérer les avis
$stmt = $pdo->prepare("SELECT r.*, cl.nom as client_nom 
                      FROM reviews r 
                      LEFT JOIN clients cl ON r.client_id = cl.id 
                      WHERE r.produit_id = ? AND r.approuve = 1 
                      ORDER BY r.created_at DESC 
                      LIMIT 5");
$stmt->execute([$product_id]);
$reviews = $stmt->fetchAll();

// Produits similaires
$similar_products = get_recommended_products($product_id, 4);

// Gestion de l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = intval($_POST['quantity']);
    $taille = secure_data($_POST['taille'] ?? '');
    $couleur = secure_data($_POST['couleur'] ?? '');
    
    if (check_stock($product_id, $quantity)) {
        // Initialiser le panier
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        
        // Créer un identifiant unique avec les options
        $cart_item_id = $product_id . '_' . $taille . '_' . $couleur;
        
        if (isset($_SESSION['panier'][$cart_item_id])) {
            $_SESSION['panier'][$cart_item_id] += $quantity;
        } else {
            $_SESSION['panier'][$cart_item_id] = $quantity;
        }
        
        $_SESSION['message'] = "Produit ajouté au panier avec succès!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Stock insuffisant pour ce produit";
        $_SESSION['message_type'] = 'error';
    }
}
?>

<div class="product-page">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Accueil</a> > 
            <a href="catalogue.php">Catalogue</a> > 
            <a href="catalogue.php?categorie=<?php echo $product['categorie_id']; ?>"><?php echo $product['categorie_nom']; ?></a> > 
            <span><?php echo $product['nom']; ?></span>
        </div>

        <div class="product-layout">
            <!-- Galerie d'images -->
            <div class="product-gallery">
                <div class="gallery-main">
                    <div class="main-image">
                        <img src="images/produits/<?php echo $images[0]; ?>" 
                             alt="<?php echo $product['nom']; ?>" 
                             id="mainProductImage"
                             data-zoom-image="images/produits/<?php echo $images[0]; ?>">
                        <div class="image-zoom"></div>
                    </div>
                    
                    <?php if ($product['promotion'] > 0): ?>
                        <div class="product-badge promotion">
                            -<?php echo $product['promotion']; ?>%
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($product['stock'] <= 10 && $product['stock'] > 0): ?>
                        <div class="product-badge stock-warning">
                            Plus que <?php echo $product['stock']; ?> en stock
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($product['stock'] === 0): ?>
                        <div class="product-badge out-of-stock">
                            Rupture de stock
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="gallery-thumbnails">
                    <?php foreach ($images as $index => $image): ?>
                    <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                         data-image="images/produits/<?php echo $image; ?>">
                        <img src="images/produits/thumbnails/<?php echo $image; ?>" 
                             alt="<?php echo $product['nom']; ?> - Vue <?php echo $index + 1; ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="gallery-actions">
                    <button class="gallery-btn" id="zoomIn">
                        <i class="fas fa-search-plus"></i>
                    </button>
                    <button class="gallery-btn" id="zoomOut">
                        <i class="fas fa-search-minus"></i>
                    </button>
                    <button class="gallery-btn" id="fullscreen">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            </div>

            <!-- Informations du produit -->
            <div class="product-info">
                <div class="product-header">
                    <h1><?php echo $product['nom']; ?></h1>
                    <div class="product-meta">
                        <span class="product-category"><?php echo $product['categorie_nom']; ?></span>
                        <?php if (!empty($product['marque_nom'])): ?>
                            <span class="product-brand"><?php echo $product['marque_nom']; ?></span>
                        <?php endif; ?>
                        <span class="product-sku">Réf: <?php echo $product['sku'] ?? $product_id; ?></span>
                    </div>
                    
                    <div class="product-rating">
                        <div class="stars">
                            <?php
                            $rating = $product['avg_rating'];
                            $full_stars = floor($rating);
                            $half_star = $rating - $full_stars >= 0.5;
                            ?>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $full_stars): ?>
                                    <i class="fas fa-star"></i>
                                <?php elseif ($half_star && $i == $full_stars + 1): ?>
                                    <i class="fas fa-star-half-alt"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <span class="rating-value">(<?php echo $rating; ?>/5)</span>
                            <span class="review-count"><?php echo $product['review_count']; ?> avis</span>
                        </div>
                        <a href="#reviews" class="see-reviews">Voir les avis</a>
                    </div>
                </div>

                <div class="product-pricing">
                    <?php if ($product['promotion'] > 0): ?>
                        <div class="current-price">
                            <?php echo format_price($product['prix'] * (1 - $product['promotion'] / 100)); ?>
                        </div>
                        <div class="original-price">
                            <?php echo format_price($product['prix']); ?>
                        </div>
                        <div class="savings">
                            Économisez <?php echo format_price($product['prix'] - ($product['prix'] * (1 - $product['promotion'] / 100))); ?>
                        </div>
                    <?php else: ?>
                        <div class="current-price">
                            <?php echo format_price($product['prix']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-description">
                    <p><?php echo $product['description_courte'] ?? $product['description']; ?></p>
                </div>

                <!-- Options du produit -->
                <form method="POST" class="product-options-form" id="productForm">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    
                    <!-- Sélection de la taille -->
                    <div class="option-group">
                        <label class="option-label">Taille:</label>
                        <div class="size-options">
                            <?php foreach ($tailles as $taille): ?>
                            <label class="size-option">
                                <input type="radio" name="taille" value="<?php echo $taille; ?>" 
                                       <?php echo $taille === '42' ? 'checked' : ''; ?> required>
                                <span class="size-value"><?php echo $taille; ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <a href="#size-guide" class="size-guide-link">Guide des tailles</a>
                    </div>

                    <!-- Sélection de la couleur -->
                    <div class="option-group">
                        <label class="option-label">Couleur:</label>
                        <div class="color-options">
                            <?php foreach ($couleurs as $couleur): ?>
                            <label class="color-option">
                                <input type="radio" name="couleur" value="<?php echo $couleur; ?>" 
                                       <?php echo $couleur === 'Noir' ? 'checked' : ''; ?> required>
                                <span class="color-value" style="background-color: <?php echo getColorCode($couleur); ?>" 
                                      title="<?php echo $couleur; ?>"></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Quantité et actions -->
                    <div class="product-actions">
                        <div class="quantity-selector">
                            <label for="quantity">Quantité:</label>
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn minus">-</button>
                                <input type="number" id="quantity" name="quantity" value="1" 
                                       min="1" max="<?php echo $product['stock']; ?>" readonly>
                                <button type="button" class="quantity-btn plus">+</button>
                            </div>
                            <div class="stock-info">
                                <?php if ($product['stock'] > 0): ?>
                                    <i class="fas fa-check"></i>
                                    <span><?php echo $product['stock']; ?> disponibles</span>
                                <?php else: ?>
                                    <i class="fas fa-times"></i>
                                    <span>Rupture de stock</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" name="add_to_cart" 
                                    class="btn btn-primary btn-add-cart"
                                    <?php echo $product['stock'] === 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i>
                                Ajouter au panier
                            </button>
                            
                            <button type="button" class="btn btn-outline btn-wishlist"
                                    data-product-id="<?php echo $product_id; ?>">
                                <i class="far fa-heart"></i>
                                Favoris
                            </button>
                            
                            <button type="button" class="btn btn-outline btn-share">
                                <i class="fas fa-share-alt"></i>
                                Partager
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Livraison et garanties -->
                <div class="product-features">
                    <div class="feature-item">
                        <i class="fas fa-shipping-fast"></i>
                        <div class="feature-content">
                            <strong>Livraison gratuite</strong>
                            <span>À partir de 50 000 FCFA</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-undo"></i>
                        <div class="feature-content">
                            <strong>Retour facile</strong>
                            <span>Sous 14 jours</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-shield-alt"></i>
                        <div class="feature-content">
                            <strong>Garantie</strong>
                            <span>6 mois</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-lock"></i>
                        <div class="feature-content">
                            <strong>Paiement sécurisé</strong>
                            <span>100% sécurisé</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Description détaillée et caractéristiques -->
        <div class="product-details-tabs">
            <nav class="tabs-navigation">
                <button class="tab-btn active" data-tab="description">Description</button>
                <button class="tab-btn" data-tab="specifications">Caractéristiques</button>
                <button class="tab-btn" data-tab="reviews" id="reviews-tab">
                    Avis (<?php echo $product['review_count']; ?>)
                </button>
                <button class="tab-btn" data-tab="shipping">Livraison</button>
            </nav>

            <div class="tabs-content">
                <!-- Description -->
                <div class="tab-pane active" id="description">
                    <div class="description-content">
                        <?php echo nl2br($product['description']); ?>
                    </div>
                </div>

                <!-- Caractéristiques -->
                <div class="tab-pane" id="specifications">
                    <div class="specifications-grid">
                        <div class="spec-item">
                            <strong>Marque:</strong>
                            <span><?php echo $product['marque_nom'] ?? 'Non spécifiée'; ?></span>
                        </div>
                        <div class="spec-item">
                            <strong>Catégorie:</strong>
                            <span><?php echo $product['categorie_nom']; ?></span>
                        </div>
                        <div class="spec-item">
                            <strong>Matériau:</strong>
                            <span>Cuir véritable</span>
                        </div>
                        <div class="spec-item">
                            <strong>Semelle:</strong>
                            <span>Caoutchouc antidérapant</span>
                        </div>
                        <div class="spec-item">
                            <strong>Type de fermeture:</strong>
                            <span>Lacets</span>
                        </div>
                        <div class="spec-item">
                            <strong>Entretien:</strong>
                            <span>Nettoyage à sec recommandé</span>
                        </div>
                    </div>
                </div>

                <!-- Avis -->
                <div class="tab-pane" id="reviews">
                    <div class="reviews-section">
                        <div class="reviews-summary">
                            <div class="rating-overview">
                                <div class="average-rating">
                                    <span class="rating-value"><?php echo number_format($product['avg_rating'], 1); ?></span>
                                    <div class="stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= floor($product['avg_rating'])): ?>
                                                <i class="fas fa-star"></i>
                                            <?php elseif ($i == ceil($product['avg_rating']) && $product['avg_rating'] - floor($product['avg_rating']) >= 0.5): ?>
                                                <i class="fas fa-star-half-alt"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="reviews-count"><?php echo $product['review_count']; ?> avis</span>
                                </div>
                            </div>
                            
                            <?php if (is_client_logged_in()): ?>
                            <button class="btn btn-primary btn-write-review">
                                <i class="fas fa-pen"></i>
                                Écrire un avis
                            </button>
                            <?php endif; ?>
                        </div>

                        <div class="reviews-list">
                            <?php if (empty($reviews)): ?>
                                <div class="no-reviews">
                                    <i class="fas fa-comment-slash"></i>
                                    <p>Aucun avis pour le moment</p>
                                    <p>Soyez le premier à donner votre avis !</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($reviews as $review): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <strong><?php echo $review['client_nom']; ?></strong>
                                            <div class="review-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <span class="review-date">
                                            <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($review['titre'])): ?>
                                        <h4 class="review-title"><?php echo $review['titre']; ?></h4>
                                    <?php endif; ?>
                                    <p class="review-content"><?php echo $review['commentaire']; ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Livraison -->
                <div class="tab-pane" id="shipping">
                    <div class="shipping-info">
                        <h3>Informations de livraison</h3>
                        <div class="shipping-options">
                            <div class="shipping-option">
                                <h4>Livraison Standard</h4>
                                <p><strong>Délai:</strong> 2-3 jours ouvrables</p>
                                <p><strong>Coût:</strong> 2 000 FCFA (Gratuit à partir de 50 000 FCFA)</p>
                                <p>Livraison à domicile ou point relais</p>
                            </div>
                            <div class="shipping-option">
                                <h4>Livraison Express</h4>
                                <p><strong>Délai:</strong> 24 heures</p>
                                <p><strong>Coût:</strong> 5 000 FCFA</p>
                                <p>Livraison prioritaire à domicile</p>
                            </div>
                            <div class="shipping-option">
                                <h4>Retrait en magasin</h4>
                                <p><strong>Délai:</strong> 1-2 heures</p>
                                <p><strong>Coût:</strong> Gratuit</p>
                                <p>Retrait dans notre magasin de Douala</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Produits similaires -->
        <?php if (!empty($similar_products)): ?>
        <section class="similar-products">
            <h2>Produits similaires</h2>
            <div class="products-grid">
                <?php foreach ($similar_products as $similar_product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="images/produits/<?php echo $similar_product['image']; ?>" 
                             alt="<?php echo $similar_product['nom']; ?>">
                    </div>
                    <div class="product-info">
                        <h3><?php echo $similar_product['nom']; ?></h3>
                        <p class="product-price"><?php echo format_price($similar_product['prix']); ?></p>
                        <a href="produit.php?id=<?php echo $similar_product['id']; ?>" class="btn btn-secondary">
                            Voir détails
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</div>

<!-- Modal d'avis -->
<div id="reviewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Donner votre avis</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="reviewForm">
                <div class="form-group">
                    <label>Note</label>
                    <div class="rating-input">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>">
                            <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="reviewTitle">Titre</label>
                    <input type="text" id="reviewTitle" name="title" placeholder="Titre de votre avis">
                </div>
                <div class="form-group">
                    <label for="reviewComment">Commentaire</label>
                    <textarea id="reviewComment" name="comment" rows="4" placeholder="Partagez votre expérience..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Publier l'avis</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal de partage -->
<div id="shareModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Partager ce produit</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="share-options">
                <button class="share-option" data-platform="facebook">
                    <i class="fab fa-facebook"></i>
                    <span>Facebook</span>
                </button>
                <button class="share-option" data-platform="twitter">
                    <i class="fab fa-twitter"></i>
                    <span>Twitter</span>
                </button>
                <button class="share-option" data-platform="whatsapp">
                    <i class="fab fa-whatsapp"></i>
                    <span>WhatsApp</span>
                </button>
                <button class="share-option" data-platform="copy">
                    <i class="fas fa-link"></i>
                    <span>Copier le lien</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initProductPage();
    initImageGallery();
    initProductOptions();
    initTabs();
    initReviewSystem();
    initShareSystem();
});

function initProductPage() {
    // Animation d'entrée
    const elements = document.querySelectorAll('.product-gallery, .product-info, .product-details-tabs');
    elements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.2}s`;
        element.classList.add('animate-in');
    });
}

function initImageGallery() {
    const mainImage = document.getElementById('mainProductImage');
    const thumbnails = document.querySelectorAll('.gallery-thumbnails .thumbnail');
    
    thumbnails.forEach(thumbnail => {
        thumbnail.addEventListener('click', function() {
            // Mettre à jour l'image principale
            const imageUrl = this.dataset.image;
            mainImage.src = imageUrl;
            mainImage.dataset.zoomImage = imageUrl;
            
            // Mettre à jour les thumbnails actifs
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            // Réinitialiser le zoom
            resetZoom();
        });
    });
    
    // Fonctionnalité de zoom
    initImageZoom();
}

function initImageZoom() {
    const mainImage = document.getElementById('mainProductImage');
    const zoomInBtn = document.getElementById('zoomIn');
    const zoomOutBtn = document.getElementById('zoomOut');
    const fullscreenBtn = document.getElementById('fullscreen');
    
    let scale = 1;
    const maxScale = 3;
    const minScale = 1;
    
    zoomInBtn.addEventListener('click', function() {
        if (scale < maxScale) {
            scale += 0.5;
            updateZoom();
        }
    });
    
    zoomOutBtn.addEventListener('click', function() {
        if (scale > minScale) {
            scale -= 0.5;
            updateZoom();
        }
    });
    
    fullscreenBtn.addEventListener('click', function() {
        if (!document.fullscreenElement) {
            mainImage.parentElement.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    });
    
    function updateZoom() {
        mainImage.style.transform = `scale(${scale})`;
    }
    
    function resetZoom() {
        scale = 1;
        mainImage.style.transform = 'scale(1)';
    }
}

function initProductOptions() {
    // Gestion des quantités
    const quantityInput = document.getElementById('quantity');
    const minusBtn = document.querySelector('.quantity-btn.minus');
    const plusBtn = document.querySelector('.quantity-btn.plus');
    
    minusBtn.addEventListener('click', function() {
        let value = parseInt(quantityInput.value);
        if (value > 1) {
            quantityInput.value = value - 1;
        }
    });
    
    plusBtn.addEventListener('click', function() {
        let value = parseInt(quantityInput.value);
        const max = parseInt(quantityInput.max);
        if (value < max) {
            quantityInput.value = value + 1;
        }
    });
    
    // Ajout au panier avec AJAX
    const addToCartForm = document.getElementById('productForm');
    addToCartForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const productId = <?php echo $product_id; ?>;
        const quantity = parseInt(formData.get('quantity'));
        const taille = formData.get('taille');
        const couleur = formData.get('couleur');
        
        addToCart(productId, quantity, { taille, couleur });
    });
    
    // Wishlist
    const wishlistBtn = document.querySelector('.btn-wishlist');
    wishlistBtn.addEventListener('click', function() {
        const productId = this.dataset.productId;
        toggleWishlist(productId, this);
    });
}

function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Mettre à jour les boutons actifs
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Mettre à jour les panneaux actifs
            tabPanes.forEach(pane => pane.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
        });
    });
}

function initReviewSystem() {
    const writeReviewBtn = document.querySelector('.btn-write-review');
    const reviewModal = document.getElementById('reviewModal');
    const reviewForm = document.getElementById('reviewForm');
    
    if (writeReviewBtn) {
        writeReviewBtn.addEventListener('click', function() {
            reviewModal.classList.add('active');
        });
    }
    
    // Gestion de la notation
    const ratingInputs = document.querySelectorAll('.rating-input input');
    ratingInputs.forEach(input => {
        input.addEventListener('change', function() {
            const rating = this.value;
            updateRatingStars(rating);
        });
    });
    
    // Fermeture du modal
    const closeModal = reviewModal.querySelector('.close-modal');
    closeModal.addEventListener('click', () => reviewModal.classList.remove('active'));
    reviewModal.addEventListener('click', (e) => {
        if (e.target === reviewModal) reviewModal.classList.remove('active');
    });
    
    // Soumission du formulaire d'avis
    reviewForm.addEventListener('submit', function(e) {
        e.preventDefault();
        submitReview(this);
    });
}

function initShareSystem() {
    const shareBtn = document.querySelector('.btn-share');
    const shareModal = document.getElementById('shareModal');
    const shareOptions = document.querySelectorAll('.share-option');
    
    shareBtn.addEventListener('click', function() {
        shareModal.classList.add('active');
    });
    
    // Fermeture du modal de partage
    const closeModal = shareModal.querySelector('.close-modal');
    closeModal.addEventListener('click', () => shareModal.classList.remove('active'));
    shareModal.addEventListener('click', (e) => {
        if (e.target === shareModal) shareModal.classList.remove('active');
    });
    
    // Options de partage
    shareOptions.forEach(option => {
        option.addEventListener('click', function() {
            const platform = this.dataset.platform;
            shareProduct(platform);
        });
    });
}

function updateRatingStars(rating) {
    const stars = document.querySelectorAll('.rating-input label i');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('fas', 'active');
            star.classList.remove('far');
        } else {
            star.classList.add('far');
            star.classList.remove('fas', 'active');
        }
    });
}

function submitReview(form) {
    const formData = new FormData(form);
    
    // Simulation d'envoi d'avis
    showNotification('Votre avis a été soumis avec succès!', 'success');
    document.getElementById('reviewModal').classList.remove('active');
    form.reset();
}

function shareProduct(platform) {
    const productUrl = window.location.href;
    const productTitle = '<?php echo $product['nom']; ?>';
    const shareText = `Découvrez ${productTitle} sur ChaussuresStore`;
    
    let shareUrl = '';
    
    switch (platform) {
        case 'facebook':
            shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(productUrl)}`;
            break;
        case 'twitter':
            shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(productUrl)}`;
            break;
        case 'whatsapp':
            shareUrl = `https://wa.me/?text=${encodeURIComponent(shareText + ' ' + productUrl)}`;
            break;
        case 'copy':
            navigator.clipboard.writeText(productUrl)
                .then(() => showNotification('Lien copié dans le presse-papier!', 'success'))
                .catch(err => console.error('Erreur de copie:', err));
            return;
    }
    
    if (shareUrl) {
        window.open(shareUrl, '_blank', 'width=600,height=400');
    }
    
    document.getElementById('shareModal').classList.remove('active');
}

// Fonction utilitaire pour les codes couleur
function getColorCode(colorName) {
    const colorMap = {
        'Noir': '#000000',
        'Blanc': '#FFFFFF',
        'Bleu': '#007BFF',
        'Rouge': '#DC3545',
        'Vert': '#28A745',
        'Jaune': '#FFC107',
        'Orange': '#FD7E14',
        'Violet': '#6F42C1',
        'Rose': '#E83E8C',
        'Marron': '#795548',
        'Gris': '#6C757D'
    };
    return colorMap[colorName] || '#CCCCCC';
}
</script>

<style>
.animate-in {
    animation: slideInUp 0.6s ease forwards;
    opacity: 0;
    transform: translateY(30px);
}

@keyframes slideInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.product-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    color: white;
    font-weight: 600;
    font-size: 0.8rem;
    z-index: 10;
}

.product-badge.promotion {
    background: var(--error-color);
}

.product-badge.stock-warning {
    background: var(--warning-color);
}

.product-badge.out-of-stock {
    background: var(--text-light);
}

.rating-input {
    display: flex;
    gap: 0.5rem;
    direction: rtl;
}

.rating-input input {
    display: none;
}

.rating-input label {
    cursor: pointer;
    font-size: 1.5rem;
    color: #ddd;
    transition: color 0.2s;
}

.rating-input label:hover,
.rating-input label:hover ~ label,
.rating-input input:checked ~ label {
    color: #ffc107;
}

.rating-input label i.active {
    color: #ffc107;
}
</style>

<?php
// Fonction utilitaire pour getColorCode
if (!function_exists('getColorCode')) {
    function getColorCode($colorName) {
        $colorMap = [
            'Noir' => '#000000',
            'Blanc' => '#FFFFFF',
            'Bleu' => '#007BFF',
            'Rouge' => '#DC3545',
            'Vert' => '#28A745',
            'Jaune' => '#FFC107',
            'Orange' => '#FD7E14',
            'Violet' => '#6F42C1',
            'Rose' => '#E83E8C',
            'Marron' => '#795548',
            'Gris' => '#6C757D'
        ];
        return $colorMap[$colorName] ?? '#CCCCCC';
    }
}

include 'includes/footer.php';
?>