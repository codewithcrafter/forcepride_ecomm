<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$product = null;
$gallery = [];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        fp_flash_set('error', 'Product not found.');
        header('Location: products.php');
        exit;
    }
    $gStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
    $gStmt->execute([$id]);
    $gallery = $gStmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: product-form.php' . ($id ? '?id=' . $id : ''));
        exit;
    }

    if (($_POST['action'] ?? '') === 'delete_gallery') {
        $imgId = (int) ($_POST['img_id'] ?? 0);
        $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$imgId, $id]);
        fp_flash_set('ok', 'Gallery image removed.');
        header('Location: product-form.php?id=' . $id);
        exit;
    }

    $title      = trim((string) ($_POST['title'] ?? ''));
    $slug       = trim((string) ($_POST['slug'] ?? ''));
    $sku        = strtoupper(trim((string) ($_POST['sku'] ?? '')));
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $groupName  = trim((string) ($_POST['group_name'] ?? 'Indian Army'));
    $typeKey    = trim((string) ($_POST['type_key'] ?? 'caps'));
    $price      = (float) ($_POST['price'] ?? 0);
    $salePrice  = $_POST['sale_price'] !== '' ? (float) $_POST['sale_price'] : null;
    $oldPrice   = $_POST['old_price'] !== '' ? (float) $_POST['old_price'] : null;
    $stockQty   = max(0, (int) ($_POST['stock_qty'] ?? 0));
    $lowThresh  = max(0, (int) ($_POST['low_stock_threshold'] ?? 5));
    $badge      = trim((string) ($_POST['badge'] ?? ''));
    $shortDesc  = trim((string) ($_POST['short_desc'] ?? ''));
    $desc       = trim((string) ($_POST['description'] ?? ''));
    $status     = (string) ($_POST['status'] ?? 'active');
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $existing   = trim((string) ($_POST['existing_image'] ?? ''));

    if ($title === '' || $sku === '' || $price <= 0) {
        fp_flash_set('error', 'Title, SKU, and a positive Price are required.');
        header('Location: product-form.php' . ($id ? '?id=' . $id : ''));
        exit;
    }

    if (!in_array($status, ['active', 'draft', 'out_of_stock'], true)) {
        $status = 'active';
    }

    $slug = $slug !== '' ? fp_slugify($slug) : fp_slugify($title);

    $uploadErr = null;
    $uploaded  = fp_handle_image_upload($_FILES['image_file'] ?? [], 'products', $uploadErr);
    if ($uploadErr) {
        fp_flash_set('error', $uploadErr);
        header('Location: product-form.php' . ($id ? '?id=' . $id : ''));
        exit;
    }
    $image = $uploaded ?? $existing;

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE products SET slug=?, sku=?, title=?, category_id=?, group_name=?, type_key=?, price=?, sale_price=?, old_price=?, stock_qty=?, low_stock_threshold=?, badge=?, short_desc=?, description=?, image=?, status=?, is_featured=? WHERE id=?');
            $stmt->execute([$slug, $sku, $title, $categoryId, $groupName, $typeKey, $price, $salePrice, $oldPrice, $stockQty, $lowThresh, $badge, $shortDesc, $desc, $image, $status, $isFeatured, $id]);
            $savedId = $id;
            fp_flash_set('ok', 'Product updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (slug, sku, title, category_id, group_name, type_key, price, sale_price, old_price, stock_qty, low_stock_threshold, badge, short_desc, description, image, status, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$slug, $sku, $title, $categoryId, $groupName, $typeKey, $price, $salePrice, $oldPrice, $stockQty, $lowThresh, $badge, $shortDesc, $desc, $image, $status, $isFeatured]);
            $savedId = (int) $pdo->lastInsertId();
            fp_flash_set('ok', 'Product created.');
        }

        // Handle additional gallery uploads
        if (!empty($_FILES['gallery_files']['name'][0])) {
            $count = count($_FILES['gallery_files']['name']);
            $ins   = $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
            for ($i = 0; $i < $count; $i++) {
                $single = [
                    'name'     => $_FILES['gallery_files']['name'][$i],
                    'type'     => $_FILES['gallery_files']['type'][$i],
                    'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i],
                    'error'    => $_FILES['gallery_files']['error'][$i],
                    'size'     => $_FILES['gallery_files']['size'][$i],
                ];
                $gErr  = null;
                $gPath = fp_handle_image_upload($single, 'products', $gErr);
                if ($gPath) {
                    $ins->execute([$savedId, $gPath, $i]);
                }
            }
        }

        header('Location: products.php');
        exit;
    } catch (PDOException $e) {
        fp_flash_set('error', 'Failed to save product (SKU or Slug must be unique).');
        header('Location: product-form.php' . ($id ? '?id=' . $id : ''));
        exit;
    }
}

$categories = $pdo->query('SELECT id, name, category_type FROM categories ORDER BY name')->fetchAll();

fp_admin_header($product ? 'Edit Product — FORCEPRIDE' : 'Add Product — FORCEPRIDE', $product ? 'products' : 'product-form');
?>
<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title"><?= $product ? 'Edit Product: ' . e($product['title']) : 'Add New Product' ?></h2>
    <a href="products.php" class="adm-btn adm-btn-sm adm-btn-outline">← Back to Products</a>
  </div>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
    <input type="hidden" name="id" value="<?= (int) ($product['id'] ?? 0) ?>" />
    <input type="hidden" name="existing_image" value="<?= e($product['image'] ?? '') ?>" />

    <div class="adm-grid-2">
      <div class="adm-field">
        <label>Product Title *</label>
        <input class="adm-input" type="text" name="title" required value="<?= e($product['title'] ?? '') ?>" placeholder="e.g. Indian Army Classic Embroidered Cap" />
      </div>
      <div class="adm-field">
        <label>SKU *</label>
        <input class="adm-input" type="text" name="sku" required value="<?= e($product['sku'] ?? '') ?>" placeholder="e.g. FP-0101" />
      </div>
    </div>

    <div class="adm-grid-3">
      <div class="adm-field">
        <label>Slug (URL)</label>
        <input class="adm-input" type="text" name="slug" value="<?= e($product['slug'] ?? '') ?>" placeholder="auto-from-title" />
      </div>
      <div class="adm-field">
        <label>Category</label>
        <select class="adm-select" name="category_id">
          <option value="">-- Select Category --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= ((int) ($product['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
              <?= e($c['name']) ?> (<?= e($c['category_type']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="adm-field">
        <label>Force / Collection Group</label>
        <input class="adm-input" type="text" name="group_name" value="<?= e($product['group_name'] ?? 'Indian Army') ?>" placeholder="Indian Army" />
      </div>
    </div>

    <div class="adm-grid-3">
      <div class="adm-field">
        <label>Product Type Key</label>
        <input class="adm-input" type="text" name="type_key" value="<?= e($product['type_key'] ?? 'caps') ?>" placeholder="caps, mugs, bottles, wallets..." />
      </div>
      <div class="adm-field">
        <label>Regular Price (₹) *</label>
        <input class="adm-input" type="number" step="0.01" min="0" name="price" required value="<?= e($product['price'] ?? '') ?>" />
      </div>
      <div class="adm-field">
        <label>Sale Price (₹)</label>
        <input class="adm-input" type="number" step="0.01" min="0" name="sale_price" value="<?= e($product['sale_price'] ?? '') ?>" placeholder="Optional" />
      </div>
    </div>

    <div class="adm-grid-3">
      <div class="adm-field">
        <label>MRP / Compare-at Price (₹)</label>
        <input class="adm-input" type="number" step="0.01" min="0" name="old_price" value="<?= e($product['old_price'] ?? '') ?>" placeholder="Optional" />
      </div>
      <div class="adm-field">
        <label>Stock Quantity *</label>
        <input class="adm-input" type="number" min="0" name="stock_qty" required value="<?= (int) ($product['stock_qty'] ?? 10) ?>" />
      </div>
      <div class="adm-field">
        <label>Low Stock Alert Threshold</label>
        <input class="adm-input" type="number" min="0" name="low_stock_threshold" value="<?= (int) ($product['low_stock_threshold'] ?? 5) ?>" />
      </div>
    </div>

    <div class="adm-grid-3">
      <div class="adm-field">
        <label>Status</label>
        <?php $st = $product['status'] ?? 'active'; ?>
        <select class="adm-select" name="status">
          <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
          <option value="out_of_stock" <?= $st === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
        </select>
      </div>
      <div class="adm-field">
        <label>Badge Label</label>
        <input class="adm-input" type="text" name="badge" value="<?= e($product['badge'] ?? '') ?>" placeholder="e.g. New, Bestseller" />
      </div>
      <div class="adm-field" style="display:flex;align-items:flex-end;padding-bottom:8px;">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;margin:0;">
          <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?> style="width:auto;" />
          Featured on Homepage
        </label>
      </div>
    </div>

    <div class="adm-field">
      <label>Short Description</label>
      <input class="adm-input" type="text" name="short_desc" value="<?= e($product['short_desc'] ?? '') ?>" placeholder="Brief one-line summary..." />
    </div>

    <div class="adm-field">
      <label>Full Product Description</label>
      <textarea class="adm-textarea" name="description" rows="4" placeholder="Detailed product specifications and story..."><?= e($product['description'] ?? '') ?></textarea>
    </div>

    <div class="adm-grid-2">
      <div class="adm-field">
        <label>Main Product Image</label>
        <input class="adm-input" type="file" name="image_file" accept="image/*" />
        <?php if (!empty($product['image'])): ?>
          <div style="margin-top:8px;display:flex;align-items:center;gap:10px;">
            <img src="../<?= e($product['image']) ?>" class="adm-thumb" alt="" />
            <small style="color:var(--adm-muted);"><?= e($product['image']) ?></small>
          </div>
        <?php endif; ?>
      </div>
      <div class="adm-field">
        <label>Additional Gallery Images (Multiple)</label>
        <input class="adm-input" type="file" name="gallery_files[]" accept="image/*" multiple />
      </div>
    </div>

    <button type="submit" class="adm-btn"><?= $product ? 'Update Product' : 'Create Product' ?></button>
  </form>

  <?php if ($gallery): ?>
    <hr style="border:none;border-top:1px solid var(--adm-border);margin:20px 0;" />
    <h3 style="margin-top:0;font-size:0.95rem;">Gallery Images</h3>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
      <?php foreach ($gallery as $g): ?>
        <div style="border:1px solid var(--adm-border);padding:8px;border-radius:4px;text-align:center;">
          <img src="../<?= e($g['image_path']) ?>" style="width:80px;height:80px;object-fit:cover;display:block;margin-bottom:6px;" alt="" />
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
            <input type="hidden" name="action" value="delete_gallery" />
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>" />
            <input type="hidden" name="img_id" value="<?= (int) $g['id'] ?>" />
            <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Remove</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
