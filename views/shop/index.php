<?php
require_once BASE_PATH . '/models/Category.php';
require_once BASE_PATH . '/models/Product.php';

$categoryModel = new Category();
$productModel  = new Product();

// Paramètres GET
$search    = sanitize(getData('q'));
$catSlug   = sanitize(getData('category'));
$priceMin  = getData('price_min') !== '' ? (float) getData('price_min') : '';
$priceMax  = getData('price_max') !== '' ? (float) getData('price_max') : '';
$inStock   = !empty(getData('in_stock'));
$sortBy    = sanitize(getData('sort', 'newest'));
$page      = max(1, (int) getData('page', 1));
$perPage   = PRODUCTS_PER_PAGE;

$filters = [
    'active_only' => true,
    'sort'        => $sortBy,
];
if ($search) $filters['search'] = $search;
if ($catSlug) $filters['category_slug'] = $catSlug;
if ($priceMin !== '') $filters['price_min'] = $priceMin;
if ($priceMax !== '') $filters['price_max'] = $priceMax;
if ($inStock) $filters['in_stock'] = true;

$totalProducts = $productModel->count($filters);
$pagination    = paginate($totalProducts, $perPage, $page);
$products      = $productModel->getAll($filters, $perPage, $pagination['offset']);
$categories    = $categoryModel->getAll(true);

// Catégorie active
$activeCategory = $catSlug ? $categoryModel->getBySlug($catSlug) : null;

$pageTitle       = ($activeCategory ? e($activeCategory['name']) . ' - ' : '') . 'Boutique - ' . SITE_NAME;
$metaDescription = 'Achetez en gros sur HA Stock : palettes, lots et marchandises déstockage. ' . ($search ? "Résultats pour : $search." : 'Électronique, alimentaire, cosmétiques, mode et plus.');

// Build base URL pour pagination
$baseParams = $_GET;
unset($baseParams['page']);
$paginationBaseUrl = BASE_URL . '/shop?' . http_build_query($baseParams);

require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="shop-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1><?= $activeCategory ? e($activeCategory['name']) : 'Boutique' ?></h1>
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <a href="<?= BASE_URL ?>/">Accueil</a>
                <i class="fas fa-chevron-right"></i>
                <?php if ($activeCategory): ?>
                <a href="<?= BASE_URL ?>/shop">Boutique</a>
                <i class="fas fa-chevron-right"></i>
                <span><?= e($activeCategory['name']) ?></span>
                <?php else: ?>
                <span>Boutique</span>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <div class="container shop-layout">
        <!-- ======= FILTRES SIDEBAR ======= -->
        <aside class="shop-sidebar" id="shopSidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-filter"></i> Filtres</h3>
                <button class="sidebar-close" id="sidebarClose" aria-label="Fermer"><i class="fas fa-times"></i></button>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/shop" id="filterForm">
                <?php if ($search): ?>
                <input type="hidden" name="q" value="<?= e($search) ?>">
                <?php endif; ?>

                <!-- Catégories -->
                <div class="filter-group">
                    <h4>Catégories</h4>
                    <ul class="filter-list">
                        <li>
                            <a href="<?= BASE_URL ?>/shop<?= $search ? '?q='.urlencode($search) : '' ?>" 
                               class="filter-link<?= !$catSlug ? ' active' : '' ?>">
                                Toutes les catégories
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                        <li>
                            <a href="<?= BASE_URL ?>/shop?category=<?= e($cat['slug']) ?><?= $search ? '&q='.urlencode($search) : '' ?>" 
                               class="filter-link<?= $catSlug === $cat['slug'] ? ' active' : '' ?>">
                                <?= e($cat['name']) ?>
                                <span class="filter-count"><?= (int)$cat['product_count'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Prix -->
                <div class="filter-group">
                    <h4>Fourchette de prix</h4>
                    <div class="price-range">
                        <input type="number" name="price_min" placeholder="Min €" 
                               value="<?= $priceMin !== '' ? e($priceMin) : '' ?>" min="0" step="10">
                        <span>—</span>
                        <input type="number" name="price_max" placeholder="Max €" 
                               value="<?= $priceMax !== '' ? e($priceMax) : '' ?>" min="0" step="10">
                    </div>
                </div>

                <!-- Disponibilité -->
                <div class="filter-group">
                    <h4>Disponibilité</h4>
                    <label class="checkbox-label">
                        <input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>>
                        <span>En stock uniquement</span>
                    </label>
                </div>

                <?php if ($catSlug): ?>
                <input type="hidden" name="category" value="<?= e($catSlug) ?>">
                <?php endif; ?>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-full">Appliquer</button>
                    <a href="<?= BASE_URL ?>/shop" class="btn btn-ghost btn-full">Réinitialiser</a>
                </div>
            </form>
        </aside>

        <!-- ======= LISTE PRODUITS ======= -->
        <div class="shop-main">
            <!-- Barre d'outils -->
            <div class="shop-toolbar">
                <div class="shop-toolbar-left">
                    <!-- Recherche -->
                    <form method="GET" action="<?= BASE_URL ?>/shop" class="search-form" role="search">
                        <?php if ($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
                        <input type="search" name="q" placeholder="Rechercher un produit..." 
                               value="<?= e($search) ?>" aria-label="Recherche produit">
                        <button type="submit" aria-label="Rechercher"><i class="fas fa-search"></i></button>
                    </form>
                    <span class="results-count">
                        <strong><?= number_format($totalProducts) ?></strong> produit<?= $totalProducts > 1 ? 's' : '' ?>
                        <?= $search ? ' pour "' . e($search) . '"' : '' ?>
                    </span>
                </div>
                <div class="shop-toolbar-right">
                    <!-- Tri -->
                    <select name="sort" class="sort-select" id="sortSelect" aria-label="Trier par">
                        <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Plus récents</option>
                        <option value="price_asc" <?= $sortBy === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="price_desc" <?= $sortBy === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Nom A-Z</option>
                    </select>
                    <!-- Filtre mobile -->
                    <button class="btn btn-outline-sm" id="filterToggle" aria-label="Filtres">
                        <i class="fas fa-filter"></i> Filtres
                    </button>
                </div>
            </div>

            <!-- Grille produits -->
            <?php if (!empty($products)): ?>
            <div class="products-grid products-grid-shop">
                <?php foreach ($products as $product): ?>
                <?php include BASE_PATH . '/views/partials/product-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <nav class="pagination-nav" aria-label="Pagination">
                <ul class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                    <li>
                        <a href="<?= $paginationBaseUrl ?>&page=<?= $pagination['prev_page'] ?>" class="pagination-btn">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                    <?php if ($i === 1 || $i === $pagination['total_pages'] || abs($i - $pagination['current_page']) <= 2): ?>
                    <li>
                        <a href="<?= $paginationBaseUrl ?>&page=<?= $i ?>" 
                           class="pagination-btn<?= $i === $pagination['current_page'] ? ' active' : '' ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php elseif (abs($i - $pagination['current_page']) === 3): ?>
                    <li><span class="pagination-ellipsis">…</span></li>
                    <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($pagination['has_next']): ?>
                    <li>
                        <a href="<?= $paginationBaseUrl ?>&page=<?= $pagination['next_page'] ?>" class="pagination-btn">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-search empty-icon"></i>
                <h3>Aucun produit trouvé</h3>
                <p>Essayez de modifier vos critères de recherche ou de réinitialiser les filtres.</p>
                <a href="<?= BASE_URL ?>/shop" class="btn btn-primary">Voir tous les produits</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
// Sort change -> redirect
document.getElementById('sortSelect')?.addEventListener('change', function() {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', this.value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
});

// Filter toggle mobile
document.getElementById('filterToggle')?.addEventListener('click', () => {
    document.getElementById('shopSidebar').classList.add('open');
    document.getElementById('mobileOverlay').classList.add('show');
});
document.getElementById('sidebarClose')?.addEventListener('click', () => {
    document.getElementById('shopSidebar').classList.remove('open');
    document.getElementById('mobileOverlay').classList.remove('show');
});
document.getElementById('mobileOverlay')?.addEventListener('click', () => {
    document.getElementById('shopSidebar').classList.remove('open');
    document.getElementById('mobileOverlay').classList.remove('show');
});
</script>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
