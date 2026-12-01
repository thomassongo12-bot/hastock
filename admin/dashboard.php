<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';

requireAdminAuth();

$db = Database::getInstance();

// ---- Statistiques principales ----
$stats = [
    'total_revenue'   => (float)$db->fetchColumn('SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status="paid"'),
    'total_orders'    => (int)$db->fetchColumn('SELECT COUNT(*) FROM orders'),
    'pending_orders'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM orders WHERE status="new"'),
    'done_orders'     => (int)$db->fetchColumn('SELECT COUNT(*) FROM orders WHERE status="delivered"'),
    'total_products'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM products WHERE is_active=1'),
    'low_stock'       => (int)$db->fetchColumn('SELECT COUNT(*) FROM products WHERE stock<=stock_minimum AND is_active=1'),
    'total_customers' => (int)$db->fetchColumn('SELECT COUNT(*) FROM customers'),
    'total_quotes'    => (int)$db->fetchColumn('SELECT COUNT(*) FROM quotes'),
    'new_quotes'      => (int)$db->fetchColumn('SELECT COUNT(*) FROM quotes WHERE status="new"'),
];

// ---- Visites 30 derniers jours ----
$visits30 = [];
try {
    $visits30 = $db->fetchAll(
        'SELECT visit_date as date, SUM(visit_count) as visits
         FROM page_visits
         WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
         GROUP BY visit_date ORDER BY visit_date ASC'
    );
    $stats['total_visits_today'] = (int)$db->fetchColumn(
        'SELECT COALESCE(SUM(visit_count),0) FROM page_visits WHERE visit_date = CURDATE()'
    );
    $stats['total_visits_month'] = (int)$db->fetchColumn(
        'SELECT COALESCE(SUM(visit_count),0) FROM page_visits WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)'
    );
} catch (Exception $e) {
    $stats['total_visits_today'] = 0;
    $stats['total_visits_month'] = 0;
}

// ---- Dernières commandes ----
$recentOrders = $db->fetchAll('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8');

// ---- Derniers devis ----
$recentQuotes = $db->fetchAll('SELECT * FROM quotes ORDER BY created_at DESC LIMIT 5');

// ---- Produits les plus vendus ----
$topProducts = $db->fetchAll(
    'SELECT p.name, p.sku, p.price, COALESCE(SUM(oi.quantity),0) as sold
     FROM products p
     LEFT JOIN order_items oi ON oi.product_id = p.id
     GROUP BY p.id ORDER BY sold DESC LIMIT 5'
);

// ---- Produits stock bas ----
$lowStockProducts = $db->fetchAll(
    'SELECT p.*, c.name as category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.stock <= p.stock_minimum AND p.is_active = 1
     ORDER BY p.stock ASC LIMIT 5'
);

$pageTitle = 'Dashboard - Administration HA Stock & Destock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ===== DASHBOARD RESPONSIVE ===== */
.dash-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}
.dash-header h1 { margin: 0; font-size: clamp(1.3rem, 3vw, 1.75rem); }
.dash-header p  { margin: 0; color: var(--text-muted); font-size: 0.875rem; }
.dash-date { font-size: 0.8rem; color: var(--text-muted); background: var(--light); padding: 0.4rem 0.9rem; border-radius: 20px; white-space: nowrap; }

/* Stats grid — 3 cols par défaut, adaptatif */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.stat-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: box-shadow 0.2s, transform 0.2s;
    min-width: 0;
}
.stat-card:hover { box-shadow: var(--shadow); transform: translateY(-2px); }
.stat-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.stat-body { min-width: 0; }
.stat-label { display: block; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); margin-bottom: 0.2rem; }
.stat-value { display: block; font-size: 1.5rem; font-weight: 800; color: var(--text); line-height: 1.1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.stat-sub   { display: block; font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem; }

.stat-revenue .stat-icon { background: rgba(26,107,58,0.12); color: var(--primary); }
.stat-orders  .stat-icon { background: rgba(59,130,246,0.12); color: #3b82f6; }
.stat-products.stat-icon { background: rgba(245,158,11,0.12); color: #f59e0b; }
.stat-customers .stat-icon{ background: rgba(139,92,246,0.12); color: #8b5cf6; }
.stat-quotes  .stat-icon  { background: rgba(236,72,153,0.12); color: #ec4899; }
.stat-done    .stat-icon  { background: rgba(34,197,94,0.12); color: #22c55e; }
.stat-visits-day .stat-icon { background: rgba(201,162,39,0.15); color: var(--secondary); }
.stat-visits-month .stat-icon { background: rgba(14,165,233,0.12); color: #0ea5e9; }

/* Dashboard 2 colonnes + pleine largeur */
.dash-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}
.dash-full { margin-bottom: 1.25rem; }

/* Graphique visiteurs */
.visitors-chart-wrap {
    position: relative;
    width: 100%;
    overflow: hidden;
}
#visitorsChart { display: block; width: 100% !important; }

.chart-legend {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid var(--border);
}
.chart-legend-item { display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; color: var(--text-muted); }
.chart-legend-dot  { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

/* Responsive */
@media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(4, 1fr); }
}
@media (max-width: 860px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .dash-grid-2 { grid-template-columns: 1fr; }
}
@media (max-width: 500px) {
    .stats-grid { grid-template-columns: 1fr 1fr; gap: 0.6rem; }
    .stat-card  { padding: 0.8rem; gap: 0.6rem; }
    .stat-value { font-size: 1.2rem; }
    .dash-header { flex-direction: column; align-items: flex-start; }
}
</style>
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>

<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>

    <div class="admin-content">

        <!-- En-tête dashboard -->
        <div class="dash-header">
            <div>
                <h1>Dashboard</h1>
                <p>Bienvenue, <?= e($_SESSION['admin_name']) ?>. Vue d'ensemble de votre boutique.</p>
            </div>
            <span class="dash-date"><i class="fas fa-calendar-alt"></i> <?= date('l d F Y') ?></span>
        </div>

        <?= renderFlash() ?>

        <!-- Alertes -->
        <?php if ($stats['low_stock'] > 0): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong><?= $stats['low_stock'] ?> produit<?= $stats['low_stock'] > 1 ? 's' : '' ?> en stock faible.</strong>
            <a href="<?= BASE_URL ?>/admin/stock.php" class="alert-link">Voir le stock</a>
        </div>
        <?php endif; ?>
        <?php if ($stats['pending_orders'] > 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-shopping-bag"></i>
            <strong><?= $stats['pending_orders'] ?> commande<?= $stats['pending_orders'] > 1 ? 's' : '' ?></strong> en attente.
            <a href="<?= BASE_URL ?>/admin/orders.php?status=new" class="alert-link">Traiter maintenant</a>
        </div>
        <?php endif; ?>

        <!-- ======= STATS CARDS ======= -->
        <div class="stats-grid">
            <div class="stat-card stat-revenue">
                <div class="stat-icon"><i class="fas fa-euro-sign"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Chiffre d'affaires</span>
                    <span class="stat-value"><?= formatPrice($stats['total_revenue']) ?></span>
                    <span class="stat-sub">Paiements confirmés</span>
                </div>
            </div>
            <div class="stat-card stat-orders">
                <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Commandes</span>
                    <span class="stat-value"><?= number_format($stats['total_orders']) ?></span>
                    <span class="stat-sub"><?= $stats['pending_orders'] ?> en attente</span>
                </div>
            </div>
            <div class="stat-card stat-products">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Produits actifs</span>
                    <span class="stat-value"><?= $stats['total_products'] ?></span>
                    <span class="stat-sub"><?= $stats['low_stock'] ?> stock<?= $stats['low_stock'] > 1 ? 's' : '' ?> faible<?= $stats['low_stock'] > 1 ? 's' : '' ?></span>
                </div>
            </div>
            <div class="stat-card stat-customers">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Clients</span>
                    <span class="stat-value"><?= $stats['total_customers'] ?></span>
                    <span class="stat-sub">Enregistrés</span>
                </div>
            </div>
            <div class="stat-card stat-visits-day">
                <div class="stat-icon"><i class="fas fa-eye"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Visites aujourd'hui</span>
                    <span class="stat-value"><?= number_format($stats['total_visits_today']) ?></span>
                    <span class="stat-sub">Visiteurs uniques/jour</span>
                </div>
            </div>
            <div class="stat-card stat-visits-month">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-body">
                    <span class="stat-label">Visites 30 jours</span>
                    <span class="stat-value"><?= number_format($stats['total_visits_month']) ?></span>
                    <span class="stat-sub">Ce mois-ci</span>
                </div>
            </div>
        </div>

        <!-- ======= GRAPHIQUE VISITEURS + PRODUITS POPULAIRES ======= -->
        <div class="dash-grid-2">

            <!-- Graphique visiteurs -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-users" style="color:var(--primary)"></i> Visiteurs — 30 derniers jours</h3>
                </div>
                <div class="card-body">
                    <div class="visitors-chart-wrap">
                        <canvas id="visitorsChart" height="200"></canvas>
                    </div>
                    <div class="chart-legend">
                        <div class="chart-legend-item">
                            <span class="chart-legend-dot" style="background:var(--primary)"></span>
                            Visiteurs / jour
                        </div>
                        <div class="chart-legend-item" style="margin-left:auto">
                            Total : <strong style="margin-left:4px"><?= number_format($stats['total_visits_month']) ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produits populaires -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-fire" style="color:#f59e0b"></i> Produits populaires</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="admin-table compact">
                            <thead>
                                <tr><th>Produit</th><th>SKU</th><th>Vendus</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topProducts as $p): ?>
                                <tr>
                                    <td><?= e(truncate($p['name'], 32)) ?></td>
                                    <td><code><?= e($p['sku']) ?></code></td>
                                    <td><strong><?= (int)$p['sold'] ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($topProducts)): ?>
                                <tr><td colspan="3" class="text-center text-muted">Aucune donnée</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======= DERNIÈRES COMMANDES ======= -->
        <div class="admin-card dash-full">
            <div class="card-header">
                <h3><i class="fas fa-shopping-bag"></i> Dernières commandes</h3>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn-sm-link">Voir tout</a>
            </div>
            <div class="card-body table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N° Commande</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Paiement</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                            <td><?= formatDate($order['created_at']) ?></td>
                            <td><strong><?= formatPrice($order['total']) ?></strong></td>
                            <td><span class="payment-status <?= e($order['payment_status']) ?>"><?= e(ucfirst($order['payment_status'])) ?></span></td>
                            <td><span class="status-badge <?= orderStatusClass($order['status']) ?>"><?= orderStatusLabel($order['status']) ?></span></td>
                            <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$order['id'] ?>" class="btn-icon" title="Voir"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Aucune commande</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ======= ALERTES STOCK + DEVIS RÉCENTS ======= -->
        <div class="dash-grid-2">
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle text-warning"></i> Alertes stock</h3>
                    <a href="<?= BASE_URL ?>/admin/stock.php" class="btn-sm-link">Gérer</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($lowStockProducts)): ?>
                    <div class="table-responsive">
                        <table class="admin-table compact">
                            <thead><tr><th>Produit</th><th>Stock</th><th>Min.</th></tr></thead>
                            <tbody>
                                <?php foreach ($lowStockProducts as $p): ?>
                                <tr>
                                    <td><?= e(truncate($p['name'], 28)) ?></td>
                                    <td><span class="stock-badge <?= $p['stock'] == 0 ? 'out' : 'low' ?>"><?= (int)$p['stock'] ?></span></td>
                                    <td><?= (int)$p['stock_minimum'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-success text-center" style="padding:1rem 0"><i class="fas fa-check-circle"></i> Tous les stocks sont suffisants.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-file-invoice"></i> Derniers devis</h3>
                    <a href="<?= BASE_URL ?>/admin/quotes.php" class="btn-sm-link">Voir tout</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentQuotes)): ?>
                    <div class="table-responsive">
                        <table class="admin-table compact">
                            <thead><tr><th>N° Devis</th><th>Demandeur</th><th>Statut</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentQuotes as $q): ?>
                                <tr>
                                    <td><a href="<?= BASE_URL ?>/admin/quotes.php?view=<?= (int)$q['id'] ?>"><?= e($q['quote_number']) ?></a></td>
                                    <td><?= e($q['first_name'] . ' ' . $q['last_name']) ?></td>
                                    <td><span class="status-badge status-<?= e($q['status']) ?>"><?= quoteStatusLabel($q['status']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted text-center" style="padding:1rem 0">Aucun devis</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div><!-- /admin-content -->
</div><!-- /admin-main -->

<script>
// ===== GRAPHIQUE VISITEURS (courbe lissée) =====
(function() {
    const canvas = document.getElementById('visitorsChart');
    if (!canvas) return;

    // Données PHP → JS
    const rawData = <?= json_encode(array_values($visits30)) ?>;

    // Générer les 30 derniers jours (axe X complet même si pas de données)
    const days = [];
    for (let i = 29; i >= 0; i--) {
        const d = new Date();
        d.setDate(d.getDate() - i);
        days.push(d.toISOString().slice(0, 10));
    }

    // Mapper les données sur les jours
    const dataMap = {};
    rawData.forEach(r => { dataMap[r.date] = parseInt(r.visits) || 0; });
    const values = days.map(d => dataMap[d] || 0);
    const maxVal = Math.max(...values, 1);

    // Labels affichés (tous les 5 jours)
    const labels = days.map((d, i) => {
        if (i % 5 === 0 || i === 29) {
            const dt = new Date(d);
            return dt.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
        }
        return '';
    });

    // Dessin
    function draw() {
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.parentElement.getBoundingClientRect();
        const W = rect.width || 500;
        const H = 200;

        canvas.width  = W * dpr;
        canvas.height = H * dpr;
        canvas.style.width  = W + 'px';
        canvas.style.height = H + 'px';

        const ctx = canvas.getContext('2d');
        ctx.scale(dpr, dpr);

        const padL = 42, padR = 12, padT = 16, padB = 36;
        const chartW = W - padL - padR;
        const chartH = H - padT - padB;

        ctx.clearRect(0, 0, W, H);

        // Fond
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(0, 0, W, H);

        // Grilles horizontales
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        for (let i = 0; i <= 4; i++) {
            const y = padT + chartH * i / 4;
            ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(padL + chartW, y); ctx.stroke();
            ctx.fillStyle = '#94a3b8';
            ctx.font = `${10 * dpr / dpr}px Inter, sans-serif`;
            ctx.textAlign = 'right';
            const val = Math.round(maxVal * (1 - i / 4));
            ctx.fillText(val, padL - 6, y + 4);
        }

        // Labels axe X
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px Inter, sans-serif';
        ctx.textAlign = 'center';
        values.forEach((_, i) => {
            if (!labels[i]) return;
            const x = padL + (i / (values.length - 1)) * chartW;
            ctx.fillText(labels[i], x, H - padB + 14);
        });

        // Aire dégradée sous la courbe
        const getX = i => padL + (i / (values.length - 1)) * chartW;
        const getY = v => padT + chartH * (1 - v / maxVal);

        const grad = ctx.createLinearGradient(0, padT, 0, padT + chartH);
        grad.addColorStop(0,   'rgba(26,107,58,0.25)');
        grad.addColorStop(1,   'rgba(26,107,58,0)');

        ctx.beginPath();
        ctx.moveTo(getX(0), padT + chartH);
        ctx.lineTo(getX(0), getY(values[0]));
        for (let i = 1; i < values.length; i++) {
            const x0 = getX(i - 1), y0 = getY(values[i - 1]);
            const x1 = getX(i),     y1 = getY(values[i]);
            const cpx = (x0 + x1) / 2;
            ctx.bezierCurveTo(cpx, y0, cpx, y1, x1, y1);
        }
        ctx.lineTo(getX(values.length - 1), padT + chartH);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        // Courbe principale
        ctx.beginPath();
        ctx.moveTo(getX(0), getY(values[0]));
        for (let i = 1; i < values.length; i++) {
            const x0 = getX(i - 1), y0 = getY(values[i - 1]);
            const x1 = getX(i),     y1 = getY(values[i]);
            const cpx = (x0 + x1) / 2;
            ctx.bezierCurveTo(cpx, y0, cpx, y1, x1, y1);
        }
        ctx.strokeStyle = '#1a6b3a';
        ctx.lineWidth = 2.5;
        ctx.lineJoin = 'round';
        ctx.stroke();

        // Points sur valeurs > 0
        values.forEach((v, i) => {
            if (v === 0) return;
            const x = getX(i), y = getY(v);
            ctx.beginPath();
            ctx.arc(x, y, 4, 0, Math.PI * 2);
            ctx.fillStyle = '#1a6b3a';
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
        });

        // Message si aucune donnée
        if (maxVal === 1 && values.every(v => v === 0)) {
            ctx.fillStyle = '#94a3b8';
            ctx.font = '13px Inter, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Aucune visite enregistrée pour le moment', W / 2, H / 2);
        }
    }

    draw();
    window.addEventListener('resize', draw);
})();
</script>

</body>
</html>
