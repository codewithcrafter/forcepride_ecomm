<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_layout.php';

fp_start_session();
if (fp_current_admin()) {
    header('Location: index.php');
    exit;
}

$pdo = fp_get_pdo();
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($adminCount === 0) {
    header('Location: setup.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token.';
    } else {
        $login    = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT id, username, email, full_name, password_hash, role, is_active FROM admin_users WHERE (username = ? OR email = ?) LIMIT 1');
        $stmt->execute([$login, strtolower($login)]);
        $admin = $stmt->fetch();

        if (!$admin || !$admin['is_active'] || !password_verify($password, $admin['password_hash'])) {
            $error = 'Invalid administrator credentials.';
        } else {
            session_regenerate_id(true);
            $_SESSION['fp_admin'] = [
                'id'        => (int) $admin['id'],
                'username'  => $admin['username'],
                'email'     => $admin['email'],
                'full_name' => $admin['full_name'],
                'role'      => $admin['role'],
            ];
            $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
            header('Location: index.php');
            exit;
        }
    }
}

fp_admin_header('Admin Sign In — FORCEPRIDE');
?>
<div class="adm-card" style="max-width:420px;margin:56px auto;">
  <div style="text-align:center;margin-bottom:18px;">
    <div style="font-size:1.25rem;font-weight:700;letter-spacing:0.12em;color:var(--adm-primary);">FORCES<span style="color:var(--adm-gold);">PRIDE</span></div>
    <small style="color:var(--adm-muted);text-transform:uppercase;letter-spacing:0.12em;font-size:0.68rem;">Admin Control Center</small>
  </div>
  <?php if (!empty($_GET['setup'])): ?><div class="adm-alert adm-alert-ok">Admin account created. Sign in below.</div><?php endif; ?>
  <?php if ($error): ?><div class="adm-alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
    <div class="adm-field">
      <label>Username or Email</label>
      <input class="adm-input" type="text" name="login" required autofocus />
    </div>
    <div class="adm-field">
      <label>Password</label>
      <input class="adm-input" type="password" name="password" required />
    </div>
    <button type="submit" class="adm-btn" style="width:100%;">Sign In</button>
  </form>
</div>
<?php fp_admin_footer(); ?>
