<?php
declare(strict_types=1);

require_once __DIR__ . '/_layout.php';
fp_require_admin();
$pdo = fp_get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!fp_verify_csrf($_POST['csrf_token'] ?? null)) {
        fp_flash_set('error', 'Invalid security token.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        fp_flash_set('ok', 'Product deleted.');
    }
    header('Location: products.php');
    exit;
}

$search    = trim((string) ($_GET['q'] ?? ''));
$status    = trim((string) ($_GET['status'] ?? ''));
$catId     = (int) ($_GET['category_id'] ?? 0);
$groupName = trim((string) ($_GET['group'] ?? ''));
$page      = max(1, (int) ($_GET['page'] ?? 1));
$perPage   = 25;

$where  = [];
$params = [];
if ($search !== '') {
    $where[]  = '(p.title LIKE ? OR p.sku LIKE ? OR p.group_name LIKE ? OR p.slug LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($status !== '' && in_array($status, ['active', 'draft', 'out_of_stock'], true)) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}
if ($catId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($groupName !== '') {
    $where[]  = 'p.group_name = ?';
    $params[] = $groupName;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$countStmt->execute($params);
$totalCount = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        $whereSql
        ORDER BY p.id DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type = 'product_type' ORDER BY sort_order, name")->fetchAll();
$groups     = $pdo->query("SELECT DISTINCT group_name FROM products WHERE group_name != '' ORDER BY group_name")->fetchAll(PDO::FETCH_COLUMN);

function fp_products_page_url(int $p, string $search, int $catId, string $groupName, string $status): string
{
    $q = ['page' => $p];
    if ($search !== '') $q['q'] = $search;
    if ($catId > 0) $q['category_id'] = $catId;
    if ($groupName !== '') $q['group'] = $groupName;
    if ($status !== '') $q['status'] = $status;
    return 'products.php?' . http_build_query($q);
}

fp_admin_header('Products — FORCEPRIDE', 'products');
?>
<div class="adm-card">
  <div class="adm-card-header">
    <h2 class="adm-card-title">Product Catalog (<?= $totalCount ?>)</h2>
    <a href="product-form.php" class="adm-btn">+ Add Product</a>
  </div>

  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input class="adm-input" style="max-width:240px;" type="search" name="q" value="<?= e($search) ?>" placeholder="Search title, SKU, force..." />
    <select class="adm-select" style="max-width:185px;" name="category_id">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="adm-select" style="max-width:185px;" name="group">
      <option value="">All Forces / Groups</option>
      <?php foreach ($groups as $g): ?>
        <option value="<?= e($g) ?>" <?= $groupName === $g ? 'selected' : '' ?>><?= e($g) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="adm-select" style="max-width:150px;" name="status">
      <option value="">All Statuses</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
      <option value="out_of_stock" <?= $status === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-outline">Filter</button>
    <?php if ($search !== '' || $status !== '' || $catId > 0 || $groupName !== ''): ?>
      <a href="products.php" class="adm-btn adm-btn-outline">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$products): ?>
    <p style="color:var(--adm-muted);margin:0;">No products found. <a href="product-form.php">Add your first product</a>.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>SKU</th>
            <th>Product</th>
            <th>Category / Group</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td>
                <?php if ($p['image']): ?>
                  <img src="../<?= e($p['image']) ?>" class="adm-thumb" alt="" />
                <?php else:
                  $tile = (int) ($p['tile_index'] ?? 0);
                  $bx = (($tile % 4) * 100) / 3;
                  $by = $tile >= 4 ? 100 : 0;
                ?>
                  <div class="adm-thumb" style="background:url('../assets/images/catalog.png') <?= $bx ?>% <?= $by ?>% / 400% 200% no-repeat;"></div>
                <?php endif; ?>
              </td>
              <td><code><?= e($p['sku']) ?></code></td>
              <td>
                <strong><?= e($p['title']) ?></strong><br />
                <small style="color:var(--adm-muted);">/<?= e($p['slug']) ?></small>
              </td>
              <td>
                <?= e($p['category_name'] ?: $p['type_key']) ?><br />
                <small style="color:var(--adm-muted);"><?= e($p['group_name']) ?></small>
              </td>
              <td>
                <?php if ($p['sale_price'] !== null && (float) $p['sale_price'] > 0): ?>
                  <strong><?= e(fp_money($p['sale_price'])) ?></strong>
                  <del style="color:var(--adm-muted);font-size:0.78rem;"><?= e(fp_money($p['price'])) ?></del>
                <?php else: ?>
                  <strong><?= e(fp_money($p['price'])) ?></strong>
                <?php endif; ?>
              </td>
              <td>
                <span class="adm-badge <?= (int) $p['stock_qty'] <= 0 ? 'adm-badge-danger' : ((int) $p['stock_qty'] <= (int) $p['low_stock_threshold'] ? 'adm-badge-warn' : 'adm-badge-ok') ?>">
                  <?= (int) $p['stock_qty'] ?>
                </span>
              </td>
              <td>
                <span class="adm-badge <?= $p['status'] === 'active' ? 'adm-badge-ok' : ($p['status'] === 'out_of_stock' ? 'adm-badge-danger' : 'adm-badge-muted') ?>">
                  <?= e($p['status']) ?>
                </span>
              </td>
              <td style="white-space:nowrap;">
                <a href="../product/<?= e($p['slug']) ?>" target="_blank" class="adm-btn adm-btn-sm adm-btn-outline">View</a>
                <a href="product-form.php?id=<?= (int) $p['id'] ?>" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                  <input type="hidden" name="csrf_token" value="<?= e(fp_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
                  <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;">
        <small style="color:var(--adm-muted);">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalCount ?> products)</small>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <?php if ($page > 1): ?>
            <a href="<?= e(fp_products_page_url($page - 1, $search, $catId, $groupName, $status)) ?>" class="adm-btn adm-btn-sm adm-btn-outline">← Prev</a>
          <?php endif; ?>
          <?php
          $start = max(1, $page - 2);
          $end   = min($totalPages, $page + 2);
          for ($i = $start; $i <= $end; $i++): ?>
            <a href="<?= e(fp_products_page_url($i, $search, $catId, $groupName, $status)) ?>"
               class="adm-btn adm-btn-sm <?= $i === $page ? '' : 'adm-btn-outline' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
            <a href="<?= e(fp_products_page_url($page + 1, $search, $catId, $groupName, $status)) ?>" class="adm-btn adm-btn-sm adm-btn-outline">Next →</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php fp_admin_footer(); ?>
