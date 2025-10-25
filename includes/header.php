<?php
// Inclure les configurations et fonctions
require_once 'config.php';
require_once 'functions.php';
require_once 'auth.php';

// Récupérer le nombre d'articles dans le panier
$cart_count = get_cart_count();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : 'Boutique en ligne de chaussures de qualité à Douala, Cameroun'; ?>">
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="images/favicon.ico">
    
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Barre d'information supérieure -->
    <div class="top-bar">
        <div class="container">
            <div class="top-bar-content">
                <div class="contact-info">
                    <span><i class="fas fa-phone"></i> +237 6XX XX XX XX</span>
                    <span><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></span>
                </div>
                <div class="top-bar-links">
                    <?php if (is_client_logged_in()): ?>
                        <span>Bienvenue, <?php echo $_SESSION['client_nom']; ?>!</span>
                        <a href="mon-compte.php">Mon compte</a>
                        <a href="deconnexion.php">Déconnexion</a>
                    <?php else: ?>
                        <a href="connexion.php">Connexion</a>
                        <a href="inscription.php">Inscription</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Header principal -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="index.php">
                        <i class="fas fa-shoe-prints"></i>
                        <span><?php echo SITE_NAME; ?></span>
                    </a>
                </div>

                <!-- Barre de recherche -->
                <div class="search-bar">
                    <form action="catalogue.php" method="get">
                        <input type="text" name="search" placeholder="Rechercher des chaussures..." value="<?php echo isset($_GET['search']) ? secure_data($_GET['search']) : ''; ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>

                <nav>
                    <ul class="nav-links">
                        <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                        <li><a href="catalogue.php"><i class="fas fa-shopping-bag"></i> Catalogue</a></li>
                        <li><a href="promotions.php"><i class="fas fa-tag"></i> Promotions</a></li>
                        <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                    </ul>
                </nav>

                <div class="header-actions">
                    <!-- Compte utilisateur -->
                    <div class="account-dropdown">
                        <button class="account-btn">
                            <i class="fas fa-user"></i>
                        </button>
                        <div class="dropdown-content">
                            <?php if (is_client_logged_in()): ?>
                                <a href="mon-compte.php"><i class="fas fa-user-circle"></i> Mon compte</a>
                                <a href="mes-commandes.php"><i class="fas fa-clipboard-list"></i> Mes commandes</a>
                                <a href="deconnexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                            <?php else: ?>
                                <a href="connexion.php"><i class="fas fa-sign-in-alt"></i> Connexion</a>
                                <a href="inscription.php"><i class="fas fa-user-plus"></i> Inscription</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Panier -->
                    <a href="panier.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-count"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- Menu mobile -->
                    <button class="mobile-menu-btn">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Menu mobile -->
    <div class="mobile-menu">
        <nav>
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="catalogue.php"><i class="fas fa-shopping-bag"></i> Catalogue</a></li>
                <li><a href="promotions.php"><i class="fas fa-tag"></i> Promotions</a></li>
                <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                <?php if (is_client_logged_in()): ?>
                    <li><a href="mon-compte.php"><i class="fas fa-user-circle"></i> Mon compte</a></li>
                    <li><a href="deconnexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="connexion.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                    <li><a href="inscription.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

    <!-- Messages flash -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="flash-message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
            <div class="container">
                <?php echo $_SESSION['message']; ?>
                <button class="close-flash">&times;</button>
            </div>
        </div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>

    <!-- Contenu principal -->
    <main>