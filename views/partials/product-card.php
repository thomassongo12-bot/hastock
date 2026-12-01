<?php
// Variable $product disponible à l'inclusion
$discount = 0;
if (!empty($product['old_price']) && $product['old_price'] > $product['price']) {
    $discount = calculateDiscount((float)$product['old_price'], (float)$product['price']);
}
$imageUrl = getProductImageUrl($product['main_image'] ?? null);
?>
<article class="product-card" itemscope itemtype="https://schema.org/Product">

    <!-- Image -->
    <a href="<?= BASE_URL ?>/product/<?= e($product['slug']) ?>" class="product-card-img-link">
        <div class="product-card-img">
            <img src="<?= e($imageUrl) ?>"
                 alt="<?= e($product['name']) ?>"
                 loading="lazy"
                 itemprop="image"
                 onerror="this.src='<?= BASE_URL ?>/assets/images/no-image.jpg'">

            <?php if ($discount > 0): ?>
            <span class="badge badge-discount">-<?= $discount ?>%</span>
            <?php endif; ?>

            <?php if (empty($product['stock'])): ?>
            <span class="badge badge-out">Rupture</span>
            <?php elseif ((int)$product['stock'] <= (int)($product['stock_minimum'] ?? 5)): ?>
            <span class="badge badge-low">Stock limité</span>
            <?php endif; ?>
        </div>
    </a>

    <!-- Corps -->
    <div class="product-card-body">

        <!-- Nom -->
        <h3 class="product-name" itemprop="name">
            <a href="<?= BASE_URL ?>/product/<?= e($product['slug']) ?>"><?= e($product['name']) ?></a>
        </h3>

        <!-- Prix -->
        <div class="product-pricing" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
            <span class="product-price" itemprop="price" content="<?= e($product['price']) ?>">
                <?= formatPrice((float)$product['price']) ?>
            </span>
            <meta itemprop="priceCurrency" content="EUR">
            <?php if (!empty($product['old_price']) && $product['old_price'] > $product['price']): ?>
            <span class="product-old-price"><?= formatPrice((float)$product['old_price']) ?></span>
            <?php endif; ?>
        </div>

        <?php if (!empty($product['min_order_qty']) && (int)$product['min_order_qty'] > 1): ?>
        <p class="product-moq">Min. <?= (int)$product['min_order_qty'] ?> unité<?= $product['min_order_qty'] > 1 ? 's' : '' ?></p>
        <?php endif; ?>

        <!-- Actions -->
        <div class="product-card-actions">
            <?php if (!empty($product['stock'])): ?>
            <button class="btn-add-cart add-to-cart-btn"
                    data-product-id="<?= (int)$product['id'] ?>"
                    data-quantity="<?= (int)($product['min_order_qty'] ?? 1) ?>"
                    aria-label="Ajouter au panier">
                Add to cart
            </button>
            <?php else: ?>
            <span class="btn-add-cart" style="opacity:0.45;cursor:default">Indisponible</span>
            <?php endif; ?>
        </div>
    </div>
</article>
