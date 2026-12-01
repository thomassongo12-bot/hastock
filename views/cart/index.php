<?php
$cartSummary = $cart->getSummary();
$pageTitle   = 'Panier - ' . SITE_NAME;
$metaDescription = 'Votre panier d\'achat en gros - HA Stock & Destock';

require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="cart-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1>Mon Panier</h1>
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <a href="<?= BASE_URL ?>/">Accueil</a>
                <i class="fas fa-chevron-right"></i>
                <span>Panier</span>
            </nav>
        </div>
    </div>

    <div class="container">
        <?= renderFlash() ?>

        <?php if (!$cartSummary['count']): ?>
        <!-- Panier vide -->
        <div class="cart-empty">
            <div class="empty-state">
                <i class="fas fa-shopping-cart empty-icon"></i>
                <h2>Votre panier est vide</h2>
                <p>Parcourez notre catalogue et ajoutez des produits à votre panier.</p>
                <a href="<?= BASE_URL ?>/shop" class="btn btn-primary btn-lg">
                    <i class="fas fa-store"></i> Voir les produits
                </a>
            </div>
        </div>

        <?php else: ?>
        <div class="cart-layout">
            <!-- ======= ARTICLES ======= -->
            <div class="cart-items">
                <div class="cart-header-row">
                    <span>Produit</span>
                    <span>Prix unitaire</span>
                    <span>Quantité</span>
                    <span>Total</span>
                    <span></span>
                </div>

                <div id="cartItemsList">
                <?php foreach ($cartSummary['items'] as $item): ?>
                <div class="cart-item" id="cartItem_<?= (int)$item['product_id'] ?>" data-product-id="<?= (int)$item['product_id'] ?>">
                    <div class="cart-item-product">
                        <img src="<?= e(getProductImageUrl($item['image'])) ?>" 
                             alt="<?= e($item['name']) ?>" 
                             loading="lazy"
                             onerror="this.src='<?= BASE_URL ?>/assets/images/no-image.jpg'">
                        <div class="cart-item-info">
                            <a href="<?= BASE_URL ?>/product/<?= e($item['slug']) ?>" class="cart-item-name">
                                <?= e($item['name']) ?>
                            </a>
                            <span class="cart-item-sku">Réf: <?= e($item['sku']) ?></span>
                            <?php if ($item['min_qty'] > 1): ?>
                            <span class="cart-item-moq">Min: <?= (int)$item['min_qty'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="cart-item-price">
                        <?= formatPrice($item['price']) ?>
                        <?php if ($item['old_price']): ?>
                        <span class="old-price-sm"><?= formatPrice($item['old_price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-qty">
                        <button type="button" class="qty-btn qty-minus cart-qty-btn" data-id="<?= (int)$item['product_id'] ?>">-</button>
                        <input type="number" class="qty-input cart-qty-input" 
                               value="<?= (int)$item['quantity'] ?>" 
                               min="<?= (int)$item['min_qty'] ?>"
                               max="<?= (int)$item['stock'] ?>"
                               data-id="<?= (int)$item['product_id'] ?>"
                               aria-label="Quantité">
                        <button type="button" class="qty-btn qty-plus cart-qty-btn" data-id="<?= (int)$item['product_id'] ?>">+</button>
                    </div>
                    <div class="cart-item-total" id="itemTotal_<?= (int)$item['product_id'] ?>">
                        <?= formatPrice($item['total_price']) ?>
                    </div>
                    <button class="cart-item-remove" data-id="<?= (int)$item['product_id'] ?>" aria-label="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <?php endforeach; ?>
                </div>

                <div class="cart-footer-actions">
                    <a href="<?= BASE_URL ?>/shop" class="btn btn-ghost">
                        <i class="fas fa-arrow-left"></i> Continuer les achats
                    </a>
                    <button class="btn btn-outline-danger" id="clearCartBtn">
                        <i class="fas fa-trash"></i> Vider le panier
                    </button>
                </div>
            </div>

            <!-- ======= RÉSUMÉ ======= -->
            <aside class="cart-summary">
                <h3>Résumé de la commande</h3>

                <div class="summary-line">
                    <span>Sous-total</span>
                    <span id="summarySubtotal"><?= formatPrice($cartSummary['subtotal']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Frais de livraison</span>
                    <span id="summaryShipping">
                        <?= $cartSummary['free_shipping'] ? '<span class="text-success">Gratuit</span>' : formatPrice($cartSummary['shipping_cost']) ?>
                    </span>
                </div>
                <?php if (!$cartSummary['free_shipping']): ?>
                <div class="free-shipping-notice">
                    <i class="fas fa-truck"></i>
                    Livraison gratuite à partir de <?= formatPrice(FREE_SHIPPING_MINIMUM) ?>
                </div>
                <?php endif; ?>
                <div class="summary-total">
                    <span>Total</span>
                    <span id="summaryTotal"><?= formatPrice($cartSummary['total']) ?></span>
                </div>

                <a href="<?= BASE_URL ?>/checkout" class="btn btn-primary btn-full btn-lg checkout-btn">
                    <i class="fas fa-lock"></i> Commander maintenant
                </a>
                <a href="<?= BASE_URL ?>/quote" class="btn btn-ghost btn-full">
                    <i class="fas fa-file-invoice"></i> Demander un devis
                </a>

                <div class="security-badges">
                    <div class="security-badge"><i class="fas fa-lock"></i> Paiement sécurisé</div>
                    <div class="security-badge"><i class="fas fa-shield-alt"></i> Données protégées</div>
                </div>
            </aside>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
// Gestion quantités panier
document.querySelectorAll('.cart-qty-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = parseInt(this.dataset.id);
        const input = document.querySelector(`.cart-qty-input[data-id="${id}"]`);
        const min = parseInt(input.min);
        const max = parseInt(input.max);
        let val = parseInt(input.value);
        if (this.classList.contains('qty-minus')) val = Math.max(min, val - 1);
        else val = Math.min(max, val + 1);
        input.value = val;
        updateCartItem(id, val);
    });
});

document.querySelectorAll('.cart-qty-input').forEach(input => {
    let timer;
    input.addEventListener('change', function() {
        clearTimeout(timer);
        timer = setTimeout(() => updateCartItem(parseInt(this.dataset.id), parseInt(this.value)), 500);
    });
});

function updateCartItem(productId, quantity) {
    fetch(BASE_URL + '/', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=update_cart&product_id=${productId}&quantity=${quantity}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('summarySubtotal').textContent = data.subtotal;
            document.getElementById('summaryShipping').textContent = data.shipping_cost;
            document.getElementById('summaryTotal').textContent = data.total;
            document.getElementById('cartBadge').textContent = data.count;
            // Recalcul total ligne
            const item = document.getElementById('cartItem_' + productId);
            if (item) {
                const price = parseFloat(item.querySelector('.cart-item-price').textContent.replace(/[^0-9,]/g, '').replace(',', '.'));
                const itemTotal = document.getElementById('itemTotal_' + productId);
                if (itemTotal) itemTotal.textContent = (price * quantity).toFixed(2).replace('.', ',') + ' €';
            }
        }
    });
}

// Supprimer article
document.querySelectorAll('.cart-item-remove').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = parseInt(this.dataset.id);
        if (confirm('Retirer ce produit du panier ?')) {
            fetch(BASE_URL + '/', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=remove_from_cart&product_id=${id}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('cartItem_' + id).remove();
                    document.getElementById('cartBadge').textContent = data.count;
                    document.getElementById('summarySubtotal').textContent = data.subtotal;
                    document.getElementById('summaryShipping').textContent = data.shipping_cost;
                    document.getElementById('summaryTotal').textContent = data.total;
                    if (data.count === 0) location.reload();
                }
            });
        }
    });
});

// Vider panier
document.getElementById('clearCartBtn')?.addEventListener('click', () => {
    if (confirm('Vider entièrement le panier ?')) {
        fetch(BASE_URL + '/', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=clear_cart'
        })
        .then(() => location.reload());
    }
});
</script>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
