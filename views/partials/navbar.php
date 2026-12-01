<?php
if (!isset($cart)) {
    require_once BASE_PATH . '/models/Cart.php';
    $cart = new Cart();
}
if (!isset($categoryModel)) {
    require_once BASE_PATH . '/models/Category.php';
    $categoryModel = new Category();
}
$navCategories = $categoryModel->getAll(true);
$cartCount = $cart->getTotalQuantity();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Supprimer le préfixe du sous-dossier /djamal pour avoir le chemin relatif
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if ($scriptDir && strpos($currentPath, $scriptDir) === 0) {
    $currentPath = substr($currentPath, strlen($scriptDir));
}
$currentPath = $currentPath ?: '/';

function isActive(string $path, string $current): string {
    if ($path === '/') {
        // Accueil : correspondance exacte uniquement
        return $current === '/' ? ' active' : '';
    }
    // Autres pages : exact ou commence par le chemin
    return ($current === $path || strpos($current, $path . '/') === 0 || strpos($current, $path) === 0)
        ? ' active' : '';
}
?>
<header class="site-header">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-envelope"></i> <?= e(SITE_EMAIL) ?></span>
            <span><i class="fas fa-phone"></i> <?= e(SITE_PHONE) ?></span>
        </div>
    </div>

    <nav class="navbar" id="mainNav">
        <div class="container navbar-inner">
            <!-- Logo -->
            <a href="<?= BASE_URL ?>/" class="navbar-brand">
                <img src="<?= BASE_URL ?>/assets/images/logo.jpg?v=2" alt="<?= e(SITE_NAME) ?>" class="logo-img" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="logo-text" style="display:none">
                    <span class="logo-main">HA<span class="logo-accent"> Stock</span></span>
                    <span class="logo-sub">Stock &amp; Destock</span>
                </div>
            </a>

            <!-- Menu principal -->
            <ul class="nav-menu" id="navMenu">
                <li><a href="<?= BASE_URL ?>/" class="nav-link<?= isActive('/', $currentPath) ?>">Accueil</a></li>
                <li><a href="<?= BASE_URL ?>/shop" class="nav-link<?= isActive('/shop', $currentPath) ?>">Boutique</a></li>
                <li class="has-dropdown">
                    <a href="#" class="nav-link<?= (strpos($currentPath, '/category') === 0 || strpos($currentPath, '/product') === 0) ? ' active' : '' ?>">Catégories <i class="fas fa-chevron-down"></i></a>
                    <ul class="dropdown-menu">
                        <?php foreach ($navCategories as $cat): ?>
                        <li>
                            <a href="<?= BASE_URL ?>/category/<?= e($cat['slug']) ?>">
                                <?= e($cat['name']) ?>
                                <span class="cat-count"><?= (int)$cat['product_count'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li><a href="<?= BASE_URL ?>/about" class="nav-link<?= isActive('/about', $currentPath) ?>">À propos</a></li>
                <li><a href="<?= BASE_URL ?>/faq" class="nav-link<?= isActive('/faq', $currentPath) ?>">FAQ</a></li>
                <li><a href="<?= BASE_URL ?>/contact" class="nav-link<?= isActive('/contact', $currentPath) ?>">Contact</a></li>
            </ul>

            <!-- Actions -->
            <div class="nav-actions">
                <a href="<?= BASE_URL ?>/cart" class="cart-btn" id="cartBtn" aria-label="Panier">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cartBadge"><?= $cartCount ?></span>
                </a>
                <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </nav>
</header>

<div class="mobile-overlay" id="mobileOverlay"></div>
