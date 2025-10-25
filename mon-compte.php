<?php
$page_title = "Mon Compte";
$page_description = "Gérez votre compte ChaussuresStore : informations personnelles, commandes, adresses et préférences.";
$page_scripts = ['compte.js', 'chart.js']; // Chart.js pour les statistiques

include 'includes/header.php';

// Vérifier que l'utilisateur est connecté
if (!is_client_logged_in()) {
    $_SESSION['redirect_after_login'] = 'mon-compte.php';
    header('Location: connexion.php');
    exit;
}

$client = get_current_client();
$client_id = $_SESSION['client_id'];

// Récupérer les statistiques du client
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_spent,
        AVG(total) as avg_order_value,
        MAX(created_at) as last_order_date
    FROM commandes 
    WHERE client_id = ? AND statut NOT IN ('annulee', 'en_attente')
");
$stmt->execute([$client_id]);
$stats = $stmt->fetch();

// Dernières commandes
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(lc.id) as items_count
    FROM commandes c
    LEFT JOIN lignes_commande lc ON c.id = lc.commande_id
    WHERE c.client_id = ?
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT 5
");
$stmt->execute([$client_id]);
$recent_orders = $stmt->fetchAll();

// Adresses
$stmt = $pdo->prepare("SELECT * FROM adresses WHERE client_id = ? ORDER BY principale DESC, id DESC");
$stmt->execute([$client_id]);
$adresses = $stmt->fetchAll();

// Produits favoris
$stmt = $pdo->prepare("
    SELECT p.*, c.nom as categorie_nom
    FROM wishlists w
    JOIN produits p ON w.produit_id = p.id
    LEFT JOIN categories c ON p.categorie_id = c.id
    WHERE w.client_id = ?
    ORDER BY w.created_at DESC
    LIMIT 6
");
$stmt->execute([$client_id]);
$wishlist = $stmt->fetchAll();

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $errors = $this->updateProfile($client_id, $_POST);
    } elseif (isset($_POST['update_password'])) {
        $errors = $this->updatePassword($client_id, $_POST);
    } elseif (isset($_POST['add_address'])) {
        $errors = $this->addAddress($client_id, $_POST);
    }
}
?>

<div class="account-page">
    <div class="container">
        <div class="account-header">
            <div class="welcome-section">
                <h1>Bonjour, <?php echo explode(' ', $client['nom'])[1] ?? $client['nom']; ?> ! 👋</h1>
                <p>Bienvenue dans votre espace personnel</p>
            </div>
            <div class="account-actions">
                <a href="deconnexion.php" class="btn btn-outline">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </div>

        <div class="account-layout">
            <!-- Sidebar de navigation -->
            <aside class="account-sidebar">
                <nav class="account-nav">
                    <a href="#dashboard" class="nav-item active" data-tab="dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        Tableau de bord
                    </a>
                    <a href="#profile" class="nav-item" data-tab="profile">
                        <i class="fas fa-user"></i>
                        Profil
                    </a>
                    <a href="#orders" class="nav-item" data-tab="orders">
                        <i class="fas fa-shopping-bag"></i>
                        Mes commandes
                        <?php if ($stats['total_orders'] > 0): ?>
                            <span class="nav-badge"><?php echo $stats['total_orders']; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="#addresses" class="nav-item" data-tab="addresses">
                        <i class="fas fa-map-marker-alt"></i>
                        Adresses
                    </a>
                    <a href="#wishlist" class="nav-item" data-tab="wishlist">
                        <i class="fas fa-heart"></i>
                        Favoris
                        <?php if (count($wishlist) > 0): ?>
                            <span class="nav-badge"><?php echo count($wishlist); ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="#security" class="nav-item" data-tab="security">
                        <i class="fas fa-shield-alt"></i>
                        Sécurité
                    </a>
                    <a href="#preferences" class="nav-item" data-tab="preferences">
                        <i class="fas fa-cog"></i>
                        Préférences
                    </a>
                </nav>

                <div class="sidebar-help">
                    <div class="help-card">
                        <i class="fas fa-headset"></i>
                        <div>
                            <strong>Besoin d'aide ?</strong>
                            <p>Notre équipe est là pour vous</p>
                        </div>
                        <a href="contact.php" class="btn btn-sm">Contact</a>
                    </div>
                </div>
            </aside>

            <!-- Contenu principal -->
            <main class="account-content">
                <!-- Tableau de bord -->
                <section id="dashboard" class="tab-content active">
                    <div class="section-header">
                        <h2>Tableau de bord</h2>
                        <p>Vue d'ensemble de votre activité</p>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $stats['total_orders'] ?? 0; ?></h3>
                                <p>Commandes</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-coins"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo format_price($stats['total_spent'] ?? 0); ?></h3>
                                <p>Total dépensé</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo count($wishlist); ?></h3>
                                <p>Favoris</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-info">
                                <h3>Membre</h3>
                                <p>Depuis <?php echo date('m/Y', strtotime($client['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard-grid">
                        <!-- Dernières commandes -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Dernières commandes</h3>
                                <a href="#orders" class="view-all" data-tab="orders">Voir tout</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_orders)): ?>
                                    <div class="orders-list">
                                        <?php foreach ($recent_orders as $order): ?>
                                            <div class="order-item">
                                                <div class="order-info">
                                                    <strong>#<?php echo $order['numero_commande']; ?></strong>
                                                    <span><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></span>
                                                </div>
                                                <div class="order-details">
                                                    <span class="order-status status-<?php echo $order['statut']; ?>">
                                                        <?php 
                                                        $statuts = [
                                                            'en_attente' => 'En attente',
                                                            'confirmee' => 'Confirmée',
                                                            'en_preparation' => 'En préparation',
                                                            'expediee' => 'Expédiée',
                                                            'livree' => 'Livrée'
                                                        ];
                                                        echo $statuts[$order['statut']] ?? $order['statut'];
                                                        ?>
                                                    </span>
                                                    <span class="order-total"><?php echo format_price($order['total']); ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-shopping-bag"></i>
                                        <p>Aucune commande pour le moment</p>
                                        <a href="catalogue.php" class="btn btn-primary">Découvrir nos produits</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Produits favoris -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3>Mes favoris</h3>
                                <a href="#wishlist" class="view-all" data-tab="wishlist">Voir tout</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($wishlist)): ?>
                                    <div class="wishlist-preview">
                                        <?php foreach (array_slice($wishlist, 0, 3) as $product): ?>
                                            <div class="wishlist-item">
                                                <img src="images/produits/<?php echo $product['image']; ?>" 
                                                     alt="<?php echo $product['nom']; ?>">
                                                <div class="product-info">
                                                    <h4><?php echo $product['nom']; ?></h4>
                                                    <p class="product-price"><?php echo format_price($product['prix']); ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-heart"></i>
                                        <p>Aucun produit en favoris</p>
                                        <a href="catalogue.php" class="btn btn-outline">Explorer</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Profil -->
                <section id="profile" class="tab-content">
                    <div class="section-header">
                        <h2>Mon profil</h2>
                        <p>Gérez vos informations personnelles</p>
                    </div>

                    <div class="profile-card">
                        <form method="POST" class="profile-form" id="profileForm">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="prenom">Prénom</label>
                                    <input type="text" id="prenom" name="prenom" 
                                           value="<?php echo explode(' ', $client['nom'])[1] ?? ''; ?>" 
                                           class="form-input">
                                </div>
                                <div class="form-group">
                                    <label for="nom">Nom</label>
                                    <input type="text" id="nom" name="nom" 
                                           value="<?php echo explode(' ', $client['nom'])[0] ?? $client['nom']; ?>" 
                                           class="form-input">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo $client['email']; ?>" 
                                       class="form-input" readonly>
                                <small class="form-help">L'email ne peut pas être modifié</small>
                            </div>

                            <div class="form-group">
                                <label for="telephone">Téléphone</label>
                                <input type="tel" id="telephone" name="telephone" 
                                       value="<?php echo $client['telephone'] ?? ''; ?>" 
                                       class="form-input">
                            </div>

                            <div class="form-group">
                                <label for="date_naissance">Date de naissance</label>
                                <input type="date" id="date_naissance" name="date_naissance" 
                                       value="<?php echo $client['date_naissance'] ?? ''; ?>" 
                                       class="form-input">
                            </div>

                            <div class="form-group">
                                <label>Genre</label>
                                <div class="radio-group">
                                    <label class="radio-label">
                                        <input type="radio" name="genre" value="homme" 
                                               <?php echo ($client['genre'] ?? '') === 'homme' ? 'checked' : ''; ?>>
                                        <span class="radio-checkmark"></span>
                                        Homme
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" name="genre" value="femme"
                                               <?php echo ($client['genre'] ?? '') === 'femme' ? 'checked' : ''; ?>>
                                        <span class="radio-checkmark"></span>
                                        Femme
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" name="genre" value="autre"
                                               <?php echo ($client['genre'] ?? '') === 'autre' ? 'checked' : ''; ?>>
                                        <span class="radio-checkmark"></span>
                                        Autre
                                    </label>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Enregistrer les modifications
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- Commandes -->
                <section id="orders" class="tab-content">
                    <div class="section-header">
                        <h2>Mes commandes</h2>
                        <p>Historique et suivi de vos commandes</p>
                    </div>

                    <?php if (!empty($recent_orders)): ?>
                        <div class="orders-table">
                            <div class="table-responsive">
                                <table class="orders-table">
                                    <thead>
                                        <tr>
                                            <th>Commande</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Total</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>
                                                    <strong>#<?php echo $order['numero_commande']; ?></strong>
                                                    <small><?php echo $order['items_count']; ?> article(s)</small>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $order['statut']; ?>">
                                                        <?php echo $statuts[$order['statut']] ?? $order['statut']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo format_price($order['total']); ?></td>
                                                <td>
                                                    <div class="order-actions">
                                                        <a href="commande-details.php?id=<?php echo $order['id']; ?>" 
                                                           class="btn-action" title="Voir détails">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if ($order['statut'] === 'livree'): ?>
                                                            <a href="#"
                                                               class="btn-action" 
                                                               title="Télécharger la facture"
                                                               onclick="downloadInvoice(<?php echo $order['id']; ?>)">
                                                                <i class="fas fa-file-pdf"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state large">
                            <i class="fas fa-shopping-bag"></i>
                            <h3>Aucune commande</h3>
                            <p>Vous n'avez pas encore passé de commande</p>
                            <a href="catalogue.php" class="btn btn-primary">Découvrir nos produits</a>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Adresses -->
                <section id="addresses" class="tab-content">
                    <div class="section-header">
                        <h2>Mes adresses</h2>
                        <p>Gérez vos adresses de livraison et facturation</p>
                    </div>

                    <div class="addresses-grid">
                        <?php foreach ($adresses as $address): ?>
                            <div class="address-card <?php echo $address['principale'] ? 'primary' : ''; ?>">
                                <?php if ($address['principale']): ?>
                                    <div class="address-badge">Principale</div>
                                <?php endif; ?>
                                
                                <div class="address-content">
                                    <h4><?php echo $address['type'] === 'livraison' ? 'Adresse de livraison' : 'Adresse de facturation'; ?></h4>
                                    <p>
                                        <strong><?php echo $address['prenom'] . ' ' . $address['nom']; ?></strong><br>
                                        <?php echo $address['adresse']; ?><br>
                                        <?php if (!empty($address['complement'])): ?>
                                            <?php echo $address['complement']; ?><br>
                                        <?php endif; ?>
                                        <?php echo $address['code_postal'] . ' ' . $address['ville']; ?><br>
                                        <?php echo $address['pays']; ?>
                                    </p>
                                    <p class="address-phone">
                                        <i class="fas fa-phone"></i>
                                        <?php echo $address['telephone']; ?>
                                    </p>
                                </div>
                                
                                <div class="address-actions">
                                    <button class="btn-action edit-address" 
                                            data-address-id="<?php echo $address['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if (!$address['principale']): ?>
                                        <button class="btn-action delete-address" 
                                                data-address-id="<?php echo $address['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Carte pour ajouter une nouvelle adresse -->
                        <div class="address-card add-new">
                            <div class="add-address-content">
                                <i class="fas fa-plus"></i>
                                <h4>Ajouter une adresse</h4>
                                <p>Ajoutez une nouvelle adresse de livraison ou facturation</p>
                                <button class="btn btn-primary" id="addAddressBtn">
                                    Ajouter
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Favoris -->
                <section id="wishlist" class="tab-content">
                    <div class="section-header">
                        <h2>Mes favoris</h2>
                        <p>Vos produits coup de cœur</p>
                    </div>

                    <?php if (!empty($wishlist)): ?>
                        <div class="wishlist-grid">
                            <?php foreach ($wishlist as $product): ?>
                                <div class="wishlist-item" data-product-id="<?php echo $product['id']; ?>">
                                    <div class="product-image">
                                        <img src="images/produits/<?php echo $product['image']; ?>" 
                                             alt="<?php echo $product['nom']; ?>">
                                        <button class="wishlist-remove" 
                                                data-product-id="<?php echo $product['id']; ?>"
                                                title="Retirer des favoris">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div class="product-info">
                                        <h4><?php echo $product['nom']; ?></h4>
                                        <p class="product-category"><?php echo $product['categorie_nom']; ?></p>
                                        <p class="product-price"><?php echo format_price($product['prix']); ?></p>
                                    </div>
                                    <div class="product-actions">
                                        <button class="btn btn-primary add-to-cart" 
                                                data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-shopping-cart"></i>
                                            Ajouter au panier
                                        </button>
                                        <a href="produit.php?id=<?php echo $product['id']; ?>" 
                                           class="btn btn-outline">
                                            Voir détails
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state large">
                            <i class="fas fa-heart"></i>
                            <h3>Aucun favoris</h3>
                            <p>Ajoutez des produits à vos favoris pour les retrouver facilement</p>
                            <a href="catalogue.php" class="btn btn-primary">Explorer le catalogue</a>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Sécurité -->
                <section id="security" class="tab-content">
                    <div class="section-header">
                        <h2>Sécurité</h2>
                        <p>Gérez la sécurité de votre compte</p>
                    </div>

                    <div class="security-cards">
                        <!-- Changement de mot de passe -->
                        <div class="security-card">
                            <div class="card-header">
                                <h4>Mot de passe</h4>
                                <i class="fas fa-lock"></i>
                            </div>
                            <div class="card-body">
                                <p>Changez votre mot de passe pour renforcer la sécurité de votre compte</p>
                                <button class="btn btn-outline" id="changePasswordBtn">
                                    Changer le mot de passe
                                </button>
                            </div>
                        </div>

                        <!-- Sessions actives -->
                        <div class="security-card">
                            <div class="card-header">
                                <h4>Sessions actives</h4>
                                <i class="fas fa-desktop"></i>
                            </div>
                            <div class="card-body">
                                <p>Gérez les appareils connectés à votre compte</p>
                                <button class="btn btn-outline" id="viewSessionsBtn">
                                    Voir les sessions
                                </button>
                            </div>
                        </div>

                        <!-- Authentification à deux facteurs -->
                        <div class="security-card">
                            <div class="card-header">
                                <h4>Authentification à deux facteurs</h4>
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div class="card-body">
                                <p>Ajoutez une couche de sécurité supplémentaire à votre compte</p>
                                <button class="btn btn-outline" id="enable2FABtn">
                                    Activer la 2FA
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Préférences -->
                <section id="preferences" class="tab-content">
                    <div class="section-header">
                        <h2>Préférences</h2>
                        <p>Personnalisez votre expérience</p>
                    </div>

                    <div class="preferences-card">
                        <form method="POST" class="preferences-form">
                            <div class="preference-group">
                                <h4>Notifications</h4>
                                <div class="preference-options">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notif_newsletter" 
                                               <?php echo $client['newsletter'] ? 'checked' : ''; ?>>
                                        <span class="checkmark"></span>
                                        Recevoir la newsletter
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notif_promotions" checked>
                                        <span class="checkmark"></span>
                                        Alertes promotions
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notif_stock" checked>
                                        <span class="checkmark"></span>
                                        Alertes stock (produits favoris)
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notif_order" checked>
                                        <span class="checkmark"></span>
                                        Notifications de commande
                                    </label>
                                </div>
                            </div>

                            <div class="preference-group">
                                <h4>Confidentialité</h4>
                                <div class="preference-options">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="privacy_profile" checked>
                                        <span class="checkmark"></span>
                                        Profil public
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="privacy_activity">
                                        <span class="checkmark"></span>
                                        Partager mon activité
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="privacy_analytics" checked>
                                        <span class="checkmark"></span>
                                        Partager les données d'analyse
                                    </label>
                                </div>
                            </div>

                            <div class="preference-group">
                                <h4>Préférences de communication</h4>
                                <div class="preference-options">
                                    <label class="radio-label">
                                        <input type="radio" name="com_preference" value="email" checked>
                                        <span class="radio-checkmark"></span>
                                        Email uniquement
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" name="com_preference" value="sms">
                                        <span class="radio-checkmark"></span>
                                        SMS uniquement
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" name="com_preference" value="both">
                                        <span class="radio-checkmark"></span>
                                        Email et SMS
                                    </label>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Enregistrer les préférences
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            </main>
        </div>
    </div>
</div>

<!-- Modals -->
<?php include 'includes/modals/compte-modals.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const accountManager = new AccountManager();
    accountManager.init();
});

class AccountManager {
    constructor() {
        this.currentTab = 'dashboard';
        this.init();
    }

    init() {
        this.initTabNavigation();
        this.initProfileForm();
        this.initWishlistActions();
        this.initAddressActions();
        this.initSecurityActions();
        this.initPreferences();
    }

    initTabNavigation() {
        const navItems = document.querySelectorAll('.nav-item');
        const tabContents = document.querySelectorAll('.tab-content');
        
        navItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                
                const targetTab = item.getAttribute('data-tab');
                this.switchTab(targetTab);
            });
        });

        // Gestion des liens "Voir tout"
        document.querySelectorAll('.view-all').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const targetTab = link.getAttribute('data-tab');
                this.switchTab(targetTab);
            });
        });
    }

    switchTab(tabName) {
        // Mettre à jour la navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        
        // Mettre à jour le contenu
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(tabName).classList.add('active');
        
        this.currentTab = tabName;
        
        // Chargement paresseux du contenu
        this.lazyLoadTabContent(tabName);
    }

    lazyLoadTabContent(tabName) {
        const tabContent = document.getElementById(tabName);
        
        if (tabContent && !tabContent.dataset.loaded) {
            switch(tabName) {
                case 'orders':
                    this.loadOrdersContent();
                    break;
                case 'wishlist':
                    this.loadWishlistContent();
                    break;
                case 'security':
                    this.loadSecurityContent();
                    break;
            }
            tabContent.dataset.loaded = 'true';
        }
    }

    initProfileForm() {
        const form = document.getElementById('profileForm');
        if (form) {
            form.addEventListener('submit', (e) => this.handleProfileUpdate(e));
        }
    }

    async handleProfileUpdate(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/api/update-profile.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Profil mis à jour avec succès', 'success');
            } else {
                this.showNotification(data.message || 'Erreur lors de la mise à jour', 'error');
            }
        } catch (error) {
            this.showNotification('Erreur de connexion', 'error');
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    initWishlistActions() {
        // Retirer des favoris
        document.querySelectorAll('.wishlist-remove').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                this.removeFromWishlist(productId, btn.closest('.wishlist-item'));
            });
        });

        // Ajouter au panier depuis les favoris
        document.querySelectorAll('.wishlist-item .add-to-cart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                this.addToCartFromWishlist(productId, btn);
            });
        });
    }

    async removeFromWishlist(productId, element) {
        try {
            const response = await fetch('/api/toggle-wishlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId })
            });
            
            const data = await response.json();
            
            if (data.success && !data.in_wishlist) {
                element.style.opacity = '0';
                setTimeout(() => {
                    element.remove();
                    this.updateWishlistCount();
                    this.showNotification('Produit retiré des favoris', 'success');
                }, 300);
            }
        } catch (error) {
            this.showNotification('Erreur lors de la suppression', 'error');
        }
    }

    updateWishlistCount() {
        const wishlistCount = document.querySelectorAll('.wishlist-item').length;
        const navBadge = document.querySelector('[data-tab="wishlist"] .nav-badge');
        
        if (navBadge) {
            if (wishlistCount > 0) {
                navBadge.textContent = wishlistCount;
            } else {
                navBadge.remove();
            }
        }
        
        // Mettre à jour le tableau de bord
        const dashboardCount = document.querySelector('.stat-card:nth-child(3) h3');
        if (dashboardCount) {
            dashboardCount.textContent = wishlistCount;
        }
    }

    addToCartFromWishlist(productId, button) {
        const originalText = button.innerHTML;
        
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Simulation d'ajout au panier
        setTimeout(() => {
            button.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
            this.showNotification('Produit ajouté au panier', 'success');
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        }, 1000);
    }

    initAddressActions() {
        document.getElementById('addAddressBtn')?.addEventListener('click', () => {
            this.showAddAddressModal();
        });
        
        document.querySelectorAll('.edit-address').forEach(btn => {
            btn.addEventListener('click', () => {
                const addressId = btn.getAttribute('data-address-id');
                this.editAddress(addressId);
            });
        });
        
        document.querySelectorAll('.delete-address').forEach(btn => {
            btn.addEventListener('click', () => {
                const addressId = btn.getAttribute('data-address-id');
                this.deleteAddress(addressId);
            });
        });
    }

    showAddAddressModal() {
        // Implémentation du modal d'ajout d'adresse
        this.showNotification('Fonctionnalité d\'ajout d\'adresse', 'info');
    }

    editAddress(addressId) {
        // Implémentation de l'édition d'adresse
        this.showNotification('Fonctionnalité d\'édition d\'adresse', 'info');
    }

    async deleteAddress(addressId) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette adresse ?')) {
            return;
        }
        
        try {
            const response = await fetch('/api/delete-address.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ address_id: addressId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.querySelector(`[data-address-id="${addressId}"]`).closest('.address-card').remove();
                this.showNotification('Adresse supprimée avec succès', 'success');
            } else {
                this.showNotification('Erreur lors de la suppression', 'error');
            }
        } catch (error) {
            this.showNotification('Erreur de connexion', 'error');
        }
    }

    initSecurityActions() {
        document.getElementById('changePasswordBtn')?.addEventListener('click', () => {
            this.showChangePasswordModal();
        });
        
        document.getElementById('viewSessionsBtn')?.addEventListener('click', () => {
            this.showSessionsModal();
        });
        
        document.getElementById('enable2FABtn')?.addEventListener('click', () => {
            this.enableTwoFactorAuth();
        });
    }

    showChangePasswordModal() {
        // Implémentation du modal de changement de mot de passe
        this.showNotification('Fonctionnalité de changement de mot de passe', 'info');
    }

    showSessionsModal() {
        // Implémentation du modal des sessions
        this.showNotification('Fonctionnalité de gestion des sessions', 'info');
    }

    enableTwoFactorAuth() {
        // Implémentation de la 2FA
        this.showNotification('Fonctionnalité d\'authentification à deux facteurs', 'info');
    }

    initPreferences() {
        const form = document.querySelector('.preferences-form');
        if (form) {
            form.addEventListener('submit', (e) => this.savePreferences(e));
        }
    }

    async savePreferences(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/api/save-preferences.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Préférences enregistrées avec succès', 'success');
            } else {
                this.showNotification('Erreur lors de l\'enregistrement', 'error');
            }
        } catch (error) {
            this.showNotification('Erreur de connexion', 'error');
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    loadOrdersContent() {
        // Chargement supplémentaire des commandes si nécessaire
        console.log('Chargement du contenu des commandes...');
    }

    loadWishlistContent() {
        // Chargement supplémentaire des favoris si nécessaire
        console.log('Chargement du contenu des favoris...');
    }

    loadSecurityContent() {
        // Chargement du contenu de sécurité
        console.log('Chargement du contenu de sécurité...');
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
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
}

// Fonction globale pour le téléchargement de facture
function downloadInvoice(orderId) {
    // Implémentation du téléchargement de facture
    console.log('Téléchargement de la facture pour la commande:', orderId);
}
</script>

<style>
.account-page {
    padding: 2rem 0;
    background: #f8f9fa;
    min-height: 100vh;
}

.account-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.welcome-section h1 {
    margin: 0;
    color: #2d3748;
}

.welcome-section p {
    margin: 0;
    color: #718096;
}

.account-layout {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 2rem;
}

.account-sidebar {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    height: fit-content;
    position: sticky;
    top: 2rem;
}

.account-nav {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem;
    border-radius: 8px;
    text-decoration: none;
    color: #4a5568;
    transition: all 0.3s ease;
    position: relative;
}

.nav-item:hover {
    background: #f7fafc;
    color: #2d3748;
}

.nav-item.active {
    background: #667eea;
    color: white;
}

.nav-badge {
    background: #e53e3e;
    color: white;
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    margin-left: auto;
}

.sidebar-help {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #e2e8f0;
}

.help-card {
    background: #f7fafc;
    padding: 1rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.help-card i {
    font-size: 1.5rem;
    color: #667eea;
}

.account-content {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
}

.tab-content {
    display: none;
    padding: 2rem;
}

.tab-content.active {
    display: block;
}

.section-header {
    margin-bottom: 2rem;
}

.section-header h2 {
    margin: 0 0 0.5rem 0;
    color: #2d3748;
}

.section-header p {
    margin: 0;
    color: #718096;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.3s ease;
}

.stat-card:hover {
    border-color: #667eea;
    transform: translateY(-2px);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: #667eea;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.stat-info h3 {
    margin: 0;
    font-size: 1.5rem;
    color: #2d3748;
}

.stat-info p {
    margin: 0;
    color: #718096;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}

.dashboard-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    color: #2d3748;
}

.view-all {
    color: #667eea;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 600;
}

.view-all:hover {
    text-decoration: underline;
}

.card-body {
    padding: 1.5rem;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.order-info strong {
    display: block;
    color: #2d3748;
}

.order-info small {
    color: #718096;
    font-size: 0.875rem;
}

.order-details {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-confirmee { background: #c6f6d5; color: #22543d; }
.status-en_preparation { background: #bee3f8; color: #1a365d; }
.status-expediee { background: #e9d8fd; color: #44337a; }
.status-livree { background: #c6f6d5; color: #22543d; }

.order-total {
    font-weight: 600;
    color: #2d3748;
}

.order-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-action {
    width: 36px;
    height: 36px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: white;
    color: #4a5568;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.btn-action:hover {
    border-color: #667eea;
    color: #667eea;
}

.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #718096;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #cbd5e0;
}

.empty-state.large {
    padding: 4rem 2rem;
}

.empty-state.large h3 {
    margin: 1rem 0 0.5rem 0;
    color: #4a5568;
}

.wishlist-preview {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.wishlist-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.wishlist-item img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
}

.product-info h4 {
    margin: 0 0 0.25rem 0;
    font-size: 0.875rem;
    color: #2d3748;
}

.product-category {
    margin: 0;
    font-size: 0.75rem;
    color: #718096;
}

.product-price {
    margin: 0;
    font-weight: 600;
    color: #2d3748;
}

.wishlist-remove {
    background: none;
    border: none;
    color: #e53e3e;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.wishlist-remove:hover {
    background: #fed7d7;
}

.profile-card,
.preferences-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 2rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #2d3748;
}

.form-input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-input:read-only {
    background: #f7fafc;
    color: #718096;
}

.form-help {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.875rem;
    color: #718096;
}

.radio-group {
    display: flex;
    gap: 1.5rem;
}

.radio-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.radio-checkmark {
    width: 18px;
    height: 18px;
    border: 2px solid #e2e8f0;
    border-radius: 50%;
    position: relative;
    transition: all 0.3s ease;
}

.radio-label input:checked + .radio-checkmark {
    border-color: #667eea;
}

.radio-label input:checked + .radio-checkmark::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 8px;
    height: 8px;
    background: #667eea;
    border-radius: 50%;
}

.form-actions {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e2e8f0;
}

.orders-table {
    width: 100%;
    border-collapse: collapse;
}

.orders-table th,
.orders-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.orders-table th {
    background: #f7fafc;
    font-weight: 600;
    color: #2d3748;
}

.table-responsive {
    overflow-x: auto;
}

.addresses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
}

.address-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    position: relative;
    transition: all 0.3s ease;
}

.address-card:hover {
    border-color: #667eea;
}

.address-card.primary {
    border-color: #667eea;
    background: #f7fafc;
}

.address-badge {
    position: absolute;
    top: -10px;
    right: 1rem;
    background: #667eea;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
}

.address-content h4 {
    margin: 0 0 1rem 0;
    color: #2d3748;
}

.address-content p {
    margin: 0 0 1rem 0;
    line-height: 1.5;
    color: #4a5568;
}

.address-phone {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #718096;
    font-size: 0.875rem;
}

.address-actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
}

.address-card.add-new {
    border: 2px dashed #cbd5e0;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.address-card.add-new:hover {
    border-color: #667eea;
    background: #f7fafc;
}

.add-address-content {
    text-align: center;
    color: #718096;
}

.add-address-content i {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: #cbd5e0;
}

.add-address-content h4 {
    margin: 0 0 0.5rem 0;
    color: #4a5568;
}

.add-address-content p {
    margin: 0 0 1rem 0;
}

.wishlist-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
}

.wishlist-grid .wishlist-item {
    flex-direction: column;
    align-items: stretch;
    text-align: center;
    transition: all 0.3s ease;
}

.wishlist-grid .wishlist-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.wishlist-grid .product-image {
    position: relative;
    margin-bottom: 1rem;
}

.wishlist-grid .product-image img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 8px;
}

.wishlist-grid .wishlist-remove {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    background: white;
    border-radius: 50%;
    width: 32px;
    height: 32px;
}

.wishlist-grid .product-actions {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-top: 1rem;
}

.security-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.security-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.security-card:hover {
    border-color: #667eea;
    transform: translateY(-2px);
}

.security-card .card-header {
    background: #f7fafc;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
}

.security-card .card-header h4 {
    margin: 0;
    color: #2d3748;
}

.security-card .card-header i {
    color: #667eea;
    font-size: 1.5rem;
}

.security-card .card-body {
    padding: 1.5rem;
}

.security-card .card-body p {
    margin: 0 0 1rem 0;
    color: #718096;
}

.preference-group {
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
}

.preference-group:last-child {
    margin-bottom: 0;
    border-bottom: none;
}

.preference-group h4 {
    margin: 0 0 1rem 0;
    color: #2d3748;
}

.preference-options {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

/* Responsive */
@media (max-width: 1024px) {
    .account-layout {
        grid-template-columns: 1fr;
    }
    
    .account-sidebar {
        position: static;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .account-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr 1fr;
    }
    
    .addresses-grid {
        grid-template-columns: 1fr;
    }
    
    .security-cards {
        grid-template-columns: 1fr;
    }
    
    .orders-table {
        font-size: 0.875rem;
    }
    
    .order-details {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .tab-content {
        padding: 1rem;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<?php include 'includes/footer.php'; ?>