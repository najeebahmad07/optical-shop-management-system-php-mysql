<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('orders.view');

$pdo = db();
$branchScope = user_branch_scope();

$q = trim($_GET['q'] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);
$orderTypeId = (int)($_GET['order_type_id'] ?? 0);
$status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(o.order_number LIKE ? OR c.customer_name LIKE ? OR c.mobile_number LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($from !== '') {
    $where[] = 'o.order_date >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 'o.order_date <= ?';
    $params[] = $to;
}
if ($branchId > 0) {
    $where[] = 'o.branch_id = ?';
    $params[] = $branchId;
}
if ($orderTypeId > 0) {
    $where[] = 'o.order_type_id = ?';
    $params[] = $orderTypeId;
}
if ($status !== '') {
    $where[] = 'o.order_status = ?';
    $params[] = $status;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM orders o INNER JOIN customers c ON c.id = o.customer_id WHERE ' . implode(' AND ', $where));
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), 20, $page);

$sql = "SELECT o.*, c.customer_name, c.mobile_number, ot.type_name, b.branch_name, s.employee_name AS salesperson_name,
        (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.order_id = o.id AND p.status = 'completed') AS total_paid
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
        INNER JOIN branches b ON b.id = o.branch_id
        LEFT JOIN salespersons s ON s.id = o.salesperson_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY o.order_date DESC, o.id DESC
        LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$orderTypes = $pdo->query("SELECT id, type_name FROM order_types WHERE status='active' ORDER BY type_name")->fetchAll();

$pageTitle = 'Orders';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Orders']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Order Management</h1>
    <?php if (has_permission('orders.create')): ?>
        <a href="create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create Order</a>
    <?php endif; ?>
</div>

<div class="vd-card p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Search</label><input type="text" name="q" class="form-control form-control-sm" placeholder="Order #, Customer, Phone" value="<?= e($q) ?>"></div>
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-2">
            <label class="form-label">Branch</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">All Branches</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <?php foreach (['new','confirmed','processing','ready_for_delivery','partially_delivered','delivered','cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-outline-primary btn-sm">Filter</button></div>
    </form>
</div>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table">
            <thead>
                <tr>
                    <th>Order ID</th><th>Date</th><th>Customer</th><th>Type</th><th>Branch</th><th>Salesperson</th>
                    <th class="text-end">Value</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <?php $bal = round((float)$o['total_amount'] - (float)$o['adjustment_amount'] - (float)$o['total_paid'], 2); ?>
                <tr>
                    <td><a href="view.php?id=<?= (int)$o['id'] ?>" class="fw-medium text-decoration-none"><?= e($o['order_number']) ?></a></td>
                    <td><?= e(format_date($o['order_date'])) ?></td>
                    <td>
                        <div class="fw-medium"><?= e($o['customer_name']) ?> <?= render_whatsapp_link($o['mobile_number']) ?></div>
                        <small class="text-muted"><?= e($o['mobile_number']) ?></small>
                    </td>
                    <td><?= e($o['type_name']) ?></td>
                    <td><?= e($o['branch_name']) ?></td>
                    <td><?= e($o['salesperson_name'] ?: '—') ?></td>
                    <td class="text-end"><?= e(format_money($o['total_amount'])) ?></td>
                    <td class="text-end text-success"><?= e(format_money($o['total_paid'])) ?></td>
                    <td class="text-end <?= $bal > 0 && $o['order_status'] !== 'cancelled' ? 'text-danger fw-medium' : '' ?>"><?= e(format_money($bal)) ?></td>
                    <td><?= order_status_badge($o['order_status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="view.php?id=<?= (int)$o['id'] ?>" data-vd-modal="Order Details — <?= e($o['order_number']) ?>" class="btn btn-outline-secondary btn-sm" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (has_permission('orders.edit') && $o['order_status'] !== 'cancelled'): ?>
                            <a href="edit.php?id=<?= (int)$o['id'] ?>" data-vd-modal="Edit Order — <?= e($o['order_number']) ?>" class="btn btn-outline-primary btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="11" class="text-center text-muted py-4">No orders found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
        <small class="text-muted">Total: <?= $pg['total_rows'] ?> orders</small>
        <?= render_pagination($pg, $_GET) ?>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
