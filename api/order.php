<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$customerId = (int) ($_SESSION['fp_customer']['id'] ?? 0);
if ($customerId <= 0) {
    fp_json_response(['ok' => false, 'error' => 'Please login before placing an order.'], 401);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$firstName = trim((string) ($data['first_name'] ?? ''));
$lastName  = trim((string) ($data['last_name'] ?? ''));
$fullName  = trim($firstName . ' ' . $lastName);
$email     = strtolower(trim((string) ($data['email'] ?? '')));
$phone     = trim((string) ($data['phone'] ?? ''));
$postal    = trim((string) ($data['postal_code'] ?? ''));
$address   = trim((string) ($data['address'] ?? ''));
$coupon    = strtoupper(trim((string) ($data['coupon_code'] ?? '')));
$itemsIn   = $data['items'] ?? [];

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $address === '' || !is_array($itemsIn) || !$itemsIn) {
    fp_json_response(['ok' => false, 'error' => 'Please complete all required billing details and ensure your cart is not empty.'], 422);
}

$pdo = fp_get_pdo();

try {
    $pdo->beginTransaction();

    // Always use authenticated customer ID from PHP session
    $cStmt = $pdo->prepare('SELECT id, full_name, email FROM customers WHERE id = ? LIMIT 1');
    $cStmt->execute([$customerId]);
    $authCust = $cStmt->fetch();
    if (!$authCust) {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => 'Authenticated customer account not found.'], 401);
    }

    $pdo->prepare('UPDATE customers SET phone = COALESCE(NULLIF(?, ""), phone), address = ?, postal_code = ? WHERE id = ?')
        ->execute([$phone, $address, $postal, $customerId]);
    $email = $authCust['email'];

    $subtotal   = 0.0;
    $orderItems = [];
    $pLookup    = $pdo->prepare('SELECT id, slug, sku, title, price, sale_price, stock_qty FROM products WHERE slug = ? LIMIT 1');

    foreach ($itemsIn as $item) {
        $slug = trim((string) ($item['id'] ?? ''));
        $qty  = max(1, (int) ($item['qty'] ?? 1));
        if ($slug === '') {
            continue;
        }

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

            $newStock = max(0, (int) $dbProd['stock_qty'] - $qty);
            $newStatus = $newStock === 0 ? 'out_of_stock' : 'active';
            $pdo->prepare('UPDATE products SET stock_qty = ?, status = ? WHERE id = ?')
                ->execute([$newStock, $newStatus, $dbProd['id']]);
        } else {
            // Fallback for static demo item if admin hasn't migrated catalog yet
            $unitPrice = max(0.0, (float) ($item['price'] ?? 0));
            $title     = trim((string) ($item['title'] ?? $slug));
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;
            $orderItems[] = [
                'product_id'    => null,
                'product_slug'  => $slug,
                'product_title' => $title,
                'sku'           => (string) ($item['sku'] ?? ''),
                'unit_price'    => $unitPrice,
                'quantity'      => $qty,
                'line_total'    => $lineTotal,
            ];
        }
    }

    if (!$orderItems) {
        $pdo->rollBack();
        fp_json_response(['ok' => false, 'error' => 'No valid items in order.'], 422);
    }

    // Shipping settings
    $setRows = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('free_shipping_min', 'shipping_fee')")->fetchAll();
    $setMap = [];
    foreach ($setRows as $r) {
        $setMap[$r['setting_key']] = (float) $r['setting_value'];
    }
    $freeMin  = $setMap['free_shipping_min'] ?? 599.0;
    $shipFee  = $setMap['shipping_fee'] ?? 59.0;
    $shipping = $subtotal >= $freeMin ? 0.0 : $shipFee;

    // Coupon discount
    $discount = 0.0;
    $appliedCoupon = '';
    if ($coupon !== '') {
        $oStmt = $pdo->prepare("
            SELECT * FROM offers
            WHERE coupon_code = ? AND is_active = 1
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (ends_at IS NULL OR ends_at >= NOW())
              AND (usage_limit IS NULL OR used_count < usage_limit)
            LIMIT 1
        ");
        $oStmt->execute([$coupon]);
        $offer = $oStmt->fetch();
        if ($offer && $subtotal >= (float) $offer['min_order_amount']) {
            $appliedCoupon = $coupon;
            $discount = $offer['discount_type'] === 'percentage'
                ? round($subtotal * ((float) $offer['discount_value'] / 100), 2)
                : min($subtotal, (float) $offer['discount_value']);
            $pdo->prepare('UPDATE offers SET used_count = used_count + 1 WHERE id = ?')->execute([$offer['id']]);
        }
    }

    $total       = max(0.0, $subtotal - $discount + $shipping);
    $orderNumber = 'FP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $pdo->prepare('
        INSERT INTO orders (order_number, customer_id, customer_name, customer_email, customer_phone, shipping_address, postal_code, subtotal, discount_amount, shipping_amount, total_amount, coupon_code, payment_method, payment_status, order_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ')->execute([
        $orderNumber, $customerId, $fullName, $email, $phone, $address, $postal,
        $subtotal, $discount, $shipping, $total, $appliedCoupon, 'COD', 'pending', 'pending',
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemIns = $pdo->prepare('
        INSERT INTO order_items (order_id, product_id, product_slug, product_title, sku, unit_price, quantity, line_total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    foreach ($orderItems as $oi) {
        $itemIns->execute([
            $orderId, $oi['product_id'], $oi['product_slug'], $oi['product_title'],
            $oi['sku'], $oi['unit_price'], $oi['quantity'], $oi['line_total'],
        ]);
    }

    // Clear only this customer's saved DB cart items
    $pdo->prepare('DELETE ci FROM cart_items ci INNER JOIN carts c ON c.id = ci.cart_id WHERE c.customer_id = ?')
        ->execute([$customerId]);

    $pdo->commit();
    fp_json_response([
        'ok'           => true,
        'order_number' => $orderNumber,
        'total_amount' => $total,
        'discount'     => $discount,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Order API error: ' . $e->getMessage());
    fp_json_response(['ok' => false, 'error' => 'Unable to process order right now.'], 500);
}
