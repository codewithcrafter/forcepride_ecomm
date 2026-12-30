<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/razorpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cfg = fp_integration_config();
if ($cfg['RAZORPAY_WEBHOOK_SECRET'] === '') {
    fp_json_response(['ok' => false, 'error' => 'Webhook secret not configured.'], 503);
}

$rawBody = file_get_contents('php://input') ?: '';
$sig     = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');

if (!fp_razorpay_verify_webhook($rawBody, $sig)) {
    fp_json_response(['ok' => false, 'error' => 'Invalid webhook signature.'], 400);
}

$payload = json_decode($rawBody, true);
$event   = (string) ($payload['event'] ?? '');
$payment = $payload['payload']['payment']['entity'] ?? [];
$rzpOrd  = (string) ($payment['order_id'] ?? '');
$rzpPay  = (string) ($payment['id'] ?? '');
$method  = (string) ($payment['method'] ?? 'razorpay');

if ($rzpOrd === '') {
    fp_json_response(['ok' => true, 'ignored' => true]);
}

$pdo  = fp_get_pdo();
$stmt = $pdo->prepare('SELECT id, payment_status FROM orders WHERE gateway_order_id = ? LIMIT 1');
$stmt->execute([$rzpOrd]);
$order = $stmt->fetch();

if (!$order) {
    fp_json_response(['ok' => true, 'ignored' => true]);
}

$orderId = (int) $order['id'];

if ($event === 'payment.captured' && $order['payment_status'] !== 'paid') {
    $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'processing', payment_id = ? WHERE id = ?")
        ->execute([$rzpPay, $orderId]);
    $pdo->prepare("UPDATE payment_transactions SET payment_id = ?, payment_method = ?, payment_status = 'paid', signature_verified = 1, raw_payload = ? WHERE gateway_order_id = ? AND order_id = ?")
        ->execute([$rzpPay, $method, $rawBody, $rzpOrd, $orderId]);
} elseif ($event === 'payment.failed' && $order['payment_status'] === 'pending') {
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")
        ->execute([$orderId]);
    $pdo->prepare("UPDATE payment_transactions SET payment_status = 'failed', raw_payload = ? WHERE gateway_order_id = ? AND order_id = ?")
        ->execute([$rawBody, $rzpOrd, $orderId]);
} elseif ($event === 'refund.processed') {
    $pdo->prepare("UPDATE orders SET payment_status = 'refunded', refund_status = 'processed' WHERE id = ?")
        ->execute([$orderId]);
    $pdo->prepare("UPDATE payment_transactions SET payment_status = 'refunded', refund_status = 'processed', raw_payload = ? WHERE gateway_order_id = ? AND order_id = ?")
        ->execute([$rawBody, $rzpOrd, $orderId]);
}

fp_json_response(['ok' => true]);
