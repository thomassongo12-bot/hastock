<?php
$pageTitle = 'Politique de Confidentialité - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>
<main class="legal-page">
    <div class="page-hero-sm"><div class="container"><h1>Politique de Confidentialité</h1></div></div>
    <div class="container legal-content">
        <p><em>Dernière mise à jour : <?= date('d/m/Y') ?></em></p>
        <h2>1. Collecte des données</h2>
        <p>HA Stock &amp; Destock collecte uniquement les données nécessaires au traitement des commandes et devis : nom, prénom, email, téléphone, adresse de livraison, entreprise.</p>
        <h2>2. Utilisation des données</h2>
        <p>Vos données sont utilisées pour : traiter vos commandes, vous envoyer des confirmations, améliorer nos services. Elles ne sont jamais revendues à des tiers.</p>
        <h2>3. Conservation</h2>
        <p>Les données sont conservées pendant la durée légale requise (5 ans pour les données comptables) puis supprimées.</p>
        <h2>4. Vos droits (RGPD)</h2>
        <p>Vous disposez d'un droit d'accès, rectification, suppression, portabilité et opposition. Contactez-nous à <?= e(SITE_EMAIL) ?> pour exercer ces droits.</p>
        <h2>5. Cookies</h2>
        <p>Notre site utilise uniquement des cookies de session nécessaires au fonctionnement du panier. Aucun cookie de tracking publicitaire n'est utilisé.</p>
        <h2>6. Sécurité</h2>
        <p>Nous mettons en œuvre des mesures techniques et organisationnelles pour protéger vos données contre tout accès non autorisé.</p>
        <h2>7. Contact</h2>
        <p>Pour toute question relative à la protection de vos données : <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></p>
    </div>
</main>
<?php require BASE_PATH . '/views/partials/footer.php'; ?>
