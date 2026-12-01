<?php
// Données par défaut si non définies
$pageTitle       = $pageTitle ?? SITE_NAME;
$metaDescription = $metaDescription ?? 'HA Stock & Destock - Vente en gros et déstockage professionnel. Palettes, lots, électronique, alimentaire, cosmétiques. Prix grossiste, livraison internationale.';
$canonicalUrl    = $canonicalUrl ?? BASE_URL . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

// Nettoyer l'URL canonique (supprimer double slash, trailing slash sauf /)
$canonicalUrl = preg_replace('#([^:])//+#', '$1/', $canonicalUrl);
$canonicalUrl = rtrim($canonicalUrl, '/') ?: BASE_URL . '/';

if (!isset($cart)) {
    require_once BASE_PATH . '/models/Cart.php';
    $cart = new Cart();
}
$cartCount = $cart->getTotalQuantity();

// Titre SEO : max 60 caractères
$seoTitle = mb_strlen($pageTitle) > 60 ? mb_substr($pageTitle, 0, 57) . '...' : $pageTitle;
// Description SEO : max 160 caractères
$seoDesc  = mb_strlen($metaDescription) > 160 ? mb_substr($metaDescription, 0, 157) . '...' : $metaDescription;

// Image OG par défaut
$ogImage = $ogImage ?? BASE_URL . '/assets/images/logo.jpg';
// Type OG
$ogType  = $ogType  ?? 'website';
?>
<!DOCTYPE html>
<html lang="fr" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO primaire -->
    <title><?= e($seoTitle) ?></title>
    <meta name="description" content="<?= e($seoDesc) ?>">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <!-- Langue & Auteur -->
    <meta name="language" content="fr">
    <meta name="author" content="<?= e(SITE_NAME) ?>">

    <!-- Open Graph (Facebook, WhatsApp, LinkedIn) -->
    <meta property="og:type"        content="<?= e($ogType) ?>">
    <meta property="og:title"       content="<?= e($seoTitle) ?>">
    <meta property="og:description" content="<?= e($seoDesc) ?>">
    <meta property="og:url"         content="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name"   content="<?= e(SITE_NAME) ?>">
    <meta property="og:image"       content="<?= e($ogImage) ?>">
    <meta property="og:image:alt"   content="<?= e(SITE_NAME) ?>">
    <meta property="og:locale"      content="fr_FR">

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:title"       content="<?= e($seoTitle) ?>">
    <meta name="twitter:description" content="<?= e($seoDesc) ?>">
    <meta name="twitter:image"       content="<?= e($ogImage) ?>">

    <!-- Favicon -->
    <link rel="icon"             type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
    <link rel="shortcut icon"    type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
    <link rel="apple-touch-icon"                  href="<?= BASE_URL ?>/assets/images/logo.jpg">

    <!-- Performance : preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Schema.org Organisation (toutes les pages) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Organization",
      "name": "<?= e(SITE_NAME) ?>",
      "url": "<?= BASE_URL ?>",
      "logo": "<?= BASE_URL ?>/assets/images/logo.jpg",
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "<?= e(SITE_PHONE) ?>",
        "contactType": "customer service",
        "availableLanguage": "French"
      },
      "sameAs": []
    }
    </script>

    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>
