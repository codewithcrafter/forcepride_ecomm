<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

fp_start_session();
$pdo = fp_get_pdo();

if (isset($_GET['logout'])) {
    unset($_SESSION['fp_customer']);
    header('Location: ./?logged_out=1');
    exit;
}

if (!empty($_SESSION['fp_customer'])) {
    header('Location: ./');
    exit;
}

$error   = '';
$success = '';

if (!empty($_GET['registered'])) {
    $success = 'Account created successfully! Please sign in below.';
} elseif (!empty($_GET['logged_out'])) {
    $success = 'You have been signed out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember_me']);

        if ($email === '' || $password === '') {
            $error = 'Please enter both email address and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, is_active FROM customers WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $cust = $stmt->fetch();

            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            if (!$cust || empty($cust['password_hash']) || !$cust['is_active'] || !password_verify($password, $cust['password_hash'])) {
                $logStmt = $pdo->prepare('INSERT INTO customer_logins (customer_id, customer_name, customer_email, login_status, login_method, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $logStmt->execute([$cust ? (int) $cust['id'] : null, $cust['full_name'] ?? '', $email, 'failed', 'password', $ip, $ua]);
                $error = 'Invalid email address or password.';
            } else {
                session_regenerate_id(true);
                if ($remember) {
                    setcookie(session_name(), session_id(), [
                        'expires'  => time() + (30 * 24 * 60 * 60),
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                $_SESSION['fp_customer'] = [
                    'id'        => (int) $cust['id'],
                    'full_name' => $cust['full_name'],
                    'email'     => $cust['email'],
                ];

                $logStmt = $pdo->prepare('INSERT INTO customer_logins (customer_id, customer_name, customer_email, login_status, login_method, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $logStmt->execute([(int) $cust['id'], $cust['full_name'], $cust['email'], 'success', 'password', $ip, $ua]);

                header('Location: ./');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en-IN">
  <head>
    <meta charset="utf-8" />
    <base href="/forcepride/" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Sign in to your ForcesPride customer account" />
    <title>Login | ForcesPride</title>
    <link rel="canonical" href="/forcepride/login" />
    <link rel="stylesheet" href="css/fonts.css" />
    <link rel="stylesheet" href="css/base.css" />
    <link rel="stylesheet" href="css/home.css" />
    <link rel="stylesheet" href="css/shop.css" />
    <link rel="stylesheet" href="css/responsive.css" />
    <link rel="stylesheet" href="css/animations.css" />
  </head>
  <body data-page="login" data-static="true">
    <a class="skip" href="#content">Skip to content</a>
    <header id="header"></header>
    <main id="content" tabindex="-1">
      <div class="pagehead">
        <div class="shell">
          <div class="bread"><a href="./">Home</a> / Customer Login</div>
          <h1>Customer Login</h1>
        </div>
      </div>

      <div class="shell">
        <form class="page-form" method="post" action="login" novalidate>
          <h2>Sign in to ForcesPride</h2>

          <?php if ($error !== ''): ?>
            <div class="note" role="alert" style="border-left:3px solid #9b1c2e;color:#9b1c2e;"><?= e($error) ?></div>
          <?php endif; ?>
          <?php if ($success !== ''): ?>
            <div class="note" role="status" style="border-left:3px solid #1f6e43;color:#1f6e43;"><?= e($success) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />

          <label for="login-email">Email Address</label>
          <input id="login-email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com" />

          <label for="login-pass">Password</label>
          <div style="position:relative;">
            <input id="login-pass" name="password" type="password" required placeholder="Enter your password" style="padding-right:70px;" />
            <button type="button" id="toggle-pass-btn" aria-label="Show or hide password"
                    style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600;color:#4a4a4a;">
              Show
            </button>
          </div>

          <label style="display:flex;align-items:center;gap:8px;margin-top:12px;cursor:pointer;">
            <input type="checkbox" name="remember_me" value="1" <?= isset($_POST['remember_me']) ? 'checked' : '' ?> style="width:auto;display:inline;margin:0;" />
            <span>Remember Me</span>
          </label>

          <button class="btn" type="submit">Login</button>

          <p style="margin-top:14px;">
            Don't have an account? <a href="register"><strong>Create an account</strong></a>
          </p>
        </form>
      </div>
    </main>
    <footer id="footer"></footer>
    <nav id="mobilebar" aria-label="Quick navigation"></nav>
    <dialog id="drawer"></dialog>
    <div id="toast" role="status" aria-live="polite"></div>
    <script>
      (function () {
        var btn = document.getElementById("toggle-pass-btn");
        var inp = document.getElementById("login-pass");
        if (btn && inp) {
          btn.addEventListener("click", function () {
            var show = inp.type === "password";
            inp.type = show ? "text" : "password";
            btn.textContent = show ? "Hide" : "Show";
          });
        }
      })();
    </script>
    <script src="js/utils.js" defer></script>
    <script src="js/data/products.js" defer></script>
    <script src="js/data/collections.js" defer></script>
    <script src="js/data/content.js" defer></script>
    <script src="js/cart-store.js" defer></script>
    <script src="js/components/header.js" defer></script>
    <script src="js/components/footer.js" defer></script>
    <script src="js/components/cards.js" defer></script>
    <script src="js/components/drawer.js" defer></script>
    <script src="js/pages/home.js" defer></script>
    <script src="js/pages/catalog.js" defer></script>
    <script src="js/pages/product.js" defer></script>
    <script src="js/pages/cart.js" defer></script>
    <script src="js/pages/info.js" defer></script>
    <script src="js/animations.js" defer></script>
    <script src="js/app.js" defer></script>
  </body>
</html>
