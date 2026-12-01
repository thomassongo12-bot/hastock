<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/models/Product.php';

requireAdminAuth();

$productModel = new Product();
$db = Database::getInstance();

// Actions POST
if (isPost()) {
    $action = postData('action');

    if ($action === 'delete') {
        $id = (int) postData('product_id');
        $product = $productModel->getById($id);
        if ($product) {
            // Supprimer l'image principale
            if ($product['main_image']) deleteImage($product['main_image'], 'products');
            $productModel->delete($id);
            setFlash('success', 'Produit supprimé avec succès.');
        }
    } elseif ($action === 'toggle_status') {
        $id = (int) postData('product_id');
        $productModel->toggleStatus($id);
        setFlash('success', 'Statut du produit mis à jour.');
    }
    redirect('/admin/products.php');
}

// Filtres
$search  = sanitize(getData('search'));
$catId   = (int) getData('category_id');
$page    = max(1, (int) getData('page', 1));
$perPage = ADMIN_ITEMS_PER_PAGE;

$filters = [];
if ($search) $filters['search'] = $search;
if ($catId)  $filters['category_id'] = $catId;

$total      = $productModel->count($filters);
$pagination = paginate($total, $perPage, $page);
$products   = $productModel->getAll($filters, $perPage, $pagination['offset']);
$categories = $db->fetchAll('SELECT id, name FROM categories WHERE is_active=1 ORDER BY name');

$pageTitle = 'Produits - Administration HA Stock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        <div class="admin-page-header">
            <div>
                <h1>Produits</h1>
                <p><?= number_format($total) ?> produit<?= $total > 1 ? 's' : '' ?> au total</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/product-add.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter un produit
            </a>
        </div>

        <?= renderFlash() ?>

        <!-- Filtres -->
        <div class="admin-card">
            <div class="card-body">
                <form method="GET" class="admin-filter-form">
                    <input type="search" name="search" placeholder="Rechercher nom, SKU..." value="<?= e($search) ?>">
                    <select name="category_id">
                        <option value="">Toutes catégories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $catId == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filtrer</button>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-ghost">Réinitialiser</a>
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="admin-card">
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Produit</th>
                            <th>SKU</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Stock</th>
                            <th>Vedette</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= e(getProductImageUrl($p['main_image'])) ?>" 
                                     alt="<?= e($p['name']) ?>"
                                     class="table-product-img"
                                     onerror="this.src='<?= BASE_URL ?>/assets/images/no-image.jpg'">
                            </td>
                            <td>
                                <strong><?= e(truncate($p['name'], 40)) ?></strong>
                            </td>
                            <td><code><?= e($p['sku']) ?></code></td>
                            <td><?= e($p['category_name'] ?? '-') ?></td>
                            <td>
                                <strong><?= formatPrice($p['price']) ?></strong>
                                <?php if ($p['old_price']): ?>
                                <span class="text-muted text-sm"><del><?= formatPrice($p['old_price']) ?></del></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="stock-badge <?= $p['stock'] == 0 ? 'out' : ($p['stock'] <= $p['stock_minimum'] ? 'low' : 'ok') ?>">
                                    <?= (int)$p['stock'] ?>
                                </span>
                            </td>
                            <td>
                                <?= $p['is_featured'] ? '<i class="fas fa-star text-warning" title="Vedette"></i>' : '<i class="far fa-star text-muted"></i>' ?>
                            </td>
                            <td>
                                <span class="status-dot <?= $p['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $p['is_active'] ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= BASE_URL ?>/product/<?= e($p['slug']) ?>" target="_blank" 
                                   class="btn-icon" title="Voir sur le site"><i class="fas fa-external-link-alt"></i></a>
                                <a href="<?= BASE_URL ?>/admin/product-edit.php?id=<?= $p['id'] ?>" 
                                   class="btn-icon" title="Modifier"><i class="fas fa-edit"></i></a>
                                <form method="POST" style="display:inline" 
                                      onsubmit="return confirm('Changer le statut de ce produit ?')">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-icon" title="Activer/Désactiver">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </form>
                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('Supprimer définitivement ce produit ?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($products)): ?>
                        <tr><td colspan="9" class="text-center text-muted">Aucun produit trouvé.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?php
                $baseParams = $_GET; unset($baseParams['page']);
                $paginationUrl = BASE_URL . '/admin/products.php?' . http_build_query($baseParams);
                echo renderPagination($pagination, $paginationUrl);
                ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
