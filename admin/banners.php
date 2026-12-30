<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: banners.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Banner deleted.');
        header('Location: banners.php');
        exit;
    }

    if ($action === 'save') {
        $id          = (int) ($_POST['id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $subtitle    = trim((string) ($_POST['subtitle'] ?? ''));
        $eyebrow     = trim((string) ($_POST['eyebrow'] ?? ''));
        $ctaText     = trim((string) ($_POST['cta_text'] ?? 'Shop collection'));
        $targetLink  = trim((string) ($_POST['target_link'] ?? 'caps'));
        $bannerType  = (string) ($_POST['banner_type'] ?? 'hero');
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $existingImg = trim((string) ($_POST['existing_image'] ?? ''));

        if ($title === '') {
            fp_flash_set('error', 'Banner title is required.');
            header('Location: banners.php' . ($id ? '?edit=' . $id : ''));
            exit;
        }
        if (!in_array($bannerType, ['hero', 'promotional'], true)) {
            $bannerType = 'hero';
        }

        $uploadErr = null;
        $uploaded  = fp_handle_image_upload($_FILES['image_file'] ?? [], 'banners', $uploadErr);
        if ($uploadErr) {
            fp_flash_set('error', $uploadErr);
            header('Location: banners.php' . ($id ? '?edit=' . $id : ''));
            exit;
        }
        $image = $uploaded ?? $existingImg;

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE banners SET title=?, subtitle=?, eyebrow=?, cta_text=?, target_link=?, banner_type=?, image=?, sort_order=?, is_active=? WHERE id=?');
            $stmt->execute([$title, $subtitle, $eyebrow, $ctaText, $targetLink, $bannerType, $image, $sortOrder, $isActive, $id]);
            fp_flash_set('ok', 'Banner updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO banners (title, subtitle, eyebrow, cta_text, target_link, banner_type, image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$title, $subtitle, $eyebrow, $ctaText, $targetLink, $bannerType, $image, $sortOrder, $isActive]);
            fp_flash_set('ok', 'Banner created.');
        }
        header('Location: banners.php');
        exit;
    }
}

$editId  = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

$banners = $pdo->query('SELECT * FROM banners ORDER BY banner_type, sort_order, id DESC')->fetchAll();

fp_admin_header('Banners — FORCEPRIDE', 'banners');
?>
<div class="adm-grid-2" style="grid-template-columns:1fr 1.5fr;">
  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title"><?= $editing ? 'Edit Banner' : 'Add Banner' ?></h2>
      <?php if ($editing): ?><a href="banners.php" class="adm-btn adm-btn-sm adm-btn-outline">Cancel</a><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>" />
      <input type="hidden" name="existing_image" value="<?= e($editing['image'] ?? '') ?>" />

      <div class="adm-field">
        <label>Banner Type</label>
        <?php $bt = $editing['banner_type'] ?? 'hero'; ?>
        <select class="adm-select" name="banner_type">
          <option value="hero" <?= $bt === 'hero' ? 'selected' : '' ?>>Homepage Hero Slide</option>
          <option value="promotional" <?= $bt === 'promotional' ? 'selected' : '' ?>>Promotional Banner</option>
        </select>
      </div>
      <div class="adm-field">
        <label>Eyebrow / Mini Label</label>
        <input class="adm-input" type="text" name="eyebrow" value="<?= e($editing['eyebrow'] ?? '') ?>" placeholder="e.g. Wear your pride" />
      </div>
      <div class="adm-field">
        <label>Heading Title *</label>
        <input class="adm-input" type="text" name="title" required value="<?= e($editing['title'] ?? '') ?>" placeholder="e.g. Veteran caps" />
      </div>
      <div class="adm-field">
        <label>Subtitle</label>
        <input class="adm-input" type="text" name="subtitle" value="<?= e($editing['subtitle'] ?? '') ?>" placeholder="Classic cotton caps, designed for everyday wear." />
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Button Text</label>
          <input class="adm-input" type="text" name="cta_text" value="<?= e($editing['cta_text'] ?? 'Shop collection') ?>" />
        </div>
        <div class="adm-field">
          <label>Target Category / URL</label>
          <input class="adm-input" type="text" name="target_link" value="<?= e($editing['target_link'] ?? 'caps') ?>" placeholder="caps or category.html?id=caps" />
        </div>
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Sort Order</label>
          <input class="adm-input" type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" />
        </div>
        <div class="adm-field" style="display:flex;align-items:flex-end;padding-bottom:8px;">
          <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;margin:0;">
            <input type="checkbox" name="is_active" value="1" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> style="width:auto;" />
            Active
          </label>
        </div>
      </div>
      <div class="adm-field">
        <label>Banner Image</label>
        <input class="adm-input" type="file" name="image_file" accept="image/*" />
        <?php if (!empty($editing['image'])): ?>
          <div style="margin-top:8px;"><img src="../<?= e($editing['image']) ?>" class="adm-thumb" alt="" /></div>
        <?php endif; ?>
      </div>
      <button type="submit" class="adm-btn" style="width:100%;"><?= $editing ? 'Update Banner' : 'Add Banner' ?></button>
    </form>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">Banners (<?= count($banners) ?>)</h2>
    </div>
    <?php if (!$banners): ?>
      <p style="color:var(--adm-muted);margin:0;">No banners created yet.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Type</th>
              <th>Title</th>
              <th>Target</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($banners as $b): ?>
              <tr>
                <td>
                  <?php if ($b['image']): ?>
                    <img src="../<?= e($b['image']) ?>" class="adm-thumb" alt="" />
                  <?php else: ?>
                    <span class="adm-badge adm-badge-muted">DEFAULT</span>
                  <?php endif; ?>
                </td>
                <td><span class="adm-badge adm-badge-muted"><?= e($b['banner_type']) ?></span></td>
                <td>
                  <strong><?= e($b['title']) ?></strong><br />
                  <small style="color:var(--adm-muted);"><?= e($b['eyebrow']) ?></small>
                </td>
                <td><code><?= e($b['target_link']) ?></code></td>
                <td><span class="adm-badge <?= $b['is_active'] ? 'adm-badge-ok' : 'adm-badge-muted' ?>"><?= $b['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                <td style="white-space:nowrap;">
                  <a href="banners.php?edit=<?= (int) $b['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete this banner?');">
                    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" />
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
