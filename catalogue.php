<?php
$page_title = "Catalogue de chaussures";
$page_description = "Parcourez notre large catalogue de chaussures pour hommes, femmes et enfants. Filtrez par catégorie, prix, marque et plus.";
$page_scripts = ['filter.js', 'catalogue.js'];

include 'includes/header.php';

// Récupérer les paramètres de filtrage
$search = isset($_GET['search']) ? secure_data($_GET['search']) : '';
$categorie_id = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
$min_price = isset($_GET['min_price']) ? intval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? intval($_GET['max_price']) : 100000;
$sort = isset($_GET['sort']) ? secure_data($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Construire la requête SQL
$sql = "SELECT SQL_CALC_FOUND_ROWS p.*, c.nom as categorie_nom, 
               COALESCE(AVG(r.rating), 0) as avg_rating,
               COUNT(r.id) as review_count
        FROM produits p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        LEFT JOIN reviews r ON p.id = r.produit_id
        WHERE p.stock > 0";

$params = [];

// Filtre par recherche
if (!empty($search)) {
    $sql .= " AND (p.nom LIKE ? OR p.description LIKE ? OR p.marque LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Filtre par catégorie
if ($categorie_id > 0) {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $categorie_id;
}

// Filtre par prix
$sql .= " AND p.prix BETWEEN ? AND ?";
$params[] = $min_price;
$params[] = $max_price;

// Grouper et trier
$sql .= " GROUP BY p.id";

switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.prix ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.prix DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.nom ASC";
        break;
    case 'rating':
        $sql .= " ORDER BY avg_rating DESC";
        break;
    case 'popular':
        $sql .= " ORDER BY p.vues DESC";
        break;
    default:
        $sql .= " ORDER BY p.date_ajout DESC";
}

// Pagination
$sql .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Exécuter la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Obtenir le nombre total de produits
$total_stmt = $pdo->query("SELECT FOUND_ROWS()");
$total_products = $total_stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

// Récupérer les catégories pour le filtre
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

// Récupérer les marques
$brands = $pdo->query("SELECT DISTINCT marque FROM produits WHERE marque IS NOT NULL ORDER BY marque")->fetchAll();
?>

<div class="catalogue-page">
    <div class="container">
        <div class="page-header">
            <h1>Notre Catalogue</h1>
            <p><?php echo $total_products; ?> produits trouvés</p>
        </div>

        <div class="catalogue-layout">
            <!-- Sidebar des filtres -->
            <aside class="filters-sidebar">
                <div class="filters-header">
                    <h3>Filtres</h3>
                    <button class="clear-filters">Effacer tout</button>
                </div>

                <form id="filtersForm" method="GET">
                    <!-- Filtre par recherche -->
                    <div class="filter-group">
                        <h4>Recherche</h4>
                        <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Rechercher...">
                    </div>

                    <!-- Filtre par catégorie -->
                    <div class="filter-group">
                        <h4>Catégories</h4>
                        <div class="filter-options">
                            <?php foreach ($categories as $category): ?>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>"
                                    <?php echo (isset($_GET['categories']) && in_array($category['id'], $_GET['categories'])) ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                <?php echo $category['nom']; ?>
                                <span class="count">(<?php echo $category['product_count'] ?? 0; ?>)</span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Filtre par prix -->
                    <div class="filter-group">
                        <h4>Prix (FCFA)</h4>
                        <div class="price-range">
                            <div class="range-inputs">
                                <input type="number" name="min_price" value="<?php echo $min_price; ?>" placeholder="Min" min="0">
                                <span>-</span>
                                <input type="number" name="max_price" value="<?php echo $max_price; ?>" placeholder="Max" min="0">
                            </div>
                            <div class="range-slider">
                                <input type="range" id="priceMin" min="0" max="100000" value="<?php echo $min_price; ?>" step="1000">
                                <input type="range" id="priceMax" min="0" max="100000" value="<?php echo $max_price; ?>" step="1000">
                            </div>
                        </div>
                    </div>

                    <!-- Filtre par marque -->
                    <div class="filter-group">
                        <h4>Marques</h4>
                        <div class="filter-options">
                            <?php foreach ($brands as $brand): ?>
                            <label class="filter-option">
                                <input type="checkbox" name="brands[]" value="<?php echo $brand['marque']; ?>"
                                    <?php echo (isset($_GET['brands']) && in_array($brand['marque'], $_GET['brands'])) ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                <?php echo $brand['marque']; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Filtre par taille -->
                    <div class="filter-group">
                        <h4>Tailles</h4>
                        <div class="size-filters">
                            <?php
                            $sizes = ['35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45'];
                            foreach ($sizes as $size):
                            ?>
                            <label class="size-option">
                                <input type="checkbox" name="sizes[]" value="<?php echo $size; ?>"
                                    <?php echo (isset($_GET['sizes']) && in_array($size, $_GET['sizes'])) ? 'checked' : ''; ?>>
                                <?php echo $size; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Filtre par promotion -->
                    <div class="filter-group">
                        <h4>Promotions</h4>
                        <label class="filter-option">
                            <input type="checkbox" name="on_sale" value="1" <?php echo isset($_GET['on_sale']) ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            En promotion
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary apply-filters">Appliquer les filtres</button>
                </form>
            </aside>

            <!-- Contenu principal -->
            <main class="catalogue-main">
                <!-- Barre d'outils -->
                <div class="catalogue-toolbar">
                    <div class="toolbar-left">
                        <button class="view-toggle active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-toggle" data-view="list">
                            <i class="fas fa-list"></i>
                        </button>
                        <span class="results-count"><?php echo $total_products; ?> produits</span>
                    </div>

                    <div class="toolbar-right">
                        <label for="sortSelect">Trier par:</label>
                        <select id="sortSelect" name="sort">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Nouveautés</option>
                            <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Prix croissant</option>
                            <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Prix décroissant</option>
                            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Nom A-Z</option>
                            <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Meilleures notes</option>
                            <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Plus populaires</option>
                        </select>
                    </div>
                </div>

                <!-- Grille des produits -->
                <div class="products-grid view-grid" id="productsGrid">
                    <?php if (empty($products)): ?>
                        <div class="no-products">
                            <i class="fas fa-search"></i>
                            <h3>Aucun produit trouvé</h3>
                            <p>Essayez de modifier vos critères de recherche</p>
                            <a href="catalogue.php" class="btn btn-primary">Voir tout le catalogue</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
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
                                        <span>(<?php echo $product['review_count']; ?>)</span>
                                    </div>
                                </div>

                                <div class="product-price">
                                    <?php if ($product['promotion'] > 0): ?>
                                        <span class="current-price"><?php echo format_price($product['prix'] * (1 - $product['promotion'] / 100)); ?></span>
                                        <span class="old-price"><?php echo format_price($product['prix']); ?></span>
                                    <?php else: ?>
                                        <span class="current-price"><?php echo format_price($product['prix']); ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="product-features">
                                    <?php if ($product['livraison_gratuite']): ?>
                                        <span class="feature-tag">Livraison gratuite</span>
                                    <?php endif; ?>
                                    <?php if ($product['stock'] <= 10): ?>
                                        <span class="stock-warning">Plus que <?php echo $product['stock']; ?> en stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button class="add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-shopping-cart"></i>
                                Ajouter au panier
                            </button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link prev">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link next">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</div>

<!-- Modal de filtre mobile -->
<div class="mobile-filters-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Filtres</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Le même formulaire de filtres sera copié ici via JavaScript -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary clear-filters">Effacer tout</button>
            <button class="btn btn-primary apply-filters">Appliquer</button>
        </div>
    </div>
</div>

<button class="mobile-filters-btn">
    <i class="fas fa-filter"></i>
    Filtres
</button>

<?php include 'includes/footer.php'; ?>