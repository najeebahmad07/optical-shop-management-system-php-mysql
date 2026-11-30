<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_once __DIR__ . '/_report_helpers.php';
require_permission('reports.view');

$pdo = db();
$branchScope = user_branch_scope();
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$where = ["o.order_status <> 'cancelled'", "o.delivery_status IN ('pending','ready','partially_delivered')"];
$params = [];
if ($branchId > 0) { $where[] = 'o.branch_id = ?'; $params[] = $branchId; }
if ($from !== '') { $where[] = 'o.order_date >= ?'; $params[] = $from; }
if ($to !== '') { $where[] = 'o.order_date <= ?'; $params[] = $to; }
if ($q !== '') {
    $where[] = '(o.order_number LIKE ? OR c.customer_name LIKE ? OR c.mobile_number LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$sql = "SELECT o.id, o.order_number, o.order_date, o.total_amount, o.adjustment_amount, o.delivery_status,
        c.customer_name, c.mobile_number, ot.type_name,
        COALESCE(SUM(CASE WHEN p.status='completed' THEN p.amount ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage IN ('first_advance','secondary_advance','additional_advance') THEN p.amount ELSE 0 END), 0) AS total_advance,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='cash' THEN p.amount ELSE 0 END), 0) AS adv_cash,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='card' THEN p.amount ELSE 0 END), 0) AS adv_card,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='first_advance' AND pm.report_bucket='gpay' THEN p.amount ELSE 0 END), 0) AS adv_gpay,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage IN ('secondary_advance','additional_advance') AND pm.report_bucket='cash' THEN p.amount ELSE 0 END), 0) AS sec_cash,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage IN ('secondary_advance','additional_advance') AND pm.report_bucket='card' THEN p.amount ELSE 0 END), 0) AS sec_card,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage IN ('secondary_advance','additional_advance') AND pm.report_bucket='gpay' THEN p.amount ELSE 0 END), 0) AS sec_gpay,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='balance_payment' AND pm.report_bucket='cash' THEN p.amount ELSE 0 END), 0) AS bal_cash,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='balance_payment' AND pm.report_bucket='card' THEN p.amount ELSE 0 END), 0) AS bal_card,
        COALESCE(SUM(CASE WHEN p.status='completed' AND p.payment_stage='balance_payment' AND pm.report_bucket='gpay' THEN p.amount ELSE 0 END), 0) AS bal_gpay
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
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
            $r['customer_name'], $r['mobile_number'], $r['order_date'], $r['order_number'],
            $r['total_advance'], $r['type_name'], $bal,
            $r['adv_cash'], $r['adv_card'], $r['adv_gpay'],
            $r['sec_cash'], $r['sec_card'], $r['sec_gpay'],
            $r['bal_cash'], $r['bal_card'], $r['bal_gpay'],
        ];
    }
    export_csv_download('pending_delivery_report_' . date('Ymd') . '.csv', [
        'Customer Name','Phone','Order Date','Order ID','Total Advance','Order Type','Balance',
        'Adv Cash','Adv Card','Adv GPay','Sec Cash','Sec Card','Sec GPay','Bal Cash','Bal Card','Bal GPay'
    ], $csvRows);
}

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Pending Delivery Report';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports', 'url' => 'modules/reports/index.php'], ['label' => 'Pending Delivery Report']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Pending Delivery Report</h1>
    <div class="d-flex gap-2">
        <?php if (has_permission('reports.export')): ?>
            <a href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <?php endif; ?>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Search</label><input type="text" name="q" class="form-control form-control-sm" placeholder="Customer, Phone, Order ID" value="<?= e($q) ?>"></div>
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-3">
            <label class="form-label">Branch</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">All Branches</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Apply</button></div>
    </form>
</div>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table table-sm">
            <thead>
                <tr>
                    <th>Customer</th><th>Phone</th><th>Order Date</th><th>Order ID</th><th class="text-end">Total Adv</th><th>Order Type</th><th class="text-end">Balance</th>
                    <th class="text-end">Adv Cash</th><th class="text-end">Adv Card</th><th class="text-end">Adv GPay</th>
                    <th class="text-end">Sec Cash</th><th class="text-end">Sec Card</th><th class="text-end">Sec GPay</th>
                    <th class="text-end">Bal Cash</th><th class="text-end">Bal Card</th><th class="text-end">Bal GPay</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $totAdv = $totBal = $tAC = $tAD = $tAG = $tSC = $tSD = $tSG = $tBC = $tBD = $tBG = 0;
            foreach ($rows as $r):
                $bal = round((float)$r['total_amount'] - (float)$r['adjustment_amount'] - (float)$r['total_paid'], 2);
                $totAdv += (float)$r['total_advance']; $totBal += $bal;
                $tAC += (float)$r['adv_cash']; $tAD += (float)$r['adv_card']; $tAG += (float)$r['adv_gpay'];
                $tSC += (float)$r['sec_cash']; $tSD += (float)$r['sec_card']; $tSG += (float)$r['sec_gpay'];
                $tBC += (float)$r['bal_cash']; $tBD += (float)$r['bal_card']; $tBG += (float)$r['bal_gpay'];
            ?>
                <tr>
                    <td class="fw-medium text-nowrap"><?= e($r['customer_name']) ?> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                    <td class="text-nowrap"><?= e($r['mobile_number']) ?></td>
                    <td class="text-nowrap"><?= e(format_date($r['order_date'])) ?></td>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$r['id'])) ?>" class="text-decoration-none fw-medium"><?= e($r['order_number']) ?></a></td>
                    <td class="text-end"><?= e(format_money($r['total_advance'], false)) ?></td>
                    <td><?= e($r['type_name']) ?></td>
                    <td class="text-end fw-semibold <?= $bal > 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($bal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['adv_gpay'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['sec_gpay'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_cash'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_card'], false)) ?></td>
                    <td class="text-end"><?= e(format_money($r['bal_gpay'], false)) ?></td>
                    <td class="text-end text-nowrap no-print">
                        <a href="<?= e(app_url('modules/orders/edit.php?id=' . (int)$r['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit Order"><i class="bi bi-pencil"></i></a>
                        <a href="<?= e(app_url('modules/deliveries/index.php?deliver_order=' . (int)$r['id'])) ?>" class="btn btn-outline-success btn-sm" title="Deliver"><i class="bi bi-box-seam"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="17" class="text-center text-muted py-4">No pending delivery records found.</td></tr><?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">TOTALS (<?= count($rows) ?> pending)</td>
                    <td class="text-end"><?= e(format_money($totAdv, false)) ?></td><td></td>
                    <td class="text-end text-danger"><?= e(format_money($totBal, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tAC, false)) ?></td><td class="text-end"><?= e(format_money($tAD, false)) ?></td><td class="text-end"><?= e(format_money($tAG, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tSC, false)) ?></td><td class="text-end"><?= e(format_money($tSD, false)) ?></td><td class="text-end"><?= e(format_money($tSG, false)) ?></td>
                    <td class="text-end"><?= e(format_money($tBC, false)) ?></td><td class="text-end"><?= e(format_money($tBD, false)) ?></td><td class="text-end"><?= e(format_money($tBG, false)) ?></td>
                    <td class="no-print"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
