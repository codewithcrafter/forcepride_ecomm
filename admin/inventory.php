<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_stock') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
    } else {
        $id        = (int) ($_POST['id'] ?? 0);
        $stockQty  = max(0, (int) ($_POST['stock_qty'] ?? 0));
        $threshold = max(0, (int) ($_POST['low_stock_threshold'] ?? 5));
        $status    = $stockQty <= 0 ? 'out_of_stock' : 'active';
        $pdo->prepare('UPDATE products SET stock_qty = ?, low_stock_threshold = ?, status = ? WHERE id = ?')
            ->execute([$stockQty, $threshold, $status, $id]);
        fp_flash_set('ok', 'Inventory updated.');
    }
    header('Location: inventory.php');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$sql    = 'SELECT id, sku, title, group_name, stock_qty, low_stock_threshold, status FROM products';
if ($filter === 'low') {
    $sql .= ' WHERE stock_qty <= low_stock_threshold AND stock_qty > 0';
} elseif ($filter === 'out') {
    $sql .= ' WHERE stock_qty <= 0';
}
$sql .= ' ORDER BY stock_qty ASC, id DESC';
$items = $pdo->query($sql)->fetchAll();

$lowCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock_qty <= low_stock_threshold AND stock_qty > 0')->fetchColumn();
$outCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock_qty <= 0')->fetchColumn();

fp_admin_header('Inventory & Stock — FORCEPRIDE', 'inventory');
?>
<div class="adm-stats">
  <div class="adm-stat">
    <span>Total Tracked SKUs</span>
    <strong><?= (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() ?></strong>
  </div>
  <div class="adm-stat">
    <span>Low Stock Warnings</span>
    <strong><?= $lowCount ?></strong>
  </div>
  <div class="adm-stat">
    <span>Out of Stock</span>
    <strong><?= $outCount ?></strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Inventory Management</h2>
    <div style="display:flex;gap:8px;">
      <a href="inventory.php" class="adm-btn adm-btn-sm <?= $filter === 'all' ? '' : 'adm-btn-outline' ?>">All</a>
      <a href="inventory.php?filter=low" class="adm-btn adm-btn-sm <?= $filter === 'low' ? '' : 'adm-btn-outline' ?>">Low Stock (<?= $lowCount ?>)</a>
      <a href="inventory.php?filter=out" class="adm-btn adm-btn-sm <?= $filter === 'out' ? '' : 'adm-btn-outline' ?>">Out of Stock (<?= $outCount ?>)</a>
    </div>
  </div>

  <?php if (!$items): ?>
    <p style="color:var(--adm-muted);margin:0;">No products match this inventory filter.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Product</th>
            <th>Group</th>
            <th>Stock Qty</th>
            <th>Low Threshold</th>
            <th>Status</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><code><?= e($item['sku']) ?></code></td>
              <td><strong><?= e($item['title']) ?></strong></td>
              <td><?= e($item['group_name']) ?></td>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                <input type="hidden" name="action" value="update_stock" />
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />
                <td><input class="adm-input" style="width:90px;" type="number" min="0" name="stock_qty" value="<?= (int) $item['stock_qty'] ?>" /></td>
                <td><input class="adm-input" style="width:90px;" type="number" min="0" name="low_stock_threshold" value="<?= (int) $item['low_stock_threshold'] ?>" /></td>
                <td>
                  <span class="adm-badge <?= (int) $item['stock_qty'] <= 0 ? 'adm-badge-danger' : ((int) $item['stock_qty'] <= (int) $item['low_stock_threshold'] ? 'adm-badge-warn' : 'adm-badge-ok') ?>">
                    <?= (int) $item['stock_qty'] <= 0 ? 'Out of Stock' : ((int) $item['stock_qty'] <= (int) $item['low_stock_threshold'] ? 'Low Stock' : 'In Stock') ?>
                  </span>
                </td>
                <td><button type="submit" class="adm-btn adm-btn-sm">Save</button></td>
              </form>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
