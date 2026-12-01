<?php
$currentFile = basename($_SERVER['PHP_SELF']);
function adminNavActive(string $file, string $current): string {
    return $file === $current ? ' active' : '';
}

// Nombre de nouvelles notifications
$db = Database::getInstance();
$newOrders  = (int)$db->fetchColumn('SELECT COUNT(*) FROM orders WHERE status = "new"');
$newQuotes  = (int)$db->fetchColumn('SELECT COUNT(*) FROM quotes WHERE status = "new"');
$lowStock   = (int)$db->fetchColumn('SELECT COUNT(*) FROM products WHERE stock <= stock_minimum AND is_active = 1');
?>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-logo">
        <a href="<?= BASE_URL ?>/admin/dashboard.php">
            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= e(SITE_NAME) ?>" style="height:48px;width:auto;filter:brightness(0) invert(1)">
            <span class="logo-sub" style="display:block;margin-top:2px">Admin</span>
        </a>
        <button class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Fermer menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Navigation admin">
        <ul>
            <li>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link<?= adminNavActive('dashboard.php', $currentFile) ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-separator">Catalogue</li>
            <li>
                <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link<?= adminNavActive('products.php', $currentFile) ?>">
                    <i class="fas fa-box"></i>
                    <span>Produits</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/product-add.php" class="sidebar-link<?= adminNavActive('product-add.php', $currentFile) ?>">
                    <i class="fas fa-plus-circle"></i>
                    <span>Ajouter produit</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="sidebar-link<?= adminNavActive('categories.php', $currentFile) ?>">
                    <i class="fas fa-tags"></i>
                    <span>Catégories</span>
                </a>
            </li>
            <li class="nav-separator">Ventes</li>
            <li>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link<?= adminNavActive('orders.php', $currentFile) ?>">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Commandes</span>
                    <?php if ($newOrders > 0): ?>
                    <span class="nav-badge"><?= $newOrders ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/quotes.php" class="sidebar-link<?= adminNavActive('quotes.php', $currentFile) ?>">
                    <i class="fas fa-file-invoice"></i>
                    <span>Devis</span>
                    <?php if ($newQuotes > 0): ?>
                    <span class="nav-badge"><?= $newQuotes ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-separator">Clients & Stock</li>
            <li>
                <a href="<?= BASE_URL ?>/admin/customers.php" class="sidebar-link<?= adminNavActive('customers.php', $currentFile) ?>">
                    <i class="fas fa-users"></i>
                    <span>Clients</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/stock.php" class="sidebar-link<?= adminNavActive('stock.php', $currentFile) ?>">
                    <i class="fas fa-warehouse"></i>
                    <span>Stock</span>
                    <?php if ($lowStock > 0): ?>
                    <span class="nav-badge nav-badge-warning"><?= $lowStock ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="sidebar-link<?= adminNavActive('reviews.php', $currentFile) ?>">
                    <i class="fas fa-star"></i>
                    <span>Avis clients</span>
                </a>
            </li>
            <li class="nav-separator">Paramètres</li>
            <li>
                <a href="<?= BASE_URL ?>/admin/settings.php" class="sidebar-link<?= adminNavActive('settings.php', $currentFile) ?>">
                    <i class="fas fa-cog"></i>
                    <span>Paramètres</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/" class="sidebar-link" target="_blank">
                    <i class="fas fa-external-link-alt"></i>
                    <span>Voir le site</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/logout.php" class="sidebar-link sidebar-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
