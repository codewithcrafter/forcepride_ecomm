<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-check.php';

function fp_admin_header(string $title = 'Admin — FORCEPRIDE', string $activeNav = 'dashboard'): void
{
    $admin = fp_current_admin();
    $roleLabel = match ($admin['role'] ?? '') {
        'super_admin' => 'Super Admin',
        'manager'     => 'Manager',
        'editor'      => 'Editor',
        default       => 'Admin',
    };
    $flash = fp_flash_get();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="../css/fonts.css" />
  <style>
    :root {
      --adm-bg: #F4F5F0;
      --adm-surface: #FFFFFF;
      --adm-primary: #1F2A1F;
      --adm-accent: #354733;
      --adm-gold: #A98E52;
      --adm-ink: #171A17;
      --adm-muted: #525852;
      --adm-border: #D9DDD4;
      --adm-success: #1F6E43;
      --adm-warn: #A16207;
      --adm-danger: #9B1C2E;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; background: var(--adm-bg); color: var(--adm-ink); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; font-size: 14px; line-height: 1.5; }
    .adm-shell { display: flex; min-height: 100vh; }
    .adm-sidebar { width: 254px; background: var(--adm-primary); color: #F4F5F0; display: flex; flex-direction: column; flex-shrink: 0; border-right: 1px solid rgba(169,142,82,0.3); }
    .adm-sidebar-brand { padding: 20px 20px 16px; border-bottom: 1px solid rgba(169,142,82,0.25); }
    .adm-sidebar-brand a { font-size: 1.12rem; letter-spacing: 0.12em; color: #FFFFFF; text-decoration: none; display: block; font-weight: 700; }
    .adm-sidebar-brand a span { color: var(--adm-gold); }
    .adm-sidebar-brand small { display: block; font-size: 0.68rem; letter-spacing: 0.14em; text-transform: uppercase; color: rgba(244,245,240,0.7); margin-top: 3px; }
    .adm-menu { padding: 12px 10px; flex: 1; overflow-y: auto; }
    .adm-menu-group { font-size: 0.65rem; letter-spacing: 0.16em; text-transform: uppercase; color: var(--adm-gold); padding: 12px 12px 6px; font-weight: 700; }
    .adm-menu a { display: flex; align-items: center; gap: 10px; padding: 9px 12px; color: rgba(244,245,240,0.9); text-decoration: none; font-size: 0.84rem; font-weight: 500; border-radius: 4px; margin-bottom: 2px; transition: background 0.15s, color 0.15s; }
    .adm-menu a:hover { background: rgba(169,142,82,0.16); color: #FFF; }
    .adm-menu a.is-active { background: var(--adm-accent); color: #FFF; border-left: 3px solid var(--adm-gold); }
    .adm-main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .adm-topbar { background: var(--adm-surface); border-bottom: 1px solid var(--adm-border); padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; position: sticky; top: 0; z-index: 40; }
    .adm-topbar-left { display: flex; align-items: center; gap: 12px; }
    .adm-topbar-title { font-size: 1.2rem; font-weight: 700; color: var(--adm-primary); margin: 0; }
    .adm-topbar-right { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .adm-role-pill { background: rgba(53,71,51,0.12); color: var(--adm-accent); padding: 4px 10px; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; border-radius: 3px; }
    .adm-wrap { padding: 24px; max-width: 1400px; width: 100%; margin: 0 auto; }
    .adm-card { background: var(--adm-surface); border: 1px solid var(--adm-border); padding: 22px; margin-bottom: 20px; border-radius: 4px; }
    .adm-card-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
    .adm-card-title { font-size: 1.05rem; font-weight: 700; color: var(--adm-primary); margin: 0; }
    .adm-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .adm-stat { background: var(--adm-surface); border: 1px solid var(--adm-border); border-top: 3px solid var(--adm-accent); padding: 16px 18px; border-radius: 4px; }
    .adm-stat--primary { background: var(--adm-primary); color: #F4F5F0; border-color: rgba(169,142,82,0.45); }
    .adm-stat span { display: block; font-size: 0.68rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--adm-muted); font-weight: 700; margin-bottom: 6px; }
    .adm-stat--primary span { color: var(--adm-gold); }
    .adm-stat strong { font-size: 1.55rem; font-weight: 700; display: block; }
    .adm-table-wrap { overflow-x: auto; }
    .adm-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .adm-table th, .adm-table td { padding: 10px 12px; border-bottom: 1px solid var(--adm-border); text-align: left; vertical-align: middle; }
    .adm-table th { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--adm-muted); background: #FAFBF8; font-weight: 700; }
    .adm-table tr:hover td { background: #FAFBF8; }
    .adm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; background: var(--adm-accent); color: #FFF; border: 1px solid var(--adm-accent); border-radius: 3px; font-size: 0.78rem; font-weight: 600; text-decoration: none; cursor: pointer; transition: opacity 0.15s; }
    .adm-btn:hover { opacity: 0.92; }
    .adm-btn-sm { padding: 5px 10px; font-size: 0.72rem; }
    .adm-btn-outline { background: transparent; color: var(--adm-primary); border-color: var(--adm-border); }
    .adm-btn-outline:hover { background: #F4F5F0; }
    .adm-btn-danger { background: var(--adm-danger); border-color: var(--adm-danger); color: #FFF; }
    .adm-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .adm-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
    .adm-input, .adm-select, .adm-textarea { width: 100%; padding: 9px 11px; border: 1px solid var(--adm-border); border-radius: 3px; font-family: inherit; font-size: 0.86rem; background: #FFF; color: var(--adm-ink); }
    .adm-input:focus, .adm-select:focus, .adm-textarea:focus { outline: none; border-color: var(--adm-accent); }
    .adm-textarea { min-height: 92px; resize: vertical; }
    label { display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--adm-muted); margin-bottom: 5px; }
    .adm-field { margin-bottom: 14px; }
    .adm-badge { display: inline-block; padding: 3px 8px; font-size: 0.68rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; border-radius: 3px; }
    .adm-badge-ok { background: #DCFCE7; color: #166534; }
    .adm-badge-warn { background: #FEF3C7; color: #92400E; }
    .adm-badge-danger { background: #FEE2E2; color: #991B1B; }
    .adm-badge-muted { background: #E5E7EB; color: #374151; }
    .adm-alert { padding: 12px 16px; margin-bottom: 16px; border-left: 4px solid var(--adm-danger); background: #FDF2F2; color: #7F1D1D; font-size: 0.86rem; font-weight: 500; border-radius: 3px; }
    .adm-alert-ok { border-left-color: var(--adm-success); background: #E6F4EC; color: #14532D; }
    .adm-tabs { display: flex; gap: 6px; flex-wrap: wrap; border-bottom: 1px solid var(--adm-border); margin-bottom: 18px; }
    .adm-tab-btn { background: transparent; border: none; border-bottom: 2px solid transparent; padding: 10px 14px; font-size: 0.76rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--adm-muted); cursor: pointer; }
    .adm-tab-btn.is-active { color: var(--adm-accent); border-bottom-color: var(--adm-accent); }
    .adm-tab-panel { display: none; }
    .adm-tab-panel.is-active { display: block; }
    .adm-thumb { width: 44px; height: 44px; object-fit: cover; border-radius: 3px; border: 1px solid var(--adm-border); background: #F4F5F0; }
    .adm-mobile-toggle { display: none; background: var(--adm-accent); color: #FFF; border: none; padding: 6px 10px; font-size: 0.9rem; cursor: pointer; border-radius: 3px; }
    @media (max-width: 960px) {
      .adm-sidebar { position: fixed; left: -260px; top: 0; bottom: 0; z-index: 60; transition: left 0.2s ease; }
      .adm-sidebar.is-open { left: 0; }
      .adm-mobile-toggle { display: inline-flex; }
      .adm-grid-2, .adm-grid-3 { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
<?php if ($admin): ?>
<div class="adm-shell">
  <aside class="adm-sidebar" id="adm-sidebar">
    <div class="adm-sidebar-brand">
      <a href="index.php">FORCES<span>PRIDE</span></a>
      <small>Admin Control Center</small>
    </div>
    <nav class="adm-menu">
      <div class="adm-menu-group">Overview</div>
      <a href="index.php" class="<?= $activeNav === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>

      <div class="adm-menu-group">Catalog</div>
      <a href="products.php" class="<?= $activeNav === 'products' ? 'is-active' : '' ?>">Products</a>
      <a href="product-form.php" class="<?= $activeNav === 'product-form' ? 'is-active' : '' ?>">+ Add Product</a>
      <a href="categories.php" class="<?= $activeNav === 'categories' ? 'is-active' : '' ?>">Categories</a>
      <a href="inventory.php" class="<?= $activeNav === 'inventory' ? 'is-active' : '' ?>">Inventory &amp; Stock</a>

      <div class="adm-menu-group">Sales &amp; Clients</div>
      <a href="orders.php" class="<?= $activeNav === 'orders' ? 'is-active' : '' ?>">Orders</a>
      <a href="payments.php" class="<?= $activeNav === 'payments' ? 'is-active' : '' ?>">Payments &amp; Transactions</a>
      <a href="shipping.php" class="<?= $activeNav === 'shipping' ? 'is-active' : '' ?>">Shipping &amp; Delivery</a>
      <a href="customers.php" class="<?= $activeNav === 'customers' ? 'is-active' : '' ?>">Customers</a>
      <a href="login-info.php" class="<?= $activeNav === 'login-info' ? 'is-active' : '' ?>">Login Information</a>
      <a href="newsletter.php" class="<?= $activeNav === 'newsletter' ? 'is-active' : '' ?>">Newsletter Subscribers</a>
      <a href="enquiries.php" class="<?= $activeNav === 'enquiries' ? 'is-active' : '' ?>">Enquiries</a>
      <a href="offers.php" class="<?= $activeNav === 'offers' ? 'is-active' : '' ?>">Offers &amp; Discounts</a>

      <div class="adm-menu-group">Website Control</div>
      <a href="banners.php" class="<?= $activeNav === 'banners' ? 'is-active' : '' ?>">Banners</a>
      <a href="cms.php" class="<?= $activeNav === 'cms' ? 'is-active' : '' ?>">Content Management</a>
      <a href="seo.php" class="<?= $activeNav === 'seo' ? 'is-active' : '' ?>">SEO Settings</a>

      <div class="adm-menu-group">Administration</div>
      <a href="settings.php" class="<?= $activeNav === 'settings' ? 'is-active' : '' ?>">Admin Settings</a>
      <a href="logout.php">Logout</a>
    </nav>
  </aside>
  <div class="adm-main-col">
    <header class="adm-topbar">
      <div class="adm-topbar-left">
        <button type="button" class="adm-mobile-toggle" onclick="document.getElementById('adm-sidebar').classList.toggle('is-open')">☰</button>
        <h1 class="adm-topbar-title"><?= e(str_replace(' — FORCEPRIDE', '', $title)) ?></h1>
      </div>
      <div class="adm-topbar-right">
        <span class="adm-role-pill"><?= e($roleLabel) ?></span>
        <span style="font-size:0.82rem;color:var(--adm-muted);font-weight:600;"><?= e($admin['username'] ?? '') ?></span>
        <a href="../" target="_blank" class="adm-btn adm-btn-sm adm-btn-outline">View Website ↗</a>
        <a href="logout.php" class="adm-btn adm-btn-sm adm-btn-danger">Logout</a>
      </div>
    </header>
    <main class="adm-wrap">
      <?php if ($flash): ?>
        <div class="adm-alert <?= $flash['type'] === 'ok' ? 'adm-alert-ok' : '' ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
<?php else: ?>
<main class="adm-wrap">
<?php endif;
}

function fp_admin_footer(): void
{
    $admin = fp_current_admin();
    if ($admin): ?>
    </main>
  </div>
</div>
<?php else: ?>
</main>
<?php endif; ?>
</body>
</html>
<?php
}
