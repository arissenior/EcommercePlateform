<?php
$page_title = "Votre Panier";
$page_description = "Consultez votre panier, modifiez les quantités et préparez votre commande de chaussures.";
$page_scripts = ['cart.js', 'panier.js'];

include 'includes/header.php';

// Applique un coupon : recherche en base, vérifie l'état et stocke les données en session
function apply_coupon($code) {
    global $pdo;

    $code = trim($code);
    if ($code === '') {
        $_SESSION['message'] = "Code promo invalide";
        $_SESSION['message_type'] = 'error';
        return;
    }

    $stmt = $pdo->prepare("SELECT code, type, valeur, montant_minimum, actif FROM coupons WHERE code = ? LIMIT 1");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon || empty($coupon['code']) || !$coupon['actif']) {
        $_SESSION['message'] = "Code promo introuvable ou inactif";
        $_SESSION['message_type'] = 'error';
        return;
    }

    // Stocker le coupon en session pour application ultérieure
    $_SESSION['coupon'] = [
        'code' => $coupon['code'],
        'type' => $coupon['type'],
        'valeur' => (float) $coupon['valeur'],
        'montant_minimum' => (float) $coupon['montant_minimum'],
    ];

    $_SESSION['message'] = "Code promo appliqué!";
    $_SESSION['message_type'] = 'success';
}

// Gestion des actions du panier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantities'])) {
        foreach ($_POST['quantities'] as $product_id => $quantity) {
            $quantity = intval($quantity);
            if ($quantity <= 0) {
                unset($_SESSION['panier'][$product_id]);
            } else {
                // Vérifier le stock
                if (check_stock($product_id, $quantity)) {
                    $_SESSION['panier'][$product_id] = $quantity;
                } else {
                    $_SESSION['message'] = "Stock insuffisant pour certains produits";
                    $_SESSION['message_type'] = 'error';
                }
            }
        }
        $_SESSION['message'] = "Panier mis à jour avec succès!";
    } elseif (isset($_POST['apply_coupon'])) {
        $coupon_code = secure_data($_POST['coupon_code']);
        apply_coupon($coupon_code);
    }
}

if (isset($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    if (isset($_SESSION['panier'][$product_id])) {
        unset($_SESSION['panier'][$product_id]);
        $_SESSION['message'] = "Produit retiré du panier!";
    }
}

if (isset($_GET['clear'])) {
    unset($_SESSION['panier']);
    $_SESSION['message'] = "Panier vidé!";
}

// Calculer les totaux
$sous_total = 0;
$frais_livraison = FRAIS_LIVRAISON;
$reduction = 0;
$items_count = 0;

if (!empty($_SESSION['panier'])) {
    foreach ($_SESSION['panier'] as $product_id => $quantity) {
        $stmt = $pdo->prepare("SELECT prix, nom, image, stock, promotion FROM produits WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            $items_count += $quantity;
            $prix_unitaire = $product['promotion'] > 0 ? 
                $product['prix'] * (1 - $product['promotion'] / 100) : 
                $product['prix'];
            $sous_total += $prix_unitaire * $quantity;
        }
    }
    
    // Appliquer les réductions
    if (isset($_SESSION['coupon'])) {
        $coupon = $_SESSION['coupon'];
        if ($coupon['type'] === 'pourcentage') {
            $reduction = $sous_total * ($coupon['valeur'] / 100);
        } else {
            $reduction = $coupon['valeur'];
        }
        // Vérifier le montant minimum
        if ($sous_total < $coupon['montant_minimum']) {
            unset($_SESSION['coupon']);
            $reduction = 0;
            $_SESSION['message'] = "Le code promo nécessite un montant minimum de " . format_price($coupon['montant_minimum']);
            $_SESSION['message_type'] = 'error';
        }
    }
    
    // Livraison gratuite si seuil atteint
    if ($sous_total >= SEUIL_LIVRAISON_GRATUITE) {
        $frais_livraison = 0;
    }
}

$total = $sous_total - $reduction + $frais_livraison;

// Produits recommandés
$recommended_products = get_recommended_products(null, 4);
?>

<div class="cart-page">
    <div class="container">
        <div class="page-header">
            <h1>Votre Panier</h1>
            <div class="breadcrumb">
                <a href="index.php">Accueil</a> > 
                <span>Panier</span>
            </div>
        </div>

        <?php if (empty($_SESSION['panier'])): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2>Votre panier est vide</h2>
                <p>Découvrez nos collections et trouvez les chaussures parfaites pour vous</p>
                <div class="empty-cart-actions">
                    <a href="catalogue.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i>
                        Explorer le catalogue
                    </a>
                    <a href="promotions.php" class="btn btn-secondary">
                        <i class="fas fa-tag"></i>
                        Voir les promotions
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <!-- Articles du panier -->
                <div class="cart-items">
                    <div class="cart-header">
                        <h2>Articles (<?php echo $items_count; ?>)</h2>
                        <a href="?clear=1" class="clear-cart" onclick="return confirm('Vider tout le panier ?')">
                            <i class="fas fa-trash"></i>
                            Vider le panier
                        </a>
                    </div>

                    <div class="cart-items-list">
                        <?php foreach ($_SESSION['panier'] as $product_id => $quantity): 
                            $stmt = $pdo->prepare("SELECT p.*, c.nom as categorie_nom FROM produits p 
                                                 LEFT JOIN categories c ON p.categorie_id = c.id 
                                                 WHERE p.id = ?");
                            $stmt->execute([$product_id]);
                            $product = $stmt->fetch();
                            
                            if ($product):
                                $prix_unitaire = $product['promotion'] > 0 ? 
                                    $product['prix'] * (1 - $product['promotion'] / 100) : 
                                    $product['prix'];
                                $total_produit = $prix_unitaire * $quantity;
                        ?>
                        <div class="cart-item" data-product-id="<?php echo $product_id; ?>">
                            <div class="item-image">
                                <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                            </div>
                            
                            <div class="item-details">
                                <h3 class="item-name">
                                    <a href="produit.php?id=<?php echo $product_id; ?>"><?php echo $product['nom']; ?></a>
                                </h3>
                                <p class="item-category"><?php echo $product['categorie_nom']; ?></p>
                                
                                <div class="item-options">
                                    <span class="option-label">Taille: <strong>42</strong></span>
                                    <span class="option-label">Couleur: <strong>Noir</strong></span>
                                </div>
                                
                                <div class="item-stock">
                                    <?php if ($product['stock'] > 0): ?>
                                        <span class="in-stock">
                                            <i class="fas fa-check"></i>
                                            En stock
                                        </span>
                                    <?php else: ?>
                                        <span class="out-of-stock">
                                            <i class="fas fa-times"></i>
                                            Rupture de stock
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="item-pricing">
                                <div class="price-unit">
                                    <?php if ($product['promotion'] > 0): ?>
                                        <span class="current-price"><?php echo format_price($prix_unitaire); ?></span>
                                        <span class="old-price"><?php echo format_price($product['prix']); ?></span>
                                    <?php else: ?>
                                        <span class="current-price"><?php echo format_price($prix_unitaire); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="quantity-selector">
                                    <button class="quantity-btn minus" data-action="decrease">-</button>
                                    <input type="number" name="quantities[<?php echo $product_id; ?>]" 
                                           value="<?php echo $quantity; ?>" min="1" max="<?php echo $product['stock']; ?>" 
                                           class="quantity-input">
                                    <button class="quantity-btn plus" data-action="increase">+</button>
                                </div>
                                
                                <div class="price-total">
                                    <?php echo format_price($total_produit); ?>
                                </div>
                                
                                <div class="item-actions">
                                    <button class="btn-remove" data-product-id="<?php echo $product_id; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button class="btn-wishlist" data-product-id="<?php echo $product_id; ?>">
                                        <i class="far fa-heart"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>

                    <!-- Code promo -->
                    <div class="coupon-section">
                        <form method="POST" class="coupon-form" id="couponForm">
                            <div class="form-group">
                                <label for="coupon_code">Code promo</label>
                                <div class="coupon-input-group">
                                    <input type="text" name="coupon_code" id="coupon_code" 
                                           placeholder="Entrez votre code promo" 
                                           value="<?php echo isset($_SESSION['coupon']) ? $_SESSION['coupon']['code'] : ''; ?>">
                                    <button type="submit" name="apply_coupon" class="btn btn-primary">
                                        Appliquer
                                    </button>
                                </div>
                                <?php if (isset($_SESSION['coupon'])): ?>
                                    <div class="coupon-applied">
                                        <span class="coupon-success">
                                            <i class="fas fa-check"></i>
                                            Code promo appliqué: <?php echo $_SESSION['coupon']['code']; ?>
                                            (-<?php echo $_SESSION['coupon']['type'] === 'pourcentage' ? $_SESSION['coupon']['valeur'] . '%' : format_price($_SESSION['coupon']['valeur']); ?>)
                                        </span>
                                        <a href="?remove_coupon=1" class="remove-coupon">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Récapitulatif -->
                <div class="cart-summary">
                    <div class="summary-card">
                        <h3>Récapitulatif</h3>
                        
                        <div class="summary-details">
                            <div class="summary-row">
                                <span>Sous-total (<?php echo $items_count; ?> articles)</span>
                                <span><?php echo format_price($sous_total); ?></span>
                            </div>
                            
                            <?php if ($reduction > 0): ?>
                            <div class="summary-row discount">
                                <span>Réduction</span>
                                <span>-<?php echo format_price($reduction); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="summary-row shipping">
                                <span>Frais de livraison</span>
                                <span>
                                    <?php if ($frais_livraison === 0): ?>
                                        <span class="free-shipping">Gratuit</span>
                                    <?php else: ?>
                                        <?php echo format_price($frais_livraison); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <?php if ($sous_total < SEUIL_LIVRAISON_GRATUITE): ?>
                            <div class="shipping-progress">
                                <div class="progress-text">
                                    Ajoutez <?php echo format_price(SEUIL_LIVRAISON_GRATUITE - $sous_total); ?> 
                                    pour la livraison gratuite
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" 
                                         style="width: <?php echo min(100, ($sous_total / SEUIL_LIVRAISON_GRATUITE) * 100); ?>%">
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="summary-row total">
                                <strong>Total</strong>
                                <strong class="total-price"><?php echo format_price($total); ?></strong>
                            </div>
                        </div>
                        
                        <div class="summary-actions">
                            <a href="commande.php" class="btn btn-primary btn-checkout">
                                <i class="fas fa-lock"></i>
                                Passer la commande
                            </a>
                            <a href="catalogue.php" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i>
                                Continuer mes achats
                            </a>
                        </div>
                        
                        <div class="security-badges">
                            <div class="badge">
                                <i class="fas fa-lock"></i>
                                <span>Paiement sécurisé</span>
                            </div>
                            <div class="badge">
                                <i class="fas fa-truck"></i>
                                <span>Livraison rapide</span>
                            </div>
                            <div class="badge">
                                <i class="fas fa-undo"></i>
                                <span>Retour facile</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produits recommandés -->
            <?php if (!empty($recommended_products)): ?>
            <section class="cart-recommendations">
                <div class="recommendations-header">
                    <h3>Produits fréquemment achetés ensemble</h3>
                </div>
                <div class="products-grid compact">
                    <?php foreach ($recommended_products as $product): ?>
                    <div class="product-card compact">
                        <div class="product-image">
                            <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                        </div>
                        <div class="product-info">
                            <h4><?php echo $product['nom']; ?></h4>
                            <p class="product-price"><?php echo format_price($product['prix']); ?></p>
                            <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-cart-plus"></i>
                                Ajouter
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de confirmation de suppression -->
<div id="removeItemModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Retirer du panier</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Êtes-vous sûr de vouloir retirer cet article de votre panier ?</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary cancel-remove">Annuler</button>
            <button class="btn btn-primary confirm-remove">Retirer</button>
        </div>
    </div>
</div>

<script>
// Variables globales pour le panier
let currentProductToRemove = null;

document.addEventListener('DOMContentLoaded', function() {
    initCartInteractions();
    initQuantitySelectors();
    initRemoveItemModal();
});

function initCartInteractions() {
    // Mise à jour en temps réel des quantités
    const quantityInputs = document.querySelectorAll('.quantity-input');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            updateCartItem(this);
        });
    });

    // Suppression d'articles
    const removeButtons = document.querySelectorAll('.btn-remove');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            showRemoveConfirmation(productId);
        });
    });

    // Ajout à la wishlist
    const wishlistButtons = document.querySelectorAll('.btn-wishlist');
    wishlistButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            toggleWishlist(productId, this);
        });
    });
}

function initQuantitySelectors() {
    // Boutons plus/moins
    const quantityButtons = document.querySelectorAll('.quantity-btn');
    quantityButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.dataset.action;
            const input = this.parentElement.querySelector('.quantity-input');
            let value = parseInt(input.value);
            
            if (action === 'increase') {
                value++;
            } else if (action === 'decrease' && value > 1) {
                value--;
            }
            
            input.value = value;
            updateCartItem(input);
        });
    });
}

function initRemoveItemModal() {
    const modal = document.getElementById('removeItemModal');
    const closeBtn = modal.querySelector('.close-modal');
    const cancelBtn = modal.querySelector('.cancel-remove');
    const confirmBtn = modal.querySelector('.confirm-remove');
    
    function closeModal() {
        modal.classList.remove('active');
    }
    
    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    
    confirmBtn.addEventListener('click', function() {
        if (currentProductToRemove) {
            removeCartItem(currentProductToRemove);
            closeModal();
        }
    });
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });
}

function showRemoveConfirmation(productId) {
    currentProductToRemove = productId;
    document.getElementById('removeItemModal').classList.add('active');
}

function updateCartItem(input) {
    const productId = input.name.match(/\[(\d+)\]/)[1];
    const quantity = parseInt(input.value);
    const formData = new FormData();
    
    formData.append('update_quantities', '1');
    formData.append(`quantities[${productId}]`, quantity);
    
    // Mise à jour via AJAX
    fetch('panier.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Recharger la page pour voir les changements
        window.location.reload();
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Erreur lors de la mise à jour', 'error');
    });
}

function removeCartItem(productId) {
    window.location.href = `panier.php?remove=${productId}`;
}

function toggleWishlist(productId, btn) {
    // Implémentation de la wishlist
    if (!isUserLoggedIn()) {
        showNotification('Veuillez vous connecter pour ajouter aux favoris', 'warning');
        return;
    }
    
    const icon = btn.querySelector('i');
    icon.classList.toggle('far');
    icon.classList.toggle('fas');
    
    // AJAX call pour wishlist
    fetch('api/toggle-wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(
                data.in_wishlist ? 'Ajouté aux favoris!' : 'Retiré des favoris', 
                'success'
            );
        }
    })
    .catch(error => {
        console.error('Error:', error);
        icon.classList.toggle('far');
        icon.classList.toggle('fas');
    });
}
</script>

<?php include 'includes/footer.php'; ?>