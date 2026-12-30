<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

$sections = [
    'home_notice'     => 'Homepage Top Notice Bar',
    'home_hero_intro' => 'Homepage Featured Intro',
    'about_page'      => 'About Page Content',
    'contact_info'    => 'Contact Information',
    'footer_content'  => 'Footer Brand & Copyright Note',
    'policy_privacy'  => 'Privacy Policy',
    'policy_returns'  => 'Refund & Return Policy',
    'policy_terms'    => 'Terms & Conditions',
    'policy_shipping' => 'Shipping & Exchange Policy',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: cms.php');
        exit;
    }

    $sectionKey = (string) ($_POST['section_key'] ?? '');
    $title      = trim((string) ($_POST['title'] ?? ''));
    $content    = trim((string) ($_POST['content'] ?? ''));
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    if (!isset($sections[$sectionKey])) {
        fp_flash_set('error', 'Invalid content section.');
        header('Location: cms.php');
        exit;
    }

    $stmt = $pdo->prepare('
        INSERT INTO content_blocks (section_key, title, content, is_active)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), is_active = VALUES(is_active)
    ');
    $stmt->execute([$sectionKey, $title, $content, $isActive]);
    fp_flash_set('ok', 'Content section saved.');
    header('Location: cms.php?section=' . urlencode($sectionKey));
    exit;
}

$activeSection = (string) ($_GET['section'] ?? 'home_notice');
if (!isset($sections[$activeSection])) {
    $activeSection = 'home_notice';
}

$rows = $pdo->query('SELECT * FROM content_blocks')->fetchAll();
$byKey = [];
foreach ($rows as $r) {
    $byKey[$r['section_key']] = $r;
}
$current = $byKey[$activeSection] ?? ['title' => '', 'content' => '', 'is_active' => 1];

fp_admin_header('Content Management — FORCEPRIDE', 'cms');
?>
<div class="adm-grid-2" style="grid-template-columns:280px 1fr;">
  <div class="adm-card" style="padding:14px;">
    <h2 class="adm-card-title" style="margin-bottom:12px;">Website Sections</h2>
    <div style="display:flex;flex-direction:column;gap:4px;">
      <?php foreach ($sections as $key => $label): ?>
        <a href="cms.php?section=<?= urlencode($key) ?>"
           class="adm-btn adm-btn-sm <?= $activeSection === $key ? '' : 'adm-btn-outline' ?>"
           style="justify-content:flex-start;text-align:left;">
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title"><?= e($sections[$activeSection]) ?></h2>
      <span class="adm-badge <?= isset($byKey[$activeSection]) ? 'adm-badge-ok' : 'adm-badge-muted' ?>">
        <?= isset($byKey[$activeSection]) ? 'Customized in DB' : 'Using Default' ?>
      </span>
    </div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="section_key" value="<?= e($activeSection) ?>" />

      <div class="adm-field">
        <label>Section Heading / Title</label>
        <input class="adm-input" type="text" name="title" value="<?= e($current['title'] ?? '') ?>" placeholder="Enter heading..." />
      </div>
      <div class="adm-field">
        <label>Content</label>
        <textarea class="adm-textarea" name="content" rows="8" placeholder="Enter section text or HTML..."><?= e($current['content'] ?? '') ?></textarea>
      </div>
      <div class="adm-field">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;">
          <input type="checkbox" name="is_active" value="1" <?= ($current['is_active'] ?? 1) ? 'checked' : '' ?> style="width:auto;" />
          Enabled on Website
        </label>
      </div>
      <button type="submit" class="adm-btn">Save Content</button>
    </form>
  </div>
</div>
<?php fp_admin_footer(); ?>
