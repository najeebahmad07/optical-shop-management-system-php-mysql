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
$salespersonId = (int)($_GET['salesperson_id'] ?? 0);
$orderTypeId = (int)($_GET['order_type_id'] ?? 0);

$where = ["o.order_status <> 'cancelled'", "o.order_date BETWEEN ? AND ?"];
$params = [$from, $to];
if ($branchId > 0) { $where[] = 'o.branch_id = ?'; $params[] = $branchId; }
if ($salespersonId > 0) { $where[] = 'o.salesperson_id = ?'; $params[] = $salespersonId; }
if ($orderTypeId > 0) { $where[] = 'o.order_type_id = ?'; $params[] = $orderTypeId; }

$sql = "SELECT o.id, o.order_number, o.order_date, o.total_amount, o.adjustment_amount, o.delivery_status,
        c.customer_name, c.mobile_number, ot.type_name, s.employee_name AS salesperson_name,
        COALESCE(SUM(CASE WHEN p.status='completed' THEN p.amount ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage IN ('first_advance','secondary_advance','additional_advance') THEN p.amount ELSE 0 END), 0) AS total_advance,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='cash' THEN p.amount ELSE 0 END), 0) AS adv_cash,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='card' THEN p.amount ELSE 0 END), 0) AS adv_card,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='gpay' THEN p.amount ELSE 0 END), 0) AS adv_gpay
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
        LEFT JOIN salespersons s ON s.id = o.salesperson_id
        LEFT JOIN payments p ON p.order_id = o.id
        LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY o.id
        ORDER BY o.order_date DESC, o.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv' && has_permission('reports.export')) {
    $csvRows = [];
    foreach ($rows as $r) {
        $bal = round((float)$r['total_amount'] - (float)$r['adjustment_amount'] - (float)$r['total_paid'], 2);
        $csvRows[] = [
            $r['order_number'], $r['order_date'], $r['customer_name'], $r['mobile_number'], $r['type_name'],
            $r['total_amount'], $r['total_advance'], $bal, $r['adv_cash'], $r['adv_card'], $r['adv_gpay'],
            $r['salesperson_name'], $r['delivery_status']
        ];
    }
    export_csv_download('daily_order_report_' . $from . '_' . $to . '.csv', [
        'Order ID','Order Date','Customer Name','Phone','Order Type','Order Value','Total Advance','Balance','Adv Cash','Adv Card','Adv GPay','Salesperson','Delivered Status'
    ], $csvRows);
}

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$salespersons = $pdo->query("SELECT id, employee_name FROM salespersons WHERE status='active' ORDER BY employee_name")->fetchAll();
$orderTypes = $pdo->query("SELECT id, type_name FROM order_types WHERE status='active' ORDER BY type_name")->fetchAll();

$pageTitle = 'Daily Order Report';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports', 'url' => 'modules/reports/index.php'], ['label' => 'Daily Order Report']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Daily Order Report</h1>
    <div class="d-flex gap-2">
        <?php if (has_permission('reports.export')): ?>
            <a href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <?php endif; ?>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-2"><label class="form-label">Branch</label><select name="branch_id" class="form-select form-select-sm"><option value="">All</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="col-md-2"><label class="form-label">Salesperson</label><select name="salesperson_id" class="form-select form-select-sm"><option value="">All</option><?php foreach ($salespersons as $sp): ?><option value="<?= (int)$sp['id'] ?>" <?= $salespersonId === (int)$sp['id'] ? 'selected' : '' ?>><?= e($sp['employee_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Order Type</label><select name="order_type_id" class="form-select form-select-sm"><option value="">All</option><?php foreach ($orderTypes as $ot): ?><option value="<?= (int)$ot['id'] ?>" <?= $orderTypeId === (int)$ot['id'] ? 'selected' : '' ?>><?= e($ot['type_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Generate</button></div>
    </form>
</div>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table table-sm">
            <thead>
                <tr>
                    <th>Order ID</th><th>Order Date</th><th>Customer</th><th>Phone</th><th>Type</th>
                    <th class="text-end">Order Value</th><th class="text-end">Total Adv</th><th class="text-end">Balance</th>
                    <th class="text-end">Adv Cash</th><th class="text-end">Adv Card</th><th class="text-end">Adv GPay</th>
                    <th>Salesperson</th><th>Delivered</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $tVal = $tAdv = $tBal = $tCash = $tCard = $tGpay = 0;
            foreach ($rows as $r):
                $bal = round((float)$r['total_amount'] - (float)$r['adjustment_amount'] - (float)$r['total_paid'], 2);
                $tVal += (float)$r['total_amount']; $tAdv += (float)$r['total_advance']; $tBal += $bal;
                $tCash += (float)$r['adv_cash']; $tCard += (float)$r['adv_card']; $tGpay += (float)$r['adv_gpay'];
            ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['id'])) ?>" class="fw-medium text-decoration-none"><?= e($r['order_number']) ?></a></td>
                    <td class="text-nowrap"><?= e(format_date($r['order_date'])) ?></td>
                    <td class="text-nowrap"><?= e($r['customer_name']) ?> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                    <td class="text-nowrap"><?= e($r['mobile_number']) ?></td>
                    <td><?= e($r['type_name']) ?></td>
                    <td class="text-end"><?= e(format_money($r['total_amount'], false)) ?></td>
                    <td class="text-end text-success"><?= e(format_money($r['total_advance'], false)) ?></td>
                    <td class="text-end <?= $bal > 0 ? 'text-danger fw-medium' : '' ?>"><?= e(format_money($bal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_gpay'], false)) ?></td>
                    <td><?= e($r['salesperson_name'] ?: '—') ?></td>
                    <td><?= delivery_status_badge($r['delivery_status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="13" class="text-center text-muted py-4">No orders found for the selected date range.</td></tr><?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTALS (<?= count($rows) ?> orders)</td>
                    <td class="text-end"><?= e(format_money($tVal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tAdv, false)) ?></td>
                    <td class="text-end text-danger"><?= e(format_money($tBal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tCash, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tCard, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tGpay, false)) ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
