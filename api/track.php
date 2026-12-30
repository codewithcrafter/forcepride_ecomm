<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
$customerId = (int) ($_SESSION['fp_customer']['id'] ?? 0);
if ($customerId <= 0) {
    fp_json_response(['ok' => false, 'error' => 'Please login to track your orders.'], 401);
}

$orderNumber = strtoupper(trim((string) ($_GET['order_number'] ?? $_POST['order_number'] ?? '')));
if ($orderNumber === '') {
    fp_json_response(['ok' => false, 'error' => 'Please enter an order number.'], 422);
}

$pdo  = fp_get_pdo();
$stmt = $pdo->prepare('
    SELECT o.order_number, o.order_status, o.payment_status, o.payment_method, o.total_amount,
           o.awb_number, o.courier_name, o.tracking_status, s.tracking_url, o.created_at
    FROM orders o
    LEFT JOIN shipments s ON s.order_id = o.id
    WHERE o.order_number = ? AND o.customer_id = ?
    LIMIT 1
');
$stmt->execute([$orderNumber, $customerId]);
$order = $stmt->fetch();

if (!$order) {
    fp_json_response(['ok' => false, 'error' => 'No order found for your account with number ' . $orderNumber], 404);
}

fp_json_response(['ok' => true, 'order' => $order]);
