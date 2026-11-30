<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('customers.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        if ($id > 0) {
            require_permission('customers.edit');
        } else {
            require_permission('customers.create');
        }

        $name = trim($_POST['customer_name'] ?? '');
        $mobile = trim($_POST['mobile_number'] ?? '');
        $alt = trim($_POST['alternate_phone'] ?? '');
        $email = trim($_POST['email'] ?? '') ?: null;
        $address = trim($_POST['address'] ?? '');
        $dob = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $gender = in_array($_POST['gender'] ?? '', ['male', 'female', 'other', ''], true) ? $_POST['gender'] : '';
        $branchId = $branchScope ?: (!empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null);
        $notes = trim($_POST['notes'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'archived' ? 'archived' : 'active';

        if ($name === '' || $mobile === '') {
            set_flash('danger', 'Customer name and mobile number are required.');
        } else {
            if ($id > 0) {
                $pdo->prepare('UPDATE customers SET customer_name=?, mobile_number=?, alternate_phone=?, email=?, address=?, date_of_birth=?, gender=?, branch_id=?, notes=?, status=? WHERE id=?')
                    ->execute([$name, $mobile, $alt, $email, $address, $dob, $gender, $branchId, $notes, $status, $id]);
                log_activity('customers', 'update', "Updated customer: {$name}", 'customer', $id);
                set_flash('success', 'Customer updated successfully.');
            } else {
                $code = generate_sequence_number('customers', 'customer_code', 'CUST-');
                $pdo->prepare('INSERT INTO customers (customer_code, customer_name, mobile_number, alternate_phone, email, address, date_of_birth, gender, branch_id, notes, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$code, $name, $mobile, $alt, $email, $address, $dob, $gender, $branchId, $notes, $status, current_user()['id'] ?? null]);
                $newId = (int)$pdo->lastInsertId();
                log_activity('customers', 'create', "Created customer: {$name} ({$code})", 'customer', $newId);
                set_flash('success', "Customer {$name} ({$code}) created.");
            }
        }
        redirect('modules/customers/index.php');
    }

    if ($action === 'archive' && $id > 0) {
        require_permission('customers.archive');
        $pdo->prepare("UPDATE customers SET status = 'archived' WHERE id = ?")->execute([$id]);
        log_activity('customers', 'archive', "Archived customer ID {$id}", 'customer', $id);
        set_flash('success', 'Customer archived safely.');
        redirect('modules/customers/index.php');
    }
}

$editRow = null;
if (isset($_GET['edit']) && has_permission('customers.edit')) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'active';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($statusFilter !== 'all') {
    $where[] = 'c.status = ?';
    $params[] = $statusFilter;
}
if ($branchScope) {
    $where[] = '(c.branch_id = ? OR c.branch_id IS NULL)';
    $params[] = $branchScope;
}
if ($q !== '') {
    $where[] = '(c.customer_name LIKE ? OR c.mobile_number LIKE ? OR c.alternate_phone LIKE ? OR c.customer_code LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM customers c WHERE ' . implode(' AND ', $where));
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), 20, $page);

$sql = "SELECT c.*, b.branch_name,
        (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.order_status <> 'cancelled') AS order_count,
        (SELECT COALESCE(SUM(o.total_amount - o.adjustment_amount), 0) FROM orders o WHERE o.customer_id = c.id AND o.order_status <> 'cancelled')
        - (SELECT COALESCE(SUM(p.amount), 0) FROM payments p INNER JOIN orders o2 ON o2.id = p.order_id WHERE p.customer_id = c.id AND p.status = 'completed' AND o2.order_status <> 'cancelled') AS outstanding_balance
        FROM customers c
        LEFT JOIN branches b ON b.id = c.branch_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.id DESC
        LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Customers';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Customers']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Customer Master</h1>
</div>

<div class="row g-3">
    <?php if (has_permission('customers.create') || ($editRow && has_permission('customers.edit'))): ?>
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Customer' : 'Add Customer' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Customer Name *</label><input type="text" name="customer_name" class="form-control" required value="<?= e($editRow['customer_name'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Mobile Number *</label><input type="text" name="mobile_number" class="form-control" required value="<?= e($editRow['mobile_number'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Alternate Phone</label><input type="text" name="alternate_phone" class="form-control" value="<?= e($editRow['alternate_phone'] ?? '') ?>"></div>
                </div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($editRow['email'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="<?= e($editRow['date_of_birth'] ?? '') ?>"></div>
                    <div class="col-6">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">-- Optional --</option>
                            <option value="male" <?= ($editRow['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= ($editRow['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= ($editRow['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>
                <?php if (!$branchScope): ?>
                <div class="mb-2">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="form-select">
                        <option value="">-- Select Branch --</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (int)($editRow['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($editRow['address'] ?? '') ?></textarea></div>
                <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($editRow['notes'] ?? '') ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="archived" <?= ($editRow['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update Customer' : 'Save Customer' ?></button>
                    <?php if ($editRow): ?><a href="index.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= (has_permission('customers.create') || ($editRow && has_permission('customers.edit'))) ? 'col-lg-8' : 'col-12' ?>">
        <div class="vd-card">
            <div class="vd-card-header flex-wrap">
                <h2 class="vd-card-title">Customers (<?= $pg['total_rows'] ?>)</h2>
                <form method="get" class="d-flex gap-2 flex-wrap">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, mobile, ID..." value="<?= e($q) ?>">
                    <select name="status" class="form-select form-select-sm" style="width:auto;">
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Archived</option>
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>ID</th><th>Customer</th><th>Mobile</th><th>Orders</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $c): ?>
                        <?php $bal = (float)$c['outstanding_balance']; ?>
                        <tr>
                            <td><code><?= e($c['customer_code']) ?></code></td>
                            <td>
                                <a href="view.php?id=<?= (int)$c['id'] ?>" class="fw-medium text-decoration-none"><?= e($c['customer_name']) ?></a>
                                <?= render_whatsapp_link($c['mobile_number'], "Hello {$c['customer_name']}, greetings from VISION Plus Optics!") ?>
                                <?php if ($c['branch_name']): ?><div><small class="text-muted"><?= e($c['branch_name']) ?></small></div><?php endif; ?>
                            </td>
                            <td><?= e($c['mobile_number']) ?></td>
                            <td><?= (int)$c['order_count'] ?></td>
                            <td class="text-end <?= $bal > 0 ? 'text-danger fw-medium' : 'text-success' ?>"><?= e(format_money($bal)) ?></td>
                            <td><span class="badge rounded-pill <?= $c['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($c['status'])) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="view.php?id=<?= (int)$c['id'] ?>" data-vd-modal="Customer — <?= e($c['customer_name']) ?>" class="btn btn-outline-secondary btn-sm" title="View & Ledger"><i class="bi bi-eye"></i></a>
                                <?php if (has_permission('customers.edit')): ?>
                                    <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline-primary btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                <?php endif; ?>
                                <?php if (has_permission('customers.archive') && $c['status'] === 'active'): ?>
                                    <form method="post" class="d-inline" data-vd-confirm="Archive customer <?= e($c['customer_name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="archive">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Archive"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$customers): ?><tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Page <?= $pg['current_page'] ?> of <?= $pg['total_pages'] ?></small>
                <?= render_pagination($pg, $_GET) ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
