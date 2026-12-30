<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/razorpay.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
    } elseif (($_POST['action'] ?? '') === 'initiate_refund') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $oStmt   = $pdo->prepare('SELECT id, order_number, payment_id, total_amount, payment_status FROM orders WHERE id = ? LIMIT 1');
        $oStmt->execute([$orderId]);
        $ord = $oStmt->fetch();
        if (!$ord || empty($ord['payment_id'])) {
            fp_flash_set('error', 'No gateway payment ID found for this order.');
        } else {
            $res = fp_razorpay_create_refund((string) $ord['payment_id'], (int) round((float) $ord['total_amount'] * 100), ['order_number' => $ord['order_number']]);
            if (!$res['ok']) {
                fp_flash_set('error', $res['error']);
            } else {
                $pdo->prepare("UPDATE orders SET refund_status = 'processed', payment_status = 'refunded' WHERE id = ?")->execute([$orderId]);
                $pdo->prepare("UPDATE payment_transactions SET refund_status = 'processed', payment_status = 'refunded' WHERE order_id = ?")->execute([$orderId]);
                fp_flash_set('ok', 'Refund processed for ' . $ord['order_number']);
            }
        }
    } elseif (($_POST['action'] ?? '') === 'update_refund') {
        $orderId      = (int) ($_POST['order_id'] ?? 0);
        $refundStatus = (string) ($_POST['refund_status'] ?? 'none');
        if (!in_array($refundStatus, ['none', 'pending', 'processed', 'failed'], true)) {
            $refundStatus = 'none';
        }
        $pdo->prepare('UPDATE orders SET refund_status = ? WHERE id = ?')->execute([$refundStatus, $orderId]);
        $pdo->prepare('UPDATE payment_transactions SET refund_status = ? WHERE order_id = ?')->execute([$refundStatus, $orderId]);
        if ($refundStatus === 'processed') {
            $pdo->prepare("UPDATE orders SET payment_status = 'refunded' WHERE id = ?")->execute([$orderId]);
        }
        fp_flash_set('ok', 'Refund status updated.');
    }
    header('Location: payments.php');
    exit;
}

$totalPaid   = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$codCount    = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method = 'COD'")->fetchColumn();
$onlineCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method != 'COD'")->fetchColumn();
$refundCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE refund_status != 'none'")->fetchColumn();

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$whereSql     = '';
$params       = [];
if ($filterStatus !== '' && in_array($filterStatus, ['pending', 'paid', 'failed', 'refunded'], true)) {
    $whereSql = ' WHERE o.payment_status = ?';
    $params[] = $filterStatus;
}

$stmt = $pdo->prepare("
    SELECT o.id, o.order_number, o.customer_name, o.customer_email, o.total_amount,
           o.payment_method, o.gateway_order_id, o.payment_id, o.payment_status, o.refund_status, o.created_at,
           pt.signature_verified
    FROM orders o
    LEFT JOIN payment_transactions pt ON pt.order_id = o.id
    $whereSql
    ORDER BY o.id DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

fp_admin_header('Payments & Transactions — FORCEPRIDE', 'payments');
?>
<?php if (!fp_razorpay_configured()): ?>
  <div class="adm-alert">
    <strong>Razorpay Not Configured:</strong> Set <code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code>, and <code>RAZORPAY_WEBHOOK_SECRET</code> in <code>config/integrations.php</code> (or environment variables) to enable live online payments. COD orders continue working normally.
  </div>
<?php endif; ?>

<div class="adm-stats">
  <div class="adm-stat adm-stat--primary">
    <span>Verified Paid Revenue</span>
    <strong><?= e(fp_money($totalPaid)) ?></strong>
  </div>
  <div class="adm-stat">
    <span>Online (Razorpay) Orders</span>
    <strong><?= $onlineCount ?></strong>
  </div>
  <div class="adm-stat">
    <span>COD Orders</span>
    <strong><?= $codCount ?></strong>
  </div>
  <div class="adm-stat">
    <span>Refunds Tracked</span>
    <strong><?= $refundCount ?></strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Payment Management &amp; Transaction History (<?= count($rows) ?>)</h2>
    <form method="get" style="display:flex;gap:8px;">
      <select class="adm-select" name="status" onchange="this.form.submit()">
        <option value="">All Payment Statuses</option>
        <?php foreach (['pending', 'paid', 'failed', 'refunded'] as $st): ?>
          <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (!$rows): ?>
    <p style="color:var(--adm-muted);margin:0;">No payment records yet.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Method</th>
            <th>Gateway Order / Payment ID</th>
            <th>Amount</th>
            <th>Payment Status</th>
            <th>Refund Status</th>
            <th>Verified</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><a href="orders.php?view=<?= (int) $r['id'] ?>" style="font-weight:700;color:var(--adm-accent);"><?= e($r['order_number']) ?></a></td>
              <td><?= e($r['customer_name']) ?><br /><small style="color:var(--adm-muted);"><?= e($r['customer_email']) ?></small></td>
              <td><span class="adm-badge adm-badge-muted"><?= e($r['payment_method']) ?></span></td>
              <td>
                <small>Ord: <?= e($r['gateway_order_id'] ?: '—') ?></small><br />
                <small>Pay: <?= e($r['payment_id'] ?: '—') ?></small>
              </td>
              <td><strong><?= e(fp_money($r['total_amount'])) ?></strong></td>
              <td><span class="adm-badge <?= $r['payment_status'] === 'paid' ? 'adm-badge-ok' : ($r['payment_status'] === 'failed' ? 'adm-badge-danger' : 'adm-badge-warn') ?>"><?= e($r['payment_status']) ?></span></td>
              <td>
                <form method="post" style="display:flex;gap:4px;">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="update_refund" />
                  <input type="hidden" name="order_id" value="<?= (int) $r['id'] ?>" />
                  <select class="adm-select" name="refund_status" style="width:110px;padding:4px;" onchange="this.form.submit()">
                    <?php foreach (['none', 'pending', 'processed', 'failed'] as $rf): ?>
                      <option value="<?= $rf ?>" <?= $r['refund_status'] === $rf ? 'selected' : '' ?>><?= ucfirst($rf) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
                <?php if ($r['payment_method'] !== 'COD' && $r['payment_status'] === 'paid' && $r['refund_status'] !== 'processed'): ?>
                  <form method="post" style="margin-top:4px;" onsubmit="return confirm('Initiate Razorpay refund for this order?');">
                    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="initiate_refund" />
                    <input type="hidden" name="order_id" value="<?= (int) $r['id'] ?>" />
                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">Refund via Razorpay</button>
                  </form>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($r['payment_method'] === 'COD'): ?>
                  <span class="adm-badge adm-badge-muted">COD</span>
                <?php else: ?>
                  <span class="adm-badge <?= !empty($r['signature_verified']) ? 'adm-badge-ok' : 'adm-badge-warn' ?>">
                    <?= !empty($r['signature_verified']) ? 'Verified' : 'Unverified' ?>
                  </span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
