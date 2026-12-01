<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';

requireAdminAuth();

$db = Database::getInstance();

if (isPost() && verifyCsrfToken()) {
    $settings = $_POST['settings'] ?? [];
    foreach ($settings as $key => $value) {
        $key = sanitize($key);
        $db->query(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) 
             ON DUPLICATE KEY UPDATE setting_value = ?',
            [$key, $value, $value]
        );
    }

    // Nouveau mot de passe admin
    $newPassword = postData('new_password');
    if (!empty($newPassword)) {
        if (strlen($newPassword) >= 8) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->query('UPDATE admins SET password = ? WHERE id = ?', [$hash, $_SESSION['admin_id']]);
            setFlash('success', 'Mot de passe mis à jour.');
        } else {
            setFlash('error', 'Le mot de passe doit avoir au moins 8 caractères.');
        }
    } else {
        setFlash('success', 'Paramètres sauvegardés.');
    }
    redirect('/admin/settings.php');
}

// Charger les paramètres
$settingsRaw = $db->fetchAll('SELECT setting_key, setting_value FROM site_settings');
$settings = [];
foreach ($settingsRaw as $s) $settings[$s['setting_key']] = $s['setting_value'];

function getSetting(array $s, string $key, string $default = ''): string {
    return $s[$key] ?? $default;
}

$pageTitle = 'Paramètres - Administration HA Stock & Destock';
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
        <div class="admin-page-header"><h1>Paramètres</h1></div>
        <?= renderFlash() ?>

        <form method="POST">
            <?= csrfField() ?>
            <div class="admin-grid-2">
                <!-- Infos générales -->
                <div class="admin-card">
                    <div class="card-header"><h3><i class="fas fa-store"></i> Informations du site</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Nom du site</label><input type="text" name="settings[site_name]" value="<?= e(getSetting($settings,'site_name')) ?>"></div>
                        <div class="form-group"><label>Slogan</label><input type="text" name="settings[site_tagline]" value="<?= e(getSetting($settings,'site_tagline')) ?>"></div>
                        <div class="form-group"><label>Email de contact</label><input type="email" name="settings[site_email]" value="<?= e(getSetting($settings,'site_email')) ?>"></div>
                        <div class="form-group"><label>Téléphone</label><input type="text" name="settings[site_phone]" value="<?= e(getSetting($settings,'site_phone')) ?>"></div>
                        <div class="form-group"><label>Adresse (rue)</label><input type="text" name="settings[site_address]" value="<?= e(getSetting($settings,'site_address')) ?>" placeholder="Ex: 12 Rue du Commerce"></div>
                        <div class="form-group"><label>Ville</label><input type="text" name="settings[site_city]" value="<?= e(getSetting($settings,'site_city')) ?>" placeholder="Ex: Paris"></div>
                    </div>
                </div>

                <!-- Livraison -->
                <div class="admin-card">
                    <div class="card-header"><h3><i class="fas fa-truck"></i> Livraison</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Frais de livraison (€)</label><input type="number" step="0.01" name="settings[shipping_cost]" value="<?= e(getSetting($settings,'shipping_cost','25')) ?>"></div>
                        <div class="form-group"><label>Livraison gratuite à partir de (€)</label><input type="number" step="0.01" name="settings[free_shipping_minimum]" value="<?= e(getSetting($settings,'free_shipping_minimum','500')) ?>"></div>
                    </div>
                </div>

                <!-- SEO -->
                <div class="admin-card">
                    <div class="card-header"><h3><i class="fas fa-search"></i> SEO</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Meta Title</label><input type="text" name="settings[meta_title]" value="<?= e(getSetting($settings,'meta_title')) ?>"></div>
                        <div class="form-group"><label>Meta Description</label><textarea name="settings[meta_description]" rows="3"><?= e(getSetting($settings,'meta_description')) ?></textarea></div>
                    </div>
                </div>

                <!-- Réseaux sociaux -->
                <div class="admin-card">
                    <div class="card-header"><h3><i class="fas fa-share-alt"></i> Réseaux sociaux</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label><i class="fab fa-facebook-f" style="color:#1877f2;margin-right:6px"></i> Facebook</label>
                            <input type="url" name="settings[social_facebook]" value="<?= e(getSetting($settings,'social_facebook')) ?>" placeholder="https://facebook.com/votre-page">
                        </div>
                        <div class="form-group">
                            <label><i class="fab fa-tiktok" style="color:#010101;margin-right:6px"></i> TikTok</label>
                            <input type="url" name="settings[social_tiktok]" value="<?= e(getSetting($settings,'social_tiktok')) ?>" placeholder="https://tiktok.com/@votre-compte">
                        </div>
                    </div>
                </div>

                <!-- Sécurité admin -->
                <div class="admin-card">
                    <div class="card-header"><h3><i class="fas fa-lock"></i> Changer le mot de passe</h3></div>
                    <div class="card-body">
                        <div class="form-group"><label>Nouveau mot de passe</label><input type="password" name="new_password" placeholder="Laisser vide pour ne pas modifier" autocomplete="new-password"></div>
                        <small>Minimum 8 caractères. Laissez vide pour conserver l'actuel.</small>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Sauvegarder les paramètres
            </button>
        </form>
    </div>
</div>
</body>
</html>
