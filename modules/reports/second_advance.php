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

$where = ["o.order_status <> 'cancelled'", "p_sec.status = 'completed'", "p_sec.payment_stage IN ('secondary_advance','additional_advance')", "p_sec.payment_date BETWEEN ? AND ?"];
$params = [$from, $to];
if ($branchId > 0) { $where[] = 'o.branch_id = ?'; $params[] = $branchId; }

$sql = "SELECT o.id, o.order_number, o.order_date, o.total_amount,
        c.customer_name, c.mobile_number, ot.type_name, s.employee_name AS salesperson_name,
        (SELECT COALESCE(SUM(p1.amount), 0) FROM payments p1 WHERE p1.order_id = o.id AND p1.status='completed' AND p1.payment_stage='first_advance') AS first_advance,
        (SELECT COALESCE(SUM(p2.amount), 0) FROM payments p2 WHERE p2.order_id = o.id AND p2.status='completed' AND p2.payment_stage IN ('first_advance','secondary_advance','additional_advance')) AS total_advance_paid,
        COALESCE(SUM(CASE WHEN pm.report_bucket='cash' THEN p_sec.amount ELSE 0 END), 0) AS sec_cash,
        COALESCE(SUM(CASE WHEN pm.report_bucket='card' THEN p_sec.amount ELSE 0 END), 0) AS sec_card,
        COALESCE(SUM(CASE WHEN pm.report_bucket='gpay' THEN p_sec.amount ELSE 0 END), 0) AS sec_gpay
        FROM payments p_sec
        INNER JOIN orders o ON o.id = p_sec.order_id
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
        INNER JOIN payment_methods pm ON pm.id = p_sec.payment_method_id
        LEFT JOIN salespersons s ON s.id = o.salesperson_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY o.id
        ORDER BY MAX(p_sec.payment_date) DESC, o.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv' && has_permission('reports.export')) {
    $csvRows = [];
    foreach ($rows as $r) {
        $csvRows[] = [
            $r['order_number'], $r['order_date'], $r['customer_name'], $r['mobile_number'], $r['type_name'],
            $r['total_amount'], $r['first_advance'], $r['total_advance_paid'],
            $r['sec_cash'], $r['sec_card'], $r['sec_gpay'], $r['salesperson_name']
        ];
    }
    export_csv_download('second_advance_report_' . $from . '_' . $to . '.csv', [
        'Order ID','Order Date','Customer','Phone','Order Type','Order Value','First Advance','Total Advance Paid','Sec Cash','Sec Card','Sec GPay','Salesperson'
    ], $csvRows);
}

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Second Advance Report';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports', 'url' => 'modules/reports/index.php'], ['label' => 'Second Advance Report']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Second Advance Report</h1>
    <div class="d-flex gap-2">
        <?php if (has_permission('reports.export')): ?>
            <a href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <?php endif; ?>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Payment From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">Payment To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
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
                    <th>Order ID</th><th>Order Date</th><th>Customer</th><th>Phone</th><th>Order Type</th>
                    <th class="text-end">Order Value</th><th class="text-end">First Adv</th><th class="text-end">Total Adv Paid</th>
                    <th class="text-end">Sec Cash</th><th class="text-end">Sec Card</th><th class="text-end">Sec GPay</th><th>Salesperson</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $tVal = $tFirst = $tTotAdv = $tSC = $tSD = $tSG = 0;
            foreach ($rows as $r):
                $tVal += (float)$r['total_amount']; $tFirst += (float)$r['first_advance']; $tTotAdv += (float)$r['total_advance_paid'];
                $tSC += (float)$r['sec_cash']; $tSD += (float)$r['sec_card']; $tSG += (float)$r['sec_gpay'];
            ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['id'])) ?>" class="fw-medium text-decoration-none"><?= e($r['order_number']) ?></a></td>
                    <td class="text-nowrap"><?= e(format_date($r['order_date'])) ?></td>
                    <td class="text-nowrap"><?= e($r['customer_name']) ?> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                    <td class="text-nowrap"><?= e($r['mobile_number']) ?></td>
                    <td><?= e($r['type_name']) ?></td>
                    <td class="text-end"><?= e(format_money($r['total_amount'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['first_advance'], false)) ?></td>
                    <td class="text-end fw-medium text-success"><?= e(format_money($r['total_advance_paid'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_gpay'], false)) ?></td>
                    <td><?= e($r['salesperson_name'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="12" class="text-center text-muted py-4">No secondary advance records in this period.</td></tr><?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTALS (<?= count($rows) ?>)</td>
                    <td class="text-end"><?= e(format_money($tVal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tFirst, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tTotAdv, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tSC, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tSD, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tSG, false)) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
