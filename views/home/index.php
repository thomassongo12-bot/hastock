<?php
require_once BASE_PATH . '/models/Category.php';
require_once BASE_PATH . '/models/Product.php';

$categoryModel = new Category();
$productModel  = new Product();

$categories      = $categoryModel->getAll(true);
$featuredProducts = $productModel->getFeatured(8);
$reviews         = Database::getInstance()->fetchAll(
    'SELECT * FROM reviews WHERE is_approved = 1 AND is_featured = 1 ORDER BY created_at DESC LIMIT 5'
);

$pageTitle       = SITE_NAME . ' - Vente en gros et déstockage professionnel';
$metaDescription = 'HA Stock & Destock propose des palettes et lots de marchandises en déstockage. Électronique, alimentaire, cosmétiques, mode. Prix grossiste, livraison internationale.';

require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main>
    <!-- ======= HERO ======= -->
    <section class="hero" id="hero"
             style="--hero-bg: url('<?= BASE_URL ?>/assets/images/hero-warehouse.jpg')">
        <div class="hero-bg-img"></div>
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge">Liquidation &amp; Wholesale</div>
                <h1 class="hero-title">
                    Good Deals<br><span class="text-accent">Start Here.</span>
                </h1>
                <p class="hero-subtitle">
                    Des palettes de qualité, des prix imbattables.
                </p>
                <div class="hero-actions">
                    <a href="<?= BASE_URL ?>/shop" class="btn btn-primary btn-lg">
                        <i class="fas fa-store"></i> Voir les produits
                    </a>
                    <a href="<?= BASE_URL ?>/quote" class="btn btn-outline-white btn-lg">
                        <i class="fas fa-file-invoice"></i> Demander un devis
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <strong class="counter" data-target="500">0</strong>
                        <span>Produits</span>
                    </div>
                    <div class="hero-stat">
                        <strong class="counter" data-target="50">0</strong>
                        <span>Pays livrés</span>
                    </div>
                    <div class="hero-stat">
                        <strong class="counter" data-target="1000">0</strong>
                        <span>Clients</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======= AVANTAGES ======= -->
    <section class="advantages">
        <div class="container">
            <div class="advantages-grid">
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-boxes"></i></div>
                    <div>
                        <strong>Stock disponible</strong>
                        <span>Produits prêts à expédier</span>
                    </div>
                </div>
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-tags"></i></div>
                    <div>
                        <strong>Prix de gros</strong>
                        <span>Tarifs exclusifs professionnels</span>
                    </div>
                </div>
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-globe"></i></div>
                    <div>
                        <strong>Livraison mondiale</strong>
                        <span>Export international</span>
                    </div>
                </div>
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <strong>Paiement sécurisé</strong>
                        <span>Transactions protégées</span>
                    </div>
                </div>
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-headset"></i></div>
                    <div>
                        <strong>Service client</strong>
                        <span>Équipe réactive et dédiée</span>
                    </div>
                </div>
                <div class="advantage-item">
                    <div class="advantage-icon"><i class="fas fa-sync"></i></div>
                    <div>
                        <strong>Renouvellement continu</strong>
                        <span>Nouveaux lots chaque semaine</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======= CATÉGORIES CAROUSEL ======= -->
    <section class="section categories-section">
        <div class="container">
            <div class="section-header">
                <h2>Nos Catégories</h2>
                <p>Explorez notre large sélection de produits en gros par catégorie</p>
            </div>
        </div>

        <!-- Carousel pleine largeur -->
        <div class="cat-carousel-wrapper">
            <button class="cat-arrow cat-prev" id="catPrev" aria-label="Précédent">
                <i class="fas fa-chevron-left"></i>
            </button>

            <div class="cat-carousel-track" id="catTrack">
                <?php foreach ($categories as $cat): ?>
                <a href="<?= BASE_URL ?>/category/<?= e($cat['slug']) ?>" class="category-card">
                    <div class="category-card-img">
                        <img src="<?= getCategoryImageUrl($cat['image']) ?>"
                             alt="<?= e($cat['name']) ?>"
                             loading="lazy"
                             onerror="this.src='<?= BASE_URL ?>/assets/images/no-category.jpg'">
                        <div class="category-overlay">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <div class="category-card-body">
                        <h3><?= e($cat['name']) ?></h3>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <button class="cat-arrow cat-next" id="catNext" aria-label="Suivant">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <!-- Points de navigation -->
        <div class="cat-dots" id="catDots"></div>
    </section>

    <!-- ======= PRODUITS VEDETTES ======= -->
    <section class="section featured-section" style="padding-bottom:2rem">
        <div class="container">
            <div class="section-header">
                <h2>Produits Vedettes</h2>
                <p>Notre sélection de lots et palettes incontournables</p>
                <a href="<?= BASE_URL ?>/shop" class="btn btn-outline-sm">Voir tous les produits <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="products-grid" id="featuredProducts">
                <?php foreach ($featuredProducts as $product): ?>
                <?php include BASE_PATH . '/views/partials/product-card.php'; ?>
                <?php endforeach; ?>
                <?php if (empty($featuredProducts)): ?>
                <p class="no-products">Aucun produit vedette pour le moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ======= COMMENT ÇA MARCHE ======= -->
    <section class="section how-it-works" style="padding-top:2rem">
        <div class="container">
            <div class="section-header">
                <h2>Comment ça marche</h2>
                <p>Commander en gros chez HA Stock &amp; Destock, c'est simple et rapide</p>
            </div>
            <div class="steps-grid">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-icon"><i class="fas fa-search"></i></div>
                    <h3>Choisir les produits</h3>
                    <p>Parcourez notre catalogue et sélectionnez vos lots, palettes ou articles.</p>
                </div>
                <div class="step-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-icon"><i class="fas fa-shopping-cart"></i></div>
                    <h3>Ajouter au panier</h3>
                    <p>Ajoutez vos produits au panier et ajustez les quantités selon vos besoins.</p>
                </div>
                <div class="step-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-icon"><i class="fas fa-credit-card"></i></div>
                    <h3>Passer la commande</h3>
                    <p>Renseignez vos informations et choisissez votre mode de paiement.</p>
                </div>
                <div class="step-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-icon"><i class="fas fa-truck"></i></div>
                    <h3>Recevoir la commande</h3>
                    <p>Vos marchandises sont préparées et expédiées rapidement vers votre adresse.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ======= AVIS CLIENTS CAROUSEL ======= -->
    <?php if (!empty($reviews)): ?>
    <section class="section reviews-section bg-light">
        <div class="container">
            <div class="section-header">
                <h2>Témoignages Clients</h2>
                <p>Ce que nos partenaires disent de HA Stock &amp; Destock</p>
            </div>
        </div>
        <div class="reviews-carousel-wrapper">
            <button class="reviews-arrow reviews-prev" id="reviewsPrev" aria-label="Précédent">
                <i class="fas fa-chevron-left"></i>
            </button>
            <div class="reviews-track" id="reviewsTrack">
                <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star<?= $i > $review['rating'] ? ' inactive' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="review-text">"<?= e($review['comment']) ?>"</p>
                    <div class="review-author">
                        <?php if (!empty($review['avatar'])): ?>
                        <img src="<?= e(UPLOAD_URL . 'reviews/' . $review['avatar']) ?>"
                             alt="<?= e($review['customer_name']) ?>"
                             class="review-avatar-img"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="review-avatar" style="display:none"><?= mb_strtoupper(mb_substr($review['customer_name'], 0, 1)) ?></div>
                        <?php else: ?>
                        <div class="review-avatar"><?= mb_strtoupper(mb_substr($review['customer_name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($review['customer_name']) ?></strong>
                            <?php if ($review['customer_company']): ?>
                            <span><?= e($review['customer_company']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="reviews-arrow reviews-next" id="reviewsNext" aria-label="Suivant">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        <div class="reviews-dots" id="reviewsDots"></div>
    </section>
    <?php endif; ?>
    <!-- ======= CTA DEVIS ======= -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <div class="cta-text">
                    <h2>Vous recherchez une quantité importante ?</h2>
                    <p>Nos équipes vous proposent des prix personnalisés pour les commandes en volume. Devis gratuit, réponse sous 24h.</p>
                </div>
                <div class="cta-actions">
                    <a href="<?= BASE_URL ?>/quote" class="btn btn-white btn-lg">
                        <i class="fas fa-file-invoice"></i> Demander un devis gratuit
                    </a>
                    <a href="<?= BASE_URL ?>/contact" class="btn btn-outline-white btn-lg">
                        <i class="fas fa-phone"></i> Nous contacter
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Schema.org Organisation -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "<?= e(SITE_NAME) ?>",
  "url": "<?= BASE_URL ?>",
  "email": "<?= e(SITE_EMAIL) ?>",
  "telephone": "<?= e(SITE_PHONE) ?>",
  "description": "<?= e($metaDescription) ?>"
}
</script>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
