<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';

requireAdminAuth();
$db = Database::getInstance();

// Ajouter colonne avatar si absente
try {
    $db->query("ALTER TABLE reviews ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) DEFAULT NULL AFTER is_featured");
} catch (Exception $e) { /* colonne déjà existante */ }

// Créer dossier upload reviews
$reviewsUploadPath = UPLOAD_PATH . 'reviews/';
if (!is_dir($reviewsUploadPath)) mkdir($reviewsUploadPath, 0755, true);

// ---- Actions POST ----
if (isPost() && verifyCsrfToken()) {
    $action = postData('action');

    // Créer un avis
    if ($action === 'create') {
        $data = [
            'customer_name'    => sanitize(postData('customer_name')),
            'customer_company' => sanitize(postData('customer_company')),
            'rating'           => max(1, min(5, (int)postData('rating', 5))),
            'comment'          => sanitize(postData('comment')),
            'is_approved'      => isset($_POST['is_approved']) ? 1 : 0,
            'is_featured'      => isset($_POST['is_featured']) ? 1 : 0,
            'avatar'           => null,
        ];

        if (empty($data['customer_name'])) {
            setFlash('error', 'Le nom est requis.');
            redirect('/admin/reviews.php');
        }

        // Upload avatar
        if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $up = uploadImage($_FILES['avatar'], $reviewsUploadPath);
            if ($up['success']) $data['avatar'] = $up['filename'];
        }

        $db->query(
            'INSERT INTO reviews (customer_name,customer_company,rating,comment,is_approved,is_featured,avatar)
             VALUES (?,?,?,?,?,?,?)',
            array_values($data)
        );
        setFlash('success', 'Avis ajouté avec succès.');
        redirect('/admin/reviews.php');
    }

    // Supprimer
    if ($action === 'delete') {
        $id  = (int)postData('review_id');
        $row = $db->fetchOne('SELECT avatar FROM reviews WHERE id=?', [$id]);
        if ($row && $row['avatar']) deleteImage($row['avatar'], 'reviews');
        $db->query('DELETE FROM reviews WHERE id=?', [$id]);
        setFlash('success', 'Avis supprimé.');
        redirect('/admin/reviews.php');
    }

    // Basculer approbation / vedette
    if ($action === 'toggle_approved') {
        $db->query('UPDATE reviews SET is_approved = NOT is_approved WHERE id=?', [(int)postData('review_id')]);
        redirect('/admin/reviews.php');
    }
    if ($action === 'toggle_featured') {
        $db->query('UPDATE reviews SET is_featured = NOT is_featured WHERE id=?', [(int)postData('review_id')]);
        redirect('/admin/reviews.php');
    }
}

$reviews = $db->fetchAll('SELECT * FROM reviews ORDER BY created_at DESC');
$pageTitle = 'Avis Clients - Administration HA Stock';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .avatar-preview { width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid var(--border); }
        .avatar-placeholder { width:60px;height:60px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem; }
        .star-rating { color:var(--warning); }
        .upload-zone { border:2px dashed var(--border);border-radius:8px;padding:1rem;text-align:center;cursor:pointer;position:relative;background:var(--light); }
        .upload-zone input { position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%; }
        .upload-zone i { font-size:1.5rem;color:var(--text-muted);display:block;margin-bottom:.25rem; }
        .avatar-new-preview { display:none;width:70px;height:70px;border-radius:50%;object-fit:cover;margin:0.5rem auto 0;border:2px solid var(--success); }
    </style>
</head>
<body class="admin-body">
<?php require BASE_PATH . '/admin/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php require BASE_PATH . '/admin/partials/topbar.php'; ?>
    <div class="admin-content">
        <div class="admin-page-header">
            <div>
                <h1>Avis Clients</h1>
                <p><?= count($reviews) ?> avis au total</p>
            </div>
        </div>
        <?= renderFlash() ?>

        <div class="admin-grid-2">
            <!-- Formulaire ajout -->
            <div class="admin-card">
                <div class="card-header"><h3><i class="fas fa-plus-circle"></i> Ajouter un avis</h3></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

                        <div class="form-group">
                            <label>Photo de profil</label>
                            <div class="upload-zone">
                                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp"
                                       onchange="previewAvatar(this)">
                                <i class="fas fa-user-circle"></i>
                                <p style="font-size:.82rem;color:var(--text-muted);margin:0">JPG, PNG, WEBP</p>
                            </div>
                            <img id="avatarPreview" class="avatar-new-preview" src="" alt="">
                        </div>

                        <div class="form-group">
                            <label>Nom du client <span class="required">*</span></label>
                            <input type="text" name="customer_name" required placeholder="Prénom Nom">
                        </div>
                        <div class="form-group">
                            <label>Entreprise</label>
                            <input type="text" name="customer_company" placeholder="Nom de l'entreprise (optionnel)">
                        </div>
                        <div class="form-group">
                            <label>Note</label>
                            <select name="rating">
                                <option value="5">⭐⭐⭐⭐⭐ — Excellent (5/5)</option>
                                <option value="4">⭐⭐⭐⭐ — Très bien (4/5)</option>
                                <option value="3">⭐⭐⭐ — Bien (3/5)</option>
                                <option value="2">⭐⭐ — Moyen (2/5)</option>
                                <option value="1">⭐ — Mauvais (1/5)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Commentaire</label>
                            <textarea name="comment" rows="4" placeholder="Témoignage du client..."></textarea>
                        </div>
                        <label class="toggle-label">
                            <input type="checkbox" name="is_approved" value="1" checked>
                            <span class="toggle-slider"></span><span>Approuvé (visible)</span>
                        </label>
                        <label class="toggle-label" style="margin-top:.75rem">
                            <input type="checkbox" name="is_featured" value="1" checked>
                            <span class="toggle-slider"></span><span>Vedette (affiché en accueil)</span>
                        </label>
                        <button type="submit" class="btn btn-primary btn-full" style="margin-top:1.25rem">
                            <i class="fas fa-save"></i> Ajouter l'avis
                        </button>
                    </form>
                </div>
            </div>

            <!-- Liste des avis -->
            <div class="admin-card">
                <div class="card-header"><h3><i class="fas fa-star"></i> Tous les avis</h3></div>
                <div class="card-body table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Note</th>
                                <th>Commentaire</th>
                                <th>Visible</th>
                                <th>Vedette</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem">
                                    <?php if (!empty($r['avatar']) && file_exists(UPLOAD_PATH . 'reviews/' . $r['avatar'])): ?>
                                    <img src="<?= e(UPLOAD_URL . 'reviews/' . $r['avatar']) ?>" class="avatar-preview" alt="">
                                    <?php else: ?>
                                    <div class="avatar-placeholder"><?= mb_strtoupper(mb_substr($r['customer_name'],0,1)) ?></div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= e($r['customer_name']) ?></strong>
                                        <?php if ($r['customer_company']): ?><br><small><?= e($r['customer_company']) ?></small><?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="star-rating">
                                    <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?>
                                </span>
                            </td>
                            <td style="max-width:200px;font-size:.82rem"><?= e(truncate($r['comment'] ?? '', 80)) ?></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_approved">
                                    <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="btn-icon" title="<?= $r['is_approved'] ? 'Masquer' : 'Approuver' ?>">
                                        <i class="fas fa-<?= $r['is_approved'] ? 'eye text-success' : 'eye-slash text-muted' ?>"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_featured">
                                    <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="btn-icon" title="<?= $r['is_featured'] ? 'Retirer vedette' : 'Mettre en vedette' ?>">
                                        <i class="fas fa-star <?= $r['is_featured'] ? 'text-warning' : 'text-muted' ?>"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cet avis ?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="btn-icon btn-icon-danger" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($reviews)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Aucun avis pour le moment.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewAvatar(input) {
    if (!input.files?.[0]) return;
    const preview = document.getElementById('avatarPreview');
    const reader = new FileReader();
    reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
    reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
