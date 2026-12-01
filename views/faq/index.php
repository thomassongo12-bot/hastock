<?php
$pageTitle = 'FAQ - Questions fréquentes - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';

$faqs = [
    ['q' => 'Quels sont les montants minimums de commande ?', 'a' => 'Il n\'y a pas de montant minimum général, mais chaque produit a une quantité minimum de commande (MOQ) indiquée sur sa fiche. Certains produits sont vendus par palette ou par lot entier.'],
    ['q' => 'Livrez-vous à l\'international ?', 'a' => 'Oui, nous livrons dans plus de 50 pays. Les frais de livraison sont calculés en fonction du volume, du poids et de la destination. La livraison est gratuite à partir de ' . formatPrice(FREE_SHIPPING_MINIMUM) . ' d\'achat en France.'],
    ['q' => 'Comment fonctionne le déstockage ?', 'a' => 'Nos produits proviennent de surplus de production, fins de séries, retours logistiques et liquidations de stocks. Tous les produits sont inspectés avant mise en vente.'],
    ['q' => 'Puis-je obtenir des photos et descriptions détaillées ?', 'a' => 'Oui, chaque fiche produit contient les informations disponibles. Pour des informations complémentaires ou des photos supplémentaires, contactez notre équipe commerciale.'],
    ['q' => 'Quels sont les délais de livraison ?', 'a' => 'Les commandes sont expédiées sous 3 à 5 jours ouvrés après confirmation du paiement. Les délais de livraison varient selon la destination (3-7 jours en Europe, 5-15 jours pour l\'international).'],
    ['q' => 'Comment demander un devis personnalisé ?', 'a' => 'Utilisez notre formulaire de demande de devis en précisant le produit recherché et les quantités. Notre équipe vous répondra sous 24h avec une offre personnalisée.'],
    ['q' => 'Les produits sont-ils garantis conformes ?', 'a' => 'Tous nos produits sont décrits avec précision. En cas de non-conformité avérée, nous acceptons les retours sous 14 jours et proposons un remboursement ou un échange.'],
    ['q' => 'Proposez-vous des prix dégressifs ?', 'a' => 'Oui, pour les commandes importantes ou les partenariats réguliers, nous proposons des tarifs dégressifs. Contactez-nous pour discuter de vos besoins.'],
    ['q' => 'Comment suivre ma commande ?', 'a' => 'Après expédition, vous recevez un email avec les informations de suivi. Vous pouvez également contacter notre service client pour toute information sur l\'avancement de votre commande.'],
];
?>
<main class="faq-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1>Questions Fréquentes</h1>
            <p>Trouvez rapidement les réponses à vos questions</p>
        </div>
    </div>
    <div class="container faq-content">
        <div class="faq-list">
            <?php foreach ($faqs as $i => $faq): ?>
            <div class="faq-item" id="faq-<?= $i ?>">
                <button class="faq-question" aria-expanded="false" aria-controls="faq-answer-<?= $i ?>">
                    <?= e($faq['q']) ?>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer" id="faq-answer-<?= $i ?>" hidden>
                    <p><?= e($faq['a']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="faq-cta">
            <h3>Vous n'avez pas trouvé votre réponse ?</h3>
            <p>Notre équipe est disponible pour répondre à toutes vos questions.</p>
            <a href="<?= BASE_URL ?>/contact" class="btn btn-primary">Nous contacter</a>
        </div>
    </div>
</main>
<script>
document.querySelectorAll('.faq-question').forEach(btn => {
    btn.addEventListener('click', function() {
        const expanded = this.getAttribute('aria-expanded') === 'true';
        // Fermer tous
        document.querySelectorAll('.faq-question').forEach(b => {
            b.setAttribute('aria-expanded', 'false');
            document.getElementById(b.getAttribute('aria-controls')).hidden = true;
            b.querySelector('.faq-icon').style.transform = '';
        });
        // Ouvrir celui-ci si était fermé
        if (!expanded) {
            this.setAttribute('aria-expanded', 'true');
            document.getElementById(this.getAttribute('aria-controls')).hidden = false;
            this.querySelector('.faq-icon').style.transform = 'rotate(180deg)';
        }
    });
});
</script>
<?php require BASE_PATH . '/views/partials/footer.php'; ?>
