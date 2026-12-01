<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Déjà connecté -> dashboard
if (checkAdminSession()) {
    redirect('/admin/dashboard.php');
}

$errors = [];

if (isPost()) {
    if (!verifyCsrfToken()) {
        $errors[] = 'Token de sécurité invalide.';
    } else {
        $email    = sanitize(postData('email'));
        $password = postData('password');

        if (empty($email) || empty($password)) {
            $errors[] = 'Email et mot de passe requis.';
        } else {
            $result = loginAdmin($email, $password);
            if ($result['success']) {
                redirect('/admin/dashboard.php');
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - <?= e(SITE_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= e(SITE_NAME) ?>" style="height:80px;width:auto;margin:0 auto 0.5rem;display:block">
                    <span class="logo-sub" style="display:block;text-align:center">Administration</span>
                </div>
                <p>Connectez-vous à votre espace administrateur</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" required
                           placeholder="admin@ha-stock.com"
                           value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                    <div class="input-password">
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                        <button type="button" class="toggle-password" onclick="togglePwd()" aria-label="Afficher le mot de passe">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            <div class="login-footer">
                <a href="<?= BASE_URL ?>/">← Retour au site</a>
            </div>
        </div>
    </div>
    <script>
    function togglePwd() {
        const inp = document.getElementById('password');
        const eye = document.getElementById('eyeIcon');
        if (inp.type === 'password') { inp.type = 'text'; eye.className = 'fas fa-eye-slash'; }
        else { inp.type = 'password'; eye.className = 'fas fa-eye'; }
    }
    </script>
</body>
</html>
