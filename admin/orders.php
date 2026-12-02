<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/models/Order.php';

requireAdminAuth();

$orderModel = new Order();

// POST: mise à jour du statut
if (isPost()) {
    $action  = postData('action');
    $orderId = (int) postData('order_id');

    if ($action === 'update_status') {
        $status = sanitize(postData('status'));
        $orderModel->updateStatus($orderId, $status);
        setFlash('success', 'Statut de la commande mis à jour.');
    } elseif ($action === 'update_payment') {
        $status = sanitize(postData('payment_status'));
        $orderModel->updatePaymentStatus($orderId, $status);
        setFlash('success', 'Statut de paiement mis à jour.');
    } elseif ($action === 'delete') {
        $db = Database::getInstance();
        $db->query('DELETE FROM order_items WHERE order_id = ?', [$orderId]);
        $db->query('DELETE FROM payments   WHERE order_id = ?', [$orderId]);
        $db->query('DELETE FROM orders     WHERE id = ?',       [$orderId]);
        setFlash('success', 'Commande supprimée.');
        redirect('/admin/orders.php');
    }
    redirect('/admin/orders.php');
}

// Détail d'une commande
$viewId = (int) getData('view');
$viewOrder = null;
$orderItems = [];
if ($viewId) {
    $viewOrder  = $orderModel->getById($viewId);
    $orderItems = $orderModel->getItems($viewId);
}

// Listing
$search   = sanitize(getData('search'));
$status   = sanitize(getData('status'));
$page     = max(1, (int) getData('page', 1));
$perPage  = ORDERS_PER_PAGE;

$filters = [];
if ($search) $filters['search'] = $search;
if ($status) $filters['status'] = $status;

$total      = $orderModel->count($filters);
$pagination = paginate($total, $perPage, $page);
$orders     = $orderModel->getAll($filters, $perPage, $pagination['offset']);

$pageTitle = 'Commandes - Administration HA Stock';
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
        <?php if ($viewOrder): ?>
        <!-- ======= DÉTAIL COMMANDE ======= -->
        <div class="admin-page-header">
            <div><h1>Commande <?= e($viewOrder['order_number']) ?></h1></div>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
        <?= renderFlash() ?>
        <div class="order-detail-grid">
            <div>
                <div class="admin-card">
                    <div class="card-header"><h3>Articles commandés</h3></div>
                    <div class="card-body table-responsive">
                        <table class="admin-table">
                            <thead><tr><th>Produit</th><th>SKU</th><th>Qté</th><th>Prix unitaire</th><th>Total</th></tr></thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td><?= e($item['product_name']) ?></td>
                                    <td><code><?= e($item['product_sku'] ?? '-') ?></code></td>
                                    <td><?= (int)$item['quantity'] ?></td>
                                    <td><?= formatPrice($item['unit_price']) ?></td>
                                    <td><strong><?= formatPrice($item['total_price']) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="admin-card">
                    <div class="card-header"><h3>Informations client</h3></div>
                    <div class="card-body">
                        <div class="detail-info-grid">
                            <div><strong>Nom :</strong> <?= e($viewOrder['first_name'] . ' ' . $viewOrder['last_name']) ?></div>
                            <?php if ($viewOrder['company']): ?><div><strong>Entreprise :</strong> <?= e($viewOrder['company']) ?></div><?php endif; ?>
                            <div><strong>Email :</strong> <a href="mailto:<?= e($viewOrder['email']) ?>"><?= e($viewOrder['email']) ?></a></div>
                            <?php if ($viewOrder['phone']): ?><div><strong>Tél :</strong> <?= e($viewOrder['phone']) ?></div><?php endif; ?>
                            <div><strong>Pays :</strong> <?= e($viewOrder['country']) ?></div>
                            <div><strong>Ville :</strong> <?= e($viewOrder['city']) ?></div>
                            <div><strong>Adresse :</strong> <?= e($viewOrder['address']) ?></div>
                            <?php if ($viewOrder['postal_code']): ?><div><strong>Code postal :</strong> <?= e($viewOrder['postal_code']) ?></div><?php endif; ?>
                            <?php if ($viewOrder['notes']): ?><div class="full-width"><strong>Notes :</strong> <?= e($viewOrder['notes']) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <div class="admin-card">
                    <div class="card-header"><h3>Récapitulatif</h3></div>
                    <div class="card-body">
                        <div class="order-summary-lines">
                            <div class="sum-line"><span>Sous-total</span><span><?= formatPrice($viewOrder['subtotal']) ?></span></div>
                            <div class="sum-line"><span>Livraison</span><span><?= formatPrice($viewOrder['shipping_cost']) ?></span></div>
                            <div class="sum-line sum-total"><span>Total</span><span><?= formatPrice($viewOrder['total']) ?></span></div>
                        </div>
                        <p class="text-muted"><small>Date : <?= formatDateTime($viewOrder['created_at']) ?></small></p>
                    </div>
                </div>
                <div class="admin-card">
                    <div class="card-header"><h3>Mettre à jour le statut</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                            <div class="form-group">
                                <label>Statut commande</label>
                                <select name="status">
                                    <?php foreach (['new','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $viewOrder['status'] === $s ? 'selected' : '' ?>><?= orderStatusLabel($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full">Mettre à jour le statut</button>
                        </form>
                        <form method="POST" style="margin-top:1rem">
                            <input type="hidden" name="action" value="update_payment">
                            <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                            <div class="form-group">
                                <label>Statut paiement</label>
                                <select name="payment_status">
                                    <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $viewOrder['payment_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-outline btn-full">Mettre à jour le paiement</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- ======= LISTE COMMANDES ======= -->
        <div class="admin-page-header">
            <div><h1>Commandes</h1><p><?= number_format($total) ?> commande<?= $total > 1 ? 's' : '' ?></p></div>
        </div>
        <?= renderFlash() ?>

        <!-- Filtres statuts -->
        <div class="admin-card">
            <div class="card-body">
                <div class="status-filter-tabs">
                    <?php
                    $statusTabs = ['' => 'Toutes', 'new' => 'Nouvelles', 'confirmed' => 'Confirmées', 'processing' => 'En préparation', 'shipped' => 'Expédiées', 'delivered' => 'Livrées', 'cancelled' => 'Annulées'];
                    foreach ($statusTabs as $val => $label):
                    ?>
                    <a href="<?= BASE_URL ?>/admin/orders.php?status=<?= urlencode($val) ?><?= $search ? '&search='.urlencode($search) : '' ?>"
                       class="status-tab<?= $status === $val ? ' active' : '' ?>">
                        <?= e($label) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <form method="GET" class="admin-filter-form">
                    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
                    <input type="search" name="search" placeholder="N° commande, email, nom..." value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-ghost">Réinitialiser</a>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N° Commande</th>
                            <th>Client</th>
                            <th>Pays</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Paiement</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td>
                                <?= e($order['first_name'] . ' ' . $order['last_name']) ?>
                                <?php if ($order['company']): ?><br><small class="text-muted"><?= e($order['company']) ?></small><?php endif; ?>
                            </td>
                            <td><?= e($order['country']) ?></td>
                            <td><?= formatDate($order['created_at']) ?></td>
                            <td><strong><?= formatPrice($order['total']) ?></strong></td>
                            <td><span class="payment-status <?= e($order['payment_status']) ?>"><?= ucfirst($order['payment_status']) ?></span></td>
                            <td><span class="status-badge <?= orderStatusClass($order['status']) ?>"><?= orderStatusLabel($order['status']) ?></span></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/orders.php?view=<?= $order['id'] ?>" class="btn-icon" title="Détails"><i class="fas fa-eye"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer la commande <?= e($order['order_number']) ?> ? Cette action est irréversible.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="8" class="text-center text-muted">Aucune commande.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?php
                $bp = $_GET; unset($bp['page']);
                echo renderPagination($pagination, BASE_URL . '/admin/orders.php?' . http_build_query($bp));
                ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
