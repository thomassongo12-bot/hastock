<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/models/Customer.php';
require_once BASE_PATH . '/models/Order.php';

requireAdminAuth();

$customerModel = new Customer();
$orderModel    = new Order();
$db            = Database::getInstance();

// Suppression client
if (isPost() && postData('action') === 'delete') {
    $cid = (int) postData('customer_id');
    $db->query('DELETE FROM customers WHERE id = ?', [$cid]);
    setFlash('success', 'Client supprimé.');
    redirect('/admin/customers.php');
}

$viewId = (int) getData('view');
$search = sanitize(getData('search'));
$page   = max(1, (int) getData('page', 1));

if ($viewId) {
    $customer       = $customerModel->getById($viewId);
    $customerOrders = $customer ? $orderModel->getAll(['search' => $customer['email']], 50, 0) : [];
} else {
    $filters    = $search ? ['search' => $search] : [];
    $total      = $customerModel->count($filters);
    $pagination = paginate($total, ADMIN_ITEMS_PER_PAGE, $page);
    $customers  = $customerModel->getAll($filters, ADMIN_ITEMS_PER_PAGE, $pagination['offset']);
}

$pageTitle = 'Clients - Administration HA Stock';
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
        <?php if ($viewId && isset($customer)): ?>
        <div class="admin-page-header">
            <div><h1><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h1></div>
            <a href="<?= BASE_URL ?>/admin/customers.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
        <div class="admin-grid-2">
            <div class="admin-card">
                <div class="card-header"><h3>Informations client</h3></div>
                <div class="card-body">
                    <div class="detail-info-grid">
                        <div><strong>Nom :</strong> <?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></div>
                        <?php if ($customer['company']): ?><div><strong>Entreprise :</strong> <?= e($customer['company']) ?></div><?php endif; ?>
                        <div><strong>Email :</strong> <a href="mailto:<?= e($customer['email']) ?>"><?= e($customer['email']) ?></a></div>
                        <?php if ($customer['phone']): ?><div><strong>Tél :</strong> <?= e($customer['phone']) ?></div><?php endif; ?>
                        <div><strong>Pays :</strong> <?= e($customer['country'] ?? '-') ?></div>
                        <div><strong>Ville :</strong> <?= e($customer['city'] ?? '-') ?></div>
                        <div><strong>Commandes :</strong> <?= (int)$customer['total_orders'] ?></div>
                        <div><strong>Total dépensé :</strong> <?= formatPrice($customer['total_spent']) ?></div>
                        <div><strong>Inscrit le :</strong> <?= formatDate($customer['created_at']) ?></div>
                    </div>
                </div>
            </div>
            <div class="admin-card">
                <div class="card-header"><h3>Historique commandes</h3></div>
                <div class="card-body table-responsive">
                    <table class="admin-table compact">
                        <thead><tr><th>N° Commande</th><th>Date</th><th>Total</th><th>Statut</th></tr></thead>
                        <tbody>
                            <?php foreach ($customerOrders as $o): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= $o['id'] ?>"><?= e($o['order_number']) ?></a></td>
                                <td><?= formatDate($o['created_at']) ?></td>
                                <td><?= formatPrice($o['total']) ?></td>
                                <td><span class="status-badge <?= orderStatusClass($o['status']) ?>"><?= orderStatusLabel($o['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($customerOrders)): ?><tr><td colspan="4" class="text-center text-muted">Aucune commande</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php else: ?>
        <div class="admin-page-header">
            <div><h1>Clients</h1><p><?= number_format($total ?? 0) ?> client<?= ($total ?? 0) > 1 ? 's' : '' ?></p></div>
        </div>
        <?= renderFlash() ?>
        <div class="admin-card">
            <div class="card-body">
                <form method="GET" class="admin-filter-form">
                    <input type="search" name="search" placeholder="Nom, email, entreprise..." value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    <a href="<?= BASE_URL ?>/admin/customers.php" class="btn btn-ghost">Réinitialiser</a>
                </form>
            </div>
        </div>
        <div class="admin-card">
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Nom</th><th>Email</th><th>Entreprise</th><th>Pays</th><th>Commandes</th><th>Total dépensé</th><th>Inscrit le</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($customers ?? [] as $c): ?>
                        <tr>
                            <td><strong><?= e($c['first_name'] . ' ' . $c['last_name']) ?></strong></td>
                            <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></td>
                            <td><?= e($c['company'] ?? '-') ?></td>
                            <td><?= e($c['country'] ?? '-') ?></td>
                            <td><?= (int)$c['total_orders'] ?></td>
                            <td><strong><?= formatPrice($c['total_spent']) ?></strong></td>
                            <td><?= formatDate($c['created_at']) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/customers.php?view=<?= $c['id'] ?>" class="btn-icon" title="Voir"><i class="fas fa-eye"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce client ?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($customers)): ?><tr><td colspan="8" class="text-center text-muted">Aucun client.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($pagination) && $pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?php $bp = $_GET; unset($bp['page']); echo renderPagination($pagination, BASE_URL . '/admin/customers.php?' . http_build_query($bp)); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
