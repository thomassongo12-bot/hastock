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
$errors        = [];
$formData      = ['is_active'=>1,'is_featured'=>0,'stock'=>0,'stock_minimum'=>5,'min_order_qty'=>1];

if (isPost()) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token de sécurité invalide.';
    } else {
        $formData['name']              = sanitize(postData('name'));
        $formData['sku']               = sanitize(postData('sku'));
        $formData['category_id']       = (int) postData('category_id');
        $formData['price']             = (float) postData('price');
        $formData['old_price']         = postData('old_price') !== '' ? (float) postData('old_price') : null;
        $formData['wholesale_price']   = postData('wholesale_price') !== '' ? (float) postData('wholesale_price') : null;
        $formData['stock']             = (int) postData('stock');
        $formData['stock_minimum']     = (int) postData('stock_minimum', 5);
        $formData['min_order_qty']     = max(1, (int) postData('min_order_qty', 1));
        $formData['short_description'] = sanitize(postData('short_description'));
        $formData['description']       = postData('description');
        $formData['meta_title']        = sanitize(postData('meta_title'));
        $formData['meta_description']  = sanitize(postData('meta_description'));
        $formData['is_featured']       = isset($_POST['is_featured']) ? 1 : 0;
        $formData['is_active']         = isset($_POST['is_active']) ? 1 : 0;
        $formData['weight']            = postData('weight') !== '' ? (float) postData('weight') : null;
        $customSlug = sanitize(postData('slug'));
        $formData['slug'] = $customSlug ?: generateSlug($formData['name']);

        if (empty($formData['name']))       $errors[] = 'Le nom est requis.';
        if (empty($formData['sku']))        $errors[] = 'Le SKU est requis.';
        if ($formData['category_id'] === 0) $errors[] = 'La catégorie est requise.';
        if ($formData['price'] <= 0)        $errors[] = 'Le prix doit être > 0.';
        if (empty($errors) && $productModel->skuExists($formData['sku']))
            $errors[] = 'Ce SKU est déjà utilisé.';
        if (empty($errors) && $productModel->slugExists($formData['slug']))
            $formData['slug'] .= '-' . time();

        // ---- Image principale ----
        if (!empty($_FILES['main_image']['name']) && $_FILES['main_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = uploadImage($_FILES['main_image'], PRODUCTS_UPLOAD_PATH);
            if (!$up['success']) $errors[] = 'Image principale : ' . $up['message'];
            else $formData['main_image'] = $up['filename'];
        }

        if (empty($errors)) {
            $productId = $productModel->create($formData);

            // ---- Galerie : chaque fichier uploadé séparément ----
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
                        $galleryErrors[] = 'Image ' . ($i+1) . ' : ' . $up['message'];
                    }
                }
            }

            $msg = 'Produit "' . $formData['name'] . '" créé.';
            if ($galleryOk > 0) $msg .= ' ' . $galleryOk . ' image(s) galerie ajoutée(s).';
            if (!empty($galleryErrors)) {
                setFlash('warning', $msg . ' Erreurs galerie : ' . implode(' | ', $galleryErrors));
            } else {
                setFlash('success', $msg);
            }
            redirect('/admin/products.php');
        }
    }
}

$pageTitle = 'Ajouter un produit - Administration HA Stock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .upload-zone {
            border: 2px dashed var(--border); border-radius: var(--radius-sm);
            padding: 1.5rem; text-align: center; cursor: pointer;
            transition: all .25s; background: var(--light); position: relative;
        }
        .upload-zone:hover, .upload-zone.drag-over { border-color: var(--primary); background: rgba(227,93,37,.04); }
        .upload-zone input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .upload-zone i { font-size: 2rem; color: var(--text-muted); margin-bottom: .5rem; display: block; }
        .upload-zone p { font-size: .875rem; color: var(--text-muted); margin: 0; }
        .upload-zone strong { color: var(--primary); }
        .main-preview-wrap { display: none; margin-top: .75rem; position: relative; }
        .main-preview-wrap img { width: 100%; max-height: 200px; object-fit: contain; border-radius: var(--radius-sm); border: 1px solid var(--border); }
        .remove-main-btn { position: absolute; top: 6px; right: 6px; background: rgba(239,68,68,.9); color: #fff; border: none; border-radius: 6px; padding: .3rem .65rem; cursor: pointer; font-size: .75rem; }
        .gallery-preview-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: .6rem; margin-top: .75rem; }
        .gallery-preview-item { position: relative; aspect-ratio: 1; }
        .gallery-preview-item img { width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border); }
        .gallery-preview-item .del-prev { position: absolute; top: 3px; right: 3px; background: rgba(239,68,68,.85); color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: .65rem; }
        .upload-info { background: rgba(59,130,246,.08); border: 1px solid rgba(59,130,246,.2); border-radius: var(--radius-sm); padding: .65rem 1rem; font-size: .82rem; color: #1e40af; margin-bottom: 1rem; display: flex; gap: .5rem; align-items: center; }
    </style>
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>
    <div class="admin-content">
        <div class="admin-page-header">
            <div>
                <h1>Ajouter un produit</h1>
                <nav class="breadcrumb"><a href="<?= BASE_URL ?>/admin/products.php">Produits</a> <i class="fas fa-chevron-right"></i> <span>Ajouter</span></nav>
            </div>
            <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <ul style="margin:0;padding-left:1rem"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <div class="upload-info"><i class="fas fa-info-circle"></i> JPG, PNG, WEBP — max 5 Mo par image</div>

        <form method="POST" enctype="multipart/form-data" novalidate id="productForm">
            <?= csrfField() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

            <div class="admin-grid-form">
                <!-- COLONNE PRINCIPALE -->
                <div class="form-main">
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-info-circle"></i> Informations générales</h3></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="name">Nom du produit <span class="required">*</span></label>
                                <input type="text" id="name" name="name" required value="<?= e($formData['name'] ?? '') ?>" placeholder="Ex: Palette Smartphones Android 50 unités">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="slug">Slug SEO</label>
                                    <input type="text" id="slug" name="slug" value="<?= e($formData['slug'] ?? '') ?>" placeholder="genere-automatiquement">
                                </div>
                                <div class="form-group">
                                    <label for="sku">SKU / Référence <span class="required">*</span></label>
                                    <input type="text" id="sku" name="sku" required value="<?= e($formData['sku'] ?? '') ?>" placeholder="Ex: ELEC-001">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="category_id">Catégorie <span class="required">*</span></label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">— Sélectionner —</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($formData['category_id']??0)==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description courte</label>
                                <textarea name="short_description" rows="3" placeholder="Résumé affiché dans les listes"><?= e($formData['short_description'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Description complète</label>
                                <textarea name="description" rows="8" placeholder="Description détaillée (HTML accepté)"><?= e($formData['description'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-search"></i> SEO</h3></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Meta Title</label>
                                <input type="text" name="meta_title" value="<?= e($formData['meta_title'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Meta Description</label>
                                <textarea name="meta_description" rows="3"><?= e($formData['meta_description'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR -->
                <div class="form-sidebar">
                    <!-- IMAGE PRINCIPALE -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-image"></i> Image principale</h3></div>
                        <div class="card-body">
                            <div class="upload-zone" id="mainZone">
                                <input type="file" name="main_image" id="mainInput"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       onchange="previewMain(this)">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p><strong>Cliquez ou glissez</strong> une image</p>
                                <p>JPG, PNG, WEBP — max 5 Mo</p>
                            </div>
                            <div class="main-preview-wrap" id="mainPreviewWrap">
                                <img id="mainPreviewImg" src="" alt="">
                                <button type="button" class="remove-main-btn" onclick="removeMain()"><i class="fas fa-times"></i> Supprimer</button>
                            </div>
                        </div>
                    </div>

                    <!-- GALERIE -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-images"></i> Galerie d'images</h3></div>
                        <div class="card-body">
                            <div class="upload-zone" id="galleryZone">
                                <input type="file" name="gallery_images[]" id="galleryInput"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       multiple>
                                <i class="fas fa-photo-video"></i>
                                <p><strong>Cliquez ou glissez</strong> plusieurs images</p>
                                <p>JPG, PNG, WEBP — max 5 Mo chacune — sélection multiple</p>
                            </div>
                            <div class="gallery-preview-grid" id="galleryPreviewGrid"></div>
                            <p id="galleryCount" style="font-size:.82rem;color:var(--text-muted);margin-top:.5rem"></p>
                        </div>
                    </div>

                    <!-- PRIX -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-euro-sign"></i> Prix</h3></div>
                        <div class="card-body">
                            <div class="form-group"><label>Prix (€) <span class="required">*</span></label><input type="number" name="price" step="0.01" min="0.01" required value="<?= e($formData['price'] ?? '') ?>"></div>
                            <div class="form-group"><label>Ancien prix (€)</label><input type="number" name="old_price" step="0.01" min="0" value="<?= e($formData['old_price'] ?? '') ?>"></div>
                            <div class="form-group"><label>Prix grossiste (€)</label><input type="number" name="wholesale_price" step="0.01" min="0" value="<?= e($formData['wholesale_price'] ?? '') ?>"></div>
                        </div>
                    </div>

                    <!-- STOCK -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-warehouse"></i> Stock</h3></div>
                        <div class="card-body">
                            <div class="form-group"><label>Stock actuel</label><input type="number" name="stock" min="0" value="<?= e($formData['stock'] ?? 0) ?>"></div>
                            <div class="form-group"><label>Stock minimum (alerte)</label><input type="number" name="stock_minimum" min="0" value="<?= e($formData['stock_minimum'] ?? 5) ?>"></div>
                            <div class="form-group"><label>Quantité min. commande</label><input type="number" name="min_order_qty" min="1" value="<?= e($formData['min_order_qty'] ?? 1) ?>"></div>
                            <div class="form-group"><label>Poids (kg)</label><input type="number" name="weight" step="0.01" min="0" value="<?= e($formData['weight'] ?? '') ?>"></div>
                        </div>
                    </div>

                    <!-- OPTIONS -->
                    <div class="admin-card">
                        <div class="card-header"><h3><i class="fas fa-sliders-h"></i> Options</h3></div>
                        <div class="card-body">
                            <label class="toggle-label">
                                <input type="checkbox" name="is_active" value="1" <?= ($formData['is_active']??1)?'checked':'' ?>>
                                <span class="toggle-slider"></span><span>Produit actif</span>
                            </label>
                            <label class="toggle-label" style="margin-top:.75rem">
                                <input type="checkbox" name="is_featured" value="1" <?= ($formData['is_featured']??0)?'checked':'' ?>>
                                <span class="toggle-slider"></span><span>Produit vedette</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitBtn">
                        <i class="fas fa-save"></i> Enregistrer le produit
                    </button>
                    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-ghost btn-full" style="margin-top:.5rem">Annuler</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-slug
const nameInput = document.getElementById('name');
const slugInput = document.getElementById('slug');
let slugManual  = false;
nameInput?.addEventListener('input', function() {
    if (!slugManual) {
        slugInput.value = this.value.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g,'')
            .replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
    }
});
slugInput?.addEventListener('input', () => { slugManual = true; });

// Prévisualisation image principale
function previewMain(input) {
    if (!input.files?.[0]) return;
    const file = input.files[0];
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) {
        alert('Format non supporté. JPG, PNG ou WEBP uniquement.');
        input.value = ''; return;
    }
    if (file.size > 5*1024*1024) { alert('Fichier trop volumineux (max 5 Mo).'); input.value = ''; return; }
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('mainPreviewImg').src = e.target.result;
        document.getElementById('mainPreviewWrap').style.display = 'block';
        document.getElementById('mainZone').style.borderColor = 'var(--success)';
    };
    reader.readAsDataURL(file);
}
function removeMain() {
    document.getElementById('mainInput').value = '';
    document.getElementById('mainPreviewWrap').style.display = 'none';
    document.getElementById('mainZone').style.borderColor = '';
}

// Prévisualisation galerie — accumulation des fichiers (DataTransfer)
let galleryDT = new DataTransfer();

document.getElementById('galleryInput')?.addEventListener('change', function() {
    const grid  = document.getElementById('galleryPreviewGrid');
    const count = document.getElementById('galleryCount');

    // Ajouter les nouveaux fichiers à l'accumulation
    Array.from(this.files).forEach(file => {
        // Éviter les doublons (même nom + taille)
        const exists = Array.from(galleryDT.files).some(f => f.name === file.name && f.size === file.size);
        if (!exists && ['image/jpeg','image/png','image/webp'].includes(file.type)) {
            galleryDT.items.add(file);
        }
    });

    // Réassigner l'input avec tous les fichiers accumulés
    this.files = galleryDT.files;

    // Reconstruire la prévisualisation complète
    grid.innerHTML = '';
    Array.from(galleryDT.files).forEach((file, idx) => {
        const reader = new FileReader();
        reader.onload = e => {
            const item = document.createElement('div');
            item.className = 'gallery-preview-item';
            item.dataset.idx = idx;
            item.innerHTML = '<img src="' + e.target.result + '" title="' + file.name + '" alt="">'
                + '<button type="button" class="del-prev" onclick="removeGalleryItem(' + idx + ')" title="Retirer"><i class="fas fa-times"></i></button>';
            grid.appendChild(item);
        };
        reader.readAsDataURL(file);
    });

    count.textContent = galleryDT.files.length > 0
        ? galleryDT.files.length + ' image(s) sélectionnée(s)'
        : '';
});

function removeGalleryItem(idx) {
    const newDT = new DataTransfer();
    Array.from(galleryDT.files).forEach((file, i) => {
        if (i !== idx) newDT.items.add(file);
    });
    galleryDT = newDT;
    // Réassigner l'input
    document.getElementById('galleryInput').files = galleryDT.files;
    // Redéclencher la prévisualisation
    document.getElementById('galleryInput').dispatchEvent(new Event('change'));
    // Annuler le dispatchEvent récursif en reconstruisant manuellement
    const grid  = document.getElementById('galleryPreviewGrid');
    const count = document.getElementById('galleryCount');
    grid.innerHTML = '';
    Array.from(galleryDT.files).forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = ev => {
            const item = document.createElement('div');
            item.className = 'gallery-preview-item';
            item.innerHTML = '<img src="' + ev.target.result + '" title="' + file.name + '" alt="">'
                + '<button type="button" class="del-prev" onclick="removeGalleryItem(' + i + ')" title="Retirer"><i class="fas fa-times"></i></button>';
            grid.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
    count.textContent = galleryDT.files.length > 0
        ? galleryDT.files.length + ' image(s) sélectionnée(s)'
        : '';
}

// Anti double-submit
document.getElementById('productForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
});
</script>
</body>
</html>
