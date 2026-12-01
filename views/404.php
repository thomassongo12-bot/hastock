<?php
$pageTitle = 'Page introuvable (404) - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>
<main class="error-page">
    <div class="container">
        <div class="error-content">
            <div class="error-number">404</div>
            <h1>Page introuvable</h1>
            <p>La page que vous recherchez n'existe pas ou a été déplacée.</p>
            <div class="error-actions">
                <a href="<?= BASE_URL ?>/" class="btn btn-primary btn-lg"><i class="fas fa-home"></i> Retour à l'accueil</a>
                <a href="<?= BASE_URL ?>/shop" class="btn btn-outline btn-lg"><i class="fas fa-store"></i> Voir la boutique</a>
            </div>
        </div>
    </div>
</main>
<?php require BASE_PATH . '/views/partials/footer.php'; ?>
