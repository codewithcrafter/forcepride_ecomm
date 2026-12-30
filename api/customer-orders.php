<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
$customerId = (int) ($_SESSION['fp_customer']['id'] ?? 0);

if ($customerId <= 0) {
    fp_json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$pdo         = fp_get_pdo();
$orderNumber = strtoupper(trim((string) ($_GET['order_number'] ?? '')));

if ($orderNumber !== '') {
    $stmt = $pdo->prepare('
        SELECT id, order_number, subtotal, discount_amount, shipping_amount, total_amount, coupon_code, payment_method, payment_status, order_status, shipping_address, postal_code, created_at
        FROM orders
        WHERE order_number = ? AND customer_id = ?
        LIMIT 1
    ');
    $stmt->execute([$orderNumber, $customerId]);
    $order = $stmt->fetch();

    if (!$order) {
        fp_json_response(['ok' => false, 'error' => 'Order not found or access denied.'], 403);
    }

    $itemsStmt = $pdo->prepare('SELECT product_slug, product_title, sku, unit_price, quantity, line_total FROM order_items WHERE order_id = ?');
    $itemsStmt->execute([(int) $order['id']]);
    $order['items'] = $itemsStmt->fetchAll();

    fp_json_response(['ok' => true, 'order' => $order]);
}

$stmt = $pdo->prepare('
    SELECT id, order_number, subtotal, discount_amount, shipping_amount, total_amount, payment_method, payment_status, order_status, created_at
    FROM orders
    WHERE customer_id = ?
    ORDER BY id DESC
');
$stmt->execute([$customerId]);

fp_json_response([
    'ok'     => true,
    'orders' => $stmt->fetchAll(),
]);
