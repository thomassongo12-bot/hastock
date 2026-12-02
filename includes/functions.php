<?php
// ============================================================
// HA Stock & Destock - Fonctions utilitaires
// ============================================================

/**
 * Nettoie une chaîne pour stockage en BDD :
 * supprime les balises HTML et les espaces superflus.
 * NE PAS utiliser htmlspecialchars ici — c'est le rôle de e() à l'affichage.
 */
function sanitize(string $value): string
{
    return strip_tags(trim($value));
}

/**
 * Échappe pour affichage HTML
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Génère un slug SEO-friendly depuis un texte
 */
function generateSlug(string $text): string
{
    // Translitération des caractères accentués
    $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
    if (!$text) {
        // Fallback si transliterator non disponible
        $chars = ['à','á','â','ã','ä','å','æ','ç','è','é','ê','ë','ì','í','î','ï',
                  'ð','ñ','ò','ó','ô','õ','ö','ø','ù','ú','û','ü','ý','þ','ÿ',
                  'À','Á','Â','Ã','Ä','Å','Æ','Ç','È','É','Ê','Ë','Ì','Í','Î','Ï',
                  'Ð','Ñ','Ò','Ó','Ô','Õ','Ö','Ø','Ù','Ú','Û','Ü','Ý','Þ','Ÿ'];
        $replace = ['a','a','a','a','a','a','ae','c','e','e','e','e','i','i','i','i',
                    'd','n','o','o','o','o','o','o','u','u','u','u','y','th','y',
                    'A','A','A','A','A','A','AE','C','E','E','E','E','I','I','I','I',
                    'D','N','O','O','O','O','O','O','U','U','U','U','Y','TH','Y'];
        $text = str_replace($chars, $replace, $text);
        $text = strtolower($text);
    }
    // Remplace tout ce qui n'est pas alphanumérique ou tiret par un tiret
    $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
    // Supprime les tirets multiples
    $text = preg_replace('/-+/', '-', $text);
    // Supprime les tirets en début/fin
    return trim($text, '-');
}

/**
 * Formate un prix avec le symbole de devise
 */
function formatPrice(float $price, string $symbol = null): string
{
    // Utilise le symbole passé en argument, ou la constante, ou € en fallback unicode
    if ($symbol === null) {
        $sym = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '';
        // Si la constante est corrompue (valeur numérique = encodage raté), forcer €
        $symbol = (is_numeric($sym) || strlen($sym) === 0) ? "\u{20AC}" : $sym;
    }
    return number_format($price, 2, ',', ' ') . ' ' . $symbol;
}

/**
 * Calcule le pourcentage de réduction
 */
function calculateDiscount(float $oldPrice, float $newPrice): int
{
    if ($oldPrice <= 0) return 0;
    return (int) round((($oldPrice - $newPrice) / $oldPrice) * 100);
}

/**
 * Formate une date en français
 */
function formatDate(string $date, string $format = 'd/m/Y'): string
{
    return date($format, strtotime($date));
}

/**
 * Formate une date et heure en français
 */
function formatDateTime(string $date): string
{
    return date('d/m/Y à H:i', strtotime($date));
}

/**
 * Redirige vers une URL
 */
function redirect(string $url): void
{
    if (!str_starts_with($url, 'http')) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Vérifie si l'admin est connecté
 */
function isAdminLoggedIn(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Vérifie l'accès admin, redirige si non connecté
 */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        redirect('/admin/login.php');
    }
}

/**
 * Génère un numéro de commande unique
 */
function generateOrderNumber(): string
{
    return 'CMD-' . date('Y') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

/**
 * Génère un numéro de devis unique
 */
function generateQuoteNumber(): string
{
    return 'DEV-' . date('Y') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

/**
 * Gère la pagination
 */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages = (int) ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total'        => $total,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
        'prev_page'    => $currentPage - 1,
        'next_page'    => $currentPage + 1,
    ];
}

/**
 * Affiche les liens de pagination
 */
function renderPagination(array $pagination, string $baseUrl): string
{
    if ($pagination['total_pages'] <= 1) return '';

    $html = '<nav class="pagination-nav" aria-label="Pagination"><ul class="pagination">';

    if ($pagination['has_prev']) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . $pagination['prev_page'] . '" class="pagination-btn">&laquo; Précédent</a></li>';
    }

    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $active = $i === $pagination['current_page'] ? ' active' : '';
        $html .= '<li><a href="' . $baseUrl . '?page=' . $i . '" class="pagination-btn' . $active . '">' . $i . '</a></li>';
    }

    if ($pagination['has_next']) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . $pagination['next_page'] . '" class="pagination-btn">Suivant &raquo;</a></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Upload sécurisé d'image — version robuste
 */
function uploadImage(array $file, string $destination): array
{
    // Codes d'erreur PHP explicites
    $phpErrors = [
        UPLOAD_ERR_INI_SIZE   => 'Fichier trop volumineux (limite php.ini).',
        UPLOAD_ERR_FORM_SIZE  => 'Fichier trop volumineux (limite formulaire).',
        UPLOAD_ERR_PARTIAL    => 'Upload partiel, veuillez réessayer.',
        UPLOAD_ERR_NO_FILE    => 'Aucun fichier reçu.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire sur le disque.',
        UPLOAD_ERR_EXTENSION  => 'Upload bloqué par une extension PHP.',
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = $phpErrors[$file['error']] ?? 'Erreur upload inconnue (code ' . $file['error'] . ').';
        return ['success' => false, 'message' => $msg];
    }

    // Vérifier que c'est bien un vrai upload (sécurité)
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Fichier invalide (non uploadé).'];
    }

    // Taille maximale
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Fichier trop volumineux (max 5 Mo). Taille reçue : ' . round($file['size'] / 1024 / 1024, 2) . ' Mo.'];
    }

    // Vérification extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Extension ".' . $ext . '" non autorisée. Utilisez JPG, PNG ou WEBP.'];
    }

    // Vérification MIME type réel avec finfo (plus fiable que l'extension)
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    if (function_exists('finfo_open')) {
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, $allowedMimes)) {
            return ['success' => false, 'message' => 'Type MIME non autorisé : ' . $mimeType . '. Seuls JPG, PNG, WEBP sont acceptés.'];
        }
    } else {
        // Fallback : vérification par les magic bytes (premiers octets)
        $handle = fopen($file['tmp_name'], 'rb');
        $bytes  = fread($handle, 12);
        fclose($handle);
        $isJpeg = substr($bytes, 0, 3) === "\xFF\xD8\xFF";
        $isPng  = substr($bytes, 0, 8) === "\x89PNG\r\n\x1a\n";
        $isWebp = substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP';
        if (!$isJpeg && !$isPng && !$isWebp) {
            return ['success' => false, 'message' => 'Le fichier ne semble pas être une image valide.'];
        }
    }

    // Créer le dossier destination si nécessaire
    $destination = rtrim($destination, '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($destination)) {
        if (!mkdir($destination, 0755, true)) {
            return ['success' => false, 'message' => 'Impossible de créer le dossier de destination.'];
        }
    }

    // Vérifier que le dossier est accessible en écriture
    if (!is_writable($destination)) {
        return ['success' => false, 'message' => 'Le dossier ' . $destination . ' n\'est pas accessible en écriture.'];
    }

    // Nom de fichier unique et sécurisé
    $newFilename = 'prod_' . uniqid('', true) . '_' . time() . '.' . $ext;
    $targetPath  = $destination . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'message' => 'Échec du déplacement du fichier vers ' . $targetPath . '. Vérifiez les permissions.'];
    }

    return [
        'success'  => true,
        'filename' => $newFilename,
        'path'     => $targetPath,
        'size'     => $file['size'],
        'mime'     => $mimeType ?? 'image/' . $ext,
    ];
}

/**
 * Supprime une image uploadée
 */
function deleteImage(string $filename, string $folder = 'products'): bool
{
    $path = UPLOAD_PATH . $folder . '/' . $filename;
    if (file_exists($path) && is_file($path)) {
        return unlink($path);
    }
    return false;
}

/**
 * Retourne l'URL d'une image produit
 * Utilise file_exists avec chemin normalisé Windows-compatible
 */
function getProductImageUrl(?string $image): string
{
    if (!$image) {
        return BASE_URL . '/assets/images/no-image.jpg';
    }
    // Normaliser le séparateur pour Windows
    $fullPath = rtrim(str_replace('/', DIRECTORY_SEPARATOR, PRODUCTS_UPLOAD_PATH), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $image;
    if (file_exists($fullPath)) {
        return UPLOAD_URL . 'products/' . $image;
    }
    return BASE_URL . '/assets/images/no-image.jpg';
}

/**
 * Retourne l'URL d'une image catégorie
 */
function getCategoryImageUrl(?string $image): string
{
    if (!$image) {
        return BASE_URL . '/assets/images/no-category.jpg';
    }
    $fullPath = rtrim(str_replace('/', DIRECTORY_SEPARATOR, UPLOAD_PATH . 'categories/'), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $image;
    if (file_exists($fullPath)) {
        return UPLOAD_URL . 'categories/' . $image;
    }
    return BASE_URL . '/assets/images/no-category.jpg';
}

/**
 * Affiche un message flash
 */
function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère et efface le message flash
 */
function getFlash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Affiche le HTML du message flash
 */
function renderFlash(): string
{
    $flash = getFlash();
    if (!$flash) return '';
    $type = in_array($flash['type'], ['success','error','warning','info']) ? $flash['type'] : 'info';
    return '<div class="alert alert-' . $type . '">' . e($flash['message']) . '</div>';
}

/**
 * Génère une méta-description tronquée
 */
function metaDescription(string $text, int $length = 160): string
{
    $text = strip_tags($text);
    $text = trim($text);
    if (mb_strlen($text) > $length) {
        $text = mb_substr($text, 0, $length - 3) . '...';
    }
    return $text;
}

/**
 * Envoie un email via SMTP Hostinger (PHPMailer intégré)
 * Utilise la lib PHPMailer si disponible, sinon SMTP natif via socket
 */
function sendEmail(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
{
    // ---- Tentative via PHPMailer (si installé dans /lib/phpmailer/) ----
    $phpmailerPath = BASE_PATH . '/lib/phpmailer/PHPMailer.php';
    if (file_exists($phpmailerPath)) {
        require_once $phpmailerPath;
        require_once BASE_PATH . '/lib/phpmailer/SMTP.php';
        require_once BASE_PATH . '/lib/phpmailer/Exception.php';

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log('PHPMailer error: ' . $e->getMessage());
            return false;
        }
    }

    // ---- Fallback : mail() natif avec headers anti-spam ----
    $boundary = md5(uniqid());
    $headers  = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
        'Reply-To: ' . SMTP_FROM_EMAIL,
        'Return-Path: ' . SMTP_FROM_EMAIL,
        'X-Mailer: HA-Stock-Mailer/1.0',
        'X-Priority: 3',
        'Message-ID: <' . uniqid() . '@' . (defined('BASE_URL') ? parse_url(BASE_URL, PHP_URL_HOST) : 'ha-stock.com') . '>',
        'Date: ' . date('r'),
    ]);

    $plain   = $textBody ?: strip_tags(str_replace(['<br>','<br/>','<br />'], "\n", $htmlBody));
    $message = "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
        . quoted_printable_encode($plain) . "\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
        . quoted_printable_encode($htmlBody) . "\r\n"
        . "--{$boundary}--";

    return mail($to, $subject, $message, $headers);
}

/**
 * Valide une adresse email
 */
function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un numéro de téléphone (basique)
 */
function validatePhone(string $phone): bool
{
    return preg_match('/^[+]?[\d\s\-().]{7,20}$/', $phone) === 1;
}

/**
 * Tronque un texte
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string
{
    $text = strip_tags($text);
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Retourne le libellé d'un statut commande
 */
function orderStatusLabel(string $status): string
{
    $labels = [
        'new'        => 'Nouvelle',
        'confirmed'  => 'Confirmée',
        'processing' => 'En préparation',
        'shipped'    => 'Expédiée',
        'delivered'  => 'Livrée',
        'cancelled'  => 'Annulée',
    ];
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Retourne la classe CSS d'un statut commande
 */
function orderStatusClass(string $status): string
{
    $classes = [
        'new'        => 'status-new',
        'confirmed'  => 'status-confirmed',
        'processing' => 'status-processing',
        'shipped'    => 'status-shipped',
        'delivered'  => 'status-delivered',
        'cancelled'  => 'status-cancelled',
    ];
    return $classes[$status] ?? 'status-default';
}

/**
 * Retourne le libellé d'un statut devis
 */
function quoteStatusLabel(string $status): string
{
    $labels = [
        'new'        => 'Nouveau',
        'processing' => 'En cours',
        'sent'       => 'Devis envoyé',
        'accepted'   => 'Accepté',
        'refused'    => 'Refusé',
    ];
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Vérifie si une requête est de type POST
 */
function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Récupère la valeur d'un paramètre POST de manière sécurisée
 */
function postData(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}

/**
 * Récupère la valeur d'un paramètre GET de manière sécurisée
 */
function getData(string $key, mixed $default = ''): mixed
{
    return $_GET[$key] ?? $default;
}
