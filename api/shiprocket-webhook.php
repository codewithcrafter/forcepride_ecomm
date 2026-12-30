<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/integrations.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cfg = fp_integration_config();
if ($cfg['SHIPROCKET_WEBHOOK_TOKEN'] === '') {
    fp_json_response(['ok' => false, 'error' => 'Shiprocket webhook token not configured.'], 503);
}

$headerToken = (string) ($_SERVER['HTTP_X_API_KEY'] ?? '');
if ($headerToken === '' || !hash_equals($cfg['SHIPROCKET_WEBHOOK_TOKEN'], $headerToken)) {
    fp_json_response(['ok' => false, 'error' => 'Unauthorized webhook request.'], 401);
}

$rawBody = file_get_contents('php://input') ?: '';
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    fp_json_response(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
}

$awb           = trim((string) ($payload['awb'] ?? ''));
$orderNumber   = trim((string) ($payload['order_id'] ?? ''));
$currentStatus = strtolower(trim((string) ($payload['current_status'] ?? '')));

if ($awb === '' && $orderNumber === '') {
    fp_json_response(['ok' => true, 'ignored' => true]);
}

$pdo = fp_get_pdo();

$mappedOrderStatus = match (true) {
    str_contains($currentStatus, 'delivered') => 'delivered',
    str_contains($currentStatus, 'cancel')    => 'cancelled',
    str_contains($currentStatus, 'rto'),
    str_contains($currentStatus, 'return')    => 'cancelled',
    str_contains($currentStatus, 'shipped'),
    str_contains($currentStatus, 'transit'),
    str_contains($currentStatus, 'picked')    => 'shipped',
    default                                   => null,
};

if ($awb !== '') {
    $pdo->prepare('UPDATE shipments SET tracking_status = ?, raw_payload = ? WHERE awb_number = ?')
        ->execute([$currentStatus, $rawBody, $awb]);
    if ($mappedOrderStatus !== null) {
        $pdo->prepare('UPDATE orders SET tracking_status = ?, order_status = ? WHERE awb_number = ?')
            ->execute([$currentStatus, $mappedOrderStatus, $awb]);
    } else {
        $pdo->prepare('UPDATE orders SET tracking_status = ? WHERE awb_number = ?')
            ->execute([$currentStatus, $awb]);
    }
} elseif ($orderNumber !== '') {
    if ($mappedOrderStatus !== null) {
        $pdo->prepare('UPDATE orders SET tracking_status = ?, order_status = ? WHERE order_number = ?')
            ->execute([$currentStatus, $mappedOrderStatus, $orderNumber]);
    } else {
        $pdo->prepare('UPDATE orders SET tracking_status = ? WHERE order_number = ?')
            ->execute([$currentStatus, $orderNumber]);
    }
}

fp_json_response(['ok' => true]);
