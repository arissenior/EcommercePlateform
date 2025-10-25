<?php
$page_title = "Finaliser la Commande";
$page_description = "Finalisez votre commande en choisissant l'adresse de livraison et le mode de paiement.";
$page_scripts = ['commande.js'];

include 'includes/header.php';

// Vérifier que le panier n'est pas vide
if (empty($_SESSION['panier'])) {
    $_SESSION['message'] = "Votre panier est vide";
    $_SESSION['message_type'] = 'error';
    header('Location: panier.php');
    exit;
}

// Vérifier le stock avant de continuer
$stock_errors = [];
foreach ($_SESSION['panier'] as $product_id => $quantity) {
    if (!check_stock($product_id, $quantity)) {
        $stmt = $pdo->prepare("SELECT nom FROM produits WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        $stock_errors[] = $product['nom'];
    }
}

if (!empty($stock_errors)) {
    $_SESSION['message'] = "Stock insuffisant pour: " . implode(', ', $stock_errors);
    $_SESSION['message_type'] = 'error';
    header('Location: panier.php');
    exit;
}

// Récupérer les informations du client
$client = null;
$adresses = [];
if (is_client_logged_in()) {
    $client = get_current_client();
    
    // Récupérer les adresses du client
    $stmt = $pdo->prepare("SELECT * FROM adresses WHERE client_id = ? ORDER BY principale DESC, id DESC");
    $stmt->execute([$_SESSION['client_id']]);
    $adresses = $stmt->fetchAll();
}

// Calculer les totaux
$sous_total = calculate_cart_total();
$frais_livraison = $sous_total >= SEUIL_LIVRAISON_GRATUITE ? 0 : FRAIS_LIVRAISON;
$reduction = 0;

if (isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];
    if ($coupon['type'] === 'pourcentage') {
        $reduction = $sous_total * ($coupon['valeur'] / 100);
    } else {
        $reduction = $coupon['valeur'];
    }
}

$total = $sous_total - $reduction + $frais_livraison;

// Gestion du formulaire de commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validation des données
    $nom = secure_data($_POST['nom'] ?? '');
    $prenom = secure_data($_POST['prenom'] ?? '');
    $email = secure_data($_POST['email'] ?? '');
    $telephone = secure_data($_POST['telephone'] ?? '');
    $adresse = secure_data($_POST['adresse'] ?? '');
    $ville = secure_data($_POST['ville'] ?? '');
    $code_postal = secure_data($_POST['code_postal'] ?? '');
    $pays = secure_data($_POST['pays'] ?? 'Cameroun');
    $mode_livraison = secure_data($_POST['mode_livraison'] ?? 'standard');
    $mode_paiement = secure_data($_POST['mode_paiement'] ?? 'mobile_money');
    $notes = secure_data($_POST['notes'] ?? '');
    
    // Validation
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email est invalide";
    if (empty($telephone)) $errors[] = "Le téléphone est obligatoire";
    if (empty($adresse)) $errors[] = "L'adresse est obligatoire";
    if (empty($ville)) $errors[] = "La ville est obligatoire";
    
    if (empty($errors)) {
        // Créer la commande
        try {
            $pdo->beginTransaction();
            
            // Créer le client s'il n'est pas connecté
            $client_id = null;
            if (is_client_logged_in()) {
                $client_id = $_SESSION['client_id'];
            } else {
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
                $stmt->execute([$email]);
                $existing_client = $stmt->fetch();
                
                if ($existing_client) {
                    $client_id = $existing_client['id'];
                } else {
                    // Créer un nouveau client
                    $password = bin2hex(random_bytes(8)); // Mot de passe temporaire
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("INSERT INTO clients (nom, email, telephone, mot_de_passe) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$nom . ' ' . $prenom, $email, $telephone, $password_hash]);
                    $client_id = $pdo->lastInsertId();
                    
                    // TODO: Envoyer un email avec le mot de passe
                }
            }
            
            // Créer la commande
            $numero_commande = generate_order_number();
            $adresse_livraison = json_encode([
                'nom' => $nom,
                'prenom' => $prenom,
                'adresse' => $adresse,
                'ville' => $ville,
                'code_postal' => $code_postal,
                'pays' => $pays,
                'telephone' => $telephone
            ]);
            
            $stmt = $pdo->prepare("INSERT INTO commandes 
                (numero_commande, client_id, total, sous_total, frais_livraison, reduction, 
                 code_reduction, adresse_livraison, mode_paiement, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $numero_commande,
                $client_id,
                $total,
                $sous_total,
                $frais_livraison,
                $reduction,
                $_SESSION['coupon']['code'] ?? null,
                $adresse_livraison,
                $mode_paiement,
                $notes
            ]);
            
            $commande_id = $pdo->lastInsertId();
            
            // Ajouter les lignes de commande
            foreach ($_SESSION['panier'] as $product_id => $quantity) {
                $stmt = $pdo->prepare("SELECT prix, promotion FROM produits WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
                $prix_unitaire = $product['promotion'] > 0 ? 
                    $product['prix'] * (1 - $product['promotion'] / 100) : 
                    $product['prix'];
                
                $stmt = $pdo->prepare("INSERT INTO lignes_commande 
                    (commande_id, produit_id, quantite, prix_unitaire) 
                    VALUES (?, ?, ?, ?)");
                $stmt->execute([$commande_id, $product_id, $quantity, $prix_unitaire]);
                
                // Mettre à jour le stock
                $stmt = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$quantity, $product_id]);
            }
            
            $pdo->commit();
            
            // Vider le panier et les réductions
            unset($_SESSION['panier']);
            unset($_SESSION['coupon']);
            
            // Rediriger vers la page de confirmation
            $_SESSION['last_order_id'] = $commande_id;
            header('Location: confirmation.php');
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Une erreur est survenue lors de la création de la commande";
            error_log("Erreur commande: " . $e->getMessage());
        }
    }
}
?>

<div class="checkout-page">
    <div class="container">
        <div class="page-header">
            <h1>Finaliser la Commande</h1>
            <div class="breadcrumb">
                <a href="index.php">Accueil</a> > 
                <a href="panier.php">Panier</a> > 
                <span>Commande</span>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="checkout-layout">
            <!-- Formulaire de commande -->
            <div class="checkout-form">
                <form method="POST" id="checkoutForm">
                    <!-- Informations de livraison -->
                    <section class="checkout-section">
                        <h2>
                            <i class="fas fa-truck"></i>
                            Informations de livraison
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" id="nom" name="nom" 
                                       value="<?php echo $client ? explode(' ', $client['nom'])[0] ?? '' : ''; ?>" 
                                       required>
                            </div>
                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" 
                                       value="<?php echo $client ? explode(' ', $client['nom'])[1] ?? '' : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo $client ? $client['email'] : ''; ?>" 
                                       required>
                            </div>
                            <div class="form-group">
                                <label for="telephone">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" 
                                       value="<?php echo $client ? $client['telephone'] : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="adresse">Adresse *</label>
                            <input type="text" id="adresse" name="adresse" 
                                   value="<?php echo $client ? $client['adresse'] : ''; ?>" 
                                   placeholder="Rue, numéro, quartier" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="ville">Ville *</label>
                                <select id="ville" name="ville" required>
                                    <option value="">Choisir une ville</option>
                                    <option value="Douala" <?php echo ($client && $client['ville'] === 'Douala') ? 'selected' : ''; ?>>Douala</option>
                                    <option value="Yaoundé" <?php echo ($client && $client['ville'] === 'Yaoundé') ? 'selected' : ''; ?>>Yaoundé</option>
                                    <option value="Garoua" <?php echo ($client && $client['ville'] === 'Garoua') ? 'selected' : ''; ?>>Garoua</option>
                                    <option value="Bamenda" <?php echo ($client && $client['ville'] === 'Bamenda') ? 'selected' : ''; ?>>Bamenda</option>
                                    <option value="Maroua" <?php echo ($client && $client['ville'] === 'Maroua') ? 'selected' : ''; ?>>Maroua</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="code_postal">Code postal</label>
                                <input type="text" id="code_postal" name="code_postal" 
                                       value="<?php echo $client ? $client['code_postal'] : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="pays">Pays *</label>
                            <select id="pays" name="pays" required>
                                <option value="Cameroun" selected>Cameroun</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                    </section>

                    <!-- Mode de livraison -->
                    <section class="checkout-section">
                        <h2>
                            <i class="fas fa-shipping-fast"></i>
                            Mode de livraison
                        </h2>
                        
                        <div class="delivery-options">
                            <label class="delivery-option">
                                <input type="radio" name="mode_livraison" value="standard" checked>
                                <div class="option-content">
                                    <div class="option-header">
                                        <h4>Livraison Standard</h4>
                                        <span class="delivery-price">
                                            <?php echo $frais_livraison === 0 ? 'Gratuite' : format_price($frais_livraison); ?>
                                        </span>
                                    </div>
                                    <p class="delivery-time">Délai: 2-3 jours ouvrables</p>
                                    <p class="delivery-desc">Livraison à domicile ou point relais</p>
                                </div>
                            </label>
                            
                            <label class="delivery-option">
                                <input type="radio" name="mode_livraison" value="express">
                                <div class="option-content">
                                    <div class="option-header">
                                        <h4>Livraison Express</h4>
                                        <span class="delivery-price">+5 000 FCFA</span>
                                    </div>
                                    <p class="delivery-time">Délai: 24 heures</p>
                                    <p class="delivery-desc">Livraison prioritaire à domicile</p>
                                </div>
                            </label>
                            
                            <label class="delivery-option">
                                <input type="radio" name="mode_livraison" value="point_relais">
                                <div class="option-content">
                                    <div class="option-header">
                                        <h4>Point Relais</h4>
                                        <span class="delivery-price">Gratuite</span>
                                    </div>
                                    <p class="delivery-time">Délai: 3-4 jours ouvrables</p>
                                    <p class="delivery-desc">Retrait dans un point relais partenaire</p>
                                </div>
                            </label>
                        </div>
                    </section>

                    <!-- Mode de paiement -->
                    <section class="checkout-section">
                        <h2>
                            <i class="fas fa-credit-card"></i>
                            Mode de paiement
                        </h2>
                        
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="mode_paiement" value="mobile_money" checked>
                                <div class="option-content">
                                    <div class="payment-icon">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div class="payment-info">
                                        <h4>Mobile Money</h4>
                                        <p>MTN Mobile Money ou Orange Money</p>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="payment-option">
                                <input type="radio" name="mode_paiement" value="carte_credit">
                                <div class="option-content">
                                    <div class="payment-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="payment-info">
                                        <h4>Carte Bancaire</h4>
                                        <p>Visa, Mastercard, ou Carte locale</p>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="payment-option">
                                <input type="radio" name="mode_paiement" value="especes">
                                <div class="option-content">
                                    <div class="payment-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="payment-info">
                                        <h4>Paiement à la Livraison</h4>
                                        <p>Paiement en espèces à la réception</p>
                                    </div>
                                </div>
                            </label>
                        </div>
                        
                        <!-- Détails du paiement (dynamiques) -->
                        <div class="payment-details" id="paymentDetails">
                            <!-- Les détails spécifiques à chaque mode de paiement seront chargés ici -->
                        </div>
                    </section>

                    <!-- Notes de commande -->
                    <section class="checkout-section">
                        <h2>
                            <i class="fas fa-sticky-note"></i>
                            Instructions spéciales
                        </h2>
                        
                        <div class="form-group">
                            <label for="notes">Notes pour la livraison (optionnel)</label>
                            <textarea id="notes" name="notes" rows="4" 
                                      placeholder="Instructions spéciales pour le livreur, code de portail, etc."></textarea>
                        </div>
                    </section>
                </form>
            </div>

            <!-- Récapitulatif de commande -->
            <div class="order-summary">
                <div class="summary-card sticky">
                    <h3>Récapitulatif de commande</h3>
                    
                    <div class="order-items">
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
                        <div class="order-item">
                            <div class="item-image">
                                <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                                <span class="item-quantity"><?php echo $quantity; ?></span>
                            </div>
                            <div class="item-details">
                                <h4><?php echo $product['nom']; ?></h4>
                                <p class="item-price"><?php echo format_price($prix_unitaire); ?></p>
                            </div>
                            <div class="item-total">
                                <?php echo format_price($total_produit); ?>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                    
                    <div class="order-totals">
                        <div class="total-row">
                            <span>Sous-total</span>
                            <span><?php echo format_price($sous_total); ?></span>
                        </div>
                        
                        <?php if ($reduction > 0): ?>
                        <div class="total-row discount">
                            <span>Réduction</span>
                            <span>-<?php echo format_price($reduction); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="total-row shipping">
                            <span>Livraison</span>
                            <span>
                                <?php if ($frais_livraison === 0): ?>
                                    <span class="free">Gratuite</span>
                                <?php else: ?>
                                    <?php echo format_price($frais_livraison); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="total-row grand-total">
                            <strong>Total</strong>
                            <strong><?php echo format_price($total); ?></strong>
                        </div>
                    </div>
                    
                    <div class="order-actions">
                        <button type="submit" form="checkoutForm" class="btn btn-primary btn-confirm-order">
                            <i class="fas fa-lock"></i>
                            Confirmer la commande
                        </button>
                        <a href="panier.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i>
                            Modifier le panier
                        </a>
                    </div>
                    
                    <div class="security-guarantee">
                        <div class="guarantee-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Paiement 100% sécurisé</span>
                        </div>
                        <div class="guarantee-item">
                            <i class="fas fa-lock"></i>
                            <span>Données cryptées</span>
                        </div>
                        <div class="guarantee-item">
                            <i class="fas fa-recycle"></i>
                            <span>Retour sous 14 jours</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initCheckoutForm();
    initPaymentOptions();
    initDeliveryOptions();
});

function initCheckoutForm() {
    const form = document.getElementById('checkoutForm');
    const confirmBtn = document.querySelector('.btn-confirm-order');
    
    confirmBtn.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Validation du formulaire
        if (validateCheckoutForm()) {
            // Afficher le modal de confirmation
            showOrderConfirmation();
        }
    });
}

function initPaymentOptions() {
    const paymentOptions = document.querySelectorAll('input[name="mode_paiement"]');
    const paymentDetails = document.getElementById('paymentDetails');
    
    paymentOptions.forEach(option => {
        option.addEventListener('change', function() {
            updatePaymentDetails(this.value);
        });
    });
    
    // Initialiser avec la valeur par défaut
    updatePaymentDetails('mobile_money');
}

function initDeliveryOptions() {
    const deliveryOptions = document.querySelectorAll('input[name="mode_livraison"]');
    
    deliveryOptions.forEach(option => {
        option.addEventListener('change', function() {
            updateDeliveryPrice(this.value);
        });
    });
}

function validateCheckoutForm() {
    const requiredFields = document.querySelectorAll('#checkoutForm [required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('error');
            isValid = false;
        } else {
            field.classList.remove('error');
        }
    });
    
    // Validation email
    const emailField = document.getElementById('email');
    if (emailField.value && !isValidEmail(emailField.value)) {
        emailField.classList.add('error');
        isValid = false;
    }
    
    if (!isValid) {
        showNotification('Veuillez remplir tous les champs obligatoires', 'error');
    }
    
    return isValid;
}

function updatePaymentDetails(paymentMethod) {
    const paymentDetails = document.getElementById('paymentDetails');
    let html = '';
    
    switch (paymentMethod) {
        case 'mobile_money':
            html = `
                <div class="payment-method-details">
                    <h4>Paiement par Mobile Money</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="mobile_operator">Opérateur *</label>
                            <select id="mobile_operator" name="mobile_operator" required>
                                <option value="">Choisir un opérateur</option>
                                <option value="mtn">MTN Mobile Money</option>
                                <option value="orange">Orange Money</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="mobile_number">Numéro de téléphone *</label>
                            <input type="tel" id="mobile_number" name="mobile_number" 
                                   placeholder="6XX XX XX XX" required>
                        </div>
                    </div>
                    <div class="payment-instructions">
                        <p><strong>Instructions:</strong></p>
                        <ol>
                            <li>Choisissez votre opérateur et entrez votre numéro</li>
                            <li>Confirmez la commande</li>
                            <li>Vous recevrez une demande de paiement sur votre téléphone</li>
                            <li>Validez le paiement pour finaliser la commande</li>
                        </ol>
                    </div>
                </div>
            `;
            break;
            
        case 'carte_credit':
            html = `
                <div class="payment-method-details">
                    <h4>Paiement par Carte Bancaire</h4>
                    <div class="form-group">
                        <label for="card_number">Numéro de carte *</label>
                        <input type="text" id="card_number" name="card_number" 
                               placeholder="1234 5678 9012 3456" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="card_expiry">Date d'expiration *</label>
                            <input type="text" id="card_expiry" name="card_expiry" 
                                   placeholder="MM/AA" required>
                        </div>
                        <div class="form-group">
                            <label for="card_cvv">CVV *</label>
                            <input type="text" id="card_cvv" name="card_cvv" 
                                   placeholder="123" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="card_name">Nom sur la carte *</label>
                        <input type="text" id="card_name" name="card_name" required>
                    </div>
                    <div class="security-notice">
                        <i class="fas fa-lock"></i>
                        <span>Vos informations de carte sont cryptées et sécurisées</span>
                    </div>
                </div>
            `;
            break;
            
        case 'especes':
            html = `
                <div class="payment-method-details">
                    <h4>Paiement à la Livraison</h4>
                    <div class="cash-instructions">
                        <p><strong>Instructions:</strong></p>
                        <ul>
                            <li>Vous payez en espèces lorsque vous recevez votre commande</li>
                            <li>Préparez le montant exact si possible</li>
                            <li>Le livreur vous remettra un reçu</li>
                            <li>Vérifiez votre commande avant de payer</li>
                        </ul>
                    </div>
                </div>
            `;
            break;
    }
    
    paymentDetails.innerHTML = html;
}

function updateDeliveryPrice(deliveryMethod) {
    // Mettre à jour le prix de livraison en temps réel
    // Cette fonction serait connectée à un calcul backend
    console.log('Méthode de livraison:', deliveryMethod);
}

function showOrderConfirmation() {
    // Afficher un modal de confirmation avant de soumettre
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirmer la commande</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="confirmation-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <p>Vous êtes sur le point de finaliser votre commande. Cette action est définitive.</p>
                <p><strong>Total: <?php echo format_price($total); ?></strong></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary cancel-order">Annuler</button>
                <button class="btn btn-primary confirm-order">Confirmer et payer</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Gestion des événements du modal
    modal.querySelector('.close-modal').addEventListener('click', () => modal.remove());
    modal.querySelector('.cancel-order').addEventListener('click', () => modal.remove());
    modal.querySelector('.confirm-order').addEventListener('click', () => {
        modal.remove();
        document.getElementById('checkoutForm').submit();
    });
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.remove();
    });
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}
</script>

<?php include 'includes/footer.php'; ?>