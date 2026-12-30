<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/shiprocket.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: shipping.php');
        exit;
    }

    $action  = (string) ($_POST['action'] ?? '');
    $orderId = (int) ($_POST['order_id'] ?? 0);

    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $oStmt->execute([$orderId]);
    $order = $oStmt->fetch();

    if (!$order) {
        fp_flash_set('error', 'Order not found.');
        header('Location: shipping.php');
        exit;
    }

    if ($action === 'manual_update') {
        $awb    = trim((string) ($_POST['awb_number'] ?? ''));
        $cour   = trim((string) ($_POST['courier_name'] ?? ''));
        $tStat  = trim((string) ($_POST['tracking_status'] ?? 'pending'));
        $pdo->prepare('UPDATE orders SET awb_number = ?, courier_name = ?, tracking_status = ? WHERE id = ?')
            ->execute([$awb, $cour, $tStat, $orderId]);
        $pdo->prepare('
            INSERT INTO shipments (order_id, customer_id, awb_number, courier_name, shipping_charges, tracking_status)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE awb_number = VALUES(awb_number), courier_name = VALUES(courier_name), tracking_status = VALUES(tracking_status)
        ')->execute([$orderId, $order['customer_id'], $awb, $cour, $order['shipping_amount'], $tStat]);
        fp_flash_set('ok', 'Shipping details updated.');
        header('Location: shipping.php');
        exit;
    }

    if ($action === 'sr_create') {
        if (!empty($order['shipment_id'])) {
            fp_flash_set('error', 'A Shiprocket shipment already exists for this order.');
            header('Location: shipping.php');
            exit;
        }
        $iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $iStmt->execute([$orderId]);
        $res = fp_shiprocket_create_order($order, $iStmt->fetchAll());
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $srOrderId  = (string) ($res['data']['order_id'] ?? '');
            $shipmentId = (string) ($res['data']['shipment_id'] ?? '');
            $pdo->prepare('UPDATE orders SET shipment_id = ?, tracking_status = ? WHERE id = ?')
                ->execute([$shipmentId, 'created', $orderId]);
            $pdo->prepare('
                INSERT INTO shipments (order_id, customer_id, shiprocket_order_id, shipment_id, shipping_charges, tracking_status, raw_payload)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE shiprocket_order_id = VALUES(shiprocket_order_id), shipment_id = VALUES(shipment_id), tracking_status = VALUES(tracking_status), raw_payload = VALUES(raw_payload)
            ')->execute([$orderId, $order['customer_id'], $srOrderId, $shipmentId, $order['shipping_amount'], 'created', json_encode($res['data'])]);
            fp_flash_set('ok', 'Shiprocket shipment created: ' . $shipmentId);
        }
    } elseif ($action === 'sr_awb' && !empty($order['shipment_id'])) {
        $res = fp_shiprocket_assign_awb((string) $order['shipment_id']);
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $awb  = (string) ($res['data']['response']['data']['awb_code'] ?? '');
            $cour = (string) ($res['data']['response']['data']['courier_name'] ?? '');
            $pdo->prepare("UPDATE orders SET awb_number = ?, courier_name = ?, tracking_status = 'awb_assigned', order_status = 'shipped' WHERE id = ?")
                ->execute([$awb, $cour, $orderId]);
            $pdo->prepare("UPDATE shipments SET awb_number = ?, courier_name = ?, tracking_status = 'awb_assigned' WHERE order_id = ?")
                ->execute([$awb, $cour, $orderId]);
            fp_flash_set('ok', 'AWB assigned: ' . $awb);
        }
    } elseif ($action === 'sr_label' && !empty($order['shipment_id'])) {
        $res = fp_shiprocket_generate_label((string) $order['shipment_id']);
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $url = (string) ($res['data']['label_url'] ?? '');
            $pdo->prepare('UPDATE shipments SET label_url = ? WHERE order_id = ?')->execute([$url, $orderId]);
            fp_flash_set('ok', 'Shipping label generated.');
        }
    } elseif ($action === 'sr_pickup' && !empty($order['shipment_id'])) {
        $res = fp_shiprocket_request_pickup((string) $order['shipment_id']);
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $pdo->prepare("UPDATE shipments SET pickup_status = 'scheduled', pickup_scheduled_at = NOW() WHERE order_id = ?")->execute([$orderId]);
            fp_flash_set('ok', 'Pickup scheduled with Shiprocket.');
        }
    } elseif ($action === 'sr_manifest' && !empty($order['shipment_id'])) {
        $res = fp_shiprocket_generate_manifest([(string) $order['shipment_id']]);
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $mUrl = (string) ($res['data']['manifest_url'] ?? '');
            $pdo->prepare('UPDATE shipments SET manifest_url = ? WHERE order_id = ?')->execute([$mUrl, $orderId]);
            fp_flash_set('ok', 'Shipping manifest generated.');
        }
    } elseif ($action === 'sr_track' && !empty($order['awb_number'])) {
        $res = fp_shiprocket_track_awb((string) $order['awb_number']);
        if (!$res['ok']) {
            fp_flash_set('error', $res['error']);
        } else {
            $st = (string) ($res['data']['tracking_data']['shipment_track'][0]['current_status'] ?? 'in_transit');
            $pdo->prepare('UPDATE orders SET tracking_status = ? WHERE id = ?')->execute([$st, $orderId]);
            $pdo->prepare('UPDATE shipments SET tracking_status = ? WHERE order_id = ?')->execute([$st, $orderId]);
            fp_flash_set('ok', 'Tracking refreshed: ' . $st);
        }
    }

    header('Location: shipping.php');
    exit;
}

$rows = $pdo->query("
    SELECT o.id, o.order_number, o.customer_name, o.postal_code, o.shipping_amount, o.order_status,
           o.shipment_id, o.awb_number, o.courier_name, o.tracking_status,
           s.label_url, s.manifest_url, s.pickup_status
    FROM orders o
    LEFT JOIN shipments s ON s.order_id = o.id
    ORDER BY o.id DESC
")->fetchAll();

$totalOrders = count($rows);
$awbCount    = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE awb_number IS NOT NULL AND awb_number != ''")->fetchColumn();
$shippedCnt  = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'shipped'")->fetchColumn();
$delivCnt    = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'delivered'")->fetchColumn();

fp_admin_header('Shipping & Delivery — FORCEPRIDE', 'shipping');
?>
<?php if (!fp_shiprocket_configured()): ?>
  <div class="adm-alert">
    <strong>Shiprocket Not Configured:</strong> Set <code>SHIPROCKET_EMAIL</code> and <code>SHIPROCKET_PASSWORD</code> in <code>config/integrations.php</code> (or environment variables) to enable automated shipment creation, AWB generation, labels, and pickup requests. Manual tracking updates remain available below.
  </div>
<?php endif; ?>

<div class="adm-stats">
  <div class="adm-stat adm-stat--primary">
    <span>Total Orders</span>
    <strong><?= $totalOrders ?></strong>
  </div>
  <div class="adm-stat">
    <span>AWB Assigned</span>
    <strong><?= $awbCount ?></strong>
  </div>
  <div class="adm-stat">
    <span>In Transit / Shipped</span>
    <strong><?= $shippedCnt ?></strong>
  </div>
  <div class="adm-stat">
    <span>Delivered</span>
    <strong><?= $delivCnt ?></strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Shipping, AWB &amp; Delivery Tracking</h2>
  </div>

  <?php if (!$rows): ?>
    <p style="color:var(--adm-muted);margin:0;">No orders to ship yet.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Order # / PIN</th>
            <th>Courier &amp; AWB</th>
            <th>Tracking Status</th>
            <th>Delivery Status</th>
            <th>Manual Update</th>
            <th>Shiprocket Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <a href="orders.php?view=<?= (int) $r['id'] ?>" style="font-weight:700;color:var(--adm-accent);"><?= e($r['order_number']) ?></a><br />
                <small style="color:var(--adm-muted);"><?= e($r['customer_name']) ?> · <?= e($r['postal_code']) ?></small>
              </td>
              <td>
                <strong><?= e($r['courier_name'] ?: '—') ?></strong><br />
                <small>AWB: <code><?= e($r['awb_number'] ?: '—') ?></code></small><br />
                <small>Ship ID: <?= e($r['shipment_id'] ?: '—') ?></small>
              </td>
              <td><span class="adm-badge adm-badge-muted"><?= e($r['tracking_status'] ?: 'pending') ?></span></td>
              <td><span class="adm-badge <?= $r['order_status'] === 'delivered' ? 'adm-badge-ok' : 'adm-badge-warn' ?>"><?= e($r['order_status']) ?></span></td>
              <td>
                <form method="post" style="display:flex;gap:4px;flex-wrap:wrap;max-width:250px;">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="manual_update" />
                  <input type="hidden" name="order_id" value="<?= (int) $r['id'] ?>" />
                  <input class="adm-input" style="padding:4px 6px;font-size:0.76rem;width:115px;" type="text" name="courier_name" value="<?= e($r['courier_name'] ?? '') ?>" placeholder="Courier" />
                  <input class="adm-input" style="padding:4px 6px;font-size:0.76rem;width:115px;" type="text" name="awb_number" value="<?= e($r['awb_number'] ?? '') ?>" placeholder="AWB #" />
                  <input class="adm-input" style="padding:4px 6px;font-size:0.76rem;width:140px;" type="text" name="tracking_status" value="<?= e($r['tracking_status'] ?? '') ?>" placeholder="Tracking status" />
                  <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">Save</button>
                </form>
              </td>
              <td style="white-space:nowrap;">
                <form method="post" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="order_id" value="<?= (int) $r['id'] ?>" />
                  <?php if (empty($r['shipment_id'])): ?>
                    <button type="submit" name="action" value="sr_create" class="adm-btn adm-btn-sm">Create Shipment</button>
                  <?php elseif (empty($r['awb_number'])): ?>
                    <button type="submit" name="action" value="sr_awb" class="adm-btn adm-btn-sm" onclick="return confirm('Assign AWB for this shipment?');">Assign AWB</button>
                  <?php else: ?>
                    <button type="submit" name="action" value="sr_track" class="adm-btn adm-btn-sm adm-btn-outline">Track</button>
                    <button type="submit" name="action" value="sr_label" class="adm-btn adm-btn-sm adm-btn-outline">Label</button>
                    <button type="submit" name="action" value="sr_manifest" class="adm-btn adm-btn-sm adm-btn-outline">Manifest</button>
                    <button type="submit" name="action" value="sr_pickup" class="adm-btn adm-btn-sm adm-btn-outline" onclick="return confirm('Schedule courier pickup for this shipment?');">Pickup</button>
                  <?php endif; ?>
                </form>
                <?php if (!empty($r['label_url'])): ?>
                  <a href="<?= e($r['label_url']) ?>" target="_blank" class="adm-btn adm-btn-sm adm-btn-outline">Label PDF</a>
                <?php endif; ?>
                <?php if (!empty($r['manifest_url'])): ?>
                  <a href="<?= e($r['manifest_url']) ?>" target="_blank" class="adm-btn adm-btn-sm adm-btn-outline">Manifest</a>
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
