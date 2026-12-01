<?php
$pageTitle = 'Conditions Générales de Vente - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>
<main class="legal-page">
    <div class="page-hero-sm"><div class="container"><h1>Conditions Générales de Vente</h1></div></div>
    <div class="container legal-content">
        <p><em>Dernière mise à jour : <?= date('d/m/Y') ?></em></p>
        <h2>1. Parties contractantes</h2>
        <p>Les présentes conditions générales de vente (CGV) régissent les relations contractuelles entre HA Stock &amp; Destock (ci-après "le Vendeur") et tout acheteur professionnel (ci-après "l'Acheteur").</p>
        <h2>2. Produits</h2>
        <p>Les produits proposés sont des marchandises issues de déstockage, de surplus et de fins de séries. Toute commande implique l'acceptation des caractéristiques décrites dans les fiches produits.</p>
        <h2>3. Prix</h2>
        <p>Les prix sont indiqués en euros HT sauf mention contraire. Le Vendeur se réserve le droit de modifier ses prix à tout moment. Les prix applicables sont ceux en vigueur à la date de la commande.</p>
        <h2>4. Commande</h2>
        <p>Toute commande est ferme dès validation du paiement. Un numéro de commande unique est attribué et communiqué par email.</p>
        <h2>5. Paiement</h2>
        <p>Le paiement s'effectue par virement bancaire. La commande est traitée après réception du règlement. Tout retard de paiement entraîne des pénalités de retard.</p>
        <h2>6. Livraison</h2>
        <p>Les délais d'expédition sont de 3 à 5 jours ouvrés après confirmation du paiement. Les risques sont transférés à l'Acheteur dès remise au transporteur.</p>
        <h2>7. Retours et réclamations</h2>
        <p>Tout retour doit être signalé sous 14 jours. Les produits doivent être retournés dans leur état d'origine. Les retours non conformes à la procédure ne seront pas acceptés.</p>
        <h2>8. Responsabilité</h2>
        <p>La responsabilité du Vendeur est limitée au montant de la commande concernée. Nous ne saurions être tenus responsables des dommages indirects.</p>
        <h2>9. Droit applicable</h2>
        <p>Tout litige relève de la compétence des tribunaux compétents.</p>
    </div>
</main>
<?php require BASE_PATH . '/views/partials/footer.php'; ?>
