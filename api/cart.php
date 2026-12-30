<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
$pdo        = fp_get_pdo();
$customerId = (int) ($_SESSION['fp_customer']['id'] ?? 0);

function fp_get_or_create_cart_id(PDO $pdo, int $customerId): int
{
    $stmt = $pdo->prepare('SELECT id FROM carts WHERE customer_id = ? LIMIT 1');
    $stmt->execute([$customerId]);
    $cartId = $stmt->fetchColumn();
    if ($cartId) {
        return (int) $cartId;
    }
    $ins = $pdo->prepare('INSERT INTO carts (customer_id) VALUES (?)');
    $ins->execute([$customerId]);
    return (int) $pdo->lastInsertId();
}

function fp_fetch_customer_cart_map(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare('
        SELECT ci.product_slug, ci.quantity
        FROM cart_items ci
        INNER JOIN carts c ON c.id = ci.cart_id
        WHERE c.customer_id = ? AND ci.quantity > 0
    ');
    $stmt->execute([$customerId]);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['product_slug']] = (int) $row['quantity'];
    }
    return $map;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($customerId <= 0) {
        fp_json_response(['ok' => true, 'authenticated' => false, 'items' => (object) []]);
    }
    $items = fp_fetch_customer_cart_map($pdo, $customerId);
    fp_json_response([
        'ok'            => true,
        'authenticated' => true,
        'items'         => $items ?: (object) [],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fp_json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

if ($customerId <= 0) {
    fp_json_response(['ok' => false, 'error' => 'Please login to manage your cart.'], 401);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = (string) ($data['action'] ?? 'set');
$slug   = trim((string) ($data['product_slug'] ?? $data['id'] ?? ''));
$qty    = (int) ($data['quantity'] ?? $data['qty'] ?? 1);

$cartId = fp_get_or_create_cart_id($pdo, $customerId);

if ($action === 'clear') {
    $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
    fp_json_response(['ok' => true, 'items' => (object) []]);
}

if ($slug === '') {
    fp_json_response(['ok' => false, 'error' => 'Product identifier is required.'], 422);
}

// Resolve product_id if product exists in DB
$pStmt = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
$pStmt->execute([$slug]);
$prodId = $pStmt->fetchColumn();
$prodId = $prodId ? (int) $prodId : null;

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_slug = ?')->execute([$cartId, $slug]);
} elseif ($action === 'add') {
    $curStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_slug = ? LIMIT 1');
    $curStmt->execute([$cartId, $slug]);
    $cur = $curStmt->fetch();
    $newQty = ($cur ? (int) $cur['quantity'] : 0) + $qty;
    if ($newQty <= 0) {
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_slug = ?')->execute([$cartId, $slug]);
    } elseif ($cur) {
        $pdo->prepare('UPDATE cart_items SET quantity = ?, product_id = COALESCE(product_id, ?) WHERE id = ?')->execute([$newQty, $prodId, $cur['id']]);
    } else {
        $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, product_slug, quantity) VALUES (?, ?, ?, ?)')->execute([$cartId, $prodId, $slug, $newQty]);
    }
} else {
    // action === 'set'
    if ($qty <= 0) {
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_slug = ?')->execute([$cartId, $slug]);
    } else {
        $pdo->prepare('
            INSERT INTO cart_items (cart_id, product_id, product_slug, quantity)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), product_id = COALESCE(product_id, VALUES(product_id))
        ')->execute([$cartId, $prodId, $slug, $qty]);
    }
}

$items = fp_fetch_customer_cart_map($pdo, $customerId);
fp_json_response([
    'ok'    => true,
    'items' => $items ?: (object) [],
]);
