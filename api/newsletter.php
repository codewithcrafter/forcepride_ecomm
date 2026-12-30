<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['unsubscribe'])) {
    $token = trim((string) $_GET['unsubscribe']);
    $msg   = 'Invalid or expired unsubscribe link.';
    if ($token !== '' && preg_match('/^[a-f0-9]{16,64}$/i', $token)) {
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE unsubscribe_token = ? AND status = 'active'");
        $stmt->execute([$token]);
        if ($stmt->rowCount() > 0) {
            $msg = 'You have been unsubscribed from FORCEPRIDE promotional emails.';
        } else {
            $chk = $pdo->prepare('SELECT status FROM newsletter_subscribers WHERE unsubscribe_token = ? LIMIT 1');
            $chk->execute([$token]);
            $st = $chk->fetchColumn();
            if ($st === 'unsubscribed') {
                $msg = 'You are already unsubscribed from FORCEPRIDE emails.';
            }
        }
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unsubscribe | ForcesPride</title><link rel="stylesheet" href="../css/fonts.css"><link rel="stylesheet" href="../css/base.css"></head><body style="display:grid;place-items:center;min-height:100vh;padding:24px;background:#f6f6f6;"><div style="max-width:460px;background:#fff;padding:28px;border:1px solid #dedede;border-radius:8px;text-align:center;"><h1 style="margin-top:0;font-size:22px;">FORCEPRIDE Newsletter</h1><p>' . e($msg) . '</p><a class="btn" href="../" style="display:inline-block;margin-top:12px;">Return to Storefront</a></div></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$action  = (string) ($data['action'] ?? 'subscribe');
$email   = strtolower(trim((string) ($data['email'] ?? '')));
$consent = !empty($data['consent']);

if ($action === 'unsubscribe') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fp_json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
    }
    $pdo->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE email = ?")
        ->execute([$email]);
    fp_json_response(['ok' => true, 'message' => 'You have been unsubscribed from FORCEPRIDE updates.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fp_json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
}

if (!$consent) {
    fp_json_response(['ok' => false, 'error' => 'Please confirm your consent to receive promotional emails.'], 422);
}

$stmt = $pdo->prepare('SELECT id, status FROM newsletter_subscribers WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    if ($existing['status'] === 'active') {
        fp_json_response(['ok' => false, 'error' => 'This email address is already subscribed to FORCEPRIDE.'], 409);
    }
    $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', consent_given = 1, subscribed_at = NOW(), unsubscribed_at = NULL WHERE id = ?")
        ->execute([(int) $existing['id']]);
    fp_json_response(['ok' => true, 'message' => 'Thank you for subscribing to FORCEPRIDE!']);
}

$token = bin2hex(random_bytes(24));
$ins   = $pdo->prepare("INSERT INTO newsletter_subscribers (email, status, consent_given, unsubscribe_token) VALUES (?, 'active', 1, ?)");
$ins->execute([$email, $token]);

fp_json_response(['ok' => true, 'message' => 'Thank you for subscribing to FORCEPRIDE!']);
