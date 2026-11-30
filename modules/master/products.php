<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['product_name'] ?? '');
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $code = trim($_POST['product_code'] ?? '');
    $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $brandId = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null;
    $model = trim($_POST['model_number'] ?? '');
    $pPrice = (float)($_POST['purchase_price'] ?? 0);
    $sPrice = (float)($_POST['selling_price'] ?? 0);
    $stockQty = (int)($_POST['stock_quantity'] ?? 0);
    $minStock = (int)($_POST['minimum_stock'] ?? 5);
    $desc = trim($_POST['description'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '' || $sku === '') {
        set_flash('danger', 'Product name and SKU are required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE products SET product_name=?, sku=?, product_code=?, category_id=?, brand_id=?, model_number=?, purchase_price=?, selling_price=?, minimum_stock=?, description=?, status=? WHERE id=?')
                    ->execute([$name, $sku, $code, $catId, $brandId, $model, $pPrice, $sPrice, $minStock, $desc, $status, $id]);
                log_activity('master', 'update', "Updated product: {$name} ({$sku})", 'product', $id);
                set_flash('success', 'Product updated.');
            } else {
                $pdo->prepare('INSERT INTO products (product_name, sku, product_code, category_id, brand_id, model_number, purchase_price, selling_price, stock_quantity, minimum_stock, description, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$name, $sku, $code, $catId, $brandId, $model, $pPrice, $sPrice, $stockQty, $minStock, $desc, $status]);
                $newId = (int)$pdo->lastInsertId();
                if ($stockQty > 0) {
                    $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity_change, balance_after, reference_type, notes, created_by) VALUES (?, 'adjustment_in', ?, ?, 'opening', 'Opening stock on product creation', ?)")
                        ->execute([$newId, $stockQty, $stockQty, current_user()['id'] ?? null]);
                }
                log_activity('master', 'create', "Created product: {$name} ({$sku})", 'product', $newId);
                set_flash('success', 'Product created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'SKU already exists.');
        }
    }
    redirect('modules/master/products.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$search = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['category_id'] ?? 0);
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR p.sku LIKE ? OR p.product_code LIKE ? OR p.model_number LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($catFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $catFilter;
}

$sql = 'SELECT p.*, pc.category_name, b.brand_name
        FROM products p
        LEFT JOIN product_categories pc ON pc.id = p.category_id
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.product_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, category_name FROM product_categories WHERE status='active' ORDER BY category_name")->fetchAll();
$brands = $pdo->query("SELECT id, brand_name, brand_type FROM brands WHERE status='active' ORDER BY brand_name")->fetchAll();

$pageTitle = 'Product Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Product Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Product Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Product' : 'Add Product' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Product Name *</label><input type="text" name="product_name" class="form-control" required value="<?= e($editRow['product_name'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">SKU *</label><input type="text" name="sku" class="form-control" required value="<?= e($editRow['sku'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Product Code</label><input type="text" name="product_code" class="form-control" value="<?= e($editRow['product_code'] ?? '') ?>"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)($editRow['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int)$b['id'] ?>" <?= (int)($editRow['brand_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['brand_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2"><label class="form-label">Model</label><input type="text" name="model_number" class="form-control" value="<?= e($editRow['model_number'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Purchase Price</label><input type="number" step="0.01" min="0" name="purchase_price" class="form-control" value="<?= e((string)($editRow['purchase_price'] ?? '0.00')) ?>"></div>
                    <div class="col-6"><label class="form-label">Selling Price</label><input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="<?= e((string)($editRow['selling_price'] ?? '0.00')) ?>"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">Stock Qty</label>
                        <input type="number" name="stock_quantity" class="form-control" <?= $editRow ? 'readonly title="Use Inventory module to adjust stock"' : '' ?> value="<?= (int)($editRow['stock_quantity'] ?? 0) ?>">
                    </div>
                    <div class="col-6"><label class="form-label">Min Stock Alert</label><input type="number" min="0" name="minimum_stock" class="form-control" value="<?= (int)($editRow['minimum_stock'] ?? 5) ?>"></div>
                </div>
                <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?= e($editRow['description'] ?? '') ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Product' ?></button>
                    <?php if ($editRow): ?><a href="products.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header flex-wrap">
                <h2 class="vd-card-title">Products (<?= count($rows) ?>)</h2>
                <form method="get" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, SKU..." value="<?= e($search) ?>">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Brand</th><th class="text-end">Price</th><th class="text-end">Stock</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><code><?= e($r['sku']) ?></code></td>
                            <td>
                                <div class="fw-medium"><?= e($r['product_name']) ?></div>
                                <?php if ($r['model_number']): ?><small class="text-muted"><?= e($r['model_number']) ?></small><?php endif; ?>
                            </td>
                            <td><?= e($r['category_name'] ?: '—') ?></td>
                            <td><?= e($r['brand_name'] ?: '—') ?></td>
                            <td class="text-end"><?= e(format_money($r['selling_price'])) ?></td>
                            <td class="text-end">
                                <span class="badge <?= (int)$r['stock_quantity'] <= (int)$r['minimum_stock'] ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                    <?= (int)$r['stock_quantity'] ?>
                                </span>
                            </td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No products found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
