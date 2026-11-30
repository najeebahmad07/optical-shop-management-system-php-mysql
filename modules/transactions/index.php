<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('payments.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'reverse') {
        require_permission('payments.reverse');
        $pid = (int)($_POST['payment_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Authorized reversal');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ? AND status = 'completed' FOR UPDATE");
            $stmt->execute([$pid]);
            $orig = $stmt->fetch();
            if (!$orig) {
                throw new RuntimeException('Transaction not found or already reversed.');
            }
            $pdo->prepare("UPDATE payments SET is_reversed = 1, status = 'reversed' WHERE id = ?")->execute([$pid]);
            $revNum = generate_sequence_number('payments', 'payment_number', 'REV-');
            $pdo->prepare(
                "INSERT INTO payments (payment_number, order_id, customer_id, branch_id, payment_date, payment_stage, payment_method_id, amount, received_by, parent_payment_id, status, notes)
                 VALUES (?, ?, ?, ?, CURDATE(), 'reversal', ?, ?, ?, ?, 'void', ?)"
            )->execute([
                $revNum, $orig['order_id'], $orig['customer_id'], $orig['branch_id'],
                $orig['payment_method_id'], -$orig['amount'], current_user()['id'] ?? null, $pid, $reason
            ]);
            $pdo->commit();
            log_activity('payments', 'reverse', "Reversed transaction {$orig['payment_number']}: {$reason}", 'payment', $pid);
            set_flash('warning', "Transaction {$orig['payment_number']} reversed via {$revNum}.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
        redirect('modules/transactions/index.php');
    }
}

$tab = $_GET['tab'] ?? 'all'; // all, advance, pending, partial, completed, reversed
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$q = trim($_GET['q'] ?? '');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);

$paymentMethods = $pdo->query("SELECT id, method_name FROM payment_methods WHERE status='active' ORDER BY sort_order, method_name")->fetchAll();
$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();

// For 'pending' and 'partial' tabs, query orders with outstanding balance or partial status
$orderRows = [];
$paymentRows = [];

if (in_array($tab, ['pending', 'partial'], true)) {
    $where = ["o.order_status <> 'cancelled'"];
    $params = [];
    if ($branchId > 0) { $where[] = 'o.branch_id = ?'; $params[] = $branchId; }
    if ($q !== '') {
        $where[] = '(o.order_number LIKE ? OR c.customer_name LIKE ? OR c.mobile_number LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    $having = $tab === 'partial'
        ? "HAVING total_paid > 0 AND balance > 0.01"
        : "HAVING balance > 0.01";

    $sql = "SELECT o.id AS order_id, o.order_number, o.order_date, o.total_amount, o.adjustment_amount, o.order_status, o.delivery_status,
            c.id AS customer_id, c.customer_name, c.mobile_number, ot.type_name, b.branch_name,
            COALESCE(SUM(CASE WHEN p.status='completed' THEN p.amount ELSE 0 END), 0) AS total_paid,
            (o.total_amount - o.adjustment_amount - COALESCE(SUM(CASE WHEN p.status='completed' THEN p.amount ELSE 0 END), 0)) AS balance
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            INNER JOIN order_types ot ON ot.id = o.order_type_id
            INNER JOIN branches b ON b.id = o.branch_id
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY o.id
            {$having}
            ORDER BY o.order_date DESC, o.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orderRows = $stmt->fetchAll();
} else {
    $where = ['p.payment_date BETWEEN ? AND ?'];
    $params = [$from, $to];
    if ($branchId > 0) { $where[] = 'p.branch_id = ?'; $params[] = $branchId; }
    if ($q !== '') {
        $where[] = '(p.payment_number LIKE ? OR o.order_number LIKE ? OR c.customer_name LIKE ? OR c.mobile_number LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($tab === 'advance') {
        $where[] = "p.status = 'completed' AND p.payment_stage IN ('first_advance','secondary_advance','additional_advance')";
    } elseif ($tab === 'completed') {
        $where[] = "p.status = 'completed'";
    } elseif ($tab === 'reversed') {
        $where[] = "p.status IN ('reversed','void')";
    }

    $sql = "SELECT p.*, o.order_number, o.total_amount, o.order_status, c.customer_name, c.mobile_number, pm.method_name, b.branch_name, u.full_name AS received_by_name
            FROM payments p
            INNER JOIN orders o ON o.id = p.order_id
            INNER JOIN customers c ON c.id = p.customer_id
            INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
            INNER JOIN branches b ON b.id = p.branch_id
            LEFT JOIN users u ON u.id = p.received_by
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.payment_date DESC, p.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $paymentRows = $stmt->fetchAll();
}

$pageTitle = 'Transactions';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Transactions']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Transactions</h1>
    <div class="btn-group btn-group-sm flex-wrap">
        <?php
        $tabs = [
            'all' => 'All',
            'advance' => 'Advance',
            'pending' => 'Pending',
            'partial' => 'Partial',
            'completed' => 'Completed',
            'reversed' => 'Reversed',
        ];
        foreach ($tabs as $k => $lbl): ?>
            <a href="?tab=<?= e($k) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&q=<?= e(urlencode($q)) ?>" class="btn <?= $tab === $k ? 'btn-primary' : 'btn-outline-primary' ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="vd-card p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="col-md-3"><label class="form-label">Search</label><input type="text" name="q" class="form-control form-control-sm" placeholder="Receipt #, Order #, Customer" value="<?= e($q) ?>"></div>
        <?php if (!in_array($tab, ['pending', 'partial'], true)): ?>
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php endif; ?>
        <?php if (!$branchScope): ?>
        <div class="col-md-3">
            <label class="form-label">Branch</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">All Branches</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Filter</button></div>
    </form>
</div>

<?php if (in_array($tab, ['pending', 'partial'], true)): ?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title"><?= $tab === 'partial' ? 'Partial Payment Orders' : 'Pending Balance Orders' ?> (<?= count($orderRows) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Order #</th><th>Date</th><th>Customer</th><th>Type</th><th class="text-end">Order Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($orderRows as $r): ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['order_id'])) ?>" data-vd-modal="Order <?= e($r['order_number']) ?>" class="fw-medium text-decoration-none"><?= e($r['order_number']) ?></a></td>
                    <td><?= e(format_date($r['order_date'])) ?></td>
                    <td><?= e($r['customer_name']) ?> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                    <td><?= e($r['type_name']) ?></td>
                    <td class="text-end"><?= e(format_money($r['total_amount'])) ?></td>
                    <td class="text-end text-success"><?= e(format_money($r['total_paid'])) ?></td>
                    <td class="text-end text-danger fw-semibold"><?= e(format_money($r['balance'])) ?></td>
                    <td><?= order_status_badge($r['order_status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['order_id'])) ?>" data-vd-modal="Order Details — <?= e($r['order_number']) ?>" class="btn btn-outline-secondary btn-sm" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (has_permission('payments.create')): ?>
                        <button type="button" class="btn btn-primary btn-sm btn-record-pay"
                                data-order-id="<?= (int)$r['order_id'] ?>"
                                data-order-num="<?= e($r['order_number']) ?>"
                                data-customer="<?= e($r['customer_name']) ?>"
                                data-balance="<?= e((string)round((float)$r['balance'], 2)) ?>"
                                data-has-paid="<?= (float)$r['total_paid'] > 0 ? '1' : '0' ?>">
                            <i class="bi bi-cash me-1"></i>Pay
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orderRows): ?><tr><td colspan="9" class="text-center text-muted py-4">No matching orders found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Transactions (<?= count($paymentRows) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Receipt #</th><th>Date</th><th>Order #</th><th>Customer</th><th>Stage</th><th>Method</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($paymentRows as $p): ?>
                <tr>
                    <td><code><?= e($p['payment_number']) ?></code></td>
                    <td><?= e(format_date($p['payment_date'])) ?></td>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$p['order_id'])) ?>" data-vd-modal="Order <?= e($p['order_number']) ?>" class="text-decoration-none fw-medium"><?= e($p['order_number']) ?></a></td>
                    <td><?= e($p['customer_name']) ?> <?= render_whatsapp_link($p['mobile_number']) ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', $p['payment_stage']))) ?></td>
                    <td><?= e($p['method_name']) ?></td>
                    <td class="text-end fw-medium"><?= e(format_money($p['amount'])) ?></td>
                    <td><span class="badge rounded-pill <?= $p['status'] === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$p['order_id'])) ?>" data-vd-modal="Order & Payment — <?= e($p['order_number']) ?>" class="btn btn-outline-secondary btn-sm" title="View"><i class="bi bi-eye"></i></a>
                        <a href="<?= e(app_url('modules/print/payment_receipt.php?id=' . (int)$p['id'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Print Receipt"><i class="bi bi-printer"></i></a>
                        <?php if (has_permission('payments.reverse') && $p['status'] === 'completed'): ?>
                        <form method="post" class="d-inline" data-vd-confirm="Reverse transaction <?= e($p['payment_number']) ?> (<?= e(format_money($p['amount'])) ?>)? This creates an audit reversal entry.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reverse">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Reverse"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$paymentRows): ?><tr><td colspan="9" class="text-center text-muted py-4">No transactions found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Record Payment Modal -->
<div class="modal fade" id="recordPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title vd-card-title">Record Payment — <span id="pmOrderNum"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="<?= e(app_url('modules/payments/record.php')) ?>">
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" id="pmOrderId">
                    <input type="hidden" name="idempotency_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <div class="mb-2 text-muted" style="font-size:12.5px;">Customer: <strong id="pmCustomer"></strong> · Balance: <strong class="text-danger" id="pmBalLbl"></strong></div>
                    <div class="mb-2">
                        <label class="form-label">Payment Stage</label>
                        <select name="payment_stage" id="pmStage" class="form-select form-select-sm" required>
                            <option value="first_advance">First Advance</option>
                            <option value="secondary_advance">Secondary Advance</option>
                            <option value="additional_advance">Additional Advance</option>
                            <option value="balance_payment">Final Balance Payment</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label">Date</label><input type="date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-6"><label class="form-label">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" id="pmAmount" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method_id" class="form-select form-select-sm" required>
                            <?php foreach ($paymentMethods as $pm): ?><option value="<?= (int)$pm['id'] ?>"><?= e($pm['method_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label">Transaction Ref</label><input type="text" name="transaction_ref" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('recordPayModal');
    if (!modalEl) return;
    document.querySelectorAll('.btn-record-pay').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('pmOrderId').value = this.dataset.orderId;
            document.getElementById('pmOrderNum').textContent = this.dataset.orderNum;
            document.getElementById('pmCustomer').textContent = this.dataset.customer;
            document.getElementById('pmBalLbl').textContent = this.dataset.balance;
            document.getElementById('pmAmount').value = this.dataset.balance;
            document.getElementById('pmAmount').max = this.dataset.balance;
            document.getElementById('pmStage').value = this.dataset.hasPaid === '1' ? 'secondary_advance' : 'first_advance';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
