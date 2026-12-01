/**
 * HA Stock & Destock — JavaScript Administration
 */
'use strict';

// ============================================================
// Auto data-label sur les tableaux (pour CSS cartes mobile)
// ============================================================
(function () {
    document.querySelectorAll('.admin-table:not(.compact)').forEach(table => {
        const headers = Array.from(table.querySelectorAll('thead th'))
                             .map(th => th.textContent.trim());
        if (!headers.length) return;

        table.querySelectorAll('tbody tr').forEach(row => {
            Array.from(row.querySelectorAll('td')).forEach((td, i) => {
                if (headers[i]) td.setAttribute('data-label', headers[i]);
            });
        });
    });
})();

// ============================================================
// Hamburger sidebar admin
// ============================================================
document.getElementById('hamburgerAdmin')?.addEventListener('click', () => {
    document.getElementById('adminSidebar')?.classList.toggle('open');
    document.getElementById('sidebarOverlay')?.classList.toggle('show');
});
document.getElementById('sidebarCloseBtn')?.addEventListener('click', () => {
    document.getElementById('adminSidebar')?.classList.remove('open');
    document.getElementById('sidebarOverlay')?.classList.remove('show');
});
document.getElementById('sidebarOverlay')?.addEventListener('click', () => {
    document.getElementById('adminSidebar')?.classList.remove('open');
    document.getElementById('sidebarOverlay')?.classList.remove('show');
});

// ============================================================
// Notifications dropdown
// ============================================================
document.getElementById('notifToggle')?.addEventListener('click', function (e) {
    e.stopPropagation();
    const dd = document.getElementById('notifDropdown');
    if (dd) dd.hidden = !dd.hidden;
});
document.addEventListener('click', () => {
    const dd = document.getElementById('notifDropdown');
    if (dd) dd.hidden = true;
});
