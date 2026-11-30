<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('payments.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post() && ($_POST['action'] ?? '') === 'reverse') {
    verify_csrf();
    require_permission('payments.reverse');
    $pid = (int)($_POST['payment_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Authorized reversal');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ? AND status = 'completed' FOR UPDATE");
        $stmt->execute([$pid]);
        $orig = $stmt->fetch();
        if (!$orig) {
            throw new RuntimeException('Payment not found or already reversed.');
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
        log_activity('payments', 'reverse', "Reversed payment {$orig['payment_number']}: {$reason}", 'payment', $pid);
        set_flash('warning', "Payment {$orig['payment_number']} reversed via {$revNum}.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('danger', $e->getMessage());
    }
    redirect('modules/payments/index.php');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['p.payment_date BETWEEN ? AND ?'];
$params = [$from, $to];
if ($branchId > 0) {
    $where[] = 'p.branch_id = ?';
    $params[] = $branchId;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM payments p WHERE ' . implode(' AND ', $where));
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), 25, $page);

$sql = "SELECT p.*, o.order_number, c.customer_name, c.mobile_number, pm.method_name, b.branch_name, u.full_name AS received_by_name
        FROM payments p
        INNER JOIN orders o ON o.id = p.order_id
        INNER JOIN customers c ON c.id = p.customer_id
        INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
        INNER JOIN branches b ON b.id = p.branch_id
        LEFT JOIN users u ON u.id = p.received_by
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.payment_date DESC, p.id DESC
        LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Advance & Payments';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Advance & Payments']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Advance & Payment Ledger</h1>
</div>

<div class="vd-card p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-3">
            <label class="form-label">Branch</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">All Branches</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm">Filter</button></div>
    </form>
</div>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Receipt #</th><th>Date</th><th>Order #</th><th>Customer</th><th>Stage</th><th>Method</th><th>Branch</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><code><?= e($p['payment_number']) ?></code></td>
                    <td><?= e(format_date($p['payment_date'])) ?></td>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$p['order_id'])) ?>" class="text-decoration-none fw-medium"><?= e($p['order_number']) ?></a></td>
                    <td><?= e($p['customer_name']) ?> <?= render_whatsapp_link($p['mobile_number']) ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', $p['payment_stage']))) ?></td>
                    <td><?= e($p['method_name']) ?></td>
                    <td><?= e($p['branch_name']) ?></td>
                    <td class="text-end fw-medium"><?= e(format_money($p['amount'])) ?></td>
                    <td><span class="badge rounded-pill <?= $p['status'] === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(app_url('modules/print/payment_receipt.php?id=' . (int)$p['id'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i></a>
                        <?php if (has_permission('payments.reverse') && $p['status'] === 'completed'): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Reverse this payment? This creates an audit reversal entry.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reverse">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Reverse Payment"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="10" class="text-center text-muted py-4">No payments found in this period.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
        <small class="text-muted">Total: <?= $pg['total_rows'] ?> records</small>
        <?= render_pagination($pg, $_GET) ?>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
