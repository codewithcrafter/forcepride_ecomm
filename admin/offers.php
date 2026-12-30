<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: offers.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Offer deleted.');
        header('Location: offers.php');
        exit;
    }

    if ($action === 'save') {
        $id            = (int) ($_POST['id'] ?? 0);
        $title         = trim((string) ($_POST['title'] ?? ''));
        $couponCode    = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
        $discountType  = (string) ($_POST['discount_type'] ?? 'percentage');
        $discountValue = (float) ($_POST['discount_value'] ?? 0);
        $minOrder      = (float) ($_POST['min_order_amount'] ?? 0);
        $startsAt      = $_POST['starts_at'] !== '' ? str_replace('T', ' ', $_POST['starts_at']) . ':00' : null;
        $endsAt        = $_POST['ends_at'] !== '' ? str_replace('T', ' ', $_POST['ends_at']) . ':00' : null;
        $usageLimit    = $_POST['usage_limit'] !== '' ? (int) $_POST['usage_limit'] : null;
        $isActive      = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $discountValue <= 0) {
            fp_flash_set('error', 'Offer title and positive discount value are required.');
            header('Location: offers.php' . ($id ? '?edit=' . $id : ''));
            exit;
        }
        if (!in_array($discountType, ['percentage', 'fixed'], true)) {
            $discountType = 'percentage';
        }
        $couponOrNull = $couponCode !== '' ? $couponCode : null;

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE offers SET title=?, coupon_code=?, discount_type=?, discount_value=?, min_order_amount=?, starts_at=?, ends_at=?, usage_limit=?, is_active=? WHERE id=?');
                $stmt->execute([$title, $couponOrNull, $discountType, $discountValue, $minOrder, $startsAt, $endsAt, $usageLimit, $isActive, $id]);
                fp_flash_set('ok', 'Offer updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO offers (title, coupon_code, discount_type, discount_value, min_order_amount, starts_at, ends_at, usage_limit, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $couponOrNull, $discountType, $discountValue, $minOrder, $startsAt, $endsAt, $usageLimit, $isActive]);
                fp_flash_set('ok', 'Offer created.');
            }
        } catch (PDOException $e) {
            fp_flash_set('error', 'Could not save offer (coupon code must be unique).');
        }
        header('Location: offers.php');
        exit;
    }
}

$editId  = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM offers WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

$offers = $pdo->query('SELECT * FROM offers ORDER BY id DESC')->fetchAll();

fp_admin_header('Offers & Discounts — FORCEPRIDE', 'offers');
?>
<div class="adm-grid-2" style="grid-template-columns:1fr 1.5fr;">
  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title"><?= $editing ? 'Edit Offer' : 'Create Offer / Coupon' ?></h2>
      <?php if ($editing): ?><a href="offers.php" class="adm-btn adm-btn-sm adm-btn-outline">Cancel</a><?php endif; ?>
    </div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>" />

      <div class="adm-field">
        <label>Offer Title *</label>
        <input class="adm-input" type="text" name="title" required value="<?= e($editing['title'] ?? '') ?>" placeholder="e.g. Veteran Day 15% Off" />
      </div>
      <div class="adm-field">
        <label>Coupon Code (leave blank for auto promo)</label>
        <input class="adm-input" type="text" name="coupon_code" value="<?= e($editing['coupon_code'] ?? '') ?>" placeholder="e.g. PRIDE15" />
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Discount Type</label>
          <?php $dt = $editing['discount_type'] ?? 'percentage'; ?>
          <select class="adm-select" name="discount_type">
            <option value="percentage" <?= $dt === 'percentage' ? 'selected' : '' ?>>Percentage (%)</option>
            <option value="fixed" <?= $dt === 'fixed' ? 'selected' : '' ?>>Fixed Amount (₹)</option>
          </select>
        </div>
        <div class="adm-field">
          <label>Discount Value *</label>
          <input class="adm-input" type="number" step="0.01" min="0.01" name="discount_value" required value="<?= e($editing['discount_value'] ?? '') ?>" />
        </div>
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Min Order Amount (₹)</label>
          <input class="adm-input" type="number" step="0.01" min="0" name="min_order_amount" value="<?= e($editing['min_order_amount'] ?? '0') ?>" />
        </div>
        <div class="adm-field">
          <label>Usage Limit</label>
          <input class="adm-input" type="number" min="1" name="usage_limit" value="<?= e($editing['usage_limit'] ?? '') ?>" placeholder="Unlimited" />
        </div>
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Starts At</label>
          <input class="adm-input" type="datetime-local" name="starts_at" value="<?= !empty($editing['starts_at']) ? date('Y-m-d\TH:i', strtotime($editing['starts_at'])) : '' ?>" />
        </div>
        <div class="adm-field">
          <label>Ends At</label>
          <input class="adm-input" type="datetime-local" name="ends_at" value="<?= !empty($editing['ends_at']) ? date('Y-m-d\TH:i', strtotime($editing['ends_at'])) : '' ?>" />
        </div>
      </div>
      <div class="adm-field">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;">
          <input type="checkbox" name="is_active" value="1" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> style="width:auto;" />
          Active
        </label>
      </div>
      <button type="submit" class="adm-btn" style="width:100%;"><?= $editing ? 'Update Offer' : 'Create Offer' ?></button>
    </form>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">Active &amp; Scheduled Offers (<?= count($offers) ?>)</h2>
    </div>
    <?php if (!$offers): ?>
      <p style="color:var(--adm-muted);margin:0;">No offers or coupon codes created yet.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Code</th>
              <th>Discount</th>
              <th>Used</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($offers as $of): ?>
              <tr>
                <td><strong><?= e($of['title']) ?></strong></td>
                <td><?= $of['coupon_code'] ? '<code>' . e($of['coupon_code']) . '</code>' : '<span style="color:var(--adm-muted);">Auto</span>' ?></td>
                <td><?= $of['discount_type'] === 'percentage' ? e($of['discount_value']) . '%' : e(fp_money($of['discount_value'])) ?></td>
                <td><?= (int) $of['used_count'] ?><?= $of['usage_limit'] ? '/' . (int) $of['usage_limit'] : '' ?></td>
                <td><span class="adm-badge <?= $of['is_active'] ? 'adm-badge-ok' : 'adm-badge-muted' ?>"><?= $of['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td style="white-space:nowrap;">
                  <a href="offers.php?edit=<?= (int) $of['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete this offer?');">
                    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="id" value="<?= (int) $of['id'] ?>" />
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
</div>
<?php fp_admin_footer(); ?>
