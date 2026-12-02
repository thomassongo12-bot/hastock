<?php
// ============================================================
// HA Stock & Destock - Configuration principale
// COPIER ce fichier en config.php et remplir les valeurs
// ============================================================

define('ENVIRONMENT', 'production'); // 'development' ou 'production'

// Base de données — à remplir avec les infos Hostinger
define('DB_HOST', 'localhost');
define('DB_NAME', 'votre_base');
define('DB_USER', 'votre_user');
define('DB_PASS', 'votre_motdepasse');
define('DB_CHARSET', 'utf8mb4');

// Site
define('SITE_NAME_DEFAULT', 'HA Stock & Destock');
define('SITE_TAGLINE',      'Vente en gros et déstockage professionnel');
define('SITE_EMAIL_DEFAULT','contact@ha-stock.com');
define('SITE_PHONE_DEFAULT','+33 X XX XX XX XX');
if (!defined('CURRENCY_SYMBOL')) define('CURRENCY_SYMBOL', "\u{20AC}");
if (!defined('CURRENCY_CODE'))   define('CURRENCY_CODE', 'EUR');

// URL de base — mettre votre domaine Hostinger
if (!defined('BASE_URL')) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', $protocol . '://' . $host);
    // OU en dur pour la production :
    // define('BASE_URL', 'https://www.ha-stock.com');
}

define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('PRODUCTS_UPLOAD_PATH', UPLOAD_PATH . 'products/');
define('CATEGORIES_UPLOAD_PATH', UPLOAD_PATH . 'categories/');

define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);

define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 20);
define('ADMIN_ITEMS_PER_PAGE', 20);

define('SESSION_LIFETIME', 7200);
define('ADMIN_SESSION_LIFETIME', 3600);

// SMTP — email Hostinger
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'contact@ha-stock.com');
define('SMTP_PASS', 'votre_mot_de_passe_email');
define('SMTP_FROM_NAME', 'HA Stock & Destock');
define('SMTP_FROM_EMAIL', 'contact@ha-stock.com');

define('DEFAULT_SHIPPING_COST', 25.00);
define('FREE_SHIPPING_MINIMUM', 500.00);
define('CSRF_TOKEN_EXPIRY', 3600);

if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

date_default_timezone_set('Europe/Paris');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

// Paramètres dynamiques depuis BDD
function loadSiteSettings(): void
{
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]
        );
        $rows = $pdo->query(
            "SELECT setting_key, setting_value FROM site_settings
             WHERE setting_key IN ('site_name','site_email','site_phone','site_tagline','site_address','site_city','free_shipping_minimum','shipping_cost')"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        define('SITE_NAME',    $rows['site_name']    ?? SITE_NAME_DEFAULT);
        define('SITE_EMAIL',   $rows['site_email']   ?? SITE_EMAIL_DEFAULT);
        define('SITE_PHONE',   $rows['site_phone']   ?? SITE_PHONE_DEFAULT);
        define('SITE_ADDRESS', $rows['site_address'] ?? '');
        define('SITE_CITY',    $rows['site_city']    ?? '');

        if (!defined('DYNAMIC_SHIPPING_COST'))
            define('DYNAMIC_SHIPPING_COST', (float)($rows['shipping_cost'] ?? DEFAULT_SHIPPING_COST));
        if (!defined('DYNAMIC_FREE_SHIPPING'))
            define('DYNAMIC_FREE_SHIPPING', (float)($rows['free_shipping_minimum'] ?? FREE_SHIPPING_MINIMUM));

    } catch (Exception $e) {
        if (!defined('SITE_NAME'))    define('SITE_NAME',    SITE_NAME_DEFAULT);
        if (!defined('SITE_EMAIL'))   define('SITE_EMAIL',   SITE_EMAIL_DEFAULT);
        if (!defined('SITE_PHONE'))   define('SITE_PHONE',   SITE_PHONE_DEFAULT);
        if (!defined('SITE_ADDRESS')) define('SITE_ADDRESS', '');
        if (!defined('SITE_CITY'))    define('SITE_CITY',    '');
    }
}
loadSiteSettings();
