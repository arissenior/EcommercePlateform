<?php
$page_title = "Confirmation de Commande";
$page_description = "Votre commande a été confirmée. Merci pour votre achat.";
$page_scripts = ['confirmation.js'];

include 'includes/header.php';

// Récupérer la dernière commande
if (!isset($_SESSION['last_order_id'])) {
    header('Location: index.php');
    exit;
}

$commande_id = $_SESSION['last_order_id'];
$stmt = $pdo->prepare("SELECT c.*, cl.nom as client_nom, cl.email as client_email 
                      FROM commandes c 
                      LEFT JOIN clients cl ON c.client_id = cl.id 
                      WHERE c.id = ?");
$stmt->execute([$commande_id]);
$commande = $stmt->fetch();

if (!$commande) {
    header('Location: index.php');
    exit;
}

// Récupérer les articles de la commande
$stmt = $pdo->prepare("SELECT lc.*, p.nom, p.image, p.marque, c.nom as categorie_nom 
                      FROM lignes_commande lc 
                      JOIN produits p ON lc.produit_id = p.id 
                      LEFT JOIN categories c ON p.categorie_id = c.id 
                      WHERE lc.commande_id = ?");
$stmt->execute([$commande_id]);
$items = $stmt->fetchAll();

// Décoder l'adresse de livraison
$adresse_livraison = json_decode($commande['adresse_livraison'], true);
?>

<div class="confirmation-page">
    <div class="container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Commande Confirmée !</h1>
            <p class="confirmation-subtitle">Merci pour votre achat. Votre commande a été enregistrée avec succès.</p>
        </div>

        <div class="confirmation-layout">
            <!-- Détails de la commande -->
            <div class="confirmation-details">
                <div class="order-summary-card">
                    <h2>
                        <i class="fas fa-receipt"></i>
                        Récapitulatif de commande
                    </h2>
                    
                    <div class="order-meta">
                        <div class="meta-item">
                            <strong>Référence:</strong>
                            <span><?php echo $commande['numero_commande']; ?></span>
                        </div>
                        <div class="meta-item">
                            <strong>Date:</strong>
                            <span><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                        </div>
                        <div class="meta-item">
                            <strong>Statut:</strong>
                            <span class="status-badge status-<?php echo $commande['statut']; ?>">
                                <?php 
                                $statuts = [
                                    'en_attente' => 'En attente',
                                    'confirmee' => 'Confirmée',
                                    'en_preparation' => 'En préparation',
                                    'expediee' => 'Expédiée',
                                    'livree' => 'Livrée'
                                ];
                                echo $statuts[$commande['statut']] ?? $commande['statut'];
                                ?>
                            </span>
                        </div>
                    </div>

                    <div class="order-items">
                        <h3>Articles commandés</h3>
                        <?php foreach ($items as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <img src="images/produits/<?php echo $item['image']; ?>" 
                                     alt="<?php echo $item['nom']; ?>">
                            </div>
                            <div class="item-details">
                                <h4><?php echo $item['nom']; ?></h4>
                                <p class="item-brand"><?php echo $item['marque']; ?></p>
                                <p class="item-category"><?php echo $item['categorie_nom']; ?></p>
                                <div class="item-quantity">
                                    Quantité: <?php echo $item['quantite']; ?>
                                </div>
                            </div>
                            <div class="item-pricing">
                                <div class="item-price"><?php echo format_price($item['prix_unitaire']); ?></div>
                                <div class="item-total"><?php echo format_price($item['prix_unitaire'] * $item['quantite']); ?></div>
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
                            <span>Frais de livraison</span>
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

                <!-- Informations de livraison -->
                <div class="shipping-info-card">
                    <h2>
                        <i class="fas fa-truck"></i>
                        Informations de livraison
                    </h2>
                    
                    <div class="shipping-details">
                        <div class="address-block">
                            <h4>Adresse de livraison</h4>
                            <p>
                                <strong><?php echo $adresse_livraison['prenom'] . ' ' . $adresse_livraison['nom']; ?></strong><br>
                                <?php echo $adresse_livraison['adresse']; ?><br>
                                <?php echo $adresse_livraison['code_postal'] ? $adresse_livraison['code_postal'] . ' ' : ''; ?>
                                <?php echo $adresse_livraison['ville']; ?><br>
                                <?php echo $adresse_livraison['pays']; ?>
                            </p>
                            <p class="contact-info">
                                <i class="fas fa-phone"></i> <?php echo $adresse_livraison['telephone']; ?><br>
                                <i class="fas fa-envelope"></i> <?php echo $adresse_livraison['email']; ?>
                            </p>
                        </div>
                        
                        <div class="shipping-method">
                            <h4>Mode de livraison</h4>
                            <p>
                                <strong>Livraison Standard</strong><br>
                                Délai estimé: 2-3 jours ouvrables<br>
                                Livraison à domicile
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Informations de paiement -->
                <div class="payment-info-card">
                    <h2>
                        <i class="fas fa-credit-card"></i>
                        Informations de paiement
                    </h2>
                    
                    <div class="payment-details">
                        <div class="payment-method">
                            <h4>Mode de paiement</h4>
                            <p>
                                <?php 
                                $modes_paiement = [
                                    'mobile_money' => 'Mobile Money',
                                    'carte_credit' => 'Carte Bancaire',
                                    'especes' => 'Paiement à la livraison'
                                ];
                                echo $modes_paiement[$commande['mode_paiement']] ?? 'Inconnu';
                                ?>
                            </p>
                        </div>
                        
                        <div class="payment-status">
                            <h4>Statut du paiement</h4>
                            <p>
                                <span class="status-badge status-<?php echo $commande['statut_paiement']; ?>">
                                    <?php 
                                    $statuts_paiement = [
                                        'en_attente' => 'En attente',
                                        'paye' => 'Payé',
                                        'echec' => 'Échec'
                                    ];
                                    echo $statuts_paiement[$commande['statut_paiement']] ?? $commande['statut_paiement'];
                                    ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions et informations supplémentaires -->
            <div class="confirmation-sidebar">
                <div class="actions-card">
                    <h3>Prochaines étapes</h3>
                    
                    <div class="timeline">
                        <div class="timeline-step <?php echo $commande['statut'] === 'confirmee' ? 'active' : ''; ?>">
                            <div class="step-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="step-content">
                                <h4>Commande confirmée</h4>
                                <p>Votre commande a été enregistrée</p>
                                <span class="step-time"><?php echo date('H:i', strtotime($commande['created_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="timeline-step <?php echo in_array($commande['statut'], ['en_preparation', 'expediee', 'livree']) ? 'active' : ''; ?>">
                            <div class="step-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="step-content">
                                <h4>En préparation</h4>
                                <p>Nous préparons votre commande</p>
                                <span class="step-time">Dans les 24h</span>
                            </div>
                        </div>
                        
                        <div class="timeline-step <?php echo in_array($commande['statut'], ['expediee', 'livree']) ? 'active' : ''; ?>">
                            <div class="step-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div class="step-content">
                                <h4>Expédiée</h4>
                                <p>Votre commande est en route</p>
                                <span class="step-time">2-3 jours</span>
                            </div>
                        </div>
                        
                        <div class="timeline-step <?php echo $commande['statut'] === 'livree' ? 'active' : ''; ?>">
                            <div class="step-icon">
                                <i class="fas fa-home"></i>
                            </div>
                            <div class="step-content">
                                <h4>Livrée</h4>
                                <p>Commande livrée chez vous</p>
                                <span class="step-time">Final</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="support-card">
                    <h3>Besoin d'aide ?</h3>
                    <p>Notre équipe client est là pour vous aider</p>
                    
                    <div class="support-options">
                        <a href="contact.php" class="support-option">
                            <i class="fas fa-envelope"></i>
                            <span>Nous contacter</span>
                        </a>
                        <a href="tel:+2376XXXXXXX" class="support-option">
                            <i class="fas fa-phone"></i>
                            <span>Nous appeler</span>
                        </a>
                        <a href="faq.php" class="support-option">
                            <i class="fas fa-question-circle"></i>
                            <span>FAQ</span>
                        </a>
                    </div>
                </div>

                <div class="download-card">
                    <h3>Téléchargements</h3>
                    <div class="download-options">
                        <button class="btn-download" onclick="downloadInvoice()">
                            <i class="fas fa-file-pdf"></i>
                            Facture PDF
                        </button>
                        <button class="btn-download" onclick="downloadReceipt()">
                            <i class="fas fa-receipt"></i>
                            Reçu
                        </button>
                    </div>
                </div>

                <div class="next-steps-card">
                    <h3>Que faire maintenant ?</h3>
                    <div class="next-steps">
                        <a href="catalogue.php" class="next-step">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Continuer mes achats</span>
                        </a>
                        <a href="mon-compte.php" class="next-step">
                            <i class="fas fa-user-circle"></i>
                            <span>Voir mon compte</span>
                        </a>
                        <a href="suivi-commande.php?id=<?php echo $commande_id; ?>" class="next-step">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Suivre ma commande</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Produits recommandés -->
        <section class="confirmation-recommendations">
            <div class="recommendations-header">
                <h2>Vous pourriez aussi aimer</h2>
                <p>Découvrez d'autres produits qui pourraient vous intéresser</p>
            </div>
            
            <div class="products-grid">
                <?php
                $recommended_products = get_recommended_products(null, 4);
                foreach ($recommended_products as $product):
                ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="images/produits/<?php echo $product['image']; ?>" alt="<?php echo $product['nom']; ?>">
                    </div>
                    <div class="product-info">
                        <h3><?php echo $product['nom']; ?></h3>
                        <p class="product-price"><?php echo format_price($product['prix']); ?></p>
                        <button class="add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus"></i>
                            Ajouter au panier
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</div>

<!-- Modal de téléchargement -->
<div id="downloadModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Téléchargement</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="download-progress">
                <div class="progress-bar">
                    <div class="progress-fill" id="downloadProgress"></div>
                </div>
                <p id="downloadMessage">Préparation du téléchargement...</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initConfirmationPage();
    initDownloadButtons();
});

function initConfirmationPage() {
    // Animation d'entrée
    const elements = document.querySelectorAll('.confirmation-header, .order-summary-card, .timeline-step');
    elements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.1}s`;
        element.classList.add('animate-in');
    });
}

function initDownloadButtons() {
    // Gestion des téléchargements
    const downloadButtons = document.querySelectorAll('.btn-download');
    downloadButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const type = this.textContent.includes('Facture') ? 'invoice' : 'receipt';
            simulateDownload(type);
        });
    });
}

function downloadInvoice() {
    simulateDownload('invoice');
}

function downloadReceipt() {
    simulateDownload('receipt');
}

function simulateDownload(type) {
    const modal = document.getElementById('downloadModal');
    const progress = document.getElementById('downloadProgress');
    const message = document.getElementById('downloadMessage');
    
    modal.classList.add('active');
    let progressValue = 0;
    
    const interval = setInterval(() => {
        progressValue += 5;
        progress.style.width = `${progressValue}%`;
        
        if (progressValue <= 30) {
            message.textContent = "Génération du document...";
        } else if (progressValue <= 70) {
            message.textContent = "Application de la mise en forme...";
        } else if (progressValue <= 90) {
            message.textContent = "Finalisation...";
        } else {
            message.textContent = "Téléchargement prêt !";
        }
        
        if (progressValue >= 100) {
            clearInterval(interval);
            setTimeout(() => {
                modal.classList.remove('active');
                
                // Créer un lien de téléchargement simulé
                const blob = new Blob(['Simulated PDF content'], { type: 'application/pdf' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = type === 'invoice' ? 'facture.pdf' : 'recu.pdf';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                
                showNotification('Téléchargement terminé!', 'success');
            }, 1000);
        }
    }, 100);
}

// Partage de la confirmation
function shareOrder() {
    if (navigator.share) {
        navigator.share({
            title: 'Ma commande ChaussuresStore',
            text: `Je viens de passer commande sur ChaussuresStore ! Référence: ${<?php echo $commande['numero_commande']; ?>}`,
            url: window.location.href
        })
        .then(() => showNotification('Commande partagée!', 'success'))
        .catch(error => console.log('Erreur de partage:', error));
    } else {
        // Fallback pour les navigateurs qui ne supportent pas l'API Share
        const text = `Je viens de passer commande sur ChaussuresStore ! Référence: ${<?php echo $commande['numero_commande']; ?>}`;
        navigator.clipboard.writeText(text)
            .then(() => showNotification('Texte copié dans le presse-papier!', 'success'))
            .catch(err => console.error('Erreur de copie:', err));
    }
}

// Ajouter des produits au panier depuis la page de confirmation
function initAddToCartFromConfirmation() {
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    addToCartButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            addToCart(productId, 1);
        });
    });
}

// Initialiser les interactions de la page
initAddToCartFromConfirmation();
</script>

<style>
.animate-in {
    animation: slideInUp 0.6s ease forwards;
    opacity: 0;
    transform: translateY(30px);
}

@keyframes slideInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-confirmee {
    background: #d4edda;
    color: #155724;
}

.status-en_attente {
    background: #fff3cd;
    color: #856404;
}

.status-en_preparation {
    background: #cce7ff;
    color: #004085;
}

.status-expediee {
    background: #d1ecf1;
    color: #0c5460;
}

.status-livree {
    background: #d4edda;
    color: #155724;
}

.status-paye {
    background: #d4edda;
    color: #155724;
}

.status-en_attente {
    background: #fff3cd;
    color: #856404;
}
</style>

<?php include 'includes/footer.php'; ?>