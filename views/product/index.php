<?php
require_once BASE_PATH . '/models/Product.php';
require_once BASE_PATH . '/models/Category.php';

$productModel  = new Product();
$categoryModel = new Category();

$product = $productModel->getBySlug($productSlug ?? '');
if (!$product) {
    http_response_code(404);
    require BASE_PATH . '/views/404.php';
    exit;
}

$productImages  = $productModel->getImages((int)$product['id']);
$similarProducts = $productModel->getSimilar((int)$product['id'], (int)$product['category_id'], 4);

$discount = 0;
if (!empty($product['old_price']) && $product['old_price'] > $product['price']) {
    $discount = calculateDiscount((float)$product['old_price'], (float)$product['price']);
}

$mainImageUrl = getProductImageUrl($product['main_image']);
$pageTitle       = e($product['name']) . ' - ' . SITE_NAME;
$metaDescription = $product['meta_description'] 
    ? $product['meta_description'] 
    : metaDescription($product['short_description'] ?? $product['name']);
$canonicalUrl    = BASE_URL . '/product/' . e($product['slug']);
$ogImage         = $mainImageUrl;

require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="product-page">
    <!-- Hero mini -->
    <div class="page-hero-sm">
        <div class="container">
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <a href="<?= BASE_URL ?>/">Accueil</a>
                <i class="fas fa-chevron-right"></i>
                <a href="<?= BASE_URL ?>/shop">Boutique</a>
                <i class="fas fa-chevron-right"></i>
                <a href="<?= BASE_URL ?>/category/<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
                <i class="fas fa-chevron-right"></i>
                <span><?= e($product['name']) ?></span>
            </nav>
        </div>
    </div>

    <div class="container product-layout">
        <!-- ======= GALERIE ======= -->
        <div class="product-gallery">
            <div class="gallery-main">
                <img src="<?= e($mainImageUrl) ?>" 
                     alt="<?= e($product['name']) ?>" 
                     id="mainProductImage"
                     loading="eager"
                     onerror="this.src='<?= BASE_URL ?>/assets/images/no-image.jpg'">
                <?php if ($discount > 0): ?>
                <span class="gallery-badge badge-discount">-<?= $discount ?>%</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($productImages)): ?>
            <div class="gallery-thumbs">
                <img src="<?= e($mainImageUrl) ?>" 
                     alt="Image principale" 
                     class="thumb active"
                     onclick="changeImage(this, '<?= e($mainImageUrl) ?>')">
                <?php foreach ($productImages as $img): ?>
                <?php $imgUrl = getProductImageUrl($img['image']); ?>
                <img src="<?= e($imgUrl) ?>" 
                     alt="<?= e($img['alt_text'] ?? $product['name']) ?>" 
                     class="thumb"
                     loading="lazy"
                     onclick="changeImage(this, '<?= e($imgUrl) ?>')">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ======= INFOS PRODUIT ======= -->
        <div class="product-info" itemscope itemtype="https://schema.org/Product">
            <span class="product-category-badge"><?= e($product['category_name']) ?></span>
            <h1 itemprop="name"><?= e($product['name']) ?></h1>

            <div class="product-meta">
                <span class="product-sku">Réf: <?= e($product['sku']) ?></span>
                <div class="product-availability <?= $product['stock'] > 0 ? 'in-stock' : 'out-stock' ?>">
                    <i class="fas fa-<?= $product['stock'] > 0 ? 'check-circle' : 'times-circle' ?>"></i>
                    <?= $product['stock'] > 0 ? 'En stock (' . (int)$product['stock'] . ' disponibles)' : 'Rupture de stock' ?>
                </div>
            </div>

            <!-- Prix -->
            <div class="product-pricing-block" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                <div class="price-main" itemprop="price" content="<?= e($product['price']) ?>">
                    <?= formatPrice((float)$product['price']) ?>
                </div>
                <meta itemprop="priceCurrency" content="EUR">
                <meta itemprop="availability" content="<?= $product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' ?>">
                <?php if (!empty($product['old_price']) && $product['old_price'] > $product['price']): ?>
                <span class="price-old"><?= formatPrice((float)$product['old_price']) ?></span>
                <span class="price-save">Économisez <?= formatPrice((float)$product['old_price'] - (float)$product['price']) ?> (-<?= $discount ?>%)</span>
                <?php endif; ?>
            </div>

            <!-- Description courte -->
            <?php if ($product['short_description']): ?>
            <div class="product-short-desc" itemprop="description">
                <?= e($product['short_description']) ?>
            </div>
            <?php endif; ?>

            <!-- MOQ -->
            <?php if ($product['min_order_qty'] > 1): ?>
            <div class="product-moq-info">
                <i class="fas fa-info-circle"></i>
                Quantité minimum de commande : <strong><?= (int)$product['min_order_qty'] ?> unité<?= $product['min_order_qty'] > 1 ? 's' : '' ?></strong>
            </div>
            <?php endif; ?>

            <!-- Sélecteur de quantité -->
            <?php if ($product['stock'] > 0): ?>
            <div class="product-order">
                <div class="qty-selector">
                    <button type="button" class="qty-btn qty-minus" aria-label="Diminuer">-</button>
                    <input type="number" id="productQty" value="<?= (int)$product['min_order_qty'] ?>" 
                           min="<?= (int)$product['min_order_qty'] ?>" 
                           max="<?= (int)$product['stock'] ?>" 
                           class="qty-input" aria-label="Quantité">
                    <button type="button" class="qty-btn qty-plus" aria-label="Augmenter">+</button>
                </div>

                <div class="product-actions">
                    <button class="btn btn-primary btn-lg add-to-cart-direct" 
                            data-product-id="<?= (int)$product['id'] ?>">
                        <i class="fas fa-cart-plus"></i> Ajouter au panier
                    </button>
                    <a href="<?= BASE_URL ?>/checkout" class="btn btn-success btn-lg buy-now-btn"
                       id="buyNowBtn">
                        <i class="fas fa-bolt"></i> Acheter maintenant
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="product-out-of-stock-msg">
                <i class="fas fa-exclamation-triangle"></i>
                Ce produit est momentanément en rupture de stock.
            </div>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/quote?product=<?= urlencode($product['name']) ?>" class="btn btn-ghost quote-btn">
                <i class="fas fa-file-invoice"></i> Demander un devis pour ce produit
            </a>

            <!-- Infos livraison -->
            <div class="product-shipping-info">
                <div class="shipping-item">
                    <i class="fas fa-truck"></i>
                    <div>
                        <strong>Livraison internationale</strong>
                        <span>Expédition vers plus de 50 pays</span>
                    </div>
                </div>
                <div class="shipping-item">
                    <i class="fas fa-shield-alt"></i>
                    <div>
                        <strong>Paiement sécurisé</strong>
                        <span>Virement bancaire ou virement SWIFT</span>
                    </div>
                </div>
                <div class="shipping-item">
                    <i class="fas fa-undo"></i>
                    <div>
                        <strong>Retour sous 14 jours</strong>
                        <span>En cas de non-conformité</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ======= DESCRIPTION COMPLÈTE ======= -->
    <div class="container">
        <div class="product-tabs">
            <div class="tabs-header">
                <button class="tab-btn active" data-tab="description">Description</button>
                <button class="tab-btn" data-tab="livraison">Livraison</button>
                <button class="tab-btn" data-tab="retour">Retour</button>
            </div>
            <div class="tab-content active" id="tab-description">
                <?php if ($product['description']): ?>
                <div class="rich-content"><?= $product['description'] ?></div>
                <?php else: ?>
                <p><?= e($product['short_description'] ?? 'Aucune description disponible.') ?></p>
                <?php endif; ?>
            </div>
            <div class="tab-content" id="tab-livraison">
                <h3>Informations de livraison</h3>
                <ul>
                    <li>Livraison internationale disponible vers plus de 50 pays</li>
                    <li>Expédition sous 3 à 5 jours ouvrés après confirmation de paiement</li>
                    <li>Transport par transporteur professionnel (FedEx, DHL, transporteur routier)</li>
                    <li>Frais de livraison calculés selon le volume et la destination</li>
                    <li>Suivi de commande fourni par email</li>
                </ul>
            </div>
            <div class="tab-content" id="tab-retour">
                <h3>Politique de retour</h3>
                <ul>
                    <li>Retour accepté sous 14 jours en cas de non-conformité</li>
                    <li>Les produits doivent être dans leur état d'origine</li>
                    <li>Contactez notre service client avant tout retour</li>
                    <li>Remboursement ou échange selon votre choix</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ======= PRODUITS SIMILAIRES ======= -->
    <?php if (!empty($similarProducts)): ?>
    <section class="section similar-products bg-light">
        <div class="container">
            <div class="section-header">
                <h2>Produits similaires</h2>
            </div>
            <div class="products-grid">
                <?php foreach ($similarProducts as $product): ?>
                <?php include BASE_PATH . '/views/partials/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<!-- Schema.org Produit -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Product",
  "name": "<?= e($product['name']) ?>",
  "description": "<?= e(metaDescription($product['short_description'] ?? '')) ?>",
  "sku": "<?= e($product['sku']) ?>",
  "image": "<?= e($mainImageUrl) ?>",
  "offers": {
    "@type": "Offer",
    "priceCurrency": "EUR",
    "price": "<?= e($product['price']) ?>",
    "availability": "<?= $product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' ?>",
    "seller": {
      "@type": "Organization",
      "name": "<?= e(SITE_NAME) ?>"
    }
  }
}
</script>

<script>
function changeImage(thumb, url) {
    document.getElementById('mainProductImage').src = url;
    document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
}

// Onglets
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn, .tab-content').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// Sélecteur de quantité
const qtyInput = document.getElementById('productQty');
const minQty = parseInt(qtyInput?.min || 1);
const maxQty = parseInt(qtyInput?.max || 9999);

document.querySelector('.qty-minus')?.addEventListener('click', () => {
    const v = parseInt(qtyInput.value);
    if (v > minQty) qtyInput.value = v - 1;
});
document.querySelector('.qty-plus')?.addEventListener('click', () => {
    const v = parseInt(qtyInput.value);
    if (v < maxQty) qtyInput.value = v + 1;
});

// Ajouter au panier depuis fiche produit
document.querySelector('.add-to-cart-direct')?.addEventListener('click', function() {
    const productId = this.dataset.productId;
    const qty = parseInt(document.getElementById('productQty').value);
    addToCart(productId, qty, this);
});
</script>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
