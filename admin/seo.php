<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

$pages = [
    'home'        => 'Homepage (index.html)',
    'shop'        => 'Shop All (shop.html)',
    'collections' => 'Collections (collections.html)',
    'sale'        => 'Deals & Sale (sale.html)',
    'contact'     => 'Contact Us (contact.html)',
    'track'       => 'Track Order (track.html)',
    'blog'        => 'Journal (blog.html)',
    'cart'        => 'Cart (cart.html)',
    'checkout'    => 'Checkout (checkout.html)',
    'about'       => 'About / Info Pages',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: seo.php');
        exit;
    }

    $pageKey         = (string) ($_POST['page_key'] ?? '');
    $metaTitle       = trim((string) ($_POST['meta_title'] ?? ''));
    $metaDescription = trim((string) ($_POST['meta_description'] ?? ''));
    $metaKeywords    = trim((string) ($_POST['meta_keywords'] ?? ''));
    $ogTitle         = trim((string) ($_POST['og_title'] ?? ''));
    $ogDescription   = trim((string) ($_POST['og_description'] ?? ''));

    if (!isset($pages[$pageKey])) {
        fp_flash_set('error', 'Invalid page selected.');
        header('Location: seo.php');
        exit;
    }

    $stmt = $pdo->prepare('
        INSERT INTO seo_settings (page_key, meta_title, meta_description, meta_keywords, og_title, og_description)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            meta_title = VALUES(meta_title),
            meta_description = VALUES(meta_description),
            meta_keywords = VALUES(meta_keywords),
            og_title = VALUES(og_title),
            og_description = VALUES(og_description)
    ');
    $stmt->execute([$pageKey, $metaTitle, $metaDescription, $metaKeywords, $ogTitle, $ogDescription]);
    fp_flash_set('ok', 'SEO settings saved for ' . $pages[$pageKey]);
    header('Location: seo.php?page=' . urlencode($pageKey));
    exit;
}

$activePage = (string) ($_GET['page'] ?? 'home');
if (!isset($pages[$activePage])) {
    $activePage = 'home';
}

$rows = $pdo->query('SELECT * FROM seo_settings')->fetchAll();
$byPage = [];
foreach ($rows as $r) {
    $byPage[$r['page_key']] = $r;
}
$current = $byPage[$activePage] ?? [];

fp_admin_header('SEO Settings — FORCEPRIDE', 'seo');
?>
<div class="adm-grid-2" style="grid-template-columns:260px 1fr;">
  <div class="adm-card" style="padding:14px;">
    <h2 class="adm-card-title" style="margin-bottom:12px;">Pages</h2>
    <div style="display:flex;flex-direction:column;gap:4px;">
      <?php foreach ($pages as $key => $label): ?>
        <a href="seo.php?page=<?= urlencode($key) ?>"
           class="adm-btn adm-btn-sm <?= $activePage === $key ? '' : 'adm-btn-outline' ?>"
           style="justify-content:flex-start;text-align:left;">
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">SEO for <?= e($pages[$activePage]) ?></h2>
    </div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="page_key" value="<?= e($activePage) ?>" />

      <div class="adm-field">
        <label>Meta Title</label>
        <input class="adm-input" type="text" name="meta_title" value="<?= e($current['meta_title'] ?? '') ?>" placeholder="Page title shown in browser tab and search results" />
      </div>
      <div class="adm-field">
        <label>Meta Description</label>
        <textarea class="adm-textarea" name="meta_description" rows="3" placeholder="Concise page summary for search engines..."><?= e($current['meta_description'] ?? '') ?></textarea>
      </div>
      <div class="adm-field">
        <label>Meta Keywords</label>
        <input class="adm-input" type="text" name="meta_keywords" value="<?= e($current['meta_keywords'] ?? '') ?>" placeholder="comma, separated, keywords" />
      </div>
      <div class="adm-field">
        <label>Open Graph Title</label>
        <input class="adm-input" type="text" name="og_title" value="<?= e($current['og_title'] ?? '') ?>" placeholder="Optional social share title" />
      </div>
      <div class="adm-field">
        <label>Open Graph Description</label>
        <textarea class="adm-textarea" name="og_description" rows="2" placeholder="Optional social share description"><?= e($current['og_description'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="adm-btn">Save SEO Settings</button>
    </form>
  </div>
</div>
<?php fp_admin_footer(); ?>
