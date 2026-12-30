<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

fp_start_session();
$pdo = fp_get_pdo();

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $fullName        = trim((string) ($_POST['full_name'] ?? ''));
        $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone           = trim((string) ($_POST['phone'] ?? ''));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $termsAccepted   = isset($_POST['terms']);

        if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $error = 'Please enter a valid mobile number.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Password and Confirm Password do not match.';
        } elseif (!$termsAccepted) {
            $error = 'You must agree to the Terms & Conditions.';
        } else {
            $chk = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                $error = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $pdo->prepare('INSERT INTO customers (full_name, email, phone, password_hash, is_active) VALUES (?, ?, ?, ?, 1)');
                $ins->execute([$fullName, $email, $phone, $hash]);
                header('Location: login?registered=1');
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
    <meta name="description" content="Create your ForcesPride customer account" />
    <title>Create Account | ForcesPride</title>
    <link rel="canonical" href="/forcepride/register" />
    <link rel="stylesheet" href="css/fonts.css" />
    <link rel="stylesheet" href="css/base.css" />
    <link rel="stylesheet" href="css/home.css" />
    <link rel="stylesheet" href="css/shop.css" />
    <link rel="stylesheet" href="css/responsive.css" />
    <link rel="stylesheet" href="css/animations.css" />
  </head>
  <body data-page="register" data-static="true">
    <a class="skip" href="#content">Skip to content</a>
    <header id="header"></header>
    <main id="content" tabindex="-1">
      <div class="pagehead">
        <div class="shell">
          <div class="bread"><a href="./">Home</a> / Create Account</div>
          <h1>Create Account</h1>
        </div>
      </div>

      <div class="shell">
        <form class="page-form" method="post" action="register" novalidate>
          <h2>Register with ForcesPride</h2>

          <?php if ($error !== ''): ?>
            <div class="note" role="alert" style="border-left:3px solid #9b1c2e;color:#9b1c2e;"><?= e($error) ?></div>
          <?php endif; ?>
          <?php if ($success !== ''): ?>
            <div class="note" role="status" style="border-left:3px solid #1f6e43;color:#1f6e43;"><?= e($success) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />

          <label for="reg-name">Full Name</label>
          <input id="reg-name" name="full_name" type="text" required value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Enter your full name" />

          <label for="reg-email">Email Address</label>
          <input id="reg-email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com" />

          <label for="reg-phone">Mobile Number</label>
          <input id="reg-phone" name="phone" type="tel" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+91 98765 43210" />

          <label for="reg-pass">Password</label>
          <input id="reg-pass" name="password" type="password" required minlength="6" placeholder="Minimum 6 characters" />

          <label for="reg-confirm">Confirm Password</label>
          <input id="reg-confirm" name="confirm_password" type="password" required minlength="6" placeholder="Re-enter your password" />

          <label style="display:flex;align-items:center;gap:8px;margin-top:12px;cursor:pointer;">
            <input type="checkbox" name="terms" value="1" required <?= isset($_POST['terms']) ? 'checked' : '' ?> style="width:auto;display:inline;margin:0;" />
            <span>I agree to the <a href="terms" target="_blank">Terms &amp; Conditions</a></span>
          </label>

          <button class="btn" type="submit">Create Account</button>

          <p style="margin-top:14px;">
            Already have an account? <a href="login"><strong>Login here</strong></a>
          </p>
        </form>
      </div>
    </main>
    <footer id="footer"></footer>
    <nav id="mobilebar" aria-label="Quick navigation"></nav>
    <dialog id="drawer"></dialog>
    <div id="toast" role="status" aria-live="polite"></div>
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
