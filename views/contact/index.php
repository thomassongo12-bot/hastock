<?php
require_once BASE_PATH . '/includes/csrf.php';

$errors  = [];
$success = false;

if (isPost()) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token de sécurité invalide.';
    } else {
        $name    = sanitize(postData('name'));
        $email   = sanitize(postData('email'));
        $subject = sanitize(postData('subject'));
        $message = sanitize(postData('message'));

        $city    = sanitize(postData('city'));

        if (empty($name))    $errors[] = 'Votre nom est requis.';
        if (empty($email) || !validateEmail($email)) $errors[] = 'Email invalide.';
        if (empty($subject)) $errors[] = 'Le sujet est requis.';
        if (empty($message)) $errors[] = 'Le message est requis.';

        if (empty($errors)) {
            $sent = sendEmail(
                SITE_EMAIL,
                '[HA Stock Contact] ' . $subject . ' - ' . $name,
                "<h3>Nouveau message de contact</h3>
                 <p><strong>De :</strong> $name ($email)</p>
                 <p><strong>Ville :</strong> " . htmlspecialchars($city) . "</p>
                 <p><strong>Sujet :</strong> $subject</p>
                 <p><strong>Message :</strong><br>$message</p>"
            );
            $success = true;
        }
    }
}

$pageTitle = 'Contact - ' . SITE_NAME;
require BASE_PATH . '/views/partials/header.php';
require BASE_PATH . '/views/partials/navbar.php';
?>

<main class="contact-page">
    <div class="page-hero-sm">
        <div class="container">
            <h1>Contactez-nous</h1>
            <p>Notre équipe est à votre disposition du lundi au vendredi</p>
        </div>
    </div>

    <div class="container contact-layout">
        <div class="contact-form-container">
            <h2>Envoyer un message</h2>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Message envoyé avec succès ! Nous vous répondrons sous 24h.
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrfField() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Nom complet <span class="required">*</span></label>
                        <input type="text" id="name" name="name" required placeholder="Votre nom">
                    </div>
                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required placeholder="email@exemple.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">Ville</label>
                        <input type="text" id="city" name="city" placeholder="Votre ville">
                    </div>
                    <div class="form-group">
                        <label for="subject">Sujet <span class="required">*</span></label>
                        <input type="text" id="subject" name="subject" required placeholder="Objet de votre message">
                    </div>
                </div>
                <div class="form-group">
                    <label for="message">Message <span class="required">*</span></label>
                    <textarea id="message" name="message" rows="6" required placeholder="Décrivez votre demande..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-paper-plane"></i> Envoyer
                </button>
            </form>
        </div>

        <aside class="contact-info">
            <div class="contact-card">
                <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                <h3>Email</h3>
                <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><i class="fas fa-phone"></i></div>
                <h3>Téléphone</h3>
                <a href="tel:<?= e(SITE_PHONE) ?>"><?= e(SITE_PHONE) ?></a>
                <span>Lun-Ven 9h-18h</span>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                <h3>Adresse</h3>
                <p>
                    <?= e(SITE_ADDRESS) ?>
                    <?php if (SITE_ADDRESS && SITE_CITY): ?><br><?php endif; ?>
                    <?= e(SITE_CITY) ?>
                    <?php if (!SITE_ADDRESS && !SITE_CITY): ?>France<?php endif; ?>
                </p>
            </div>
            <div class="contact-card">
                <div class="contact-icon"><i class="fab fa-whatsapp"></i></div>
                <h3>WhatsApp</h3>
                <?php
                // Nettoyer le numéro pour wa.me : garder uniquement les chiffres
                $waNumber = preg_replace('/[^0-9]/', '', SITE_PHONE);
                // Si commence par 0, remplacer par l'indicatif 33 (France)
                if (strlen($waNumber) > 0 && $waNumber[0] === '0') {
                    $waNumber = '33' . substr($waNumber, 1);
                }
                ?>
                <?php if ($waNumber && strlen($waNumber) >= 8): ?>
                <a href="https://wa.me/<?= $waNumber ?>" target="_blank" rel="noopener">Discuter sur WhatsApp</a>
                <?php else: ?>
                <span style="color:var(--text-muted);font-size:0.875rem">Numéro non configuré</span>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</main>

<?php require BASE_PATH . '/views/partials/footer.php'; ?>
