<?php
require_once BASE_PATH . '/models/Category.php';
require_once BASE_PATH . '/models/Product.php';

$categoryModel = new Category();
$productModel  = new Product();

$category = $categoryModel->getBySlug($categorySlug ?? '');
if (!$category) {
    http_response_code(404);
    require BASE_PATH . '/views/404.php';
    exit;
}

$sortBy  = sanitize(getData('sort', 'newest'));
$page    = max(1, (int) getData('page', 1));
$perPage = PRODUCTS_PER_PAGE;

$filters = [
    'category_id' => $category['id'],
    'active_only' => true,
    'sort'        => $sortBy,
];

$total      = $productModel->count($filters);
$pagination = paginate($total, $perPage, $page);
$products   = $productModel->getAll($filters, $perPage, $pagination['offset']);

$pageTitle       = e($category['name']) . ' en gros - ' . SITE_NAME;
$metaDescription = $category['description'] ?? 'Achetez ' . $category['name'] . ' en gros sur HA Stock. Prix grossiste, palettes et lots disponibles.';

$paginationBaseUrl = BASE_URL . '/category/' . e($categorySlug) . '?sort=' . e($sortBy);

// Rediriger vers /shop avec filtre catégorie (utilise le même layout)
$_GET['category'] = $categorySlug;
require BASE_PATH . '/views/shop/index.php';
