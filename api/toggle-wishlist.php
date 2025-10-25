<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!is_client_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$product_id = intval($input['product_id'] ?? 0);

// Vérifier si le produit est déjà en wishlist
$stmt = $pdo->prepare("SELECT id FROM wishlists WHERE client_id = ? AND produit_id = ?");
$stmt->execute([$_SESSION['client_id'], $product_id]);
$existing = $stmt->fetch();

if ($existing) {
    // Retirer de la wishlist
    $stmt = $pdo->prepare("DELETE FROM wishlists WHERE id = ?");
    $stmt->execute([$existing['id']]);
    echo json_encode(['success' => true, 'in_wishlist' => false]);
} else {
    // Ajouter à la wishlist
    $stmt = $pdo->prepare("INSERT INTO wishlists (client_id, produit_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['client_id'], $product_id]);
    echo json_encode(['success' => true, 'in_wishlist' => true]);
}
?>