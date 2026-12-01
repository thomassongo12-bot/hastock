<?php
// Charger les liens sociaux depuis la BDD
$_db = Database::getInstance();
$_socialFb     = $_db->fetchColumn("SELECT setting_value FROM site_settings WHERE setting_key = 'social_facebook'") ?: '';
$_socialTiktok = $_db->fetchColumn("SELECT setting_value FROM site_settings WHERE setting_key = 'social_tiktok'") ?: '';
?>
<footer class="site-footer">
    <div class="footer-main">
        <div class="container">
            <div class="footer-grid">

                <!-- Logo & Description -->
                <div class="footer-col footer-about">
                    <a href="<?= BASE_URL ?>/" class="footer-brand">
                        <span class="footer-logo-text">
                            <span class="footer-logo-main">HA</span><span class="footer-logo-accent"> Stock</span>
                            <small>&amp; Destock</small>
                        </span>
                    </a>
                    <p>Votre partenaire de confiance pour l'achat en gros et le déstockage professionnel. Palettes, lots et marchandises à prix grossiste.</p>
                    <div class="social-links">
                        <?php if ($_socialFb): ?>
                        <a href="<?= e($_socialFb) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <?php endif; ?>
                        <?php if ($_socialTiktok): ?>
                        <a href="<?= e($_socialTiktok) ?>" target="_blank" rel="noopener" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                        <?php endif; ?>
                        <a href="mailto:<?= e(SITE_EMAIL) ?>" aria-label="Email"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="footer-col">
                    <h4>Navigation</h4>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/">Accueil</a></li>
                        <li><a href="<?= BASE_URL ?>/shop">Boutique</a></li>
                        <li><a href="<?= BASE_URL ?>/quote">Demander un devis</a></li>
                        <li><a href="<?= BASE_URL ?>/about">À propos</a></li>
                        <li><a href="<?= BASE_URL ?>/faq">FAQ</a></li>
                        <li><a href="<?= BASE_URL ?>/contact">Contact</a></li>
                    </ul>
                </div>

                <!-- Contact & Newsletter -->
                <div class="footer-col">
                    <h4>Contact</h4>
                    <ul class="footer-contact">
                        <li><i class="fas fa-envelope"></i> <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></li>
                        <li><i class="fas fa-phone"></i> <a href="tel:<?= e(SITE_PHONE) ?>"><?= e(SITE_PHONE) ?></a></li>
                        <?php if (SITE_ADDRESS || SITE_CITY): ?>
                        <li><i class="fas fa-map-marker-alt"></i>
                            <?= e(SITE_ADDRESS) ?><?= (SITE_ADDRESS && SITE_CITY) ? ', ' : '' ?><?= e(SITE_CITY) ?>
                        </li>
                        <?php endif; ?>
                    </ul>

                    <h4 style="margin-top:1.5rem">Newsletter</h4>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" name="email" placeholder="Votre email" required aria-label="Email newsletter">
                        <button type="submit" aria-label="S'inscrire"><i class="fas fa-arrow-right"></i></button>
                    </form>
                    <p class="newsletter-msg" id="newsletterMsg"></p>
                </div>

            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p class="footer-copy">&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Tous droits réservés.</p>
            <ul class="footer-legal">
                <li><a href="<?= BASE_URL ?>/terms">Conditions générales</a></li>
                <li><a href="<?= BASE_URL ?>/privacy">Politique de confidentialité</a></li>
            </ul>
        </div>
    </div>
</footer>

<script>
const BASE_URL = '<?= BASE_URL ?>';
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
