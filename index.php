<?php
$page_title = "Accueil - Boutique de chaussures en ligne";
$page_description = "Découvrez notre collection exclusive de chaussures pour hommes, femmes et enfants. Livraison rapide à Douala et dans tout le Cameroun.";
$page_scripts = ['home.js'];

include 'includes/header.php';

// Récupérer les produits en vedette
$stmt = $pdo->query("SELECT p.*, c.nom as categorie_nom 
                     FROM produits p 
                     LEFT JOIN categories c ON p.categorie_id = c.id 
                     WHERE p.featured = 1 AND p.stock > 0 
                     ORDER BY p.date_ajout DESC 
                     LIMIT 8");
$featured_products = $stmt->fetchAll();

// Récupérer les nouvelles arrivages
$stmt = $pdo->query("SELECT p.*, c.nom as categorie_nom 
                     FROM produits p 
                     LEFT JOIN categories c ON p.categorie_id = c.id 
                     WHERE p.stock > 0 
                     ORDER BY p.date_ajout DESC 
                     LIMIT 6");
$new_arrivals = $stmt->fetchAll();

// Récupérer les catégories
$stmt = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL LIMIT 6");
$categories = $stmt->fetchAll();
?>

<!-- Hero Section avec carousel -->
<section class="hero-section">
    <div class="hero-carousel">
        <div class="hero-slide active">
            <div class="hero-content">
                <h1>Collection Printemps-Été 2024</h1>
                <p>Découvrez nos nouvelles chaussures tendance pour la saison</p>
                <a href="catalogue.php?nouveaute=1" class="btn btn-primary">Découvrir</a>
            </div>
            <img src="images/hero-1.jpg" alt="Collection Printemps-Été">
        </div>
        <div class="hero-slide">
            <div class="hero-content">
                <h1>Soldes d'Été</h1>
                <p>Jusqu'à -50% sur une sélection de chaussures</p>
                <a href="promotions.php" class="btn btn-primary">Voir les offres</a>
            </div>
            <img src="images/hero-2.jpg" alt="Soldes d'Été">
        </div>
    </div>
    <div class="hero-controls">
        <button class="hero-prev"><i class="fas fa-chevron-left"></i></button>
        <button class="hero-next"><i class="fas fa-chevron-right"></i></button>
    </div>
    <div class="hero-indicators">
        <span class="active"></span>
        <span></span>
    </div>
</section>

<!-- Section catégories -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title">Nos Catégories</h2>
        <div class="categories-grid">
            <?php foreach ($categories as $category): ?>
            <a href="catalogue.php?categorie=<?php echo $category['id']; ?>" class="category-card">
                <div class="category-image">
                    <img src="images/categories/<?php echo $category['image'] ?? 'default.jpg'; ?>" alt="<?php echo $category['nom']; ?>">
                </div>
                <h3><?php echo $category['nom']; ?></h3>
                <p><?php echo $category['description']; ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section produits en vedette -->
<section class="featured-products">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Produits en Vedette</h2>
            <a href="catalogue.php?featured=1" class="see-all">Voir tout <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid">
            <?php foreach ($featured_products as $product): ?>
            <div class="product-card">
                <?php if ($product['promotion'] > 0): ?>
                    <span class="discount-badge">-<?php echo $product['promotion']; ?>%</span>
                <?php endif; ?>
                <div class="product-image">
                    <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                    <div class="product-actions">
                        <button class="quick-view" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="add-to-wishlist" data-product-id="<?php echo $product['id']; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
                <div class="product-info">
                    <h3><?php echo $product['nom']; ?></h3>
                    <p class="product-category"><?php echo $product['categorie_nom']; ?></p>
                    <div class="product-price">
                        <?php if ($product['promotion'] > 0): ?>
                            <span class="current-price"><?php echo format_price($product['prix'] * (1 - $product['promotion'] / 100)); ?></span>
                            <span class="old-price"><?php echo format_price($product['prix']); ?></span>
                        <?php else: ?>
                            <span class="current-price"><?php echo format_price($product['prix']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-rating">
                        <div class="stars">
                            <?php
                            $rating = $product['rating'] ?? 4.5;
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
                            <span>(<?php echo $product['review_count'] ?? 12; ?>)</span>
                        </div>
                    </div>
                </div>
                <button class="add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    Ajouter au panier
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section avantages -->
<section class="advantages-section">
    <div class="container">
        <div class="advantages-grid">
            <div class="advantage-card">
                <i class="fas fa-shipping-fast"></i>
                <h3>Livraison Rapide</h3>
                <p>Livraison en 24h à Douala, 48-72h dans tout le Cameroun</p>
            </div>
            <div class="advantage-card">
                <i class="fas fa-lock"></i>
                <h3>Paiement Sécurisé</h3>
                <p>Paiement en ligne sécurisé avec MTN Mobile Money et Orange Money</p>
            </div>
            <div class="advantage-card">
                <i class="fas fa-undo"></i>
                <h3>Retour Facile</h3>
                <p>Retour gratuit sous 14 jours si insatisfait</p>
            </div>
            <div class="advantage-card">
                <i class="fas fa-headset"></i>
                <h3>Support 24/7</h3>
                <p>Notre équipe est disponible pour vous aider</p>
            </div>
        </div>
    </div>
</section>

<!-- Section nouvelles arrivages -->
<section class="new-arrivals">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Nouvelles Arrivages</h2>
            <a href="catalogue.php?nouveaute=1" class="see-all">Voir tout <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid">
            <?php foreach ($new_arrivals as $product): ?>
            <div class="product-card">
                <span class="new-badge">Nouveau</span>
                <div class="product-image">
                    <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                </div>
                <div class="product-info">
                    <h3><?php echo $product['nom']; ?></h3>
                    <p class="product-price"><?php echo format_price($product['prix']); ?></p>
                </div>
                <button class="add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    Ajouter au panier
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section newsletter -->
<section class="newsletter-section">
    <div class="container">
        <div class="newsletter-content">
            <h2>Restez Informé</h2>
            <p>Inscrivez-vous à notre newsletter pour recevoir nos offres exclusives</p>
            <form class="newsletter-form" id="homeNewsletterForm">
                <input type="email" placeholder="Votre adresse email" required>
                <button type="submit">S'inscrire</button>
            </form>
        </div>
    </div>
</section>

<!-- Modal de vue rapide -->
<div id="quickViewModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <div id="quickViewContent">
            <!-- Contenu chargé via AJAX -->
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>