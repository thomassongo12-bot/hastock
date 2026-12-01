<?php
// ============================================================
// HA Stock & Destock - Routeur principal
// ============================================================

define('BASE_PATH', __DIR__);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Compteur de visites (1 visite unique par session) ----
if (empty($_SESSION['visit_counted'])) {
    try {
        $vdb = Database::getInstance();
        $vdb->query(
            'INSERT INTO page_visits (visit_date, ip_hash)
             VALUES (CURDATE(), ?)
             ON DUPLICATE KEY UPDATE visit_count = visit_count + 1',
            [md5(($_SERVER['REMOTE_ADDR'] ?? '') . date('Y-m-d'))]
        );
    } catch (Exception $e) { /* table pas encore créée — silencieux */ }
    $_SESSION['visit_counted'] = true;
}

// Récupérer l'URI et la nettoyer
$requestUri  = $_SERVER['REQUEST_URI'] ?? '/';
$queryPos    = strpos($requestUri, '?');
$requestPath = $queryPos !== false ? substr($requestUri, 0, $queryPos) : $requestUri;
$requestPath = rtrim($requestPath, '/');
$requestPath = $requestPath ?: '/';

// Supprimer le chemin de base si en sous-dossier (ex: /djamal)
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if ($scriptDir && strpos($requestPath, $scriptDir) === 0) {
    $requestPath = substr($requestPath, strlen($scriptDir));
    $requestPath = $requestPath ?: '/';
}

// Table de routage
$routes = [
    '/'              => ['view' => 'views/home/index.php'],
    '/shop'          => ['view' => 'views/shop/index.php'],
    '/cart'          => ['view' => 'views/cart/index.php'],
    '/checkout'      => ['view' => 'views/checkout/index.php'],
    '/quote'         => ['view' => 'views/quote/index.php'],
    '/about'         => ['view' => 'views/about/index.php'],
    '/faq'           => ['view' => 'views/faq/index.php'],
    '/contact'       => ['view' => 'views/contact/index.php'],
    '/terms'         => ['view' => 'views/terms/index.php'],
    '/privacy'       => ['view' => 'views/privacy/index.php'],
    '/order-success' => ['view' => 'views/checkout/success.php'],
];

// Charger les modèles nécessaires
require_once __DIR__ . '/models/Category.php';
require_once __DIR__ . '/models/Product.php';
require_once __DIR__ . '/models/Cart.php';
require_once __DIR__ . '/models/Order.php';
require_once __DIR__ . '/models/Quote.php';

$cart = new Cart();

// POST: Actions panier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_to_cart') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity  = max(1, (int) ($_POST['quantity'] ?? 1));
        $result    = $cart->add($productId, $quantity);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    if ($action === 'update_cart') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity  = (int) ($_POST['quantity'] ?? 1);
        $result    = $cart->update($productId, $quantity);
        header('Content-Type: application/json');
        echo json_encode(array_merge($result, [
            'subtotal'      => formatPrice($cart->getSubtotal()),
            'shipping_cost' => formatPrice($cart->getShippingCost()),
            'total'         => formatPrice($cart->getTotal()),
            'count'         => $cart->getTotalQuantity(),
        ]));
        exit;
    }

    if ($action === 'remove_from_cart') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $result    = $cart->remove($productId);
        header('Content-Type: application/json');
        echo json_encode(array_merge($result, [
            'count'         => $cart->getTotalQuantity(),
            'subtotal'      => formatPrice($cart->getSubtotal()),
            'shipping_cost' => formatPrice($cart->getShippingCost()),
            'total'         => formatPrice($cart->getTotal()),
        ]));
        exit;
    }

    if ($action === 'clear_cart') {
        $cart->clear();
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'newsletter_subscribe') {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        if ($email) {
            $db = Database::getInstance();
            try {
                $db->query(
                    'INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)',
                    [$email]
                );
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Inscription réussie !']);
            } catch (Exception $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'inscription.']);
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Email invalide.']);
        }
        exit;
    }
}

// Route statique
if (isset($routes[$requestPath])) {
    $viewFile = BASE_PATH . '/' . $routes[$requestPath]['view'];
    if (file_exists($viewFile)) {
        require $viewFile;
        exit;
    }
}

// Routes dynamiques
// /category/{slug}
if (preg_match('#^/category/([a-z0-9\-]+)$#', $requestPath, $matches)) {
    $categorySlug = $matches[1];
    require BASE_PATH . '/views/shop/category.php';
    exit;
}

// /product/{slug}
if (preg_match('#^/product/([a-z0-9\-]+)$#', $requestPath, $matches)) {
    $productSlug = $matches[1];
    require BASE_PATH . '/views/product/index.php';
    exit;
}

// 404
http_response_code(404);
require BASE_PATH . '/views/404.php';
