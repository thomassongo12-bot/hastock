/**
 * HA Stock & Destock - JavaScript principal
 */

'use strict';

// ============================================================
// COUNTER ANIMATION — stats hero
// ============================================================
(function () {
    const counters = document.querySelectorAll('.counter[data-target]');
    if (!counters.length) return;

    const DURATION = 1800; // ms
    const SUFFIX   = '+';

    function animateCounter(el) {
        const target = parseInt(el.dataset.target, 10);
        const start  = performance.now();

        function easeOut(t) {
            return 1 - Math.pow(1 - t, 3); // ease-out cubic
        }

        function update(now) {
            const elapsed  = now - start;
            const progress = Math.min(elapsed / DURATION, 1);
            const value    = Math.round(easeOut(progress) * target);
            el.textContent = value.toLocaleString('fr-FR') + SUFFIX;
            if (progress < 1) requestAnimationFrame(update);
            else el.textContent = target.toLocaleString('fr-FR') + SUFFIX;
        }
        requestAnimationFrame(update);
    }

    // Déclencher quand le hero est visible (IntersectionObserver)
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    counters.forEach(animateCounter);
                    observer.disconnect();
                }
            });
        }, { threshold: 0.3 });

        const heroEl = document.getElementById('hero');
        if (heroEl) observer.observe(heroEl);
        else counters.forEach(animateCounter); // fallback
    } else {
        counters.forEach(animateCounter);
    }
})();

// ============================================================
// REVIEWS CAROUSEL
// ============================================================
(function () {
    const track    = document.getElementById('reviewsTrack');
    const prevBtn  = document.getElementById('reviewsPrev');
    const nextBtn  = document.getElementById('reviewsNext');
    const dotsEl   = document.getElementById('reviewsDots');
    if (!track) return;

    const cards = track.querySelectorAll('.review-card');
    if (!cards.length) return;

    function getStep() {
        const card = cards[0];
        const gap  = parseInt(getComputedStyle(track).gap) || 24;
        return card.offsetWidth + gap;
    }

    // Dots
    cards.forEach((_, i) => {
        const dot = document.createElement('button');
        dot.className = 'reviews-dot' + (i === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Avis ' + (i + 1));
        dot.addEventListener('click', () => {
            track.scrollTo({ left: i * getStep(), behavior: 'smooth' });
        });
        dotsEl?.appendChild(dot);
    });

    function updateNav() {
        const pos = track.scrollLeft;
        const max = track.scrollWidth - track.clientWidth;
        const idx = Math.round(pos / getStep());
        document.querySelectorAll('.reviews-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        if (prevBtn) prevBtn.disabled = pos <= 2;
        if (nextBtn) nextBtn.disabled = pos >= max - 2;
    }

    prevBtn?.addEventListener('click', () => track.scrollBy({ left: -getStep(), behavior: 'smooth' }));
    nextBtn?.addEventListener('click', () => track.scrollBy({ left:  getStep(), behavior: 'smooth' }));
    track.addEventListener('scroll', updateNav, { passive: true });

    // Drag
    let drag = false, sx = 0, sl = 0;
    track.addEventListener('mousedown', e => { drag = true; sx = e.pageX - track.offsetLeft; sl = track.scrollLeft; track.style.userSelect = 'none'; });
    document.addEventListener('mouseup',  () => { drag = false; track.style.userSelect = ''; });
    track.addEventListener('mousemove', e => { if (!drag) return; e.preventDefault(); track.scrollLeft = sl - (e.pageX - track.offsetLeft - sx); });

    updateNav();
    window.addEventListener('resize', updateNav, { passive: true });
})();

// ============================================================
// CATEGORIES CAROUSEL
// ============================================================
(function () {
    const track   = document.getElementById('catTrack');
    const prevBtn = document.getElementById('catPrev');
    const nextBtn = document.getElementById('catNext');
    const dotsEl  = document.getElementById('catDots');

    if (!track) return;

    const cards = track.querySelectorAll('.category-card');
    if (!cards.length) return;

    // Largeur d'un scroll = largeur d'une carte + gap
    function getScrollStep() {
        const card = cards[0];
        const gap  = parseInt(getComputedStyle(track).gap) || 20;
        return card.offsetWidth + gap;
    }

    // Créer les dots
    const visibleCount = () => Math.round(track.offsetWidth / getScrollStep());
    const totalDots    = Math.ceil(cards.length / Math.max(1, visibleCount()));

    for (let i = 0; i < totalDots; i++) {
        const dot = document.createElement('button');
        dot.className = 'cat-dot' + (i === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Groupe ' + (i + 1));
        dot.addEventListener('click', () => {
            track.scrollTo({ left: i * getScrollStep() * visibleCount(), behavior: 'smooth' });
        });
        dotsEl?.appendChild(dot);
    }

    // Mettre à jour dots et boutons selon la position
    function updateNav() {
        const pos   = track.scrollLeft;
        const max   = track.scrollWidth - track.clientWidth;
        const step  = getScrollStep();
        const group = Math.round(pos / (step * Math.max(1, visibleCount())));

        document.querySelectorAll('.cat-dot').forEach((d, i) => d.classList.toggle('active', i === group));
        if (prevBtn) prevBtn.disabled = pos <= 2;
        if (nextBtn) nextBtn.disabled = pos >= max - 2;
    }

    // Flèches
    prevBtn?.addEventListener('click', () => {
        track.scrollBy({ left: -getScrollStep() * Math.max(1, visibleCount()), behavior: 'smooth' });
    });
    nextBtn?.addEventListener('click', () => {
        track.scrollBy({ left: getScrollStep() * Math.max(1, visibleCount()), behavior: 'smooth' });
    });

    track.addEventListener('scroll', updateNav, { passive: true });

    // Drag to scroll (souris)
    let isDragging = false, startX = 0, scrollLeft = 0;
    track.addEventListener('mousedown', e => {
        isDragging = true;
        startX     = e.pageX - track.offsetLeft;
        scrollLeft = track.scrollLeft;
        track.style.userSelect = 'none';
    });
    document.addEventListener('mouseup', () => {
        isDragging = false;
        track.style.userSelect = '';
    });
    track.addEventListener('mousemove', e => {
        if (!isDragging) return;
        e.preventDefault();
        const x = e.pageX - track.offsetLeft;
        track.scrollLeft = scrollLeft - (x - startX);
    });

    // Init
    updateNav();
    window.addEventListener('resize', updateNav, { passive: true });
})();

// ============================================================
// Hamburger Menu Mobile
// ============================================================
(function () {
    const hamburger = document.getElementById('hamburger');
    const navMenu   = document.getElementById('navMenu');
    const overlay   = document.getElementById('mobileOverlay');

    if (!hamburger || !navMenu) return;

    hamburger.addEventListener('click', () => {
        const isOpen = navMenu.classList.toggle('open');
        hamburger.setAttribute('aria-expanded', isOpen);
        if (overlay) overlay.classList.toggle('show', isOpen);
    });

    if (overlay) {
        overlay.addEventListener('click', () => {
            navMenu.classList.remove('open');
            hamburger.setAttribute('aria-expanded', 'false');
            overlay.classList.remove('show');
        });
    }

    // Dropdown mobile
    document.querySelectorAll('.has-dropdown .nav-link').forEach(link => {
        link.addEventListener('click', function (e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                const dropdown = this.nextElementSibling;
                if (dropdown) {
                    const isVisible = dropdown.style.display === 'block';
                    dropdown.style.display = isVisible ? 'none' : 'block';
                }
            }
        });
    });
})();

// ============================================================
// Ajouter au panier (global)
// ============================================================
function addToCart(productId, quantity, btn) {
    if (!productId) return;
    quantity = quantity || 1;

    const originalHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    fetch(BASE_URL + '/', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add_to_cart&product_id=${productId}&quantity=${quantity}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le badge
            const badge = document.getElementById('cartBadge');
            if (badge) badge.textContent = data.count || '';

            // Animation badge
            if (badge) {
                badge.style.transform = 'scale(1.5)';
                setTimeout(() => badge.style.transform = '', 300);
            }

            showToast(data.message || 'Produit ajouté au panier !', 'success');
        } else {
            showToast(data.message || 'Erreur lors de l\'ajout.', 'error');
        }
    })
    .catch(() => showToast('Erreur réseau.', 'error'))
    .finally(() => {
        if (btn) {
            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }, 600);
        }
    });
}

// Délégation d'événements sur les boutons "Ajouter au panier"
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.add-to-cart-btn');
    if (btn) {
        e.preventDefault();
        const productId = parseInt(btn.dataset.productId);
        const quantity  = parseInt(btn.dataset.quantity || 1);
        addToCart(productId, quantity, btn);
    }
});

// ============================================================
// Newsletter
// ============================================================
const newsletterForm = document.getElementById('newsletterForm');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const email  = this.querySelector('[name="email"]').value;
        const msgEl  = document.getElementById('newsletterMsg');
        const btn    = this.querySelector('button');

        btn.disabled = true;

        fetch(BASE_URL + '/', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=newsletter_subscribe&email=${encodeURIComponent(email)}`
        })
        .then(r => r.json())
        .then(data => {
            if (msgEl) {
                msgEl.textContent = data.message;
                msgEl.style.color = data.success ? '#22c55e' : '#ef4444';
            }
            if (data.success) this.reset();
        })
        .catch(() => {
            if (msgEl) { msgEl.textContent = 'Erreur. Réessayez.'; msgEl.style.color = '#ef4444'; }
        })
        .finally(() => { btn.disabled = false; });
    });
}

// ============================================================
// Toast Notifications
// ============================================================
function showToast(message, type = 'success') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const colors = { success: '#22c55e', error: '#ef4444', info: '#3b82f6', warning: '#f59e0b' };
    toast.style.cssText = `
        display:flex;align-items:center;gap:0.75rem;
        background:${colors[type] || colors.info};color:#fff;
        padding:0.85rem 1.25rem;border-radius:10px;
        box-shadow:0 4px 16px rgba(0,0,0,0.2);
        font-size:0.9rem;font-weight:600;
        animation:slideIn 0.3s ease;
        max-width:320px;line-height:1.4;
    `;

    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle', warning: 'fa-exclamation-triangle' };
    toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${message}</span>`;

    // CSS animation
    if (!document.getElementById('toastStyles')) {
        const style = document.createElement('style');
        style.id = 'toastStyles';
        style.textContent = '@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}@keyframes slideOut{from{opacity:1}to{opacity:0;transform:translateX(100%)}}';
        document.head.appendChild(style);
    }

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// ============================================================
// Lazy Loading Images
// ============================================================
if ('IntersectionObserver' in window) {
    const lazyImages = document.querySelectorAll('img[loading="lazy"]');
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) img.src = img.dataset.src;
                imageObserver.unobserve(img);
            }
        });
    });
    lazyImages.forEach(img => imageObserver.observe(img));
}

// ============================================================
// Reviews Slider (simple auto-scroll)
// ============================================================
(function () {
    const slider = document.getElementById('reviewsSlider');
    if (!slider || window.innerWidth > 768) return;

    let currentX = 0;
    const cards  = slider.querySelectorAll('.review-card');
    if (cards.length <= 1) return;

    slider.style.overflow = 'hidden';
    slider.style.display  = 'flex';

    let index = 0;
    setInterval(() => {
        index = (index + 1) % cards.length;
        slider.style.transform = `translateX(-${index * 100}%)`;
        slider.style.transition = 'transform 0.5s ease';
    }, 4000);
})();

// ============================================================
// Smooth scroll pour les ancres
// ============================================================
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// ============================================================
// Sticky navbar shadow
// ============================================================
(function () {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;
    window.addEventListener('scroll', () => {
        navbar.style.boxShadow = window.scrollY > 10
            ? '0 2px 20px rgba(0,0,0,0.12)'
            : '0 1px 3px rgba(0,0,0,0.08)';
    }, { passive: true });
})();
