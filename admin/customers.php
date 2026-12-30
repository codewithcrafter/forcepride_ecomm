<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

$viewId = (int) ($_GET['view'] ?? 0);
if ($viewId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$viewId]);
    $customer = $stmt->fetch();
    if (!$customer) {
        fp_flash_set('error', 'Customer not found.');
        header('Location: customers.php');
        exit;
    }

    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE customer_id = ? OR customer_email = ? ORDER BY id DESC');
    $oStmt->execute([$viewId, $customer['email']]);
    $history = $oStmt->fetchAll();

    fp_admin_header('Customer Profile — FORCEPRIDE', 'customers');
    ?>
    <div class="adm-card">
      <div class="adm-card-header">
        <h2 class="adm-card-title"><?= e($customer['full_name']) ?></h2>
        <a href="customers.php" class="adm-btn adm-btn-sm adm-btn-outline">← Back to Customers</a>
      </div>
      <div class="adm-grid-3">
        <div><strong>Email:</strong><br /><?= e($customer['email']) ?></div>
        <div><strong>Phone:</strong><br /><?= e($customer['phone'] ?: '—') ?></div>
        <div><strong>Postal Code:</strong><br /><?= e($customer['postal_code'] ?: '—') ?></div>
      </div>
      <div style="margin-top:12px;">
        <strong>Address:</strong><br />
        <?= nl2br(e($customer['address'] ?: '—')) ?>
      </div>
    </div>

    <div class="adm-card">
      <h3 style="margin-top:0;font-size:0.95rem;color:var(--adm-primary);">Order History (<?= count($history) ?>)</h3>
      <?php if (!$history): ?>
        <p style="color:var(--adm-muted);margin:0;">No orders for this customer.</p>
      <?php else: ?>
        <div class="adm-table-wrap">
          <table class="adm-table">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Date</th>
                <th>View</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($history as $o): ?>
                <tr>
                  <td><strong><?= e($o['order_number']) ?></strong></td>
                  <td><?= e(fp_money($o['total_amount'])) ?></td>
                  <td><span class="adm-badge adm-badge-muted"><?= e($o['payment_status']) ?></span></td>
                  <td><span class="adm-badge adm-badge-muted"><?= e($o['order_status']) ?></span></td>
                  <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                  <td><a href="orders.php?view=<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Order</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
    <?php
    fp_admin_footer();
    exit;
}

$customers = $pdo->query('
    SELECT c.*,
           COUNT(o.id) AS order_count,
           COALESCE(SUM(o.total_amount), 0) AS total_spent
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.id
    GROUP BY c.id
    ORDER BY c.id DESC
')->fetchAll();

fp_admin_header('Customers — FORCEPRIDE', 'customers');
?>
<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Customers (<?= count($customers) ?>)</h2>
  </div>
  <?php if (!$customers): ?>
    <p style="color:var(--adm-muted);margin:0;">No customers recorded yet.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Orders</th>
            <th>Total Spent</th>
            <th>Joined</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td><strong><?= e($c['full_name']) ?></strong></td>
              <td><?= e($c['email']) ?></td>
              <td><?= e($c['phone'] ?: '—') ?></td>
              <td><?= (int) $c['order_count'] ?></td>
              <td><strong><?= e(fp_money($c['total_spent'])) ?></strong></td>
              <td><?= e(date('d M Y', strtotime($c['created_at']))) ?></td>
              <td><a href="customers.php?view=<?= (int) $c['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Profile</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
