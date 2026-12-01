<?php
$orderNumber = $_SESSION['last_order_number'] ?? null;
if (!$orderNumber) {
    redirect('/');
}
unset($_SESSION['last_order_number']);

$pageTitle = 'Commande confirmée - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="success-page">
    <div class="container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Commande confirmée !</h1>
            <p class="success-subtitle">Merci pour votre commande. Elle a bien été enregistrée.</p>

            <div class="order-number-box">
                <span>Numéro de commande</span>
                <strong><?= e($orderNumber) ?></strong>
            </div>

            <div class="success-info">
                <div class="success-step">
                    <i class="fas fa-envelope"></i>
                    <p>Un email de confirmation vous a été envoyé avec les détails de votre commande.</p>
                </div>
                <div class="success-step">
                    <i class="fas fa-university"></i>
                    <p>Les informations pour effectuer votre paiement vous ont également été communiquées par email.</p>
                </div>
                <div class="success-step">
                    <i class="fas fa-truck"></i>
                    <p>Votre commande sera préparée et expédiée dès réception du paiement.</p>
                </div>
            </div>

            <div class="success-actions">
                <a href="<?= BASE_URL ?>/shop" class="btn btn-primary btn-lg">
                    <i class="fas fa-store"></i> Continuer les achats
                </a>
                <a href="<?= BASE_URL ?>/contact" class="btn btn-outline btn-lg">
                    <i class="fas fa-headset"></i> Contacter le service client
                </a>
            </div>
        </div>
    </div>
</main>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
