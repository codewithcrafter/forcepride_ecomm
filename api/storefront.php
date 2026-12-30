<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

fp_start_session();
$pdo = fp_get_pdo();

$products = $pdo->query("
    SELECT id AS db_id, slug AS id, group_name AS `group`, type_key AS `type`,
           title, tile_index AS tile, price, sale_price, old_price,
           stock_qty, status, badge, COALESCE(NULLIF(short_desc, ''), description, '') AS `desc`,
           sku, image, is_featured
    FROM products
    WHERE status != 'draft'
    ORDER BY is_featured DESC, id DESC
")->fetchAll();

foreach ($products as &$p) {
    $reg  = (float) $p['price'];
    $sale = $p['sale_price'] !== null ? (float) $p['sale_price'] : 0.0;
    $old  = $p['old_price'] !== null ? (float) $p['old_price'] : 0.0;
    if ($sale > 0 && $sale < $reg) {
        $p['price'] = $sale;
        $p['old']   = $old > $sale ? $old : $reg;
    } else {
        $p['price'] = $reg;
        $p['old']   = $old > $reg ? $old : $reg;
    }
    $p['tile']      = (int) $p['tile'];
    $p['stock_qty'] = (int) $p['stock_qty'];
    unset($p['sale_price'], $p['old_price']);
}
unset($p);

$categories = $pdo->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
$banners    = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id DESC')->fetchAll();

$contentRows = $pdo->query('SELECT section_key, title, content FROM content_blocks WHERE is_active = 1')->fetchAll();
$content = [];
foreach ($contentRows as $row) {
    $content[$row['section_key']] = ['title' => $row['title'], 'content' => $row['content']];
}

$offers = $pdo->query("
    SELECT id, title, coupon_code, discount_type, discount_value, min_order_amount
    FROM offers
    WHERE is_active = 1
      AND (starts_at IS NULL OR starts_at <= NOW())
      AND (ends_at IS NULL OR ends_at >= NOW())
      AND (usage_limit IS NULL OR used_count < usage_limit)
    ORDER BY id DESC
")->fetchAll();

$seoRows = $pdo->query('SELECT page_key, meta_title, meta_description, meta_keywords FROM seo_settings')->fetchAll();
$seo = [];
foreach ($seoRows as $row) {
    $seo[$row['page_key']] = $row;
}

$settingsRows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
$settings = [];
foreach ($settingsRows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$custCart = null;
$custId   = (int) ($_SESSION['fp_customer']['id'] ?? 0);
if ($custId > 0) {
    $cStmt = $pdo->prepare('
        SELECT ci.product_slug, ci.quantity
        FROM cart_items ci
        INNER JOIN carts c ON c.id = ci.cart_id
        WHERE c.customer_id = ? AND ci.quantity > 0
    ');
    $cStmt->execute([$custId]);
    $custCart = [];
    foreach ($cStmt->fetchAll() as $row) {
        $custCart[$row['product_slug']] = (int) $row['quantity'];
    }
}

fp_json_response([
    'ok'         => true,
    'products'   => $products,
    'categories' => $categories,
    'banners'    => $banners,
    'content'    => $content,
    'offers'     => $offers,
    'seo'        => $seo,
    'settings'   => $settings,
    'customer'   => $_SESSION['fp_customer'] ?? null,
    'cart'       => $custCart,
]);
