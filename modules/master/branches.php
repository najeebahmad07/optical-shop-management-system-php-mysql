<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['branch_name'] ?? '');
    $code = strtoupper(trim($_POST['branch_code'] ?? ''));
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['contact_number'] ?? '');
    $manager = trim($_POST['manager_name'] ?? '');
    $target = (float)($_POST['monthly_target'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '' || $code === '') {
        set_flash('danger', 'Branch name and code are required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE branches SET branch_name=?, branch_code=?, address=?, contact_number=?, manager_name=?, monthly_target=?, status=? WHERE id=?')
                    ->execute([$name, $code, $address, $phone, $manager, $target, $status, $id]);
                log_activity('master', 'update', "Updated branch: {$name}", 'branch', $id);
                set_flash('success', 'Branch updated.');
            } else {
                $pdo->prepare('INSERT INTO branches (branch_name, branch_code, address, contact_number, manager_name, monthly_target, status) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name, $code, $address, $phone, $manager, $target, $status]);
                log_activity('master', 'create', "Created branch: {$name}", 'branch', (int)$pdo->lastInsertId());
                set_flash('success', 'Branch created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Branch code already exists.');
        }
    }
    redirect('modules/master/branches.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM branches WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll();
$pageTitle = 'Branch Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Branch Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Branch Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Branch' : 'Add Branch' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Branch Name *</label><input type="text" name="branch_name" class="form-control" required value="<?= e($editRow['branch_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Branch Code *</label><input type="text" name="branch_code" class="form-control" required value="<?= e($editRow['branch_code'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Contact Number</label><input type="text" name="contact_number" class="form-control" value="<?= e($editRow['contact_number'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Branch Manager</label><input type="text" name="manager_name" class="form-control" value="<?= e($editRow['manager_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Default Monthly Target</label><input type="number" step="0.01" min="0" name="monthly_target" class="form-control" value="<?= e((string)($editRow['monthly_target'] ?? '0.00')) ?>"></div>
                <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($editRow['address'] ?? '') ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Branch' ?></button>
                    <?php if ($editRow): ?><a href="branches.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">All Branches (<?= count($rows) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Code</th><th>Branch Name</th><th>Manager</th><th>Contact</th><th>Default Target</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><code><?= e($r['branch_code']) ?></code></td>
                            <td class="fw-medium"><?= e($r['branch_name']) ?></td>
                            <td><?= e($r['manager_name'] ?: '—') ?></td>
                            <td><?= e($r['contact_number'] ?: '—') ?></td>
                            <td><?= e(format_money($r['monthly_target'])) ?></td>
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
