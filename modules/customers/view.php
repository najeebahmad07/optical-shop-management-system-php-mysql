<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('customers.view');

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT c.*, b.branch_name FROM customers c LEFT JOIN branches b ON b.id = c.branch_id WHERE c.id = ?');
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) {
    set_flash('danger', 'Customer not found.');
    redirect('modules/customers/index.php');
}

if (is_post()) {
    verify_csrf();
    $noteText = trim($_POST['note'] ?? '');
    $noteType = $_POST['note_type'] ?? 'general';
    $channel = $_POST['channel'] ?? 'internal';
    $followUp = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
    if ($noteText !== '') {
        $pdo->prepare('INSERT INTO customer_notes (customer_id, note_type, channel, note, follow_up_date, created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$id, $noteType, $channel, $noteText, $followUp, current_user()['id'] ?? null]);
        set_flash('success', 'Customer note added.');
    }
    redirect('modules/customers/view.php?id=' . $id);
}

$ordersStmt = $pdo->prepare(
    "SELECT o.*, ot.type_name, b.branch_name,
            (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id = o.id AND p.status='completed') AS total_paid
     FROM orders o
     INNER JOIN order_types ot ON ot.id = o.order_type_id
     INNER JOIN branches b ON b.id = o.branch_id
     WHERE o.customer_id = ?
     ORDER BY o.order_date DESC, o.id DESC"
);
$ordersStmt->execute([$id]);
$orders = $ordersStmt->fetchAll();

$paymentsStmt = $pdo->prepare(
    "SELECT p.*, o.order_number, pm.method_name, u.full_name AS received_by_name
     FROM payments p
     INNER JOIN orders o ON o.id = p.order_id
     INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
     LEFT JOIN users u ON u.id = p.received_by
     WHERE p.customer_id = ?
     ORDER BY p.payment_date DESC, p.id DESC"
);
$paymentsStmt->execute([$id]);
$payments = $paymentsStmt->fetchAll();

$notesStmt = $pdo->prepare('SELECT cn.*, u.full_name FROM customer_notes cn LEFT JOIN users u ON u.id = cn.created_by WHERE cn.customer_id = ? ORDER BY cn.id DESC');
$notesStmt->execute([$id]);
$notes = $notesStmt->fetchAll();

$totalOrdered = 0;
$totalPaid = 0;
foreach ($orders as $o) {
    if ($o['order_status'] !== 'cancelled') {
        $totalOrdered += (float)$o['total_amount'] - (float)$o['adjustment_amount'];
        $totalPaid += (float)$o['total_paid'];
    }
}
$outstanding = round($totalOrdered - $totalPaid, 2);

$pageTitle = 'Customer: ' . $customer['customer_name'];
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Customers', 'url' => 'modules/customers/index.php'], ['label' => $customer['customer_name']]]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="vd-page-title d-flex align-items-center gap-2">
            <?= e($customer['customer_name']) ?>
            <?= render_whatsapp_link($customer['mobile_number'], "Hello {$customer['customer_name']}, greetings from VISION Plus Optics!", 'WhatsApp') ?>
        </h1>
        <small class="text-muted">Code: <code><?= e($customer['customer_code']) ?></code> · Mobile: <?= e($customer['mobile_number']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <?php if (has_permission('orders.create')): ?>
            <a href="<?= e(app_url('modules/orders/create.php?customer_id=' . $id)) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Order</a>
        <?php endif; ?>
        <a href="<?= e(app_url('modules/print/customer_statement.php?customer_id=' . $id)) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print Statement</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Orders</div><div class="vd-kpi-value"><?= count($orders) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Billed</div><div class="vd-kpi-value"><?= e(format_money($totalOrdered)) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Paid</div><div class="vd-kpi-value text-success"><?= e(format_money($totalPaid)) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Outstanding Balance</div><div class="vd-kpi-value <?= $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($outstanding)) ?></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="vd-card mb-3">
            <div class="vd-card-header"><h2 class="vd-card-title">Order History</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Order ID</th><th>Date</th><th>Type</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <?php $bal = round((float)$o['total_amount'] - (float)$o['adjustment_amount'] - (float)$o['total_paid'], 2); ?>
                        <tr>
                            <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$o['id'])) ?>" class="fw-medium text-decoration-none"><?= e($o['order_number']) ?></a></td>
                            <td><?= e(format_date($o['order_date'])) ?></td>
                            <td><?= e($o['type_name']) ?></td>
                            <td class="text-end"><?= e(format_money($o['total_amount'])) ?></td>
                            <td class="text-end text-success"><?= e(format_money($o['total_paid'])) ?></td>
                            <td class="text-end <?= $bal > 0 ? 'text-danger fw-medium' : '' ?>"><?= e(format_money($bal)) ?></td>
                            <td><?= order_status_badge($o['order_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?><tr><td colspan="7" class="text-center text-muted py-3">No orders yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Payment Ledger</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Receipt #</th><th>Date</th><th>Order #</th><th>Stage</th><th>Method</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><code><?= e($p['payment_number']) ?></code></td>
                            <td><?= e(format_date($p['payment_date'])) ?></td>
                            <td><?= e($p['order_number']) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $p['payment_stage']))) ?></td>
                            <td><?= e($p['method_name']) ?></td>
                            <td class="text-end fw-medium"><?= e(format_money($p['amount'])) ?></td>
                            <td><span class="badge rounded-pill <?= $p['status'] === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments): ?><tr><td colspan="7" class="text-center text-muted py-3">No payments recorded.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="vd-card p-3 mb-3">
            <h2 class="vd-card-title mb-2">Customer Details</h2>
            <table class="table table-sm vd-table">
                <tr><th>Phone</th><td><?= e($customer['mobile_number']) ?></td></tr>
                <tr><th>Alt Phone</th><td><?= e($customer['alternate_phone'] ?: '—') ?></td></tr>
                <tr><th>Email</th><td><?= e($customer['email'] ?: '—') ?></td></tr>
                <tr><th>DOB</th><td><?= e(format_date($customer['date_of_birth'])) ?></td></tr>
                <tr><th>Address</th><td><?= e($customer['address'] ?: '—') ?></td></tr>
                <tr><th>Notes</th><td><?= e($customer['notes'] ?: '—') ?></td></tr>
            </table>
        </div>

        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-2">Communication & Follow-up Notes</h2>
            <form method="post" class="mb-3">
                <?= csrf_field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <select name="note_type" class="form-select form-select-sm">
                            <option value="general">General</option>
                            <option value="follow_up">Follow-up</option>
                            <option value="payment_reminder">Payment Reminder</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="channel" class="form-select form-select-sm">
                            <option value="internal">Internal</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="phone">Phone</option>
                        </select>
                    </div>
                </div>
                <textarea name="note" class="form-control form-control-sm mb-2" rows="2" placeholder="Add note..." required></textarea>
                <div class="d-flex gap-2">
                    <input type="date" name="follow_up_date" class="form-control form-control-sm" title="Optional follow-up date">
                    <button type="submit" class="btn btn-primary btn-sm text-nowrap">Add Note</button>
                </div>
            </form>
            <?php foreach ($notes as $n): ?>
                <div class="border-top pt-2 mt-2">
                    <div class="d-flex justify-content-between"><small class="fw-medium"><?= e(ucwords(str_replace('_', ' ', $n['note_type']))) ?></small><small class="text-muted"><?= e(format_datetime($n['created_at'])) ?></small></div>
                    <div style="font-size:12.5px;"><?= e($n['note']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
