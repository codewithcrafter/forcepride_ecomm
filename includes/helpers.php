<?php
declare(strict_types=1);

function fp_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fp_csrf_token(): string
{
    fp_start_session();
    if (empty($_SESSION['fp_csrf_token'])) {
        $_SESSION['fp_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['fp_csrf_token'];
}

function fp_verify_csrf(?string $token): bool
{
    fp_start_session();
    $sessionToken = $_SESSION['fp_csrf_token'] ?? '';
    return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function fp_slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
}

function fp_money(float|int|string $amount): string
{
    return '₹' . number_format((float) $amount, 0, '.', ',');
}

function fp_flash_set(string $type, string $message): void
{
    fp_start_session();
    $_SESSION['fp_flash'] = ['type' => $type, 'message' => $message];
}

function fp_flash_get(): ?array
{
    fp_start_session();
    if (empty($_SESSION['fp_flash'])) {
        return null;
    }
    $flash = $_SESSION['fp_flash'];
    unset($_SESSION['fp_flash']);
    return $flash;
}

/**
 * Securely handle image upload into assets/uploads/{subdir}
 * Returns relative path from project root (e.g. "assets/uploads/products/abc.jpg") or null.
 */
function fp_handle_image_upload(array $file, string $subdir = 'products', ?string &$error = null): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $error = 'File upload failed (error code ' . (int) $file['error'] . ').';
        return null;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'Image must be 5 MB or smaller.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, WEBP, and GIF images are allowed.';
        return null;
    }

    $safeSubdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir) ?: 'misc';
    $targetDir  = dirname(__DIR__) . '/assets/uploads/' . $safeSubdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        $error = 'Unable to create upload directory.';
        return null;
    }

    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    $dest     = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $error = 'Failed to save uploaded image.';
        return null;
    }

    return 'assets/uploads/' . $safeSubdir . '/' . $filename;
}

function fp_json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
