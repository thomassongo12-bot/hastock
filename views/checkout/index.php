<?php
require_once BASE_PATH . '/models/Order.php';
require_once BASE_PATH . '/includes/csrf.php';

// Panier vide -> redirection
if ($cart->isEmpty()) {
    setFlash('error', 'Votre panier est vide. Ajoutez des produits avant de commander.');
    redirect('/cart');
}

$cartSummary = $cart->getSummary();
$errors      = [];
$formData    = [];

if (isPost() && isset($_POST['place_order'])) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token de sécurité invalide. Rechargez la page.';
    } else {
        $required = ['first_name','last_name','email','phone','country','city','address'];
        foreach ($required as $field) {
            $formData[$field] = sanitize(postData($field));
            if (empty($formData[$field])) {
                $errors[] = 'Le champ "' . $field . '" est requis.';
            }
        }
        $formData['company']        = sanitize(postData('company'));
        $formData['postal_code']    = sanitize(postData('postal_code'));
        $formData['notes']          = sanitize(postData('notes'));
        $formData['payment_method'] = 'pending';

        if (!empty($formData['email']) && !validateEmail($formData['email'])) {
            $errors[] = 'Adresse email invalide.';
        }

        if (empty($errors)) {
            $orderModel = new Order();
            $orderData  = array_merge($formData, [
                'subtotal'      => $cartSummary['subtotal'],
                'shipping_cost' => $cartSummary['shipping_cost'],
                'total'         => $cartSummary['total'],
            ]);
            $result = $orderModel->create($orderData, $cartSummary['items']);
            if ($result['success']) {
                $cart->clear();
                $_SESSION['last_order_number'] = $result['order_number'];
                redirect('/order-success');
            } else {
                $errors[] = $result['message'] ?? 'Erreur lors de la création de la commande.';
            }
        }
    }
}

// Liste complète des pays
$allCountries = [
    // Europe
    'France','Belgique','Suisse','Luxembourg','Monaco','Andorre','Allemagne','Autriche',
    'Pays-Bas','Espagne','Portugal','Italie','Grèce','Pologne','République tchèque',
    'Hongrie','Roumanie','Bulgarie','Croatie','Slovénie','Serbie','Bosnie-Herzégovine',
    'Albanie','Macédoine du Nord','Monténégro','Kosovo','Slovaquie','Lituanie','Lettonie',
    'Estonie','Finlande','Suède','Norvège','Danemark','Islande','Irlande','Royaume-Uni',
    'Malte','Chypre',
    // Afrique
    'Algérie','Maroc','Tunisie','Libye','Égypte','Mauritanie','Mali','Niger','Tchad',
    'Soudan','Éthiopie','Érythrée','Djibouti','Somalie','Kenya','Ouganda','Rwanda',
    'Burundi','Tanzanie','Mozambique','Madagascar','Comores','Maurice','Réunion','Mayotte',
    'Seychelles','Zambie','Zimbabwe','Malawi','Botswana','Namibie','Afrique du Sud',
    'Lesotho','Swaziland','Angola','Congo','RDC','République Centrafricaine','Cameroun',
    'Gabon','Guinée équatoriale','São Tomé-et-Príncipe','Nigeria','Ghana','Côte d\'Ivoire',
    'Sénégal','Guinée','Guinée-Bissau','Sierra Leone','Libéria','Togo','Bénin',
    'Burkina Faso','Cap-Vert','Gambie',
    // Moyen-Orient
    'Arabie Saoudite','Émirats arabes unis','Qatar','Koweït','Bahreïn','Oman','Yémen',
    'Irak','Iran','Jordanie','Liban','Syrie','Israël','Palestine','Turquie',
    // Asie
    'Chine','Japon','Corée du Sud','Inde','Pakistan','Bangladesh','Sri Lanka','Népal',
    'Afghanistan','Kazakhstan','Ouzbékistan','Azerbaïdjan','Géorgie','Arménie',
    'Indonésie','Malaisie','Thaïlande','Vietnam','Philippines','Singapour','Myanmar',
    'Cambodge','Laos',
    // Amériques
    'États-Unis','Canada','Mexique','Brésil','Argentine','Chili','Colombie','Pérou',
    'Venezuela','Équateur','Bolivie','Uruguay','Paraguay','Guyana','Suriname',
    'Cuba','Haïti','République dominicaine','Jamaïque','Martinique','Guadeloupe',
    'Guyane française',
    // Océanie
    'Australie','Nouvelle-Zélande',
    // Autre
    'Autre',
];

$pageTitle = 'Commander - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="checkout-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1>Finaliser la commande</h1>
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <a href="<?= BASE_URL ?>/">Accueil</a>
                <i class="fas fa-chevron-right"></i>
                <a href="<?= BASE_URL ?>/cart">Panier</a>
                <i class="fas fa-chevron-right"></i>
                <span>Commande</span>
            </nav>
        </div>
    </div>

    <div class="container">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" class="checkout-layout" id="checkoutForm" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="place_order" value="1">

            <!-- ======= INFORMATIONS DE LIVRAISON ======= -->
            <div class="checkout-form">
                <div class="form-section">
                    <h2><span class="step-num">1</span> Informations de livraison</h2>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">Prénom <span class="required">*</span></label>
                            <input type="text" id="first_name" name="first_name"
                                   value="<?= e($formData['first_name'] ?? '') ?>" required
                                   placeholder="Votre prénom">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Nom <span class="required">*</span></label>
                            <input type="text" id="last_name" name="last_name"
                                   value="<?= e($formData['last_name'] ?? '') ?>" required
                                   placeholder="Votre nom">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="company">Entreprise</label>
                        <input type="text" id="company" name="company"
                               value="<?= e($formData['company'] ?? '') ?>"
                               placeholder="Nom de votre entreprise (optionnel)">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" id="email" name="email"
                                   value="<?= e($formData['email'] ?? '') ?>" required
                                   placeholder="email@exemple.com">
                        </div>
                        <div class="form-group">
                            <label for="phone">Téléphone <span class="required">*</span></label>
                            <input type="tel" id="phone" name="phone"
                                   value="<?= e($formData['phone'] ?? '') ?>" required
                                   placeholder="+33 6 XX XX XX XX">
                        </div>
                    </div>

                    <!-- Pays + Ville sur la même ligne -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="country">Pays <span class="required">*</span></label>
                            <select id="country" name="country" required>
                                <option value="">— Choisir un pays —</option>
                                <?php foreach ($allCountries as $c): ?>
                                <option value="<?= e($c) ?>" <?= ($formData['country'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="city">Ville <span class="required">*</span></label>
                            <input type="text" id="city" name="city"
                                   value="<?= e($formData['city'] ?? '') ?>" required
                                   placeholder="Votre ville">
                        </div>
                    </div>

                    <!-- Adresse + Code postal -->
                    <div class="form-row">
                        <div class="form-group form-group-wide">
                            <label for="address">Adresse complète <span class="required">*</span></label>
                            <input type="text" id="address" name="address"
                                   value="<?= e($formData['address'] ?? '') ?>" required
                                   placeholder="Numéro et rue">
                        </div>
                        <div class="form-group">
                            <label for="postal_code">Code postal</label>
                            <input type="text" id="postal_code" name="postal_code"
                                   value="<?= e($formData['postal_code'] ?? '') ?>"
                                   placeholder="Code postal">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Instructions complémentaires</label>
                        <textarea id="notes" name="notes" rows="3"
                                  placeholder="Instructions de livraison, informations complémentaires..."><?= e($formData['notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- ======= PAIEMENT ======= -->
                <div class="form-section">
                    <h2><span class="step-num">2</span> Paiement</h2>

                    <div class="payment-notice">
                        <div class="payment-notice-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="payment-notice-text">
                            <p>Après validation de votre commande, vous recevrez les informations de paiement par email.</p>
                        </div>
                    </div>

                    <!-- Note RGPD -->
                    <p class="checkout-rgpd">
                        Vos données personnelles seront utilisées pour traiter votre commande, accompagner votre expérience sur ce site web et à d'autres fins décrites dans notre
                        <a href="<?= BASE_URL ?>/privacy" target="_blank">politique de confidentialité</a>.
                    </p>
                </div>
            </div>

            <!-- ======= RÉSUMÉ COMMANDE ======= -->
            <aside class="checkout-summary">
                <h3>Votre commande</h3>

                <div class="order-items-list">
                    <?php foreach ($cartSummary['items'] as $item): ?>
                    <div class="order-item-row">
                        <div class="order-item-img">
                            <img src="<?= e(getProductImageUrl($item['image'])) ?>"
                                 alt="<?= e($item['name']) ?>"
                                 onerror="this.src='<?= BASE_URL ?>/assets/images/no-image.jpg'">
                            <span class="order-item-qty"><?= (int)$item['quantity'] ?></span>
                        </div>
                        <div class="order-item-name"><?= e($item['name']) ?></div>
                        <div class="order-item-price"><?= formatPrice($item['total_price']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-totals">
                    <div class="order-total-line">
                        <span>Sous-total</span>
                        <span><?= formatPrice($cartSummary['subtotal']) ?></span>
                    </div>
                    <div class="order-total-line">
                        <span>Livraison</span>
                        <span><?= $cartSummary['free_shipping'] ? '<span class="text-success">Gratuit</span>' : formatPrice($cartSummary['shipping_cost']) ?></span>
                    </div>
                    <div class="order-total-grand">
                        <span>Total</span>
                        <span><?= formatPrice($cartSummary['total']) ?></span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitOrderBtn">
                    <i class="fas fa-lock"></i> Confirmer la commande
                </button>

                <div class="checkout-secure">
                    <i class="fas fa-shield-alt"></i>
                    Paiement sécurisé — données protégées
                </div>

                <a href="<?= BASE_URL ?>/cart" class="btn btn-ghost btn-full" style="margin-top:0.5rem">
                    <i class="fas fa-arrow-left"></i> Retour au panier
                </a>
            </aside>
        </form>
    </div>
</main>

<style>
/* Notice paiement */
.payment-notice {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    background: #f0f6ff;
    border: 1px solid #bfdbfe;
    border-radius: var(--radius-sm);
    padding: 1.1rem 1.25rem;
    margin-bottom: 1.25rem;
}
.payment-notice-icon {
    width: 38px; height: 38px;
    background: var(--primary);
    color: #fff;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
}
.payment-notice-text p {
    margin: 0;
    font-size: 0.92rem;
    color: #1e3a5f;
    line-height: 1.6;
    font-weight: 500;
}
/* Texte RGPD */
.checkout-rgpd {
    font-size: 0.82rem;
    color: var(--text-muted);
    line-height: 1.65;
    margin-top: 0.25rem;
    padding: 0.85rem 1rem;
    background: var(--light);
    border-radius: var(--radius-sm);
    border-left: 3px solid var(--border);
}
.checkout-rgpd a {
    color: var(--primary);
    text-decoration: underline;
}
.checkout-rgpd a:hover { color: var(--primary-dark); }
</style>

<script>
document.getElementById('checkoutForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitOrderBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement en cours...';
});
</script>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
