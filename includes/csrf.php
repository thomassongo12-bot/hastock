<?php
// ============================================================
// HA Stock & Destock - Protection CSRF
// ============================================================

/**
 * Génère un token CSRF et le stocke en session
 */
function generateCsrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token']) || 
        (isset($_SESSION['csrf_token_time']) && time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_EXPIRY)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }

    return $_SESSION['csrf_token'];
}

/**
 * Vérifie un token CSRF
 */
function verifyCsrfToken(string $token = null): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $token = $token ?? ($_POST['csrf_token'] ?? '');

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    // Expiration
    if (isset($_SESSION['csrf_token_time']) && time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_EXPIRY) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Génère le champ HTML caché pour le token CSRF
 */
function csrfField(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Vérifie le token CSRF ou arrête l'exécution
 */
function csrfCheck(): void
{
    if (!verifyCsrfToken()) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Token de sécurité invalide. Rechargez la page.']));
    }
}
