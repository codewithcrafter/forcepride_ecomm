<?php
declare(strict_types=1);

/**
 * Safe, idempotent importer for existing FORCEPRIDE JS catalog files:
 * - js/data/collections.js (forceGroups, professions, types)
 * - js/data/products.js (all 215 products)
 * Never modifies source JS files and never creates duplicate rows.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = fp_get_pdo();

$collectionsPath = __DIR__ . '/../js/data/collections.js';
$productsPath    = __DIR__ . '/../js/data/products.js';

if (!is_file($collectionsPath) || !is_file($productsPath)) {
    exit("Source JS files not found.\n");
}

$collectionsRaw = file_get_contents($collectionsPath);
$productsRaw    = file_get_contents($productsPath);

// 1. Parse forceGroups
$forceGroups = [];
if (preg_match('/const\s+forceGroups\s*=\s*(\[.*?\]);/s', $collectionsRaw, $m)) {
    preg_match_all('/\[\s*"([^"]+)"\s*,\s*"([^"]+)"\s*\]/', $m[1], $pairs, PREG_SET_ORDER);
    foreach ($pairs as $pair) {
        $forceGroups[] = ['name' => $pair[1], 'code' => $pair[2]];
    }
}

// 2. Parse professions
$professions = [];
if (preg_match('/const\s+professions\s*=\s*(\[.*?\]);/s', $collectionsRaw, $m)) {
    preg_match_all('/\[\s*"([^"]+)"\s*,\s*"([^"]+)"\s*\]/', $m[1], $pairs, PREG_SET_ORDER);
    foreach ($pairs as $pair) {
        $professions[] = ['name' => $pair[1], 'code' => $pair[2]];
    }
}

// 3. Parse types
$types = [];
if (preg_match('/const\s+types\s*=\s*(\[.*?\]);/s', $collectionsRaw, $m)) {
    preg_match_all('/\{(.*?)\}/s', $m[1], $objs);
    foreach ($objs[1] as $obj) {
        $name = $key = $desc = '';
        $tile = 0;
        if (preg_match('/name:\s*"([^"]*)"/', $obj, $mm)) $name = $mm[1];
        if (preg_match('/key:\s*"([^"]*)"/', $obj, $mm))  $key  = $mm[1];
        if (preg_match('/desc:\s*"([^"]*)"/', $obj, $mm)) $desc = $mm[1];
        if (preg_match('/tile:\s*(\d+)/', $obj, $mm))     $tile = (int) $mm[1];
        if ($name !== '' && $key !== '') {
            $types[] = ['name' => $name, 'slug' => $key, 'desc' => $desc, 'tile' => $tile];
        }
    }
}

// 4. Parse products
$products = [];
if (preg_match('/const\s+products\s*=\s*\[(.*)\];/s', $productsRaw, $m)) {
    preg_match_all('/\{(.*?)\}/s', $m[1], $objs);
    foreach ($objs[1] as $obj) {
        $p = [
            'id'    => '',
            'group' => 'Indian Army',
            'type'  => 'caps',
            'title' => '',
            'tile'  => 0,
            'price' => 0.0,
            'old'   => 0.0,
            'desc'  => '',
            'badge' => '',
            'sku'   => '',
            'image' => '',
        ];
        if (preg_match('/id:\s*"([^"]*)"/', $obj, $mm))    $p['id']    = $mm[1];
        if (preg_match('/group:\s*"([^"]*)"/', $obj, $mm)) $p['group'] = $mm[1];
        if (preg_match('/type:\s*"([^"]*)"/', $obj, $mm))  $p['type']  = $mm[1];
        if (preg_match('/title:\s*"([^"]*)"/', $obj, $mm)) $p['title'] = $mm[1];
        if (preg_match('/tile:\s*(\d+)/', $obj, $mm))      $p['tile']  = (int) $mm[1];
        if (preg_match('/price:\s*([0-9.]+)/', $obj, $mm)) $p['price'] = (float) $mm[1];
        if (preg_match('/old:\s*([0-9.]+)/', $obj, $mm))   $p['old']   = (float) $mm[1];
        if (preg_match('/desc:\s*"([^"]*)"/', $obj, $mm))  $p['desc']  = $mm[1];
        if (preg_match('/badge:\s*"([^"]*)"/', $obj, $mm)) $p['badge'] = $mm[1];
        if (preg_match('/sku:\s*"([^"]*)"/', $obj, $mm))   $p['sku']   = $mm[1];
        if (preg_match('/image:\s*"([^"]*)"/', $obj, $mm)) $p['image'] = $mm[1];

        if ($p['id'] !== '' && $p['title'] !== '' && $p['sku'] !== '') {
            $products[] = $p;
        }
    }
}

$catStmt = $pdo->prepare('
    INSERT IGNORE INTO categories (slug, name, short_code, category_type, description, tile_index, sort_order, is_active)
    VALUES (?, ?, ?, ?, ?, ?, ?, 1)
');

$catInserted = 0;
$order = 1;
foreach ($types as $t) {
    $catStmt->execute([$t['slug'], $t['name'], strtoupper($t['slug']), 'product_type', $t['desc'], $t['tile'], $order++]);
    $catInserted += $catStmt->rowCount();
}
foreach ($forceGroups as $fg) {
    $catStmt->execute([fp_slugify($fg['name']), $fg['name'], $fg['code'], 'force_group', $fg['name'] . ' Collection', 0, $order++]);
    $catInserted += $catStmt->rowCount();
}
foreach ($professions as $pr) {
    $catStmt->execute([fp_slugify($pr['name']), $pr['name'], $pr['code'], 'profession', $pr['name'] . ' Collection', 0, $order++]);
    $catInserted += $catStmt->rowCount();
}

// Map category slug -> id
$catMap = [];
foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $c) {
    $catMap[$c['slug']] = (int) $c['id'];
}

$prodCheck = $pdo->prepare('SELECT id FROM products WHERE slug = ? OR sku = ? LIMIT 1');
$prodIns   = $pdo->prepare('
    INSERT INTO products (slug, sku, title, category_id, group_name, type_key, price, sale_price, old_price, stock_qty, low_stock_threshold, badge, short_desc, description, image, tile_index, status, is_featured)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');

$prodInserted = 0;
$prodSkipped  = 0;

foreach ($products as $p) {
    $prodCheck->execute([$p['id'], $p['sku']]);
    if ($prodCheck->fetchColumn()) {
        $prodSkipped++;
        continue;
    }

    $catId    = $catMap[$p['type']] ?? null;
    $regPrice = $p['old'] > $p['price'] ? $p['old'] : $p['price'];
    $sale     = $p['old'] > $p['price'] ? $p['price'] : null;
    $old      = $p['old'] > 0 ? $p['old'] : null;

    $prodIns->execute([
        $p['id'],
        $p['sku'],
        $p['title'],
        $catId,
        $p['group'],
        $p['type'],
        $regPrice,
        $sale,
        $old,
        25,
        5,
        $p['badge'],
        $p['desc'],
        $p['desc'],
        $p['image'],
        $p['tile'],
        'active',
        0,
    ]);
    $prodInserted++;
}

echo sprintf(
    "Categories parsed: %d, inserted: %d\nProducts parsed: %d, inserted: %d, skipped (already exists): %d\n",
    count($types) + count($forceGroups) + count($professions),
    $catInserted,
    count($products),
    $prodInserted,
    $prodSkipped
);
