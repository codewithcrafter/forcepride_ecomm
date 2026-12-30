<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

// Summary statistics (only successful customer logins counted for login stats; failed counted separately)
$totalSuccess   = (int) $pdo->query("SELECT COUNT(*) FROM customer_logins WHERE login_status = 'success'")->fetchColumn();
$uniqueCusts    = (int) $pdo->query("SELECT COUNT(DISTINCT customer_email) FROM customer_logins WHERE login_status = 'success'")->fetchColumn();
$todaySuccess   = (int) $pdo->query("SELECT COUNT(*) FROM customer_logins WHERE login_status = 'success' AND DATE(created_at) = CURDATE()")->fetchColumn();
$weekSuccess    = (int) $pdo->query("SELECT COUNT(*) FROM customer_logins WHERE login_status = 'success' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$monthSuccess   = (int) $pdo->query("SELECT COUNT(*) FROM customer_logins WHERE login_status = 'success' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn();
$failedAttempts = (int) $pdo->query("SELECT COUNT(*) FROM customer_logins WHERE login_status = 'failed'")->fetchColumn();

// Chart period (daily | weekly | monthly)
$period = (string) ($_GET['period'] ?? 'daily');
if (!in_array($period, ['daily', 'weekly', 'monthly'], true)) {
    $period = 'daily';
}

if ($period === 'monthly') {
    $chartRows = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS label,
               SUM(login_status = 'success') AS ok_cnt,
               SUM(login_status = 'failed') AS fail_cnt
        FROM customer_logins
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY label ASC
    ")->fetchAll();
} elseif ($period === 'weekly') {
    $chartRows = $pdo->query("
        SELECT CONCAT(YEAR(created_at), '-W', LPAD(WEEK(created_at, 1), 2, '0')) AS label,
               SUM(login_status = 'success') AS ok_cnt,
               SUM(login_status = 'failed') AS fail_cnt
        FROM customer_logins
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
        GROUP BY YEARWEEK(created_at, 1)
        ORDER BY YEARWEEK(created_at, 1) ASC
    ")->fetchAll();
} else {
    $chartRows = $pdo->query("
        SELECT DATE(created_at) AS label,
               SUM(login_status = 'success') AS ok_cnt,
               SUM(login_status = 'failed') AS fail_cnt
        FROM customer_logins
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
        GROUP BY DATE(created_at)
        ORDER BY label ASC
    ")->fetchAll();
}

$maxChart = 1;
foreach ($chartRows as $cr) {
    $tot = (int) $cr['ok_cnt'] + (int) $cr['fail_cnt'];
    if ($tot > $maxChart) $maxChart = $tot;
}

// Filters & pagination for activity table
$search   = trim((string) ($_GET['q'] ?? ''));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo   = trim((string) ($_GET['date_to'] ?? ''));
$status   = trim((string) ($_GET['status'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 25;

$where  = [];
$params = [];
if ($search !== '') {
    $where[]  = '(customer_name LIKE ? OR customer_email LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[]  = 'DATE(created_at) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[]  = 'DATE(created_at) <= ?';
    $params[] = $dateTo;
}
if ($status !== '' && in_array($status, ['success', 'failed'], true)) {
    $where[]  = 'login_status = ?';
    $params[] = $status;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customer_logins $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT id, customer_id, customer_name, customer_email, login_status, login_method, created_at
    FROM customer_logins
    $whereSql
    ORDER BY id DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

function fp_login_page_url(int $p, string $period, string $search, string $dateFrom, string $dateTo, string $status): string
{
    $q = ['page' => $p, 'period' => $period];
    if ($search !== '') $q['q'] = $search;
    if ($dateFrom !== '') $q['date_from'] = $dateFrom;
    if ($dateTo !== '') $q['date_to'] = $dateTo;
    if ($status !== '') $q['status'] = $status;
    return 'login-info.php?' . http_build_query($q);
}

fp_admin_header('Login Information — FORCEPRIDE', 'login-info');
?>
<div class="adm-stats">
  <div class="adm-stat adm-stat--primary">
    <span>Total Successful Logins</span>
    <strong><?= $totalSuccess ?></strong>
  </div>
  <div class="adm-stat">
    <span>Unique Customers Logged In</span>
    <strong><?= $uniqueCusts ?></strong>
  </div>
  <div class="adm-stat">
    <span>Today's Logins</span>
    <strong><?= $todaySuccess ?></strong>
  </div>
  <div class="adm-stat">
    <span>Last 7 Days</span>
    <strong><?= $weekSuccess ?></strong>
  </div>
  <div class="adm-stat">
    <span>This Month</span>
    <strong><?= $monthSuccess ?></strong>
  </div>
  <div class="adm-stat">
    <span>Failed Attempts</span>
    <strong><?= $failedAttempts ?></strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Customer Login Activity Over Time</h2>
    <div style="display:flex;gap:6px;">
      <a href="<?= e(fp_login_page_url(1, 'daily', $search, $dateFrom, $dateTo, $status)) ?>" class="adm-btn adm-btn-sm <?= $period === 'daily' ? '' : 'adm-btn-outline' ?>">Daily</a>
      <a href="<?= e(fp_login_page_url(1, 'weekly', $search, $dateFrom, $dateTo, $status)) ?>" class="adm-btn adm-btn-sm <?= $period === 'weekly' ? '' : 'adm-btn-outline' ?>">Weekly</a>
      <a href="<?= e(fp_login_page_url(1, 'monthly', $search, $dateFrom, $dateTo, $status)) ?>" class="adm-btn adm-btn-sm <?= $period === 'monthly' ? '' : 'adm-btn-outline' ?>">Monthly</a>
    </div>
  </div>

  <?php if (!$chartRows): ?>
    <p style="color:var(--adm-muted);margin:0;">No customer login activity recorded for this period yet.</p>
  <?php else: ?>
    <div style="display:flex;align-items:flex-end;gap:10px;height:180px;padding:14px 8px 6px;border-bottom:1px solid var(--adm-border);overflow-x:auto;">
      <?php foreach ($chartRows as $cr):
        $ok   = (int) $cr['ok_cnt'];
        $fail = (int) $cr['fail_cnt'];
        $okH  = (int) round(($ok / $maxChart) * 135);
        $flH  = (int) round(($fail / $maxChart) * 135);
      ?>
        <div style="flex:1;min-width:44px;display:flex;flex-direction:column;align-items:center;gap:4px;">
          <small style="font-size:0.68rem;color:var(--adm-muted);font-weight:700;"><?= $ok ?><?= $fail ? '<span style="color:var(--adm-danger);">/' . $fail . '</span>' : '' ?></small>
          <div style="width:26px;display:flex;flex-direction:column;justify-content:flex-end;height:135px;gap:1px;">
            <?php if ($fail > 0): ?>
              <div title="Failed: <?= $fail ?>" style="height:<?= max(3, $flH) ?>px;background:var(--adm-danger);border-radius:2px 2px 0 0;"></div>
            <?php endif; ?>
            <?php if ($ok > 0): ?>
              <div title="Successful: <?= $ok ?>" style="height:<?= max(3, $okH) ?>px;background:var(--adm-accent);border-radius:2px 2px 0 0;"></div>
            <?php endif; ?>
          </div>
          <small style="font-size:0.66rem;color:var(--adm-muted);white-space:nowrap;"><?= e($cr['label']) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:16px;margin-top:8px;font-size:0.75rem;color:var(--adm-muted);">
      <span><span style="display:inline-block;width:10px;height:10px;background:var(--adm-accent);margin-right:4px;"></span>Successful</span>
      <span><span style="display:inline-block;width:10px;height:10px;background:var(--adm-danger);margin-right:4px;"></span>Failed</span>
    </div>
  <?php endif; ?>
</div>

<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Recent Customer Login Activity (<?= $totalRows ?>)</h2>
  </div>

  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input type="hidden" name="period" value="<?= e($period) ?>" />
    <input class="adm-input" style="max-width:230px;" type="search" name="q" value="<?= e($search) ?>" placeholder="Search name or email..." />
    <input class="adm-input" style="max-width:155px;" type="date" name="date_from" value="<?= e($dateFrom) ?>" title="From Date" />
    <input class="adm-input" style="max-width:155px;" type="date" name="date_to" value="<?= e($dateTo) ?>" title="To Date" />
    <select class="adm-select" style="max-width:150px;" name="status">
      <option value="">All Statuses</option>
      <option value="success" <?= $status === 'success' ? 'selected' : '' ?>>Successful</option>
      <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Failed</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-outline">Filter</button>
    <?php if ($search !== '' || $dateFrom !== '' || $dateTo !== '' || $status !== ''): ?>
      <a href="login-info.php?period=<?= e($period) ?>" class="adm-btn adm-btn-outline">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$logs): ?>
    <p style="color:var(--adm-muted);margin:0;">No customer login events match your filters.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Customer Name</th>
            <th>Customer Email</th>
            <th>Login Date</th>
            <th>Login Time</th>
            <th>Status</th>
            <th>Method</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
            <tr>
              <td><strong><?= e($lg['customer_name'] ?: '—') ?></strong></td>
              <td><?= e($lg['customer_email']) ?></td>
              <td><?= e(date('d M Y', strtotime($lg['created_at']))) ?></td>
              <td><?= e(date('h:i:s A', strtotime($lg['created_at']))) ?></td>
              <td>
                <span class="adm-badge <?= $lg['login_status'] === 'success' ? 'adm-badge-ok' : 'adm-badge-danger' ?>">
                  <?= $lg['login_status'] === 'success' ? 'Successful' : 'Failed' ?>
                </span>
              </td>
              <td><span class="adm-badge adm-badge-muted"><?= e($lg['login_method']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;">
        <small style="color:var(--adm-muted);">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> records)</small>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <?php if ($page > 1): ?>
            <a href="<?= e(fp_login_page_url($page - 1, $period, $search, $dateFrom, $dateTo, $status)) ?>" class="adm-btn adm-btn-sm adm-btn-outline">← Prev</a>
          <?php endif; ?>
          <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
            <a href="<?= e(fp_login_page_url($i, $period, $search, $dateFrom, $dateTo, $status)) ?>"
               class="adm-btn adm-btn-sm <?= $i === $page ? '' : 'adm-btn-outline' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
            <a href="<?= e(fp_login_page_url($page + 1, $period, $search, $dateFrom, $dateTo, $status)) ?>" class="adm-btn adm-btn-sm adm-btn-outline">Next →</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
