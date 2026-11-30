<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = trim($_POST['brand_name'] ?? '');
        $type = $_POST['brand_type'] ?? 'frame';
        $desc = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            set_flash('danger', 'Brand name is required.');
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE brands SET brand_name=?, brand_type=?, description=?, status=? WHERE id=?')
                        ->execute([$name, $type, $desc, $status, $id]);
                    log_activity('master', 'update', "Updated brand: {$name}", 'brand', $id);
                    set_flash('success', 'Brand updated.');
                } else {
                    $pdo->prepare('INSERT INTO brands (brand_name, brand_type, description, status) VALUES (?,?,?,?)')
                        ->execute([$name, $type, $desc, $status]);
                    log_activity('master', 'create', "Created brand: {$name}", 'brand', (int)$pdo->lastInsertId());
                    set_flash('success', 'Brand created.');
                }
            } catch (PDOException $e) {
                set_flash('danger', 'Brand already exists for this type.');
            }
        }
        redirect('modules/master/brands.php');
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM brands WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$rows = $pdo->query('SELECT * FROM brands ORDER BY brand_type, brand_name')->fetchAll();
$pageTitle = 'Brand Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Brand Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="vd-page-title">Brand Master</h1>
</div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Brand' : 'Add Brand' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2">
                    <label class="form-label">Brand Name *</label>
                    <input type="text" name="brand_name" class="form-control" required value="<?= e($editRow['brand_name'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Brand Type</label>
                    <select name="brand_type" class="form-select">
                        <?php foreach (['frame' => 'Frame Brand', 'lens' => 'Lens Brand', 'sunglass' => 'Sunglasses Brand', 'contact_lens' => 'Contact Lens Brand', 'other' => 'Other Brand'] as $k => $v): ?>
                            <option value="<?= e($k) ?>" <?= ($editRow['brand_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control" value="<?= e($editRow['description'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Brand' ?></button>
                    <?php if ($editRow): ?><a href="brands.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">All Brands (<?= count($rows) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Brand Name</th><th>Type</th><th>Description</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['brand_name']) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $r['brand_type']))) ?></td>
                            <td><?= e($r['description'] ?: '—') ?></td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No brands found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
