<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/models/Quote.php';

requireAdminAuth();
$quoteModel = new Quote();

if (isPost()) {
    if (!verifyCsrfToken()) { setFlash('error', 'Token invalide.'); redirect('/admin/quotes.php'); }
    $action  = postData('action');
    $quoteId = (int) postData('quote_id');

    if ($action === 'update_status') {
        $status   = sanitize(postData('status'));
        $response = sanitize(postData('admin_response'));
        $quoteModel->updateStatus($quoteId, $status, $response ?: null);
        setFlash('success', 'Devis mis à jour.');
    } elseif ($action === 'delete') {
        $db = Database::getInstance();
        $db->query('DELETE FROM quote_items WHERE quote_id = ?', [$quoteId]);
        $db->query('DELETE FROM quotes      WHERE id = ?',       [$quoteId]);
        setFlash('success', 'Devis supprimé.');
        redirect('/admin/quotes.php');
    }
    redirect('/admin/quotes.php' . ($quoteId && $action !== 'delete' ? '?view='.$quoteId : ''));
}

$viewId = (int) getData('view');
$status = sanitize(getData('status'));
$page   = max(1, (int) getData('page', 1));

if ($viewId) {
    $quote = $quoteModel->getById($viewId);
} else {
    $filters    = $status ? ['status' => $status] : [];
    $total      = $quoteModel->count($filters);
    $pagination = paginate($total, ADMIN_ITEMS_PER_PAGE, $page);
    $quotes     = $quoteModel->getAll($filters, ADMIN_ITEMS_PER_PAGE, $pagination['offset']);
}

$pageTitle = 'Devis - Administration HA Stock';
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
        <?php if ($viewId && isset($quote)): ?>
        <div class="admin-page-header">
            <div><h1>Devis <?= e($quote['quote_number']) ?></h1></div>
            <a href="<?= BASE_URL ?>/admin/quotes.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
        <?= renderFlash() ?>
        <div class="admin-grid-2">
            <div class="admin-card">
                <div class="card-header"><h3>Demande</h3></div>
                <div class="card-body">
                    <div class="detail-info-grid">
                        <div><strong>Contact :</strong> <?= e($quote['first_name'] . ' ' . $quote['last_name']) ?></div>
                        <?php if ($quote['company']): ?><div><strong>Entreprise :</strong> <?= e($quote['company']) ?></div><?php endif; ?>
                        <div><strong>Email :</strong> <a href="mailto:<?= e($quote['email']) ?>"><?= e($quote['email']) ?></a></div>
                        <?php if ($quote['phone']): ?><div><strong>Tél :</strong> <?= e($quote['phone']) ?></div><?php endif; ?>
                        <?php if ($quote['country']): ?><div><strong>Pays :</strong> <?= e($quote['country']) ?></div><?php endif; ?>
                        <div><strong>Produit :</strong> <?= e($quote['product_name'] ?? '-') ?></div>
                        <div><strong>Quantité :</strong> <?= e($quote['quantity'] ?? '-') ?></div>
                        <div><strong>Date :</strong> <?= formatDateTime($quote['created_at']) ?></div>
                        <?php if ($quote['message']): ?>
                        <div class="full-width"><strong>Message :</strong><br><?= nl2br(e($quote['message'])) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="admin-card">
                <div class="card-header"><h3>Réponse & Statut</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="quote_id" value="<?= $quote['id'] ?>">
                        <div class="form-group">
                            <label>Statut</label>
                            <select name="status">
                                <?php foreach (['new'=>'Nouveau','processing'=>'En cours','sent'=>'Devis envoyé','accepted'=>'Accepté','refused'=>'Refusé'] as $val => $lbl): ?>
                                <option value="<?= $val ?>" <?= $quote['status'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Réponse admin</label>
                            <textarea name="admin_response" rows="6" placeholder="Votre réponse au client..."><?= e($quote['admin_response'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Enregistrer</button>
                    </form>
                </div>
            </div>
        </div>

        <?php else: ?>
        <div class="admin-page-header">
            <div><h1>Demandes de Devis</h1></div>
        </div>
        <?= renderFlash() ?>
        <div class="admin-card">
            <div class="card-body">
                <div class="status-filter-tabs">
                    <?php foreach (['' => 'Tous', 'new' => 'Nouveaux', 'processing' => 'En cours', 'sent' => 'Envoyés', 'accepted' => 'Acceptés', 'refused' => 'Refusés'] as $v => $l): ?>
                    <a href="<?= BASE_URL ?>/admin/quotes.php?status=<?= urlencode($v) ?>" class="status-tab<?= $status === $v ? ' active' : '' ?>"><?= $l ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="admin-card">
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead><tr><th>N° Devis</th><th>Contact</th><th>Produit</th><th>Qté</th><th>Date</th><th>Statut</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($quotes ?? [] as $q): ?>
                        <tr>
                            <td><strong><?= e($q['quote_number']) ?></strong></td>
                            <td><?= e($q['first_name'] . ' ' . $q['last_name']) ?><?php if ($q['company']): ?><br><small><?= e($q['company']) ?></small><?php endif; ?></td>
                            <td><?= e(truncate($q['product_name'] ?? '-', 30)) ?></td>
                            <td><?= e($q['quantity'] ?? '-') ?></td>
                            <td><?= formatDate($q['created_at']) ?></td>
                            <td><span class="status-badge status-<?= e($q['status']) ?>"><?= quoteStatusLabel($q['status']) ?></span></td>
                            <td><a href="<?= BASE_URL ?>/admin/quotes.php?view=<?= $q['id'] ?>" class="btn-icon"><i class="fas fa-eye"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce devis ?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="quote_id" value="<?= $q['id'] ?>">
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($quotes)): ?><tr><td colspan="7" class="text-center text-muted">Aucun devis.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
