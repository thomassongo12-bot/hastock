<?php
$db = Database::getInstance();
$newOrders = (int)$db->fetchColumn('SELECT COUNT(*) FROM orders WHERE status = "new"');
$newQuotes = (int)$db->fetchColumn('SELECT COUNT(*) FROM quotes WHERE status = "new"');
$notifications = $newOrders + $newQuotes;
?>
<header class="admin-topbar">
    <div class="topbar-left">
        <button class="hamburger-admin" id="hamburgerAdmin" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <div class="admin-search">
            <i class="fas fa-search"></i>
            <input type="search" placeholder="Recherche rapide..." aria-label="Recherche">
        </div>
    </div>
    <div class="topbar-right">
        <!-- Notifications -->
        <div class="topbar-notifications" id="notifToggle">
            <button class="topbar-btn" aria-label="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($notifications > 0): ?>
                <span class="topbar-badge"><?= $notifications ?></span>
                <?php endif; ?>
            </button>
            <div class="notifications-dropdown" id="notifDropdown" hidden>
                <div class="notif-header"><strong>Notifications</strong></div>
                <?php if ($newOrders > 0): ?>
                <a href="<?= BASE_URL ?>/admin/orders.php?status=new" class="notif-item">
                    <i class="fas fa-shopping-bag notif-icon new"></i>
                    <div>
                        <strong><?= $newOrders ?> nouvelle<?= $newOrders > 1 ? 's' : '' ?> commande<?= $newOrders > 1 ? 's' : '' ?></strong>
                        <span>En attente de traitement</span>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($newQuotes > 0): ?>
                <a href="<?= BASE_URL ?>/admin/quotes.php?status=new" class="notif-item">
                    <i class="fas fa-file-invoice notif-icon quote"></i>
                    <div>
                        <strong><?= $newQuotes ?> nouvelle<?= $newQuotes > 1 ? 's' : '' ?> demande<?= $newQuotes > 1 ? 's' : '' ?> de devis</strong>
                        <span>À traiter</span>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($notifications === 0): ?>
                <div class="notif-empty">Aucune nouvelle notification</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profil -->
        <div class="topbar-profile">
            <div class="admin-avatar"><?= mb_strtoupper(mb_substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?></div>
            <div class="admin-profile-info">
                <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong>
                <span><?= e($_SESSION['admin_role'] ?? 'admin') ?></span>
            </div>
        </div>
    </div>
</header>

<script>
// Auto data-label pour tableaux → cartes mobile
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.admin-table:not(.compact)').forEach(table => {
        const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
        if (!headers.length) return;
        table.querySelectorAll('tbody tr').forEach(row => {
            Array.from(row.querySelectorAll('td')).forEach((td, i) => {
                if (headers[i]) td.setAttribute('data-label', headers[i]);
            });
        });
    });
});
document.getElementById('hamburgerAdmin')?.addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
});
document.getElementById('sidebarCloseBtn')?.addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
});
document.getElementById('sidebarOverlay')?.addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
});
document.getElementById('notifToggle')?.addEventListener('click', function(e) {
    e.stopPropagation();
    const dd = document.getElementById('notifDropdown');
    dd.hidden = !dd.hidden;
});
document.addEventListener('click', () => {
    const dd = document.getElementById('notifDropdown');
    if (dd) dd.hidden = true;
});
</script>
