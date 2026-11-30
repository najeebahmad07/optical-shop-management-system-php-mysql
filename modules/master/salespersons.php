<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['employee_name'] ?? '');
    $code = strtoupper(trim($_POST['employee_code'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    $joining = !empty($_POST['joining_date']) ? $_POST['joining_date'] : null;
    $comm = (float)($_POST['commission_percent'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '' || $code === '') {
        set_flash('danger', 'Employee name and code are required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE salespersons SET employee_name=?, employee_code=?, phone=?, branch_id=?, joining_date=?, commission_percent=?, status=? WHERE id=?')
                    ->execute([$name, $code, $phone, $branchId, $joining, $comm, $status, $id]);
                log_activity('master', 'update', "Updated salesperson: {$name}", 'salesperson', $id);
                set_flash('success', 'Salesperson updated.');
            } else {
                $pdo->prepare('INSERT INTO salespersons (employee_name, employee_code, phone, branch_id, joining_date, commission_percent, status) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name, $code, $phone, $branchId, $joining, $comm, $status]);
                log_activity('master', 'create', "Created salesperson: {$name}", 'salesperson', (int)$pdo->lastInsertId());
                set_flash('success', 'Salesperson created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Employee code already exists.');
        }
    }
    redirect('modules/master/salespersons.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM salespersons WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$rows = $pdo->query('SELECT s.*, b.branch_name FROM salespersons s LEFT JOIN branches b ON b.id = s.branch_id ORDER BY s.employee_name')->fetchAll();
$pageTitle = 'Salesperson Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Salesperson Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Salesperson Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Salesperson' : 'Add Salesperson' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Employee Name *</label><input type="text" name="employee_name" class="form-control" required value="<?= e($editRow['employee_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Employee Code *</label><input type="text" name="employee_code" class="form-control" required value="<?= e($editRow['employee_code'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($editRow['phone'] ?? '') ?>"></div>
                <div class="mb-2">
                    <label class="form-label">Assigned Branch</label>
                    <select name="branch_id" class="form-select">
                        <option value="">-- Select Branch --</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (int)($editRow['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Joining Date</label><input type="date" name="joining_date" class="form-control" value="<?= e($editRow['joining_date'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Commission (%)</label><input type="number" step="0.01" min="0" max="100" name="commission_percent" class="form-control" value="<?= e((string)($editRow['commission_percent'] ?? '0.00')) ?>"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Salesperson' ?></button>
                    <?php if ($editRow): ?><a href="salespersons.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">All Salespersons (<?= count($rows) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Branch</th><th>Comm. %</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><code><?= e($r['employee_code']) ?></code></td>
                            <td class="fw-medium"><?= e($r['employee_name']) ?></td>
                            <td><?= e($r['phone'] ?: '—') ?></td>
                            <td><?= e($r['branch_name'] ?: '—') ?></td>
                            <td><?= e((string)$r['commission_percent']) ?>%</td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No salespersons found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
