<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();

$pdo = fp_get_pdo();

$totalProducts   = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalCustomers  = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalOrders     = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue    = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
$paidRevenue     = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'paid' AND order_status != 'cancelled'")->fetchColumn();
$lowStockCount   = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock_qty <= low_stock_threshold')->fetchColumn();
$newEnquiries    = (int) $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn();

$recentOrders = $pdo->query('SELECT id, order_number, customer_name, total_amount, payment_status, order_status, created_at FROM orders ORDER BY id DESC LIMIT 8')->fetchAll();
$lowStockList = $pdo->query('SELECT id, sku, title, stock_qty, low_stock_threshold FROM products WHERE stock_qty <= low_stock_threshold ORDER BY stock_qty ASC LIMIT 6')->fetchAll();

fp_admin_header('Dashboard — FORCEPRIDE', 'dashboard');
?>
<div class="adm-stats">
  <div class="adm-stat adm-stat--primary">
    <span>Total Revenue</span>
    <strong><?= e(fp_money($totalRevenue)) ?></strong>
  </div>
  <div class="adm-stat">
    <span>Paid Revenue</span>
    <strong><?= e(fp_money($paidRevenue)) ?></strong>
  </div>
  <div class="adm-stat">
    <span>Total Orders</span>
    <strong><?= $totalOrders ?></strong>
  </div>
  <div class="adm-stat">
    <span>Total Products</span>
    <strong><?= $totalProducts ?></strong>
  </div>
  <div class="adm-stat">
    <span>Total Categories</span>
    <strong><?= $totalCategories ?></strong>
  </div>
  <div class="adm-stat">
    <span>Total Customers</span>
    <strong><?= $totalCustomers ?></strong>
  </div>
  <div class="adm-stat">
    <span>Low Stock Alerts</span>
    <strong><?= $lowStockCount ?></strong>
  </div>
  <div class="adm-stat">
    <span>New Enquiries</span>
    <strong><?= $newEnquiries ?></strong>
  </div>
</div>

<div class="adm-grid-2">
  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">Recent Orders</h2>
      <a href="orders.php" class="adm-btn adm-btn-sm adm-btn-outline">View All</a>
    </div>
    <?php if (!$recentOrders): ?>
      <p style="color:var(--adm-muted);margin:0;">No orders recorded yet.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $o): ?>
              <tr>
                <td><a href="orders.php?view=<?= (int) $o['id'] ?>" style="font-weight:700;color:var(--adm-accent);text-decoration:none;"><?= e($o['order_number']) ?></a></td>
                <td><?= e($o['customer_name']) ?></td>
                <td><strong><?= e(fp_money($o['total_amount'])) ?></strong></td>
                <td><span class="adm-badge <?= $o['payment_status'] === 'paid' ? 'adm-badge-ok' : ($o['payment_status'] === 'failed' ? 'adm-badge-danger' : 'adm-badge-warn') ?>"><?= e($o['payment_status']) ?></span></td>
                <td><span class="adm-badge adm-badge-muted"><?= e($o['order_status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">Low Stock Alerts</h2>
      <a href="inventory.php" class="adm-btn adm-btn-sm adm-btn-outline">Manage Stock</a>
    </div>
    <?php if (!$lowStockList): ?>
      <p style="color:var(--adm-muted);margin:0;">No low-stock products.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Product</th>
              <th>Stock</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowStockList as $p): ?>
              <tr>
                <td><code><?= e($p['sku']) ?></code></td>
                <td><?= e($p['title']) ?></td>
                <td><span class="adm-badge <?= (int) $p['stock_qty'] <= 0 ? 'adm-badge-danger' : 'adm-badge-warn' ?>"><?= (int) $p['stock_qty'] ?> left</span></td>
                <td><a href="product-form.php?id=<?= (int) $p['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php fp_admin_footer(); ?>
