<?php
// ============================================================
// HA Stock & Destock - Authentification administrateur
// ============================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

/**
 * Vérifie les identifiants admin et ouvre une session
 */
function loginAdmin(string $email, string $password): array
{
    $db = Database::getInstance();

    $admin = $db->fetchOne(
        'SELECT id, name, email, password, role, is_active FROM admins WHERE email = ? LIMIT 1',
        [strtolower(trim($email))]
    );

    if (!$admin) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }

    if (!$admin['is_active']) {
        return ['success' => false, 'message' => 'Ce compte administrateur est désactivé.'];
    }

    if (!password_verify($password, $admin['password'])) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }

    // Créer la session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_regenerate_id(true);

    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['admin_email']= $admin['email'];
    $_SESSION['admin_role'] = $admin['role'];
    $_SESSION['admin_login_time'] = time();

    // Mise à jour de la dernière connexion
    $db->query('UPDATE admins SET last_login = NOW() WHERE id = ?', [$admin['id']]);

    return ['success' => true, 'admin' => $admin];
}

/**
 * Déconnecte l'admin
 */
function logoutAdmin(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Vérifie la session admin (expiration incluse)
 */
function checkAdminSession(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['admin_id'])) {
        return false;
    }

    // Vérification de l'expiration
    if (isset($_SESSION['admin_login_time'])) {
        if (time() - $_SESSION['admin_login_time'] > ADMIN_SESSION_LIFETIME) {
            logoutAdmin();
            return false;
        }
        // Renouvellement du timer
        $_SESSION['admin_login_time'] = time();
    }

    return true;
}

/**
 * Requiert la connexion admin, redirige sinon
 */
function requireAdminAuth(): void
{
    if (!checkAdminSession()) {
        session_start();
        setFlash('error', 'Veuillez vous connecter pour accéder à l\'administration.');
        redirect('/admin/login.php');
    }
}

/**
 * Requiert le rôle super_admin
 */
function requireSuperAdmin(): void
{
    requireAdminAuth();
    if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
        setFlash('error', 'Accès refusé. Droits insuffisants.');
        redirect('/admin/dashboard.php');
    }
}
