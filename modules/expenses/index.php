<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('expenses.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) require_permission('expenses.edit');
    else require_permission('expenses.create');

    $date = $_POST['expense_date'] ?? date('Y-m-d');
    $catId = (int)($_POST['category_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $amount = max(0, round((float)($_POST['amount'] ?? 0), 2));
    $pmId = (int)($_POST['payment_method_id'] ?? 0);
    $branchId = $branchScope ?: (int)($_POST['branch_id'] ?? 1);
    $paidBy = trim($_POST['paid_by'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($catId <= 0 || $desc === '' || $amount <= 0 || $pmId <= 0) {
        set_flash('danger', 'Category, description, valid amount, and payment method are required.');
        redirect('modules/expenses/index.php');
    }

    $attachmentPath = null;
    if (!empty($_FILES['attachment']['name'])) {
        $up = handle_secure_upload($_FILES['attachment'], 'expenses', [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'
        ], 2097152);
        if (!$up['ok']) {
            set_flash('danger', $up['error']);
            redirect('modules/expenses/index.php');
        }
        $attachmentPath = $up['path'];
    }

    if ($id > 0) {
        $sql = 'UPDATE expenses SET expense_date=?, category_id=?, description=?, amount=?, payment_method_id=?, branch_id=?, paid_by=?, notes=?' . ($attachmentPath ? ', attachment_path=?' : '') . ' WHERE id=?';
        $args = [$date, $catId, $desc, $amount, $pmId, $branchId, $paidBy, $notes];
        if ($attachmentPath) $args[] = $attachmentPath;
        $args[] = $id;
        $pdo->prepare($sql)->execute($args);
        log_activity('expenses', 'update', "Updated expense ID {$id}", 'expense', $id);
        set_flash('success', 'Expense updated.');
    } else {
        $expNum = generate_sequence_number('expenses', 'expense_number', 'EXP-');
        $pdo->prepare('INSERT INTO expenses (expense_number, expense_date, category_id, description, amount, payment_method_id, branch_id, paid_by, notes, attachment_path, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$expNum, $date, $catId, $desc, $amount, $pmId, $branchId, $paidBy, $notes, $attachmentPath, current_user()['id'] ?? null]);
        log_activity('expenses', 'create', "Recorded expense {$expNum} ({$amount})", 'expense', (int)$pdo->lastInsertId());
        set_flash('success', "Expense {$expNum} recorded.");
    }
    redirect('modules/expenses/index.php');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);

$where = ['e.expense_date BETWEEN ? AND ?'];
$params = [$from, $to];
if ($branchId > 0) { $where[] = 'e.branch_id = ?'; $params[] = $branchId; }

$stmt = $pdo->prepare(
    'SELECT e.*, ec.category_name, pm.method_name, b.branch_name
     FROM expenses e
     INNER JOIN expense_categories ec ON ec.id = e.category_id
     INNER JOIN payment_methods pm ON pm.id = e.payment_method_id
     INNER JOIN branches b ON b.id = e.branch_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY e.expense_date DESC, e.id DESC'
);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$totalExp = array_sum(array_column($expenses, 'amount'));
$cats = $pdo->query("SELECT id, category_name FROM expense_categories WHERE status='active' ORDER BY category_name")->fetchAll();
$pms = $pdo->query("SELECT id, method_name FROM payment_methods WHERE status='active' ORDER BY sort_order")->fetchAll();
$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();

$pageTitle = 'Expense Management';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Expenses']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Expense Management</h1>
    <div class="badge bg-danger-subtle text-danger px-3 py-2 fs-6">Period Total: <?= e(format_money($totalExp)) ?></div>
</div>

<div class="row g-3">
    <?php if (has_permission('expenses.create')): ?>
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3">Record Expense</h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Date *</label><input type="date" name="expense_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6"><label class="form-label">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Category *</label>
                    <select name="category_id" class="form-select form-select-sm" required>
                        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label">Description *</label><input type="text" name="description" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method_id" class="form-select form-select-sm" required>
                            <?php foreach ($pms as $pm): ?><option value="<?= (int)$pm['id'] ?>"><?= e($pm['method_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Branch</label>
                        <select name="branch_id" class="form-select form-select-sm">
                            <?php foreach ($branches as $b): if ($branchScope && (int)$b['id'] !== $branchScope) continue; ?><option value="<?= (int)$b['id'] ?>"><?= e($b['branch_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2"><label class="form-label">Paid By</label><input type="text" name="paid_by" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="mb-3"><label class="form-label">Receipt Attachment (Optional, JPG/PNG/PDF)</label><input type="file" name="attachment" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Save Expense</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= has_permission('expenses.create') ? 'col-lg-8' : 'col-12' ?>">
        <div class="vd-card">
            <div class="vd-card-header flex-wrap">
                <h2 class="vd-card-title">Expenses</h2>
                <form method="get" class="d-flex gap-2">
                    <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
                    <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table vd-table table-sm">
                    <thead><tr><th>Exp #</th><th>Date</th><th>Category</th><th>Description</th><th>Method</th><th>Branch</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($expenses as $ex): ?>
                        <tr>
                            <td><code><?= e($ex['expense_number']) ?></code></td>
                            <td><?= e(format_date($ex['expense_date'])) ?></td>
                            <td><?= e($ex['category_name']) ?></td>
                            <td><?= e($ex['description']) ?></td>
                            <td><?= e($ex['method_name']) ?></td>
                            <td><?= e($ex['branch_name']) ?></td>
                            <td class="text-end fw-medium text-danger"><?= e(format_money($ex['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$expenses): ?><tr><td colspan="7" class="text-center text-muted py-4">No expenses recorded in this period.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
