<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = strtoupper(trim($_POST['type_name'] ?? ''));
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_]+/', '_', trim($_POST['type_code'] ?? $name)));
    $rx = isset($_POST['requires_prescription']) ? 1 : 0;
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        set_flash('danger', 'Order type name is required.');
    } else {
        try {
            if ($id > 0) {
                $existing = $pdo->prepare('SELECT is_system FROM order_types WHERE id = ?');
                $existing->execute([$id]);
                $isSys = (int)$existing->fetchColumn();
                if ($isSys) {
                    $pdo->prepare('UPDATE order_types SET requires_prescription=?, status=? WHERE id=?')->execute([$rx, $status, $id]);
                } else {
                    $pdo->prepare('UPDATE order_types SET type_name=?, type_code=?, requires_prescription=?, status=? WHERE id=?')->execute([$name, $code, $rx, $status, $id]);
                }
                log_activity('master', 'update', "Updated order type: {$name}", 'order_type', $id);
                set_flash('success', 'Order type updated.');
            } else {
                $pdo->prepare('INSERT INTO order_types (type_name, type_code, requires_prescription, is_system, status) VALUES (?,?,?,0,?)')
                    ->execute([$name, $code, $rx, $status]);
                log_activity('master', 'create', "Created order type: {$name}", 'order_type', (int)$pdo->lastInsertId());
                set_flash('success', 'Order type created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Order type code already exists.');
        }
    }
    redirect('modules/master/order_types.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM order_types WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM order_types ORDER BY is_system DESC, type_name')->fetchAll();
$pageTitle = 'Order Type Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Order Type Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Order Type Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Order Type' : 'Add Order Type' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2">
                    <label class="form-label">Order Type Name *</label>
                    <input type="text" name="type_name" class="form-control" required <?= !empty($editRow['is_system']) ? 'readonly' : '' ?> value="<?= e($editRow['type_name'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Type Code</label>
                    <input type="text" name="type_code" class="form-control" <?= !empty($editRow['is_system']) ? 'readonly' : '' ?> value="<?= e($editRow['type_code'] ?? '') ?>" placeholder="Auto-generated if blank">
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="requires_prescription" id="reqRx" value="1" <?= !empty($editRow['requires_prescription']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="reqRx">Show Optical Prescription Fields</label>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Order Type' ?></button>
                    <?php if ($editRow): ?><a href="order_types.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Configured Order Types</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Type Name</th><th>Code</th><th>Prescription</th><th>Origin</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['type_name']) ?></td>
                            <td><code><?= e($r['type_code']) ?></code></td>
                            <td><?= $r['requires_prescription'] ? '<span class="badge bg-info-subtle text-info">Yes</span>' : 'No' ?></td>
                            <td><?= $r['is_system'] ? '<span class="badge bg-primary-subtle text-primary">Core</span>' : 'Custom' ?></td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
