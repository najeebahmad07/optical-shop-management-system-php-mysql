<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['category_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        set_flash('danger', 'Category name is required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE expense_categories SET category_name=?, description=?, status=? WHERE id=?')->execute([$name, $desc, $status, $id]);
                log_activity('master', 'update', "Updated expense category: {$name}", 'expense_category', $id);
                set_flash('success', 'Expense category updated.');
            } else {
                $pdo->prepare('INSERT INTO expense_categories (category_name, description, status) VALUES (?,?,?)')->execute([$name, $desc, $status]);
                log_activity('master', 'create', "Created expense category: {$name}", 'expense_category', (int)$pdo->lastInsertId());
                set_flash('success', 'Expense category created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Category already exists.');
        }
    }
    redirect('modules/master/expense_categories.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM expense_categories WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM expense_categories ORDER BY category_name')->fetchAll();
$pageTitle = 'Expense Category Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Expense Category Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Expense Category Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Category' : 'Add Category' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Category Name *</label><input type="text" name="category_name" class="form-control" required value="<?= e($editRow['category_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Description</label><input type="text" name="description" class="form-control" value="<?= e($editRow['description'] ?? '') ?>"></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Category' ?></button>
                    <?php if ($editRow): ?><a href="expense_categories.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">All Expense Categories (<?= count($rows) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Category</th><th>Description</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['category_name']) ?></td>
                            <td><?= e($r['description'] ?: '—') ?></td>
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
