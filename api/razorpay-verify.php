<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/razorpay.php';

fp_start_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$customerId = (int) ($_SESSION['fp_customer']['id'] ?? 0);
if ($customerId <= 0) {
    fp_json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$action            = (string) ($data['action'] ?? 'verify');
$razorpayOrderId   = trim((string) ($data['razorpay_order_id'] ?? ''));
$razorpayPaymentId = trim((string) ($data['razorpay_payment_id'] ?? ''));
$razorpaySignature = trim((string) ($data['razorpay_signature'] ?? ''));

if ($razorpayOrderId === '') {
    fp_json_response(['ok' => false, 'error' => 'Missing gateway order reference.'], 422);
}

$pdo  = fp_get_pdo();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE gateway_order_id = ? AND customer_id = ? LIMIT 1');
$stmt->execute([$razorpayOrderId, $customerId]);
$order = $stmt->fetch();

if (!$order) {
    fp_json_response(['ok' => false, 'error' => 'Order not found or access denied.'], 403);
}

// Prevent duplicate processing if already paid
if ($order['payment_status'] === 'paid') {
    fp_json_response([
        'ok'                => true,
        'already_processed' => true,
        'order_number'      => $order['order_number'],
    ]);
}

if ($action === 'failed' || $action === 'cancelled') {
    $newTxStatus = $action === 'cancelled' ? 'cancelled' : 'failed';
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'")
        ->execute([(int) $order['id']]);
    $pdo->prepare('UPDATE payment_transactions SET payment_status = ?, raw_payload = ? WHERE gateway_order_id = ? AND order_id = ?')
        ->execute([$newTxStatus, json_encode($data), $razorpayOrderId, (int) $order['id']]);
    fp_json_response(['ok' => false, 'error' => $action === 'cancelled' ? 'Payment was cancelled.' : 'Payment failed. Please try again.'], 402);
}

if (!fp_razorpay_verify_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'")
        ->execute([(int) $order['id']]);
    fp_json_response(['ok' => false, 'error' => 'Payment signature verification failed.'], 400);
}

try {
    $pdo->beginTransaction();

    // Prevent duplicate payment_id processing
    $dup = $pdo->prepare('SELECT id FROM payment_transactions WHERE payment_id = ? LIMIT 1');
    $dup->execute([$razorpayPaymentId]);
    if ($dup->fetchColumn()) {
        $pdo->rollBack();
        fp_json_response(['ok' => true, 'already_processed' => true, 'order_number' => $order['order_number']]);
    }

    $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'processing', payment_id = ? WHERE id = ?")
        ->execute([$razorpayPaymentId, (int) $order['id']]);

    $pdo->prepare("
        UPDATE payment_transactions
        SET payment_id = ?, payment_status = 'paid', signature_verified = 1, raw_payload = ?
        WHERE gateway_order_id = ? AND order_id = ?
    ")->execute([$razorpayPaymentId, json_encode($data), $razorpayOrderId, (int) $order['id']]);

    // Decrement stock for ordered items
    $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
    $items->execute([(int) $order['id']]);
    foreach ($items->fetchAll() as $it) {
        $pdo->prepare("UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?), status = IF(stock_qty - ? <= 0, 'out_of_stock', status) WHERE id = ?")
            ->execute([(int) $it['quantity'], (int) $it['quantity'], (int) $it['product_id']]);
    }

    // Clear only this customer's cart
    $pdo->prepare('DELETE ci FROM cart_items ci INNER JOIN carts c ON c.id = ci.cart_id WHERE c.customer_id = ?')
        ->execute([$customerId]);

    $pdo->commit();
    fp_json_response([
        'ok'           => true,
        'order_number' => $order['order_number'],
        'payment_id'   => $razorpayPaymentId,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Razorpay verify error: ' . $e->getMessage());
    fp_json_response(['ok' => false, 'error' => 'Unable to finalize payment verification.'], 500);
}
