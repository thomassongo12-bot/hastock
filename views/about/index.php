<?php
$pageTitle       = 'À propos - ' . SITE_NAME;
$metaDescription = 'HA Stock & Destock, votre partenaire de confiance pour l\'achat en gros et le déstockage professionnel.';
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<style>
/* ===== PAGE ABOUT ===== */

/* Hero bannière — PAS d'image doublon ici, juste le dégradé */
.about-page .page-hero-sm {
    background: linear-gradient(135deg, var(--dark) 0%, #2d3f55 100%);
}

/* Section intro : texte gauche + image droite */
.about-intro {
    padding: 5rem 0 4rem;
}
.about-intro-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    align-items: center;
}
.about-intro-text h2 {
    font-size: clamp(1.9rem, 3.5vw, 2.5rem);
    font-weight: 800;
    color: #0d0d0d;
    letter-spacing: -0.025em;
    margin-bottom: 1.25rem;
}
.about-intro-text p {
    color: var(--text-muted);
    line-height: 1.85;
    margin-bottom: 1rem;
    font-size: 1rem;
}
.about-intro-img {
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.13);
}
.about-intro-img img {
    width: 100%;
    height: 420px;
    object-fit: cover;
    display: block;
    transition: transform 0.5s ease;
}
.about-intro-img:hover img { transform: scale(1.03); }

/* Stats */
.about-stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    padding: 3rem 0;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    margin: 3rem 0 0;
}
.about-stat-item { text-align: center; }
.about-stat-item strong {
    display: block;
    font-size: 2.2rem;
    font-weight: 900;
    color: var(--primary);
    letter-spacing: -0.03em;
    line-height: 1;
    margin-bottom: 0.35rem;
}
.about-stat-item span {
    font-size: 0.85rem;
    color: var(--text-muted);
    font-weight: 500;
}

/* Section entrepôt : image home3.webp pleine largeur avec overlay texte */
.about-warehouse {
    position: relative;
    margin: 0;
    overflow: hidden;
    height: 380px;
}
.about-warehouse img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.about-warehouse-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(10,15,25,0.75) 0%, rgba(10,15,25,0.35) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    text-align: center;
    padding: 2rem;
}
.about-warehouse-overlay h3 {
    font-size: clamp(1.6rem, 3vw, 2.2rem);
    font-weight: 800;
    color: #fff;
    letter-spacing: -0.02em;
    margin-bottom: 0.75rem;
}
.about-warehouse-overlay p {
    color: rgba(255,255,255,0.82);
    font-size: 1rem;
    max-width: 500px;
}

/* Valeurs */
.about-values-section {
    padding: 5rem 0;
    background: var(--light);
}
.about-values-section h2 {
    text-align: center;
    font-size: clamp(1.8rem, 3vw, 2.2rem);
    font-weight: 800;
    color: #0d0d0d;
    margin-bottom: 0.6rem;
    letter-spacing: -0.025em;
}
.about-values-section .sub {
    text-align: center;
    color: var(--text-muted);
    max-width: 500px;
    margin: 0 auto 2.5rem;
}
.about-values-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}
.about-value-card {
    background: var(--white);
    border-radius: 14px;
    padding: 1.75rem;
    display: flex;
    gap: 1.1rem;
    align-items: flex-start;
    border: 1px solid var(--border);
    transition: box-shadow 0.25s, transform 0.25s;
}
.about-value-card:hover {
    box-shadow: 0 8px 28px rgba(0,0,0,0.08);
    transform: translateY(-2px);
}
.about-value-icon {
    width: 46px;
    height: 46px;
    background: rgba(227,93,37,0.1);
    color: var(--primary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}
.about-value-card h4 {
    font-size: 1rem;
    font-weight: 700;
    color: #0d0d0d;
    margin-bottom: 0.3rem;
}
.about-value-card p {
    font-size: 0.875rem;
    color: var(--text-muted);
    line-height: 1.65;
    margin: 0;
}

/* CTA final */
.about-cta-section {
    padding: 5rem 0;
    text-align: center;
}
.about-cta-section h2 {
    font-size: clamp(1.8rem, 3vw, 2.4rem);
    font-weight: 800;
    color: #0d0d0d;
    margin-bottom: 1rem;
    letter-spacing: -0.025em;
}
.about-cta-section p {
    color: var(--text-muted);
    margin-bottom: 2rem;
    font-size: 1.05rem;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}
.about-cta-btns { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }

/* Responsive */
@media (max-width: 768px) {
    .about-intro-grid { grid-template-columns: 1fr; gap: 2rem; }
    .about-intro img { height: 260px; }
    .about-stats-row { grid-template-columns: repeat(2, 1fr); }
    .about-values-grid { grid-template-columns: 1fr; }
    .about-warehouse { height: 260px; }
    .about-intro { padding: 3rem 0 2.5rem; }
}
</style>

<main class="about-page">

    <!-- ===== HERO mini ===== -->
    <div class="page-hero-sm">
        <div class="container">
            <h1>À propos de HA Stock &amp; Destock</h1>
            <p>Votre partenaire de confiance pour le commerce en gros</p>
        </div>
    </div>

    <!-- ===== INTRO : texte à gauche + photo magasin (home12) à droite ===== -->
    <section class="about-intro">
        <div class="container">
            <div class="about-intro-grid">

                <div class="about-intro-text">
                    <h2>Qui sommes-nous ?</h2>
                    <p>HA Stock &amp; Destock est une entreprise spécialisée dans la vente en gros et le déstockage professionnel. Nous proposons à nos clients professionnels des palettes et lots de marchandises issus de déstockage, à des prix compétitifs.</p>
                    <p>Notre catalogue comprend des produits variés : électronique, alimentaire, cosmétiques, mode, maison, hygiène et bien d'autres catégories. Nous travaillons avec des fournisseurs européens de confiance pour vous garantir la qualité et la conformité des produits.</p>
                    <p>Avec une expérience de plusieurs années dans le négoce B2B, nous avons développé un réseau solide de partenaires logistiques pour assurer une livraison fiable dans plus de 50 pays.</p>
                    <div style="margin-top:1.75rem;display:flex;gap:0.75rem;flex-wrap:wrap">
                        <a href="<?= BASE_URL ?>/shop" class="btn btn-primary btn-lg">
                            <i class="fas fa-store"></i> Voir le catalogue
                        </a>
                        <a href="<?= BASE_URL ?>/quote" class="btn btn-outline btn-lg">
                            <i class="fas fa-file-invoice"></i> Devis gratuit
                        </a>
                    </div>
                </div>

                <!-- Logo HA Stock -->
                <div class="about-intro-img" style="display:flex;align-items:center;justify-content:center;background:#f8fafc;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.10);padding:3rem;">
                    <img src="<?= BASE_URL ?>/assets/images/logo.jpg?v=2"
                         alt="Logo HA Stock & Destock"
                         loading="lazy"
                         style="height:auto;max-height:320px;width:auto;max-width:100%;object-fit:contain;">
                </div>

            </div>

            <!-- Stats -->
            <div class="about-stats-row">
                <div class="about-stat-item"><strong>500+</strong><span>Produits référencés</span></div>
                <div class="about-stat-item"><strong>1000+</strong><span>Clients satisfaits</span></div>
                <div class="about-stat-item"><strong>50+</strong><span>Pays livrés</span></div>
                <div class="about-stat-item"><strong>5+</strong><span>Années d'expérience</span></div>
            </div>
        </div>
    </section>

    <!-- ===== ENTREPÔT : home3.webp en pleine largeur avec overlay ===== -->
    <div class="about-warehouse">
        <img src="<?= BASE_URL ?>/assets/images/home3.webp"
             alt="Entrepôt HA Stock & Destock — palettes et lots en stock"
             loading="lazy">
        <div class="about-warehouse-overlay">
            <h3>Des milliers de palettes disponibles</h3>
            <p>Stock permanent renouvelé chaque semaine. Électronique, alimentaire, cosmétiques, mode et bien plus.</p>
        </div>
    </div>

    <!-- ===== VALEURS ===== -->
    <section class="about-values-section">
        <div class="container">
            <h2>Nos valeurs</h2>
            <p class="sub">Ce qui nous guide au quotidien dans nos relations avec nos partenaires.</p>
            <div class="about-values-grid">
                <div class="about-value-card">
                    <div class="about-value-icon"><i class="fas fa-handshake"></i></div>
                    <div>
                        <h4>Fiabilité</h4>
                        <p>Des partenariats durables basés sur la confiance et le respect des engagements.</p>
                    </div>
                </div>
                <div class="about-value-card">
                    <div class="about-value-icon"><i class="fas fa-award"></i></div>
                    <div>
                        <h4>Qualité</h4>
                        <p>Des produits sélectionnés et contrôlés pour satisfaire vos exigences professionnelles.</p>
                    </div>
                </div>
                <div class="about-value-card">
                    <div class="about-value-icon"><i class="fas fa-tags"></i></div>
                    <div>
                        <h4>Compétitivité</h4>
                        <p>Des prix grossiste parmi les plus bas du marché pour maximiser vos marges.</p>
                    </div>
                </div>
                <div class="about-value-card">
                    <div class="about-value-icon"><i class="fas fa-globe"></i></div>
                    <div>
                        <h4>Portée internationale</h4>
                        <p>Livraison vers plus de 50 pays avec des solutions logistiques adaptées.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== CTA ===== -->
    <section class="about-cta-section">
        <div class="container">
            <h2>Prêt à démarrer ?</h2>
            <p>Découvrez notre catalogue ou demandez un devis personnalisé. Notre équipe répond sous 24h.</p>
            <div class="about-cta-btns">
                <a href="<?= BASE_URL ?>/shop" class="btn btn-primary btn-lg">
                    <i class="fas fa-store"></i> Voir le catalogue
                </a>
                <a href="<?= BASE_URL ?>/quote" class="btn btn-outline btn-lg">
                    <i class="fas fa-file-invoice"></i> Demander un devis
                </a>
            </div>
        </div>
    </section>

</main>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
