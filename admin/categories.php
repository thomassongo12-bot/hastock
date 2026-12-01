<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/models/Category.php';

requireAdminAuth();

$categoryModel = new Category();
$errors = [];
$editCat = null;

if (isPost()) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token invalide.';
    } else {
        $action = postData('action');

        if ($action === 'create' || $action === 'update') {
            $data = [
                'name'        => sanitize(postData('name')),
                'slug'        => sanitize(postData('slug')),
                'description' => sanitize(postData('description')),
                'sort_order'  => (int) postData('sort_order', 0),
                'is_active'   => postData('is_active') ? 1 : 0,
            ];
            $data['slug'] = $data['slug'] ?: generateSlug($data['name']);

            if (empty($data['name'])) $errors[] = 'Le nom est requis.';

            if (!empty($_FILES['image']['name'])) {
                $upload = uploadImage($_FILES['image'], CATEGORIES_UPLOAD_PATH);
                if ($upload['success']) {
                    $data['image'] = $upload['filename'];
                } else {
                    $errors[] = $upload['message'];
                }
            }

            if (empty($errors)) {
                if ($action === 'create') {
                    $categoryModel->create($data);
                    setFlash('success', 'Catégorie créée.');
                } else {
                    $id = (int) postData('category_id');
                    $categoryModel->update($id, $data);
                    setFlash('success', 'Catégorie mise à jour.');
                }
                redirect('/admin/categories.php');
            }
        } elseif ($action === 'delete') {
            $id = (int) postData('category_id');
            if (!$categoryModel->delete($id)) {
                setFlash('error', 'Impossible de supprimer cette catégorie (des produits y sont liés).');
            } else {
                setFlash('success', 'Catégorie supprimée.');
            }
            redirect('/admin/categories.php');
        } elseif ($action === 'toggle') {
            $id = (int) postData('category_id');
            $categoryModel->toggleStatus($id);
            redirect('/admin/categories.php');
        }
    }
}

$editId = (int) getData('edit');
if ($editId) $editCat = $categoryModel->getById($editId);

$categories = $categoryModel->getAll(false);
$pageTitle  = 'Catégories - Administration HA Stock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>
    <div class="admin-content">
        <div class="admin-page-header">
            <h1>Catégories</h1>
        </div>
        <?= renderFlash() ?>
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <div class="admin-grid-2">
            <!-- Formulaire création/édition -->
            <div class="admin-card">
                <div class="card-header"><h3><?= $editCat ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h3></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="<?= $editCat ? 'update' : 'create' ?>">
                        <?php if ($editCat): ?>
                        <input type="hidden" name="category_id" value="<?= $editCat['id'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Nom <span class="required">*</span></label>
                            <input type="text" name="name" required value="<?= e($editCat['name'] ?? '') ?>" placeholder="Nom de la catégorie">
                        </div>
                        <div class="form-group">
                            <label>Slug SEO</label>
                            <input type="text" name="slug" value="<?= e($editCat['slug'] ?? '') ?>" placeholder="Généré automatiquement">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3"><?= e($editCat['description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Ordre d'affichage</label>
                            <input type="number" name="sort_order" value="<?= e($editCat['sort_order'] ?? 0) ?>">
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            <?php if (!empty($editCat['image'])): ?>
                            <img src="<?= e(getCategoryImageUrl($editCat['image'])) ?>" class="current-img-preview" alt="">
                            <?php endif; ?>
                            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <label class="toggle-label">
                            <input type="checkbox" name="is_active" value="1" <?= ($editCat['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span><span>Catégorie active</span>
                        </label>

                        <div style="margin-top:1.5rem; display:flex; gap:1rem; flex-wrap:wrap">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?= $editCat ? 'Mettre à jour' : 'Créer' ?>
                            </button>
                            <?php if ($editCat): ?>
                            <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-ghost">Annuler</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste catégories -->
            <div class="admin-card">
                <div class="card-header"><h3>Catégories (<?= count($categories) ?>)</h3></div>
                <div class="card-body table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>Image</th><th>Nom</th><th>Produits</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <img src="<?= e(getCategoryImageUrl($cat['image'])) ?>" 
                                         alt="" class="table-product-img"
                                         onerror="this.src='<?= BASE_URL ?>/assets/images/no-category.jpg'">
                                </td>
                                <td>
                                    <strong><?= e($cat['name']) ?></strong><br>
                                    <small class="text-muted">/category/<?= e($cat['slug']) ?></small>
                                </td>
                                <td><?= (int)$cat['product_count'] ?></td>
                                <td><span class="status-dot <?= $cat['is_active'] ? 'active' : 'inactive' ?>"><?= $cat['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                                <td class="actions-cell">
                                    <a href="<?= BASE_URL ?>/admin/categories.php?edit=<?= $cat['id'] ?>" class="btn-icon" title="Modifier"><i class="fas fa-edit"></i></a>
                                    <form method="POST" style="display:inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn-icon" title="Activer/Désactiver"><i class="fas fa-power-off"></i></button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
