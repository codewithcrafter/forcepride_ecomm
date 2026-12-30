<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: newsletter.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'toggle' && $id > 0) {
        $cur = $pdo->prepare('SELECT status FROM newsletter_subscribers WHERE id = ?');
        $cur->execute([$id]);
        $st = $cur->fetchColumn();
        if ($st === 'active') {
            $pdo->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$id]);
            fp_flash_set('ok', 'Subscriber marked as unsubscribed.');
        } elseif ($st === 'unsubscribed') {
            $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', unsubscribed_at = NULL WHERE id = ?")->execute([$id]);
            fp_flash_set('ok', 'Subscriber reactivated.');
        }
    } elseif ($action === 'delete' && $id > 0) {
        $pdo->prepare('DELETE FROM newsletter_subscribers WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Subscriber deleted.');
    }

    header('Location: newsletter.php');
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$where  = [];
$params = [];
if ($search !== '') {
    $where[]  = 'email LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($status !== '' && in_array($status, ['active', 'unsubscribed'], true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

if (($_GET['export'] ?? '') === 'csv') {
    $expStmt = $pdo->prepare("SELECT email, status, consent_given, subscribed_at, unsubscribed_at FROM newsletter_subscribers $whereSql ORDER BY id DESC");
    $expStmt->execute($params);
    $rows = $expStmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="forcepride-newsletter-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Status', 'Consent Given', 'Subscribed At', 'Unsubscribed At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['email'],
            $r['status'],
            $r['consent_given'] ? 'Yes' : 'No',
            $r['subscribed_at'],
            $r['unsubscribed_at'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$totalAll    = (int) $pdo->query('SELECT COUNT(*) FROM newsletter_subscribers')->fetchColumn();
$totalActive = (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
$totalUnsub  = (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'unsubscribed'")->fetchColumn();

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM newsletter_subscribers $whereSql");
$countStmt->execute($params);
$totalFiltered = (int) $countStmt->fetchColumn();
$totalPages    = max(1, (int) ceil($totalFiltered / $perPage));
$page          = min($page, $totalPages);
$offset        = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$subscribers = $stmt->fetchAll();

$exportUrl = 'newsletter.php?' . http_build_query(array_filter(['export' => 'csv', 'q' => $search, 'status' => $status]));

fp_admin_header('Newsletter Subscribers — FORCEPRIDE', 'newsletter');
?>
<div class="adm-stats">
  <div class="adm-stat adm-stat--primary">
    <span>Total Subscribers</span>
    <strong><?= $totalAll ?></strong>
  </div>
  <div class="adm-stat">
    <span>Active Subscribers</span>
    <strong><?= $totalActive ?></strong>
  </div>
  <div class="adm-stat">
    <span>Unsubscribed</span>
    <strong><?= $totalUnsub ?></strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Newsletter Subscribers (<?= $totalFiltered ?>)</h2>
    <a href="<?= e($exportUrl) ?>" class="adm-btn adm-btn-sm">Export CSV</a>
  </div>

  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input class="adm-input" style="max-width:260px;" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by email..." />
    <select class="adm-select" style="max-width:170px;" name="status">
      <option value="">All Statuses</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="unsubscribed" <?= $status === 'unsubscribed' ? 'selected' : '' ?>>Unsubscribed</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-outline">Filter</button>
    <?php if ($search !== '' || $status !== ''): ?>
      <a href="newsletter.php" class="adm-btn adm-btn-outline">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$subscribers): ?>
    <p style="color:var(--adm-muted);margin:0;">No newsletter subscribers found.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Email Address</th>
            <th>Status</th>
            <th>Consent</th>
            <th>Subscribed Date</th>
            <th>Unsubscribed Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($subscribers as $sub): ?>
            <tr>
              <td><strong><?= e($sub['email']) ?></strong></td>
              <td>
                <span class="adm-badge <?= $sub['status'] === 'active' ? 'adm-badge-ok' : 'adm-badge-muted' ?>">
                  <?= $sub['status'] === 'active' ? 'Active' : 'Unsubscribed' ?>
                </span>
              </td>
              <td><?= $sub['consent_given'] ? 'Confirmed' : 'No' ?></td>
              <td><?= e(date('d M Y, h:i A', strtotime($sub['subscribed_at']))) ?></td>
              <td><?= $sub['unsubscribed_at'] ? e(date('d M Y, h:i A', strtotime($sub['unsubscribed_at']))) : '—' ?></td>
              <td style="white-space:nowrap;">
                <form method="post" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>" />
                  <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">
                    <?= $sub['status'] === 'active' ? 'Unsubscribe' : 'Reactivate' ?>
                  </button>
                </form>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this subscriber?');">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>" />
                  <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
