<?php
$page_title = "Paiement Sécurisé";
$page_description = "Finalisez votre paiement en toute sécurité.";
$page_scripts = ['paiement.js'];

include 'includes/header.php';

// Vérifier qu'il y a une commande en cours
if (!isset($_SESSION['last_order_id'])) {
    header('Location: index.php');
    exit;
}

$commande_id = $_SESSION['last_order_id'];
$stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ?");
$stmt->execute([$commande_id]);
$commande = $stmt->fetch();

if (!$commande) {
    header('Location: index.php');
    exit;
}

// Simuler un processus de paiement
$paiement_reussi = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simulation de traitement de paiement
    sleep(2); // Simuler le temps de traitement
    
    if (isset($_POST['confirm_payment'])) {
        $paiement_reussi = true;
        
        // Mettre à jour le statut de la commande
        $stmt = $pdo->prepare("UPDATE commandes SET statut_paiement = 'paye', statut = 'confirmee' WHERE id = ?");
        $stmt->execute([$commande_id]);
        
        // Envoyer l'email de confirmation
        $adresse_livraison = json_decode($commande['adresse_livraison'], true);
        send_order_confirmation($adresse_livraison['email'], $commande['numero_commande'], $commande['total']);
        
        // Rediriger après 3 secondes
        header("Refresh: 3; url=confirmation.php");
    }
}
?>

<div class="payment-page">
    <div class="container">
        <div class="payment-header">
            <div class="payment-progress">
                <div class="progress-step completed">
                    <span class="step-number">1</span>
                    <span class="step-label">Panier</span>
                </div>
                <div class="progress-step completed">
                    <span class="step-number">2</span>
                    <span class="step-label">Commande</span>
                </div>
                <div class="progress-step active">
                    <span class="step-number">3</span>
                    <span class="step-label">Paiement</span>
                </div>
                <div class="progress-step">
                    <span class="step-number">4</span>
                    <span class="step-label">Confirmation</span>
                </div>
            </div>
        </div>

        <div class="payment-layout">
            <?php if (!$paiement_reussi): ?>
                <!-- Processus de paiement -->
                <div class="payment-process">
                    <div class="payment-card">
                        <div class="payment-header">
                            <h1>
                                <i class="fas fa-lock"></i>
                                Paiement Sécurisé
                            </h1>
                            <div class="order-reference">
                                Référence: <strong><?php echo $commande['numero_commande']; ?></strong>
                            </div>
                        </div>

                        <div class="payment-amount">
                            <div class="amount-label">Montant à payer</div>
                            <div class="amount-value"><?php echo format_price($commande['total']); ?></div>
                        </div>

                        <!-- Interface de paiement selon le mode choisi -->
                        <div class="payment-interface">
                            <?php if ($commande['mode_paiement'] === 'mobile_money'): ?>
                                <!-- Interface Mobile Money -->
                                <div class="payment-method mobile-money">
                                    <div class="method-header">
                                        <i class="fas fa-mobile-alt"></i>
                                        <h3>Paiement Mobile Money</h3>
                                    </div>
                                    
                                    <div class="payment-instructions">
                                        <p>Vous allez recevoir une demande de paiement sur votre téléphone</p>
                                        
                                        <div class="instruction-steps">
                                            <div class="instruction-step">
                                                <span class="step-icon">1</span>
                                                <div class="step-content">
                                                    <h4>Vérifiez votre téléphone</h4>
                                                    <p>Une demande de paiement MTN Mobile Money/Orange Money va apparaître</p>
                                                </div>
                                            </div>
                                            <div class="instruction-step">
                                                <span class="step-icon">2</span>
                                                <div class="step-content">
                                                    <h4>Entrez votre code PIN</h4>
                                                    <p>Validez la transaction avec votre code PIN habituel</p>
                                                </div>
                                            </div>
                                            <div class="instruction-step">
                                                <span class="step-icon">3</span>
                                                <div class="step-content">
                                                    <h4>Confirmation</h4>
                                                    <p>Vous recevrez un SMS de confirmation</p>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="simulated-payment">
                                            <div class="simulation-header">
                                                <h4>Simulation de paiement</h4>
                                                <p>(Pour la démonstration)</p>
                                            </div>
                                            
                                            <form method="POST" class="payment-form">
                                                <div class="form-group">
                                                    <label for="simulated_number">Numéro de téléphone</label>
                                                    <input type="tel" id="simulated_number" 
                                                           placeholder="6XX XX XX XX" required>
                                                </div>
                                                
                                                <div class="security-notice">
                                                    <i class="fas fa-shield-alt"></i>
                                                    <span>Transaction sécurisée et cryptée</span>
                                                </div>
                                                
                                                <button type="submit" name="confirm_payment" 
                                                        class="btn btn-primary btn-payment">
                                                    <i class="fas fa-lock"></i>
                                                    Simuler le paiement
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            <?php elseif ($commande['mode_paiement'] === 'carte_credit'): ?>
                                <!-- Interface Carte Bancaire -->
                                <div class="payment-method credit-card">
                                    <div class="method-header">
                                        <i class="fas fa-credit-card"></i>
                                        <h3>Paiement par Carte Bancaire</h3>
                                    </div>
                                    
                                    <form method="POST" class="payment-form" id="cardPaymentForm">
                                        <div class="card-form">
                                            <div class="form-group">
                                                <label for="card_number">Numéro de carte</label>
                                                <div class="card-input-wrapper">
                                                    <input type="text" id="card_number" 
                                                           placeholder="1234 5678 9012 3456" 
                                                           maxlength="19" required>
                                                    <div class="card-icons">
                                                        <i class="fab fa-cc-visa"></i>
                                                        <i class="fab fa-cc-mastercard"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label for="card_expiry">Date d'expiration</label>
                                                    <input type="text" id="card_expiry" 
                                                           placeholder="MM/AA" maxlength="5" required>
                                                </div>
                                                <div class="form-group">
                                                    <label for="card_cvv">CVV</label>
                                                    <input type="text" id="card_cvv" 
                                                           placeholder="123" maxlength="3" required>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="card_name">Nom sur la carte</label>
                                                <input type="text" id="card_name" required>
                                            </div>
                                        </div>
                                        
                                        <div class="security-features">
                                            <div class="security-item">
                                                <i class="fas fa-lock"></i>
                                                <span>Paiement sécurisé SSL</span>
                                            </div>
                                            <div class="security-item">
                                                <i class="fas fa-shield-alt"></i>
                                                <span>Protection des données</span>
                                            </div>
                                            <div class="security-item">
                                                <i class="fas fa-user-shield"></i>
                                                <span>3D Secure</span>
                                            </div>
                                        </div>
                                        
                                        <button type="submit" name="confirm_payment" 
                                                class="btn btn-primary btn-payment">
                                            <i class="fas fa-lock"></i>
                                            Payer <?php echo format_price($commande['total']); ?>
                                        </button>
                                    </form>
                                </div>

                            <?php else: ?>
                                <!-- Paiement à la livraison -->
                                <div class="payment-method cash-on-delivery">
                                    <div class="method-header">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <h3>Paiement à la Livraison</h3>
                                    </div>
                                    
                                    <div class="payment-info">
                                        <div class="info-icon">
                                            <i class="fas fa-info-circle"></i>
                                        </div>
                                        <div class="info-content">
                                            <h4>Instructions de paiement</h4>
                                            <p>Vous payez en espèces lorsque vous recevez votre commande. 
                                               Le livreur vous remettra un reçu et vous demandera de signer 
                                               le bon de livraison.</p>
                                            <ul>
                                                <li>Préparez le montant exact si possible</li>
                                                <li>Vérifiez votre commande avant de payer</li>
                                                <li>Conservez le reçu</li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <form method="POST">
                                        <button type="submit" name="confirm_payment" 
                                                class="btn btn-primary btn-payment">
                                            <i class="fas fa-check"></i>
                                            Confirmer la commande
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="payment-security">
                            <h4>Votre paiement est sécurisé</h4>
                            <div class="security-badges">
                                <div class="badge">
                                    <i class="fas fa-lock"></i>
                                    <span>Cryptage SSL</span>
                                </div>
                                <div class="badge">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Protection des données</span>
                                </div>
                                <div class="badge">
                                    <i class="fas fa-user-shield"></i>
                                    <span>Paiement sécurisé</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Récapitulatif de la commande -->
                <div class="payment-summary">
                    <div class="summary-card sticky">
                        <h3>Votre commande</h3>
                        
                        <div class="order-details">
                            <div class="detail-item">
                                <span>Référence</span>
                                <strong><?php echo $commande['numero_commande']; ?></strong>
                            </div>
                            <div class="detail-item">
                                <span>Date</span>
                                <span><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span>Mode de livraison</span>
                                <span>Standard (2-3 jours)</span>
                            </div>
                        </div>
                        
                        <div class="order-items-preview">
                            <?php 
                            $stmt = $pdo->prepare("SELECT lc.*, p.nom, p.image 
                                                 FROM lignes_commande lc 
                                                 JOIN produits p ON lc.produit_id = p.id 
                                                 WHERE lc.commande_id = ?");
                            $stmt->execute([$commande_id]);
                            $items = $stmt->fetchAll();
                            ?>
                            
                            <?php foreach ($items as $item): ?>
                            <div class="order-item-preview">
                                <div class="item-image">
                                    <img src="images/produits/<?php echo $item['image']; ?>" 
                                         alt="<?php echo $item['nom']; ?>">
                                    <span class="quantity"><?php echo $item['quantite']; ?></span>
                                </div>
                                <div class="item-info">
                                    <h5><?php echo $item['nom']; ?></h5>
                                    <span class="item-price"><?php echo format_price($item['prix_unitaire']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-totals">
                            <div class="total-row">
                                <span>Sous-total</span>
                                <span><?php echo format_price($commande['sous_total']); ?></span>
                            </div>
                            <?php if ($commande['reduction'] > 0): ?>
                            <div class="total-row discount">
                                <span>Réduction</span>
                                <span>-<?php echo format_price($commande['reduction']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="total-row shipping">
                                <span>Livraison</span>
                                <span>
                                    <?php echo $commande['frais_livraison'] === 0 ? 
                                        '<span class="free">Gratuite</span>' : 
                                        format_price($commande['frais_livraison']); ?>
                                </span>
                            </div>
                            <div class="total-row grand-total">
                                <strong>Total</strong>
                                <strong><?php echo format_price($commande['total']); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Confirmation de paiement -->
                <div class="payment-success">
                    <div class="success-card">
                        <div class="success-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        
                        <h1>Paiement Réussi !</h1>
                        
                        <div class="success-details">
                            <div class="detail-box">
                                <div class="detail-label">Référence de commande</div>
                                <div class="detail-value"><?php echo $commande['numero_commande']; ?></div>
                            </div>
                            <div class="detail-box">
                                <div class="detail-label">Montant payé</div>
                                <div class="detail-value"><?php echo format_price($commande['total']); ?></div>
                            </div>
                            <div class="detail-box">
                                <div class="detail-label">Mode de paiement</div>
                                <div class="detail-value">
                                    <?php 
                                    $modes_paiement = [
                                        'mobile_money' => 'Mobile Money',
                                        'carte_credit' => 'Carte Bancaire',
                                        'especes' => 'Paiement à la livraison'
                                    ];
                                    echo $modes_paiement[$commande['mode_paiement']] ?? 'Inconnu';
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="success-message">
                            <p>Votre paiement a été traité avec succès. Vous allez être redirigé vers la page de confirmation.</p>
                            <p>Un email de confirmation vous a été envoyé.</p>
                        </div>
                        
                        <div class="loading-redirect">
                            <div class="spinner"></div>
                            <p>Redirection en cours...</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initPaymentForm();
    initCardInputs();
});

function initPaymentForm() {
    const paymentForm = document.getElementById('cardPaymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (validateCardForm()) {
                this.submit();
            }
        });
    }
}

function initCardInputs() {
    // Formatage du numéro de carte
    const cardNumber = document.getElementById('card_number');
    if (cardNumber) {
        cardNumber.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let matches = value.match(/\d{4,16}/g);
            let match = matches && matches[0] || '';
            let parts = [];
            
            for (let i = 0, len = match.length; i < len; i += 4) {
                parts.push(match.substring(i, i + 4));
            }
            
            if (parts.length) {
                e.target.value = parts.join(' ');
            } else {
                e.target.value = value;
            }
        });
    }
    
    // Formatage de la date d'expiration
    const cardExpiry = document.getElementById('card_expiry');
    if (cardExpiry) {
        cardExpiry.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
        });
    }
    
    // Restreindre le CVV aux chiffres
    const cardCvv = document.getElementById('card_cvv');
    if (cardCvv) {
        cardCvv.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }
}

function validateCardForm() {
    const cardNumber = document.getElementById('card_number');
    const cardExpiry = document.getElementById('card_expiry');
    const cardCvv = document.getElementById('card_cvv');
    const cardName = document.getElementById('card_name');
    
    let isValid = true;
    
    // Validation du numéro de carte (simplifiée)
    if (!cardNumber.value || cardNumber.value.replace(/\s/g, '').length < 16) {
        cardNumber.classList.add('error');
        isValid = false;
    } else {
        cardNumber.classList.remove('error');
    }
    
    // Validation de la date d'expiration
    const expiryRegex = /^(0[1-9]|1[0-2])\/([0-9]{2})$/;
    if (!cardExpiry.value || !expiryRegex.test(cardExpiry.value)) {
        cardExpiry.classList.add('error');
        isValid = false;
    } else {
        cardExpiry.classList.remove('error');
    }
    
    // Validation du CVV
    if (!cardCvv.value || cardCvv.value.length !== 3) {
        cardCvv.classList.add('error');
        isValid = false;
    } else {
        cardCvv.classList.remove('error');
    }
    
    // Validation du nom
    if (!cardName.value.trim()) {
        cardName.classList.add('error');
        isValid = false;
    } else {
        cardName.classList.remove('error');
    }
    
    if (!isValid) {
        showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
    }
    
    return isValid;
}

// Simulation de traitement de paiement
function simulatePayment() {
    const btn = document.querySelector('.btn-payment');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement en cours...';
    btn.disabled = true;
    
    // Simuler un temps de traitement
    setTimeout(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
        showNotification('Paiement simulé avec succès!', 'success');
    }, 2000);
}
</script>

<?php include 'includes/footer.php'; ?>