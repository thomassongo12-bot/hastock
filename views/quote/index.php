<?php
require_once BASE_PATH . '/models/Quote.php';
require_once BASE_PATH . '/includes/csrf.php';

$quoteModel = new Quote();
$errors     = [];
$success    = false;
$formData   = [];

if (isPost()) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token de sécurité invalide.';
    } else {
        $required = ['first_name','last_name','email','product_name','quantity'];
        foreach ($required as $field) {
            $formData[$field] = sanitize(postData($field));
            if (empty($formData[$field])) {
                $errors[] = 'Le champ est requis.';
            }
        }
        $formData['company']  = sanitize(postData('company'));
        $formData['phone']    = sanitize(postData('phone'));
        $formData['country']  = sanitize(postData('country'));
        $formData['city']     = sanitize(postData('city'));
        $formData['message']  = sanitize(postData('message'));

        if (!empty($formData['email']) && !validateEmail($formData['email'])) {
            $errors[] = 'Email invalide.';
        }

        if (empty($errors)) {
            $result = $quoteModel->create($formData);
            if ($result['success']) {
                $success     = true;
                $quoteNumber = $result['quote_number'];
                $formData    = [];
            } else {
                $errors[] = 'Erreur lors de l\'envoi. Veuillez réessayer.';
            }
        }
    }
}

// Pré-remplissage depuis URL
$preProduct = sanitize(getData('product'));

$pageTitle = 'Demande de devis - ' . SITE_NAME;
$metaDescription = 'Demandez un devis personnalisé pour vos achats en gros sur HA Stock. Réponse sous 24h.';
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="quote-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1>Demande de Devis</h1>
            <p>Obtenez un tarif personnalisé pour vos achats en volume</p>
        </div>
    </div>

    <div class="container quote-layout">
        <div class="quote-form-container">
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Votre demande a bien été envoyée !</strong>
                    <p>Numéro de référence : <strong><?= e($quoteNumber) ?></strong>. Notre équipe vous répondra dans les 24h.</p>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="quote-form" novalidate>
                <?= csrfField() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Prénom <span class="required">*</span></label>
                        <input type="text" id="first_name" name="first_name" required
                               value="<?= e($formData['first_name'] ?? '') ?>"
                               placeholder="Votre prénom">
                    </div>
                    <div class="form-group">
                        <label for="last_name">Nom <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?= e($formData['last_name'] ?? '') ?>"
                               placeholder="Votre nom">
                    </div>
                </div>

                <div class="form-group">
                    <label for="company">Entreprise</label>
                    <input type="text" id="company" name="company"
                           value="<?= e($formData['company'] ?? '') ?>"
                           placeholder="Nom de votre société">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required
                               value="<?= e($formData['email'] ?? '') ?>"
                               placeholder="email@exemple.com">
                    </div>
                    <div class="form-group">
                        <label for="phone">Téléphone</label>
                        <input type="tel" id="phone" name="phone"
                               value="<?= e($formData['phone'] ?? '') ?>"
                               placeholder="+33 6 XX XX XX XX">
                    </div>
                </div>

                <div class="form-group">
                    <label for="country">Pays</label>
                    <input type="text" id="country" name="country"
                           value="<?= e($formData['country'] ?? '') ?>"
                           placeholder="Votre pays">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">Ville</label>
                        <input type="text" id="city" name="city"
                               value="<?= e($formData['city'] ?? '') ?>"
                               placeholder="Votre ville">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group form-group-wide">
                        <label for="product_name">Produit recherché <span class="required">*</span></label>
                        <input type="text" id="product_name" name="product_name" required
                               value="<?= e($formData['product_name'] ?? $preProduct) ?>"
                               placeholder="Ex: Palette smartphones, Lot cosmétiques...">
                    </div>
                    <div class="form-group">
                        <label for="quantity">Quantité souhaitée <span class="required">*</span></label>
                        <input type="number" id="quantity" name="quantity" required min="1"
                               value="<?= e($formData['quantity'] ?? '') ?>"
                               placeholder="Ex: 5">
                    </div>
                </div>

                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="5"
                              placeholder="Décrivez votre besoin, vos exigences spécifiques, la fréquence de commande envisagée..."><?= e($formData['message'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-paper-plane"></i> Envoyer ma demande de devis
                </button>
            </form>
        </div>

        <aside class="quote-info">
            <div class="info-card">
                <h3><i class="fas fa-clock"></i> Réponse rapide</h3>
                <p>Notre équipe commerciale vous répond dans les <strong>24 heures</strong> ouvrées.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-handshake"></i> Tarifs personnalisés</h3>
                <p>Profitez de prix dégressifs selon les quantités commandées.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-globe"></i> Livraison mondiale</h3>
                <p>Nous expédions dans plus de 50 pays. Solutions logistiques adaptées.</p>
            </div>
            <div class="info-card contact-direct">
                <h3>Contact direct</h3>
                <a href="mailto:<?= e(SITE_EMAIL) ?>"><i class="fas fa-envelope"></i> <?= e(SITE_EMAIL) ?></a>
                <a href="tel:<?= e(SITE_PHONE) ?>"><i class="fas fa-phone"></i> <?= e(SITE_PHONE) ?></a>
            </div>
        </aside>
    </div>
</main>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
