<?php
/**
 * Fonctions utilitaires pour le site e-commerce
 */

// Générer un token CSRF
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Valider le token CSRF
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Formater le prix
function format_price($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

// Calculer le total du panier
function calculate_cart_total() {
    $total = 0;
    if (!empty($_SESSION['panier'])) {
        global $pdo;
        foreach ($_SESSION['panier'] as $product_id => $quantity) {
            $stmt = $pdo->prepare("SELECT prix FROM produits WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            if ($product) {
                $total += $product['prix'] * $quantity;
            }
        }
    }
    return $total;
}

// Obtenir le nombre d'articles dans le panier
function get_cart_count() {
    $count = 0;
    if (!empty($_SESSION['panier'])) {
        foreach ($_SESSION['panier'] as $quantity) {
            $count += $quantity;
        }
    }
    return $count;
}

// Envoyer un email de confirmation
function send_order_confirmation($client_email, $commande_id, $total) {
    if (!SEND_EMAIL) return true;
    
    $subject = "Confirmation de votre commande #" . $commande_id;
    $message = "
    <html>
    <head>
        <title>Confirmation de commande</title>
    </head>
    <body>
        <h2>Merci pour votre commande !</h2>
        <p>Votre commande #$commande_id a été enregistrée avec succès.</p>
        <p>Montant total: " . format_price($total) . "</p>
        <p>Nous vous tiendrons informé de l'état de votre commande.</p>
        <br>
        <p>Cordialement,<br>L'équipe " . SITE_NAME . "</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . SITE_EMAIL . "\r\n";
    
    return mail($client_email, $subject, $message, $headers);
}

// Générer un numéro de commande unique
function generate_order_number() {
    return 'CMD' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Vérifier si un produit est en stock
function check_stock($product_id, $quantity) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    return $product && $product['stock'] >= $quantity;
}

// Obtenir les produits recommandés
function get_recommended_products($current_product_id = null, $limit = 4) {
    global $pdo;
    
    if ($current_product_id) {
        // Produits de la même catégorie
        $sql = "SELECT p.*, c.nom as categorie_nom 
                FROM produits p 
                LEFT JOIN categories c ON p.categorie_id = c.id 
                WHERE p.id != ? AND p.categorie_id = (
                    SELECT categorie_id FROM produits WHERE id = ?
                )
                ORDER BY RAND() LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$current_product_id, $current_product_id, $limit]);
    } else {
        // Produits populaires (meilleures ventes)
        $sql = "SELECT p.*, c.nom as categorie_nom, 
                       COALESCE(SUM(lc.quantite), 0) as total_vendus
                FROM produits p 
                LEFT JOIN categories c ON p.categorie_id = c.id 
                LEFT JOIN lignes_commande lc ON p.id = lc.produit_id
                GROUP BY p.id 
                ORDER BY total_vendus DESC, p.date_ajout DESC 
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$limit]);
    }
    
    return $stmt->fetchAll();
}

// Logger les activités (pour l'admin)
function log_activity($action, $user_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO logs (action, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $action,
        $user_id,
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
}
?>