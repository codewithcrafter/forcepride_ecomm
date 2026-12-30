<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
        header('Location: categories.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Category deleted.');
        header('Location: categories.php');
        exit;
    }

    if ($action === 'save') {
        $id           = (int) ($_POST['id'] ?? 0);
        $name         = trim((string) ($_POST['name'] ?? ''));
        $slug         = trim((string) ($_POST['slug'] ?? ''));
        $shortCode    = strtoupper(trim((string) ($_POST['short_code'] ?? '')));
        $categoryType = (string) ($_POST['category_type'] ?? 'product_type');
        $description  = trim((string) ($_POST['description'] ?? ''));
        $sortOrder    = (int) ($_POST['sort_order'] ?? 0);
        $isActive     = isset($_POST['is_active']) ? 1 : 0;
        $existingImg  = trim((string) ($_POST['existing_image'] ?? ''));

        if ($name === '') {
            fp_flash_set('error', 'Category name is required.');
            header('Location: categories.php' . ($id ? '?edit=' . $id : ''));
            exit;
        }

        if (!in_array($categoryType, ['product_type', 'force_group', 'profession'], true)) {
            $categoryType = 'product_type';
        }

        $slug = $slug !== '' ? fp_slugify($slug) : fp_slugify($name);
        $uploadErr = null;
        $uploaded  = fp_handle_image_upload($_FILES['image_file'] ?? [], 'categories', $uploadErr);
        if ($uploadErr) {
            fp_flash_set('error', $uploadErr);
            header('Location: categories.php' . ($id ? '?edit=' . $id : ''));
            exit;
        }
        $image = $uploaded ?? $existingImg;

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, short_code=?, category_type=?, description=?, image=?, sort_order=?, is_active=? WHERE id=?');
                $stmt->execute([$name, $slug, $shortCode, $categoryType, $description, $image, $sortOrder, $isActive, $id]);
                fp_flash_set('ok', 'Category updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, slug, short_code, category_type, description, image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $slug, $shortCode, $categoryType, $description, $image, $sortOrder, $isActive]);
                fp_flash_set('ok', 'Category created.');
            }
        } catch (PDOException $e) {
            fp_flash_set('error', 'Could not save category (slug may already exist).');
        }
        header('Location: categories.php');
        exit;
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.category_type, c.sort_order, c.name')->fetchAll();

fp_admin_header('Categories — FORCEPRIDE', 'categories');
?>
<div class="adm-grid-2" style="grid-template-columns:1fr 1.6fr;">
  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title"><?= $editing ? 'Edit Category' : 'Add Category' ?></h2>
      <?php if ($editing): ?><a href="categories.php" class="adm-btn adm-btn-sm adm-btn-outline">Cancel</a><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>" />
      <input type="hidden" name="existing_image" value="<?= e($editing['image'] ?? '') ?>" />

      <div class="adm-field">
        <label>Category Name *</label>
        <input class="adm-input" type="text" name="name" required value="<?= e($editing['name'] ?? '') ?>" placeholder="e.g. Veteran Caps or Indian Army" />
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Slug (URL Key)</label>
          <input class="adm-input" type="text" name="slug" value="<?= e($editing['slug'] ?? '') ?>" placeholder="auto-generated" />
        </div>
        <div class="adm-field">
          <label>Short Code</label>
          <input class="adm-input" type="text" name="short_code" value="<?= e($editing['short_code'] ?? '') ?>" placeholder="e.g. ARMY, CAPS" />
        </div>
      </div>
      <div class="adm-grid-2">
        <div class="adm-field">
          <label>Category Type</label>
          <select class="adm-select" name="category_type">
            <?php $ct = $editing['category_type'] ?? 'product_type'; ?>
            <option value="product_type" <?= $ct === 'product_type' ? 'selected' : '' ?>>Product Type (Caps, Mugs...)</option>
            <option value="force_group" <?= $ct === 'force_group' ? 'selected' : '' ?>>Force Group (Army, Navy...)</option>
            <option value="profession" <?= $ct === 'profession' ? 'selected' : '' ?>>Profession (Doctor, Advocate...)</option>
          </select>
        </div>
        <div class="adm-field">
          <label>Sort Order</label>
          <input class="adm-input" type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" />
        </div>
      </div>
      <div class="adm-field">
        <label>Description</label>
        <textarea class="adm-textarea" name="description" placeholder="Category description..."><?= e($editing['description'] ?? '') ?></textarea>
      </div>
      <div class="adm-field">
        <label>Category Image</label>
        <input class="adm-input" type="file" name="image_file" accept="image/*" />
        <?php if (!empty($editing['image'])): ?>
          <div style="margin-top:8px;display:flex;align-items:center;gap:10px;">
            <img src="../<?= e($editing['image']) ?>" class="adm-thumb" alt="" />
            <small style="color:var(--adm-muted);"><?= e($editing['image']) ?></small>
          </div>
        <?php endif; ?>
      </div>
      <div class="adm-field">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;">
          <input type="checkbox" name="is_active" value="1" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?> style="width:auto;" />
          Active on Website
        </label>
      </div>
      <button type="submit" class="adm-btn" style="width:100%;"><?= $editing ? 'Update Category' : 'Add Category' ?></button>
    </form>
  </div>

  <div class="adm-card">
    <div class="adm-card-header">
      <h2 class="adm-card-title">All Categories (<?= count($categories) ?>)</h2>
    </div>
    <?php if (!$categories): ?>
      <p style="color:var(--adm-muted);margin:0;">No categories added yet. Use the form on the left to add your first category.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Name</th>
              <th>Type</th>
              <th>Products</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td>
                  <?php if ($c['image']): ?>
                    <img src="../<?= e($c['image']) ?>" class="adm-thumb" alt="" />
                  <?php else: ?>
                    <span class="adm-badge adm-badge-muted"><?= e($c['short_code'] ?: 'CAT') ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($c['name']) ?></strong><br />
                  <small style="color:var(--adm-muted);">/<?= e($c['slug']) ?></small>
                </td>
                <td><span class="adm-badge adm-badge-muted"><?= e($c['category_type']) ?></span></td>
                <td><?= (int) $c['product_count'] ?></td>
                <td>
                  <span class="adm-badge <?= $c['is_active'] ? 'adm-badge-ok' : 'adm-badge-muted' ?>">
                    <?= $c['is_active'] ? 'Active' : 'Hidden' ?>
                  </span>
                </td>
                <td style="white-space:nowrap;">
                  <a href="categories.php?edit=<?= (int) $c['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Delete this category?');">
                    <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>" />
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
