<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/models/Product.php';
require_once BASE_PATH . '/models/Category.php';

requireAdminAuth();

$productModel  = new Product();
$categoryModel = new Category();
$categories    = $categoryModel->getAll(false);
$db            = Database::getInstance();

$productId = (int) getData('id');
$product   = $productModel->getById($productId);
if (!$product) { setFlash('error', 'Produit introuvable.'); redirect('/admin/products.php'); }

$errors   = [];
$formData = $product;

// ---- Supprimer image galerie (form séparé, hors form principal) ----
if (isPost() && postData('action') === 'delete_image' && verifyCsrfToken()) {
    $imgId  = (int) postData('image_id');
    $imgRow = $db->fetchOne('SELECT image FROM product_images WHERE id=? AND product_id=?', [$imgId, $productId]);
    if ($imgRow) {
        deleteImage($imgRow['image'], 'products');
        $productModel->deleteImage($imgId);
        setFlash('success', 'Image galerie supprimée.');
    }
    redirect('/admin/product-edit.php?id=' . $productId);
}

// ---- Supprimer image principale (form séparé) ----
if (isPost() && postData('action') === 'delete_main_image' && verifyCsrfToken()) {
    if ($product['main_image']) {
        deleteImage($product['main_image'], 'products');
        $productModel->update($productId, ['main_image' => null]);
        setFlash('success', 'Image principale supprimée.');
    }
    redirect('/admin/product-edit.php?id=' . $productId);
}

// ---- Mise à jour produit (pas d'action spéciale) ----
if (isPost() && !postData('action')) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token invalide. Rechargez.';
    } else {
        $formData['name']              = sanitize(postData('name'));
        $formData['sku']               = sanitize(postData('sku'));
        $formData['category_id']       = (int) postData('category_id');
        $formData['price']             = (float) postData('price');
        $formData['old_price']         = postData('old_price') !== '' ? (float)postData('old_price') : null;
        $formData['wholesale_price']   = postData('wholesale_price') !== '' ? (float)postData('wholesale_price') : null;
        $formData['stock']             = (int) postData('stock');
        $formData['stock_minimum']     = (int) postData('stock_minimum', 5);
        $formData['min_order_qty']     = max(1, (int)postData('min_order_qty', 1));
        $formData['short_description'] = sanitize(postData('short_description'));
        $formData['description']       = postData('description');
        $formData['meta_title']        = sanitize(postData('meta_title'));
        $formData['meta_description']  = sanitize(postData('meta_description'));
        $formData['is_featured']       = isset($_POST['is_featured']) ? 1 : 0;
        $formData['is_active']         = isset($_POST['is_active']) ? 1 : 0;
        $formData['weight']            = postData('weight') !== '' ? (float)postData('weight') : null;
        $customSlug = sanitize(postData('slug'));
        $formData['slug'] = $customSlug ?: generateSlug($formData['name']);

        if (empty($formData['name']))       $errors[] = 'Nom requis.';
        if (empty($formData['sku']))        $errors[] = 'SKU requis.';
        if ($formData['category_id'] === 0) $errors[] = 'Catégorie requise.';
        if ($formData['price'] <= 0)        $errors[] = 'Prix > 0 requis.';
        if (empty($errors) && $productModel->skuExists($formData['sku'], $productId))
            $errors[] = 'Ce SKU est déjà utilisé.';

        // Nouvelle image principale
        if (!empty($_FILES['main_image']['name']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            $up = uploadImage($_FILES['main_image'], PRODUCTS_UPLOAD_PATH);
            if (!$up['success']) {
                $errors[] = 'Image principale : ' . $up['message'];
            } else {
                if ($product['main_image']) deleteImage($product['main_image'], 'products');
                $formData['main_image'] = $up['filename'];
            }
        }

        if (empty($errors)) {
            $productModel->update($productId, $formData);

            // Nouvelles images galerie
            $galleryOk = 0; $galleryErrors = [];
            if (!empty($_FILES['gallery_images']['name'])) {
                $total = count($_FILES['gallery_images']['name']);
                for ($i = 0; $i < $total; $i++) {
                    if ($_FILES['gallery_images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    if (empty($_FILES['gallery_images']['name'][$i]))           continue;
                    $file = [
                        'name'     => $_FILES['gallery_images']['name'][$i],
                        'type'     => $_FILES['gallery_images']['type'][$i],
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                        'error'    => $_FILES['gallery_images']['error'][$i],
                        'size'     => $_FILES['gallery_images']['size'][$i],
                    ];
                    $up = uploadImage($file, PRODUCTS_UPLOAD_PATH);
                    if ($up['success']) {
                        $productModel->addImage($productId, $up['filename'], $formData['name'], $i);
                        $galleryOk++;
                    } else {
                        $galleryErrors[] = $up['message'];
                    }
                }
            }

            $msg = 'Produit mis à jour.';
            if ($galleryOk > 0) $msg .= ' ' . $galleryOk . ' image(s) galerie ajoutée(s).';
            if ($galleryErrors) setFlash('warning', $msg . ' Erreurs : ' . implode(' | ', $galleryErrors));
            else setFlash('success', $msg);
            redirect('/admin/product-edit.php?id=' . $productId);
        }
    }
}

// Recharger après redirect
$product       = $productModel->getById($productId);
$productImages = $productModel->getImages($productId);

$pageTitle = 'Modifier : ' . e($product['name']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Admin</title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .upload-zone { border:2px dashed var(--border); border-radius:var(--radius-sm); padding:1.25rem; text-align:center; cursor:pointer; transition:all .25s; background:var(--light); position:relative; }
        .upload-zone:hover,.upload-zone.drag-over { border-color:var(--primary); background:rgba(227,93,37,.04); }
        .upload-zone input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
        .upload-zone i { font-size:1.75rem; color:var(--text-muted); margin-bottom:.4rem; display:block; }
        .upload-zone p { font-size:.82rem; color:var(--text-muted); margin:0; }
        .upload-zone strong { color:var(--primary); }
        .current-img-box { position:relative; margin-bottom:.75rem; }
        .current-img-box img { width:100%; max-height:180px; object-fit:contain; border-radius:var(--radius-sm); border:1px solid var(--border); }
        .new-preview-wrap { display:none; margin-top:.5rem; }
        .new-preview-wrap img { width:100%; max-height:140px; object-fit:contain; border-radius:var(--radius-sm); border:2px solid var(--success); }
        .new-badge { font-size:.78rem; color:var(--success); margin-top:.25rem; }
        .gallery-current-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:.6rem; margin-bottom:1rem; }
        .gal-item { position:relative; aspect-ratio:1; }
        .gal-item img { width:100%; height:100%; object-fit:cover; border-radius:var(--radius-sm); border:1px solid var(--border); }
        .gal-del { position:absolute; top:3px; right:3px; background:rgba(239,68,68,.85); color:#fff; border:none; border-radius:50%; width:22px; height:22px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:.65rem; }
        .gallery-preview-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:.6rem; margin-top:.75rem; }
        .gallery-preview-item { position:relative; aspect-ratio:1; }
        .gallery-preview-item img { width:100%; height:100%; object-fit:cover; border-radius:var(--radius-sm); border:2px solid var(--success); }
        .gallery-preview-item .del-prev { position:absolute; top:3px; right:3px; background:rgba(239,68,68,.85); color:#fff; border:none; border-radius:50%; width:22px; height:22px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:.65rem; }
        .upload-info { background:rgba(59,130,246,.08); border:1px solid rgba(59,130,246,.2); border-radius:var(--radius-sm); padding:.65rem 1rem; font-size:.82rem; color:#1e40af; margin-bottom:1rem; display:flex; gap:.5rem; align-items:center; }
    </style>
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>
    <div class="admin-content">
        <div class="admin-page-header">
            <div>
                <h1>Modifier le produit</h1>
                <nav class="breadcrumb">
                    <a href="<?= BASE_URL ?>/admin/products.php">Produits</a>
                    <i class="fas fa-chevron-right"></i>
                    <span><?= e(truncate($product['name'],35)) ?></span>
                </nav>
            </div>
            <div class="header-actions">
                <a href="<?= BASE_URL ?>/product/<?= e($product['slug']) ?>" target="_blank" class="btn btn-ghost">
                    <i class="fas fa-external-link-alt"></i> Voir
                </a>
                <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-ghost">Retour</a>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <ul style="margin:0;padding-left:1rem"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <?= renderFlash() ?>

        <div class="upload-info"><i class="fas fa-info-circle"></i> JPG, PNG, WEBP — max 5 Mo par image</div>

        <!-- ============================================================
             FORMULAIRES DE SUPPRESSION D'IMAGE — HORS DU FORM PRINCIPAL
             ============================================================ -->
        <?php if ($product['main_image']): ?>
        <form method="POST" id="delMainForm" style="display:none">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete_main_image">
        </form>
        <?php endif; ?>

        <?php foreach ($productImages as $img): ?>
        <form method="POST" id="delImg<?= $img['id'] ?>" style="display:none">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete_image">
            <input type="hidden" name="image_id" value="<?= $img['id'] ?>">
        </form>
        <?php endforeach; ?>

        <!-- ============================================================
             FORMULAIRE PRINCIPAL (MISE À JOUR)
             ============================================================ -->
        <form method="POST" enctype="multipart/form-data" novalidate id="productForm">
            <?= csrfField() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
            <!-- PAS de champ "action" ici — le POST sans action = mise à jour -->

            <div class="admin-grid-form">
                <!-- COLONNE PRINCIPALE -->
                <div class="form-main">
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-info-circle"></i> Informations générales</h3></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Nom <span class="required">*</span></label>
                                <input type="text" name="name" required value="<?= e($formData['name']) ?>">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Slug SEO</label>
                                    <input type="text" name="slug" value="<?= e($formData['slug']) ?>">
                                </div>
                                <div class="form-group">
                                    <label>SKU <span class="required">*</span></label>
                                    <input type="text" name="sku" required value="<?= e($formData['sku']) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Catégorie <span class="required">*</span></label>
                                <select name="category_id" required>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $formData['category_id']==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description courte</label>
                                <textarea name="short_description" rows="3"><?= e($formData['short_description']??'') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Description complète</label>
                                <textarea name="description" rows="8"><?= e($formData['description']??'') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Galerie actuelle -->
                    <?php if (!empty($productImages)): ?>
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-images"></i> Galerie actuelle (<?= count($productImages) ?> image<?= count($productImages)>1?'s':'' ?>)</h3>
                            <small style="color:var(--text-muted)">Cliquer × pour supprimer une image</small>
                        </div>
                        <div class="card-body">
                            <div class="gallery-current-grid">
                                <?php foreach ($productImages as $img): ?>
                                <div class="gal-item">
                                    <img src="<?= e(getProductImageUrl($img['image'])) ?>" alt="">
                                    <!-- Bouton qui soumet le form de suppression séparé -->
                                    <button type="button" class="gal-del"
                                            onclick="if(confirm('Supprimer cette image ?')) document.getElementById('delImg<?= $img['id'] ?>').submit()"
                                            title="Supprimer">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-search"></i> SEO</h3></div>
                        <div class="card-body">
                            <div class="form-group"><label>Meta Title</label><input type="text" name="meta_title" value="<?= e($formData['meta_title']??'') ?>"></div>
                            <div class="form-group"><label>Meta Description</label><textarea name="meta_description" rows="3"><?= e($formData['meta_description']??'') ?></textarea></div>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR -->
                <div class="form-sidebar">
                    <!-- Image principale -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-image"></i> Image principale</h3></div>
                        <div class="card-body">
                            <?php if ($product['main_image']): ?>
                            <div class="current-img-box">
                                <img src="<?= e(getProductImageUrl($product['main_image'])) ?>" alt="Image actuelle" id="currentMainImg">
                                <button type="button"
                                        style="position:absolute;top:6px;right:6px;background:rgba(239,68,68,.9);color:#fff;border:none;border-radius:6px;padding:.3rem .65rem;cursor:pointer;font-size:.75rem;"
                                        onclick="if(confirm('Supprimer l\'image principale ?')) document.getElementById('delMainForm').submit()">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                            <p style="font-size:.8rem;color:var(--text-muted);margin-bottom:.5rem">Remplacer par :</p>
                            <?php endif; ?>
                            <div class="upload-zone" id="mainZone">
                                <input type="file" name="main_image" id="mainInput"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       onchange="previewMain(this)">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p><strong>Cliquez ou glissez</strong></p>
                                <p>JPG, PNG, WEBP — max 5 Mo</p>
                            </div>
                            <div class="new-preview-wrap" id="newPreviewWrap">
                                <img id="newPreviewImg" src="" alt="">
                                <p class="new-badge" id="newBadge"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Ajouter images galerie -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-plus-circle"></i> Ajouter à la galerie</h3></div>
                        <div class="card-body">
                            <div class="upload-zone" id="galleryZone">
                                <input type="file" name="gallery_images[]" id="galleryInput"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       multiple>
                                <i class="fas fa-photo-video"></i>
                                <p><strong>Cliquez ou glissez</strong> plusieurs images</p>
                                <p>JPG, PNG, WEBP — sélection multiple</p>
                            </div>
                            <div class="gallery-preview-grid" id="galleryPreviewGrid"></div>
                            <p id="galleryCount" style="font-size:.82rem;color:var(--text-muted);margin-top:.5rem"></p>
                        </div>
                    </div>

                    <!-- Prix -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-euro-sign"></i> Prix</h3></div>
                        <div class="card-body">
                            <div class="form-group"><label>Prix (€) <span class="required">*</span></label><input type="number" name="price" step="0.01" min="0.01" required value="<?= e($formData['price']) ?>"></div>
                            <div class="form-group"><label>Ancien prix (€)</label><input type="number" name="old_price" step="0.01" min="0" value="<?= e($formData['old_price']??'') ?>"></div>
                            <div class="form-group"><label>Prix grossiste (€)</label><input type="number" name="wholesale_price" step="0.01" min="0" value="<?= e($formData['wholesale_price']??'') ?>"></div>
                        </div>
                    </div>

                    <!-- Stock -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-warehouse"></i> Stock</h3></div>
                        <div class="card-body">
                            <div class="form-group"><label>Stock actuel</label><input type="number" name="stock" min="0" value="<?= e($formData['stock']) ?>"></div>
                            <div class="form-group"><label>Stock minimum</label><input type="number" name="stock_minimum" min="0" value="<?= e($formData['stock_minimum']) ?>"></div>
                            <div class="form-group"><label>Qté min. commande</label><input type="number" name="min_order_qty" min="1" value="<?= e($formData['min_order_qty']) ?>"></div>
                            <div class="form-group"><label>Poids (kg)</label><input type="number" name="weight" step="0.01" min="0" value="<?= e($formData['weight']??'') ?>"></div>
                        </div>
                    </div>

                    <!-- Options -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-sliders-h"></i> Options</h3></div>
                        <div class="card-body">
                            <label class="toggle-label">
                                <input type="checkbox" name="is_active" value="1" <?= $formData['is_active']?'checked':'' ?>>
                                <span class="toggle-slider"></span><span>Produit actif</span>
                            </label>
                            <label class="toggle-label" style="margin-top:.75rem">
                                <input type="checkbox" name="is_featured" value="1" <?= $formData['is_featured']?'checked':'' ?>>
                                <span class="toggle-slider"></span><span>Produit vedette</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitBtn">
                        <i class="fas fa-save"></i> Mettre à jour
                    </button>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-ghost btn-full" style="margin-top:.5rem">Annuler</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function previewMain(input) {
    if (!input.files?.[0]) return;
    const file = input.files[0];
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { alert('JPG, PNG ou WEBP uniquement.'); input.value=''; return; }
    if (file.size > 5*1024*1024) { alert('Max 5 Mo.'); input.value=''; return; }
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('newPreviewImg').src = e.target.result;
        document.getElementById('newPreviewWrap').style.display = 'block';
        document.getElementById('newBadge').textContent = '✓ ' + file.name + ' (' + (file.size/1024).toFixed(0) + ' Ko)';
        document.getElementById('mainZone').style.borderColor = 'var(--success)';
    };
    reader.readAsDataURL(file);
}

// Accumulation galerie
let galleryDT = new DataTransfer();

document.getElementById('galleryInput')?.addEventListener('change', function() {
    Array.from(this.files).forEach(file => {
        const exists = Array.from(galleryDT.files).some(f => f.name===file.name && f.size===file.size);
        if (!exists && ['image/jpeg','image/png','image/webp'].includes(file.type)) {
            galleryDT.items.add(file);
        }
    });
    this.files = galleryDT.files;
    renderGalleryPreview();
});

function renderGalleryPreview() {
    const grid  = document.getElementById('galleryPreviewGrid');
    const count = document.getElementById('galleryCount');
    grid.innerHTML = '';
    Array.from(galleryDT.files).forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = ev => {
            const item = document.createElement('div');
            item.className = 'gallery-preview-item';
            item.innerHTML = '<img src="'+ev.target.result+'" title="'+file.name+'" alt="">'
                + '<button type="button" class="del-prev" onclick="removeGalleryItem('+i+')" title="Retirer"><i class="fas fa-times"></i></button>';
            grid.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
    count.textContent = galleryDT.files.length > 0
        ? galleryDT.files.length + ' image(s) — seront ajoutées à la galerie'
        : '';
}

function removeGalleryItem(idx) {
    const newDT = new DataTransfer();
    Array.from(galleryDT.files).forEach((f,i) => { if(i!==idx) newDT.items.add(f); });
    galleryDT = newDT;
    document.getElementById('galleryInput').files = galleryDT.files;
    renderGalleryPreview();
}

document.getElementById('productForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mise à jour...';
});
</script>
</body>
</html>
