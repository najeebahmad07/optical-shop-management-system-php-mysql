<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['method_name'] ?? '');
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_]+/', '_', trim($_POST['method_code'] ?? $name)));
    $bucket = in_array($_POST['report_bucket'] ?? '', ['cash', 'card', 'gpay', 'other'], true) ? $_POST['report_bucket'] : 'other';
    $sort = (int)($_POST['sort_order'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        set_flash('danger', 'Payment method name is required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE payment_methods SET method_name=?, report_bucket=?, sort_order=?, status=? WHERE id=?')
                    ->execute([$name, $bucket, $sort, $status, $id]);
                log_activity('master', 'update', "Updated payment method: {$name}", 'payment_method', $id);
                set_flash('success', 'Payment method updated.');
            } else {
                $pdo->prepare('INSERT INTO payment_methods (method_name, method_code, report_bucket, sort_order, status) VALUES (?,?,?,?,?)')
                    ->execute([$name, $code, $bucket, $sort, $status]);
                log_activity('master', 'create', "Created payment method: {$name}", 'payment_method', (int)$pdo->lastInsertId());
                set_flash('success', 'Payment method created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Payment method code already exists.');
        }
    }
    redirect('modules/master/payment_methods.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM payment_methods WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM payment_methods ORDER BY sort_order, method_name')->fetchAll();
$pageTitle = 'Payment Method Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Payment Method Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Payment Method Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Payment Method' : 'Add Payment Method' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Method Name *</label><input type="text" name="method_name" class="form-control" required value="<?= e($editRow['method_name'] ?? '') ?>"></div>
                <?php if (!$editRow): ?>
                <div class="mb-2"><label class="form-label">Method Code</label><input type="text" name="method_code" class="form-control" placeholder="Auto-generated if blank"></div>
                <?php endif; ?>
                <div class="mb-2">
                    <label class="form-label">Report Column Bucket</label>
                    <select name="report_bucket" class="form-select">
                        <?php foreach (['cash' => 'Cash', 'card' => 'Card', 'gpay' => 'GPay', 'other' => 'Other'] as $k => $v): ?>
                            <option value="<?= e($k) ?>" <?= ($editRow['report_bucket'] ?? 'other') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-control" value="<?= (int)($editRow['sort_order'] ?? 0) ?>"></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Method' ?></button>
                    <?php if ($editRow): ?><a href="payment_methods.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Configured Payment Methods</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Method</th><th>Code</th><th>Report Bucket</th><th>Order</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['method_name']) ?></td>
                            <td><code><?= e($r['method_code']) ?></code></td>
                            <td><?= e(strtoupper($r['report_bucket'])) ?></td>
                            <td><?= (int)$r['sort_order'] ?></td>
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
