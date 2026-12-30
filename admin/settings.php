<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
$admin = fp_require_admin();
$pdo   = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: settings.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fp_flash_set('error', 'Please enter a valid email.');
        } else {
            $pdo->prepare('UPDATE admin_users SET full_name = ?, email = ? WHERE id = ?')
                ->execute([$fullName, $email, $admin['id']]);
            $_SESSION['fp_admin']['full_name'] = $fullName;
            $_SESSION['fp_admin']['email']     = $email;
            fp_flash_set('ok', 'Admin profile updated.');
        }
        header('Location: settings.php');
        exit;
    }

    if ($action === 'password') {
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw     = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
        $stmt->execute([$admin['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPw, $row['password_hash'])) {
            fp_flash_set('error', 'Current password is incorrect.');
        } elseif (strlen($newPw) < 8) {
            fp_flash_set('error', 'New password must be at least 8 characters.');
        } elseif ($newPw !== $confirmPw) {
            fp_flash_set('error', 'New passwords do not match.');
        } else {
            $hash = password_hash($newPw, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([$hash, $admin['id']]);
            fp_flash_set('ok', 'Password changed successfully.');
        }
        header('Location: settings.php');
        exit;
    }

    if ($action === 'site') {
        $keys = ['store_name', 'store_tagline', 'support_email', 'support_phone', 'free_shipping_min', 'shipping_fee'];
        $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($keys as $k) {
            $val = trim((string) ($_POST[$k] ?? ''));
            $stmt->execute([$k, $val]);
        }
        fp_flash_set('ok', 'Website settings saved.');
        header('Location: settings.php');
        exit;
    }
}

$settingsRows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
$site = [];
foreach ($settingsRows as $r) {
    $site[$r['setting_key']] = $r['setting_value'];
}

fp_admin_header('Admin Settings — FORCEPRIDE', 'settings');
?>
<div class="adm-grid-2">
  <div class="adm-card">
    <h2 class="adm-card-title" style="margin-bottom:14px;">Admin Profile</h2>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="profile" />
      <div class="adm-field">
        <label>Username</label>
        <input class="adm-input" type="text" value="<?= e($admin['username']) ?>" disabled />
      </div>
      <div class="adm-field">
        <label>Full Name</label>
        <input class="adm-input" type="text" name="full_name" value="<?= e($admin['full_name'] ?? '') ?>" />
      </div>
      <div class="adm-field">
        <label>Email</label>
        <input class="adm-input" type="email" name="email" required value="<?= e($admin['email'] ?? '') ?>" />
      </div>
      <button type="submit" class="adm-btn">Update Profile</button>
    </form>

    <hr style="border:none;border-top:1px solid var(--adm-border);margin:22px 0;" />

    <h2 class="adm-card-title" style="margin-bottom:14px;">Change Password</h2>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="password" />
      <div class="adm-field">
        <label>Current Password</label>
        <input class="adm-input" type="password" name="current_password" required />
      </div>
      <div class="adm-field">
        <label>New Password (min 8 chars)</label>
        <input class="adm-input" type="password" name="new_password" required minlength="8" />
      </div>
      <div class="adm-field">
        <label>Confirm New Password</label>
        <input class="adm-input" type="password" name="confirm_password" required minlength="8" />
      </div>
      <button type="submit" class="adm-btn">Change Password</button>
    </form>
  </div>

  <div class="adm-card">
    <h2 class="adm-card-title" style="margin-bottom:14px;">Website Settings</h2>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="site" />
      <div class="adm-field">
        <label>Store Name</label>
        <input class="adm-input" type="text" name="store_name" value="<?= e($site['store_name'] ?? 'FORCESPRIDE') ?>" />
      </div>
      <div class="adm-field">
        <label>Store Tagline</label>
        <input class="adm-input" type="text" name="store_tagline" value="<?= e($site['store_tagline'] ?? 'HONOUR EVERY DAY') ?>" />
      </div>
      <div class="adm-field">
        <label>Support Email</label>
        <input class="adm-input" type="email" name="support_email" value="<?= e($site['support_email'] ?? '') ?>" placeholder="support@forcespride.in" />
      </div>
      <div class="adm-field">
        <label>Support Phone</label>
        <input class="adm-input" type="text" name="support_phone" value="<?= e($site['support_phone'] ?? '') ?>" placeholder="+91 98765 43210" />
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Free Shipping Threshold (₹)</label>
          <input class="adm-input" type="number" min="0" name="free_shipping_min" value="<?= e($site['free_shipping_min'] ?? '599') ?>" />
        </div>
        <div class="adm-field">
          <label>Flat Shipping Fee (₹)</label>
          <input class="adm-input" type="number" min="0" name="shipping_fee" value="<?= e($site['shipping_fee'] ?? '59') ?>" />
        </div>
      </div>
      <button type="submit" class="adm-btn">Save Website Settings</button>
    </form>
  </div>
</div>
<?php fp_admin_footer(); ?>
