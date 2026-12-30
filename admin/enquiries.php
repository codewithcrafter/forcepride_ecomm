<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: enquiries.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $pdo->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Enquiry deleted.');
    } elseif ($action === 'update_status' && $id > 0) {
        $status = (string) ($_POST['status'] ?? 'read');
        $notes  = trim((string) ($_POST['admin_notes'] ?? ''));
        if (!in_array($status, ['new', 'read', 'replied', 'archived'], true)) {
            $status = 'read';
        }
        $pdo->prepare('UPDATE enquiries SET status = ?, admin_notes = ? WHERE id = ?')->execute([$status, $notes, $id]);
        fp_flash_set('ok', 'Enquiry updated.');
    }
    header('Location: enquiries.php');
    exit;
}

$typeFilter = trim((string) ($_GET['type'] ?? ''));
$sql = 'SELECT * FROM enquiries';
$params = [];
if ($typeFilter !== '' && in_array($typeFilter, ['contact', 'newsletter', 'general'], true)) {
    $sql .= ' WHERE enquiry_type = ?';
    $params[] = $typeFilter;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enquiries = $stmt->fetchAll();

fp_admin_header('Enquiries & Newsletter — FORCEPRIDE', 'enquiries');
?>
<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Website Enquiries &amp; Subscribers (<?= count($enquiries) ?>)</h2>
    <div style="display:flex;gap:8px;">
      <a href="enquiries.php" class="adm-btn adm-btn-sm <?= $typeFilter === '' ? '' : 'adm-btn-outline' ?>">All</a>
      <a href="enquiries.php?type=contact" class="adm-btn adm-btn-sm <?= $typeFilter === 'contact' ? '' : 'adm-btn-outline' ?>">Contact Form</a>
      <a href="enquiries.php?type=newsletter" class="adm-btn adm-btn-sm <?= $typeFilter === 'newsletter' ? '' : 'adm-btn-outline' ?>">Newsletter</a>
    </div>
  </div>

  <?php if (!$enquiries): ?>
    <p style="color:var(--adm-muted);margin:0;">No enquiries or newsletter subscriptions yet.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Type</th>
            <th>Sender</th>
            <th>Message / Subject</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($enquiries as $eq): ?>
            <tr>
              <td><span class="adm-badge adm-badge-muted"><?= e($eq['enquiry_type']) ?></span></td>
              <td>
                <strong><?= e($eq['name'] ?: 'Subscriber') ?></strong><br />
                <small style="color:var(--adm-muted);"><?= e($eq['email']) ?></small>
                <?php if ($eq['phone']): ?><br /><small><?= e($eq['phone']) ?></small><?php endif; ?>
              </td>
              <td style="max-width:340px;">
                <?php if ($eq['subject']): ?><strong><?= e($eq['subject']) ?></strong><br /><?php endif; ?>
                <small><?= nl2br(e($eq['message'] ?? '')) ?></small>
              </td>
              <td>
                <form method="post" style="display:flex;gap:6px;align-items:center;">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="update_status" />
                  <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>" />
                  <select class="adm-select" name="status" style="width:110px;padding:5px;" onchange="this.form.submit()">
                    <?php foreach (['new', 'read', 'replied', 'archived'] as $st): ?>
                      <option value="<?= $st ?>" <?= $eq['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td><?= e(date('d M Y', strtotime($eq['created_at']))) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Delete this enquiry?');">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>" />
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
