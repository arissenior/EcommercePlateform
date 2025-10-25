<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$product_id = intval($_POST['product_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 1);
$taille = secure_data($_POST['taille'] ?? '');
$couleur = secure_data($_POST['couleur'] ?? '');

// Validation
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Produit invalide']);
    exit;
}

// Vérifier le stock
if (!check_stock($product_id, $quantity)) {
    echo json_encode(['success' => false, 'message' => 'Stock insuffisant']);
    exit;
}

// Ajouter au panier
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$cart_item_id = $product_id . '_' . $taille . '_' . $couleur;
$_SESSION['panier'][$cart_item_id] = $quantity;

// Calculer le nouveau nombre d'articles
$cart_count = get_cart_count();

echo json_encode([
    'success' => true,
    'message' => 'Produit ajouté au panier',
    'cart_count' => $cart_count
]);
?>