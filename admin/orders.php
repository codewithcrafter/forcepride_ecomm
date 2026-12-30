<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
    } else {
        $id            = (int) ($_POST['id'] ?? 0);
        $orderStatus   = (string) ($_POST['order_status'] ?? 'pending');
        $paymentStatus = (string) ($_POST['payment_status'] ?? 'pending');
        $notes         = trim((string) ($_POST['notes'] ?? ''));

        if (!in_array($orderStatus, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
            $orderStatus = 'pending';
        }
        if (!in_array($paymentStatus, ['pending', 'paid', 'failed', 'refunded'], true)) {
            $paymentStatus = 'pending';
        }

        $pdo->prepare('UPDATE orders SET order_status = ?, payment_status = ?, notes = ? WHERE id = ?')
            ->execute([$orderStatus, $paymentStatus, $notes, $id]);
        fp_flash_set('ok', 'Order status updated.');
        header('Location: orders.php?view=' . $id);
        exit;
    }
    header('Location: orders.php');
    exit;
}

$viewId = (int) ($_GET['view'] ?? 0);
if ($viewId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$viewId]);
    $order = $stmt->fetch();
    if (!$order) {
        fp_flash_set('error', 'Order not found.');
        header('Location: orders.php');
        exit;
    }
    $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $itemsStmt->execute([$viewId]);
    $items = $itemsStmt->fetchAll();

    fp_admin_header('Order ' . $order['order_number'] . ' — FORCEPRIDE', 'orders');
    ?>
    <div class="adm-card">
      <div class="adm-card-header">
        <h2 class="adm-card-title">Order #<?= e($order['order_number']) ?></h2>
        <a href="orders.php" class="adm-btn adm-btn-sm adm-btn-outline">← Back to Orders</a>
      </div>

      <div class="adm-grid-2">
        <div>
          <h3 style="margin-top:0;font-size:0.95rem;color:var(--adm-primary);">Customer &amp; Shipping Details</h3>
          <p style="margin:4px 0;"><strong>Name:</strong> <?= e($order['customer_name']) ?></p>
          <p style="margin:4px 0;"><strong>Email:</strong> <?= e($order['customer_email']) ?></p>
          <p style="margin:4px 0;"><strong>Phone:</strong> <?= e($order['customer_phone'] ?: '—') ?></p>
          <p style="margin:4px 0;"><strong>Address:</strong> <?= nl2br(e($order['shipping_address'])) ?></p>
          <p style="margin:4px 0;"><strong>Postal Code:</strong> <?= e($order['postal_code']) ?></p>
          <p style="margin:4px 0;"><strong>Placed On:</strong> <?= e($order['created_at']) ?></p>
          <p style="margin:4px 0;"><strong>Payment Method:</strong> <?= e($order['payment_method']) ?> (<?= e($order['payment_status']) ?>)</p>
          <?php if (!empty($order['payment_id'])): ?><p style="margin:4px 0;"><strong>Payment ID:</strong> <code><?= e($order['payment_id']) ?></code></p><?php endif; ?>
          <?php if (!empty($order['awb_number'])): ?><p style="margin:4px 0;"><strong>AWB / Courier:</strong> <code><?= e($order['awb_number']) ?></code> (<?= e($order['courier_name'] ?? '') ?>)</p><?php endif; ?>
        </div>

        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
          <input type="hidden" name="action" value="update_order" />
          <input type="hidden" name="id" value="<?= (int) $order['id'] ?>" />

          <div class="adm-grid-2">
            <div class="adm-field">
              <label>Order Status</label>
              <select class="adm-select" name="order_status">
                <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                  <option value="<?= $st ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="adm-field">
              <label>Payment Status</label>
              <select class="adm-select" name="payment_status">
                <?php foreach (['pending', 'paid', 'failed', 'refunded'] as $ps): ?>
                  <option value="<?= $ps ?>" <?= $order['payment_status'] === $ps ? 'selected' : '' ?>><?= ucfirst($ps) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="adm-field">
            <label>Admin Notes</label>
            <textarea class="adm-textarea" name="notes" rows="2"><?= e($order['notes'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="adm-btn">Update Order</button>
        </form>
      </div>
    </div>

    <div class="adm-card">
      <h3 style="margin-top:0;font-size:0.95rem;color:var(--adm-primary);">Order Items</h3>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Product</th>
              <th>Unit Price</th>
              <th>Qty</th>
              <th>Line Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><code><?= e($it['sku'] ?: '—') ?></code></td>
                <td><?= e($it['product_title']) ?></td>
                <td><?= e(fp_money($it['unit_price'])) ?></td>
                <td><?= (int) $it['quantity'] ?></td>
                <td><strong><?= e(fp_money($it['line_total'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="text-align:right;margin-top:14px;">
        <p style="margin:3px 0;">Subtotal: <strong><?= e(fp_money($order['subtotal'])) ?></strong></p>
        <?php if ((float) $order['discount_amount'] > 0): ?>
          <p style="margin:3px 0;color:var(--adm-success);">Discount<?= $order['coupon_code'] ? ' (' . e($order['coupon_code']) . ')' : '' ?>: -<?= e(fp_money($order['discount_amount'])) ?></p>
        <?php endif; ?>
        <p style="margin:3px 0;">Shipping: <strong><?= e(fp_money($order['shipping_amount'])) ?></strong></p>
        <p style="margin:6px 0 0;font-size:1.1rem;">Grand Total: <strong><?= e(fp_money($order['total_amount'])) ?></strong></p>
      </div>
    </div>
    <?php
    fp_admin_footer();
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$sql = 'SELECT * FROM orders';
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
    $sql .= ' WHERE order_status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

fp_admin_header('Orders — FORCEPRIDE', 'orders');
?>
<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Orders (<?= count($orders) ?>)</h2>
    <form method="get" style="display:flex;gap:8px;">
      <select class="adm-select" name="status" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
          <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (!$orders): ?>
    <p style="color:var(--adm-muted);margin:0;">No orders found yet. Orders placed on the website checkout will appear here automatically.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Payment</th>
            <th>Order Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><strong><?= e($o['order_number']) ?></strong></td>
              <td>
                <?= e($o['customer_name']) ?><br />
                <small style="color:var(--adm-muted);"><?= e($o['customer_email']) ?></small>
              </td>
              <td><strong><?= e(fp_money($o['total_amount'])) ?></strong></td>
              <td><span class="adm-badge <?= $o['payment_status'] === 'paid' ? 'adm-badge-ok' : ($o['payment_status'] === 'failed' ? 'adm-badge-danger' : 'adm-badge-warn') ?>"><?= e($o['payment_status']) ?></span></td>
              <td><span class="adm-badge adm-badge-muted"><?= e($o['order_status']) ?></span></td>
              <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
              <td><a href="orders.php?view=<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">View / Manage</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
