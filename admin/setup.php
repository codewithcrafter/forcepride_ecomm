<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_layout.php';

fp_start_session();
$pdo = fp_get_pdo();
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

if ($adminCount > 0) {
    header('Location: login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['confirm_password'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $error = 'Username, email, and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO admin_users (username, email, full_name, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            $stmt->execute([$username, $email, $fullName ?: $username, $hash, 'super_admin']);
            header('Location: login.php?setup=1');
            exit;
        }
    }
}

fp_admin_header('Initial Admin Setup — FORCEPRIDE');
?>
<div class="adm-card" style="max-width:460px;margin:48px auto;">
  <h1 style="color:var(--adm-primary);margin-top:0;font-size:1.35rem;">FORCEPRIDE Admin Setup</h1>
  <p style="color:var(--adm-muted);font-size:0.86rem;margin-top:0;">Create the first Super Admin account to access the FORCEPRIDE Control Center.</p>
  <?php if ($error): ?><div class="adm-alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
    <div class="adm-field">
      <label>Full Name</label>
      <input class="adm-input" type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Administrator" />
    </div>
    <div class="adm-field">
      <label>Username *</label>
      <input class="adm-input" type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required />
    </div>
    <div class="adm-field">
      <label>Email *</label>
      <input class="adm-input" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required />
    </div>
    <div class="adm-field">
      <label>Password (min 8 chars) *</label>
      <input class="adm-input" type="password" name="password" required minlength="8" />
    </div>
    <div class="adm-field">
      <label>Confirm Password *</label>
      <input class="adm-input" type="password" name="confirm_password" required minlength="8" />
    </div>
    <button type="submit" class="adm-btn" style="width:100%;">Create Admin Account</button>
  </form>
</div>
<?php fp_admin_footer(); ?>
