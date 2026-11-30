<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_once __DIR__ . '/_report_helpers.php';
require_permission('reports.view');

$pdo = db();
$branchScope = user_branch_scope();
$from = $_GET['from'] ?? date('Y-m-d');
$to = $_GET['to'] ?? date('Y-m-d');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);

$where = ["d.delivery_date BETWEEN ? AND ?"];
$params = [$from, $to];
if ($branchId > 0) { $where[] = 'd.branch_id = ?'; $params[] = $branchId; }

$sql = "SELECT o.id, o.order_number, o.order_date, o.total_amount, o.adjustment_amount, o.delivery_status,
        d.delivery_date, d.balance_paid_now,
        c.customer_name, c.mobile_number, ot.type_name,
        (SELECT COALESCE(SUM(p1.amount), 0) FROM payments p1 WHERE p1.order_id = o.id AND p1.status='completed' AND p1.payment_stage IN ('first_advance','secondary_advance','additional_advance')) AS total_advance,
        (SELECT COALESCE(SUM(p2.amount), 0) FROM payments p2 WHERE p2.order_id = o.id AND p2.status='completed') AS total_paid,
        (SELECT COALESCE(SUM(pb.amount), 0) FROM payments pb INNER JOIN payment_methods pm ON pm.id = pb.payment_method_id WHERE pb.order_id = o.id AND pb.status='completed' AND pb.payment_stage='balance_payment' AND pm.report_bucket='cash' AND pb.payment_date BETWEEN ? AND ?) AS bal_cash,
        (SELECT COALESCE(SUM(pb.amount), 0) FROM payments pb INNER JOIN payment_methods pm ON pm.id = pb.payment_method_id WHERE pb.order_id = o.id AND pb.status='completed' AND pb.payment_stage='balance_payment' AND pm.report_bucket='card' AND pb.payment_date BETWEEN ? AND ?) AS bal_card,
        (SELECT COALESCE(SUM(pb.amount), 0) FROM payments pb INNER JOIN payment_methods pm ON pm.id = pb.payment_method_id WHERE pb.order_id = o.id AND pb.status='completed' AND pb.payment_stage='balance_payment' AND pm.report_bucket='gpay' AND pb.payment_date BETWEEN ? AND ?) AS bal_gpay
        FROM deliveries d
        INNER JOIN orders o ON o.id = d.order_id
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY d.delivery_date DESC, d.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge([$from, $to, $from, $to, $from, $to], $params));
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv' && has_permission('reports.export')) {
    $csvRows = [];
    foreach ($rows as $r) {
        $rem = round((float)$r['total_amount'] - (float)$r['adjustment_amount'] - (float)$r['total_paid'], 2);
        $csvRows[] = [
            $r['order_number'], $r['order_date'], $r['customer_name'], $r['mobile_number'], $r['type_name'],
            $r['total_amount'], $r['total_advance'], $r['balance_paid_now'],
            $r['bal_cash'], $r['bal_card'], $r['bal_gpay'], $r['delivery_status'], $rem
        ];
    }
    export_csv_download('delivery_report_' . $from . '_' . $to . '.csv', [
        'Order ID','Order Date','Customer','Phone','Order Type','Order Value','Total Advance','Balance Paid Now','Bal Cash','Bal Card','Bal GPay','Delivery Status','Remaining Balance'
    ], $csvRows);
}

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Delivery Report';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports', 'url' => 'modules/reports/index.php'], ['label' => 'Delivery Report']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Delivery Report</h1>
    <div class="d-flex gap-2">
        <?php if (has_permission('reports.export')): ?>
            <a href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <?php endif; ?>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Delivery From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">Delivery To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-3"><label class="form-label">Branch</label><select name="branch_id" class="form-select form-select-sm"><option value="">All</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Filter</button></div>
    </form>
</div>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table table-sm">
            <thead>
                <tr>
                    <th>Order ID</th><th>Order Date</th><th>Customer</th><th>Phone</th><th>Type</th>
                    <th class="text-end">Order Value</th><th class="text-end">Total Adv</th><th class="text-end">Bal Paid Now</th>
                    <th class="text-end">Bal Cash</th><th class="text-end">Bal Card</th><th class="text-end">Bal GPay</th>
                    <th>Status</th><th class="text-end">Remaining</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $tVal = $tAdv = $tNow = $tBC = $tBD = $tBG = $tRem = 0;
            foreach ($rows as $r):
                $rem = round((float)$r['total_amount'] - (float)$r['adjustment_amount'] - (float)$r['total_paid'], 2);
                $tVal += (float)$r['total_amount']; $tAdv += (float)$r['total_advance']; $tNow += (float)$r['balance_paid_now'];
                $tBC += (float)$r['bal_cash']; $tBD += (float)$r['bal_card']; $tBG += (float)$r['bal_gpay']; $tRem += $rem;
            ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['id'])) ?>" class="fw-medium text-decoration-none"><?= e($r['order_number']) ?></a></td>
                    <td class="text-nowrap"><?= e(format_date($r['order_date'])) ?></td>
                    <td class="text-nowrap"><?= e($r['customer_name']) ?> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                    <td class="text-nowrap"><?= e($r['mobile_number']) ?></td>
                    <td><?= e($r['type_name']) ?></td>
                    <td class="text-end"><?= e(format_money($r['total_amount'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['total_advance'], false)) ?></td>
                    <td class="text-end text-success fw-medium"><?= e(format_money($r['balance_paid_now'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_gpay'], false)) ?></td>
                    <td><?= delivery_status_badge($r['delivery_status']) ?></td>
                    <td class="text-end <?= $rem > 0 ? 'text-danger fw-semibold' : 'text-success' ?>"><?= e(format_money($rem, false)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="13" class="text-center text-muted py-4">No deliveries recorded in this period.</td></tr><?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTALS (<?= count($rows) ?>)</td>
                    <td class="text-end"><?= e(format_money($tVal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tAdv, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tNow, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tBC, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tBD, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tBG, false)) ?></td>
                    <td></td>
                    <td class="text-end text-danger"><?= e(format_money($tRem, false)) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
