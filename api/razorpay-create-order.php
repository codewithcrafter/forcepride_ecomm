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
    fp_json_response(['ok' => false, 'error' => 'Please login before placing an online order.'], 401);
}

if (!fp_razorpay_configured()) {
    fp_json_response([
        'ok'         => false,
        'configured' => false,
        'error'      => 'Online payment is unavailable because Razorpay credentials are not configured. Please choose Cash on Delivery (COD).',
    ], 503);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$firstName = trim((string) ($data['first_name'] ?? ''));
$lastName  = trim((string) ($data['last_name'] ?? ''));
$fullName  = trim($firstName . ' ' . $lastName);
$phone     = trim((string) ($data['phone'] ?? ''));
$postal    = trim((string) ($data['postal_code'] ?? ''));
$address   = trim((string) ($data['address'] ?? ''));
$coupon    = strtoupper(trim((string) ($data['coupon_code'] ?? '')));
$itemsIn   = $data['items'] ?? [];

if ($fullName === '' || $address === '' || !is_array($itemsIn) || !$itemsIn) {
    fp_json_response(['ok' => false, 'error' => 'Please complete all required billing details and ensure your cart is not empty.'], 422);
}

$pdo = fp_get_pdo();

try {
    $pdo->beginTransaction();

    $cStmt = $pdo->prepare('SELECT id, full_name, email FROM customers WHERE id = ? LIMIT 1');
    $cStmt->execute([$customerId]);
    $authCust = $cStmt->fetch();
    if (!$authCust) {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => 'Authenticated customer account not found.'], 401);
    }

    $pdo->prepare('UPDATE customers SET phone = COALESCE(NULLIF(?, ""), phone), address = ?, postal_code = ? WHERE id = ?')
        ->execute([$phone, $address, $postal, $customerId]);

    $subtotal   = 0.0;
    $orderItems = [];
    $pLookup    = $pdo->prepare('SELECT id, slug, sku, title, price, sale_price, stock_qty FROM products WHERE slug = ? LIMIT 1');

    foreach ($itemsIn as $item) {
        $slug = trim((string) ($item['id'] ?? ''));
        $qty  = max(1, (int) ($item['qty'] ?? 1));
        if ($slug === '') continue;

        $pLookup->execute([$slug]);
        $dbProd = $pLookup->fetch();
        if ($dbProd) {
            if ((int) $dbProd['stock_qty'] < $qty) {
                $pdo->rollBack();
                fp_json_response(['ok' => false, 'error' => 'Insufficient stock for ' . $dbProd['title']], 422);
            }
            $unitPrice = ($dbProd['sale_price'] !== null && (float) $dbProd['sale_price'] > 0)
                ? (float) $dbProd['sale_price']
                : (float) $dbProd['price'];
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;
            $orderItems[] = [
                'product_id'    => (int) $dbProd['id'],
                'product_slug'  => $dbProd['slug'],
                'product_title' => $dbProd['title'],
                'sku'           => $dbProd['sku'],
                'unit_price'    => $unitPrice,
                'quantity'      => $qty,
                'line_total'    => $lineTotal,
            ];
        }
    }

    if (!$orderItems) {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => 'No valid products in cart.'], 422);
    }

    $setRows = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('free_shipping_min', 'shipping_fee')")->fetchAll();
    $setMap  = [];
    foreach ($setRows as $r) {
        $setMap[$r['setting_key']] = (float) $r['setting_value'];
    }
    $freeMin  = $setMap['free_shipping_min'] ?? 599.0;
    $shipFee  = $setMap['shipping_fee'] ?? 59.0;
    $shipping = $subtotal >= $freeMin ? 0.0 : $shipFee;
    $total    = max(1.0, $subtotal + $shipping);

    $orderNumber = 'FP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $amountPaise = (int) round($total * 100);

    $rzpRes = fp_razorpay_request('POST', '/orders', [
        'amount'          => $amountPaise,
        'currency'        => 'INR',
        'receipt'         => $orderNumber,
        'payment_capture' => 1,
        'notes'           => [
            'website_order' => $orderNumber,
            'customer_id'   => (string) $customerId,
        ],
    ]);

    if (!$rzpRes['ok']) {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => $rzpRes['error'] ?? 'Could not initiate Razorpay order.'], 502);
    }

    $rzpOrderId = (string) ($rzpRes['data']['id'] ?? '');
    if ($rzpOrderId === '') {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => 'Invalid response from Razorpay.'], 502);
    }

    $pdo->prepare('
        INSERT INTO orders (order_number, customer_id, customer_name, customer_email, customer_phone, shipping_address, postal_code, subtotal, discount_amount, shipping_amount, total_amount, coupon_code, payment_method, gateway_order_id, payment_status, order_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?)
    ')->execute([
        $orderNumber, $customerId, $fullName, $authCust['email'], $phone, $address, $postal,
        $subtotal, $shipping, $total, $coupon, 'RAZORPAY', $rzpOrderId, 'pending', 'pending',
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemIns = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_slug, product_title, sku, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($orderItems as $oi) {
        $itemIns->execute([$orderId, $oi['product_id'], $oi['product_slug'], $oi['product_title'], $oi['sku'], $oi['unit_price'], $oi['quantity'], $oi['line_total']]);
    }

    $pdo->prepare('
        INSERT INTO payment_transactions (order_id, customer_id, gateway, gateway_order_id, amount, currency, payment_method, payment_status, signature_verified)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
    ')->execute([$orderId, $customerId, 'razorpay', $rzpOrderId, $total, 'INR', 'razorpay', 'created']);

    $pdo->commit();

    $cfg = fp_integration_config();
    fp_json_response([
        'ok'                => true,
        'key_id'            => $cfg['RAZORPAY_KEY_ID'],
        'razorpay_order_id' => $rzpOrderId,
        'amount_paise'      => $amountPaise,
        'currency'          => 'INR',
        'order_number'      => $orderNumber,
        'config'            => [
            'display' => [
                'blocks' => [
                    'upi_qr' => [
                        'name'        => 'Pay via UPI / QR',
                        'instruments' => [['method' => 'upi']],
                    ],
                ],
                'sequence'    => ['block.upi_qr', 'card', 'netbanking'],
                'preferences' => ['show_default_blocks' => true],
            ],
        ],
        'prefill'           => [
            'name'    => $fullName,
            'email'   => $authCust['email'],
            'contact' => $phone,
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Razorpay create order error: ' . $e->getMessage());
    fp_json_response(['ok' => false, 'error' => 'Unable to initiate online payment.'], 500);
}
