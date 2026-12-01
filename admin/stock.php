<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/models/Product.php';

requireAdminAuth();

$productModel = new Product();

// Ajuster le stock
if (isPost() && verifyCsrfToken()) {
    $productId = (int) postData('product_id');
    $newStock  = (int) postData('new_stock');
    if ($productId > 0 && $newStock >= 0) {
        $productModel->update($productId, ['stock' => $newStock]);
        setFlash('success', 'Stock mis à jour.');
    }
    redirect('/admin/stock.php');
}

$lowStockProducts = $productModel->getLowStock();
$allProducts      = $productModel->getAll(['active_only' => true], 0, 0);

$pageTitle = 'Gestion du Stock - Administration HA Stock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>
    <div class="admin-content">
        <div class="admin-page-header"><h1>Gestion du Stock</h1></div>
        <?= renderFlash() ?>

        <!-- Alertes -->
        <?php if (!empty($lowStockProducts)): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong><?= count($lowStockProducts) ?> produit<?= count($lowStockProducts) > 1 ? 's' : '' ?> nécessite<?= count($lowStockProducts) > 1 ? 'nt' : '' ?> un réapprovisionnement.</strong>
        </div>
        <div class="admin-card">
            <div class="card-header"><h3><i class="fas fa-exclamation-triangle text-warning"></i> Produits à réapprovisionner</h3></div>
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Produit</th><th>SKU</th><th>Stock actuel</th><th>Stock min.</th><th>Ajuster</th></tr></thead>
                    <tbody>
                        <?php foreach ($lowStockProducts as $p): ?>
                        <tr>
                            <td><strong><?= e(truncate($p['name'], 35)) ?></strong></td>
                            <td><code><?= e($p['sku']) ?></code></td>
                            <td><span class="stock-badge <?= $p['stock'] == 0 ? 'out' : 'low' ?>"><?= (int)$p['stock'] ?></span></td>
                            <td><?= (int)$p['stock_minimum'] ?></td>
                            <td>
                                <form method="POST" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <input type="number" name="new_stock" value="<?= (int)$p['stock'] ?>" min="0" class="inline-input" style="width:80px">
                                    <button type="submit" class="btn btn-sm btn-primary">Mettre à jour</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tous les produits -->
        <div class="admin-card">
            <div class="card-header"><h3>Tous les stocks</h3></div>
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Produit</th><th>Catégorie</th><th>Stock</th><th>Min.</th><th>Ajuster</th></tr></thead>
                    <tbody>
                        <?php foreach ($allProducts as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e(truncate($p['name'], 40)) ?></strong><br>
                                <small class="text-muted"><?= e($p['sku']) ?></small>
                            </td>
                            <td><?= e($p['category_name'] ?? '-') ?></td>
                            <td><span class="stock-badge <?= $p['stock'] == 0 ? 'out' : ($p['stock'] <= $p['stock_minimum'] ? 'low' : 'ok') ?>"><?= (int)$p['stock'] ?></span></td>
                            <td><?= (int)$p['stock_minimum'] ?></td>
                            <td>
                                <form method="POST" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <input type="number" name="new_stock" value="<?= (int)$p['stock'] ?>" min="0" class="inline-input" style="width:80px">
                                    <button type="submit" class="btn btn-sm btn-primary">OK</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
