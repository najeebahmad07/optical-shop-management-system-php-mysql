<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('reports.view');

$pdo = db();
$branchScope = user_branch_scope();
$from = $_GET['from'] ?? date('Y-m-d');
$to = $_GET['to'] ?? date('Y-m-d');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);

$ordWhere = ["order_status <> 'cancelled'", "order_date BETWEEN ? AND ?"];
$ordParams = [$from, $to];
if ($branchId > 0) { $ordWhere[] = 'branch_id = ?'; $ordParams[] = $branchId; }

$ordStmt = $pdo->prepare("SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount - adjustment_amount), 0) AS total_value FROM orders WHERE " . implode(' AND ', $ordWhere));
$ordStmt->execute($ordParams);
$ordAgg = $ordStmt->fetch();

$payWhere = ["p.status = 'completed'", "p.payment_date BETWEEN ? AND ?"];
$payParams = [$from, $to];
if ($branchId > 0) { $payWhere[] = 'p.branch_id = ?'; $payParams[] = $branchId; }

$payStmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN pm.report_bucket = 'cash' THEN p.amount ELSE 0 END), 0) AS cash_total,
        COALESCE(SUM(CASE WHEN pm.report_bucket = 'card' THEN p.amount ELSE 0 END), 0) AS card_total,
        COALESCE(SUM(CASE WHEN pm.report_bucket = 'gpay' THEN p.amount ELSE 0 END), 0) AS gpay_total,
        COALESCE(SUM(CASE WHEN pm.report_bucket = 'other' THEN p.amount ELSE 0 END), 0) AS other_total,
        COALESCE(SUM(CASE WHEN p.payment_stage IN ('first_advance','secondary_advance','additional_advance') THEN p.amount ELSE 0 END), 0) AS advance_received,
        COALESCE(SUM(CASE WHEN p.payment_stage = 'balance_payment' THEN p.amount ELSE 0 END), 0) AS balance_collected,
        COALESCE(SUM(p.amount), 0) AS total_collected
     FROM payments p
     INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
     WHERE " . implode(' AND ', $payWhere)
);
$payStmt->execute($payParams);
$payAgg = $payStmt->fetch();

// Balance yet to realise across active non-cancelled orders (overall or branch-scoped)
$balWhere = ["o.order_status <> 'cancelled'"];
$balParams = [];
if ($branchId > 0) { $balWhere[] = 'o.branch_id = ?'; $balParams[] = $branchId; }
$balStmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(o.total_amount - o.adjustment_amount), 0)
        - COALESCE((SELECT SUM(p.amount) FROM payments p INNER JOIN orders o2 ON o2.id = p.order_id WHERE p.status = 'completed' AND o2.order_status <> 'cancelled'" . ($branchId > 0 ? " AND o2.branch_id = " . (int)$branchId : "") . "), 0) AS balance_yet_to_realise
     FROM orders o WHERE " . implode(' AND ', $balWhere)
);
$balStmt->execute($balParams);
$balanceYet = (float)$balStmt->fetchColumn();

// Method-wise breakdown
$methodStmt = $pdo->prepare(
    "SELECT pm.method_name, COALESCE(SUM(p.amount), 0) AS total_amount, COUNT(p.id) AS tx_count
     FROM payment_methods pm
     LEFT JOIN payments p ON p.payment_method_id = pm.id AND p.status = 'completed' AND p.payment_date BETWEEN ? AND ?" . ($branchId > 0 ? " AND p.branch_id = " . (int)$branchId : "") . "
     GROUP BY pm.id
     ORDER BY pm.sort_order"
);
$methodStmt->execute([$from, $to]);
$methodRows = $methodStmt->fetchAll();

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Overall Financial Summary';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports', 'url' => 'modules/reports/index.php'], ['label' => 'Overall Financial Summary']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Overall Financial Summary</h1>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print Summary</button>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-3"><label class="form-label">Branch</label><select name="branch_id" class="form-select form-select-sm"><option value="">All Branches</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Generate</button></div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Orders</div><div class="vd-kpi-value"><?= (int)$ordAgg['total_orders'] ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Order Value</div><div class="vd-kpi-value text-primary"><?= e(format_money($ordAgg['total_value'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Advance Received</div><div class="vd-kpi-value text-success"><?= e(format_money($payAgg['advance_received'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Total Balance Collected</div><div class="vd-kpi-value text-info"><?= e(format_money($payAgg['balance_collected'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Period Cash</div><div class="vd-kpi-value"><?= e(format_money($payAgg['cash_total'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Period Card</div><div class="vd-kpi-value"><?= e(format_money($payAgg['card_total'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Period GPay</div><div class="vd-kpi-value"><?= e(format_money($payAgg['gpay_total'])) ?></div></div></div>
    <div class="col-md-3"><div class="vd-kpi-card"><div class="vd-kpi-label">Balance Yet to Realise (Overall)</div><div class="vd-kpi-value text-danger"><?= e(format_money($balanceYet)) ?></div></div></div>
</div>

<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Payment Method Breakdown (<?= e(format_date($from)) ?> to <?= e(format_date($to)) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Payment Method</th><th class="text-end">Transactions</th><th class="text-end">Total Collected</th></tr></thead>
            <tbody>
            <?php foreach ($methodRows as $mr): ?>
                <tr>
                    <td class="fw-medium"><?= e($mr['method_name']) ?></td>
                    <td class="text-end"><?= (int)$mr['tx_count'] ?></td>
                    <td class="text-end fw-medium"><?= e(format_money($mr['total_amount'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th>Total Collected in Period</th><th class="text-end"></th><th class="text-end text-success"><?= e(format_money($payAgg['total_collected'])) ?></th></tr>
            </tfoot>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
