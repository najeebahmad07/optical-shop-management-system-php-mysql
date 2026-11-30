<?php
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/breadcrumbs.php';
require_permission('dashboard.view');

$pdo = db();
$branchScope = user_branch_scope();
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$bCond = $branchId > 0 ? ' AND branch_id = ' . (int)$branchId : '';
$oBCond = $branchId > 0 ? ' AND o.branch_id = ' . (int)$branchId : '';

// 10 Dashboard Summary Cards (real DB queries)
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE status='active'" . ($branchId > 0 ? " AND (branch_id = " . (int)$branchId . " OR branch_id IS NULL)" : ""))->fetchColumn();
$todaysOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status <> 'cancelled' AND order_date = '{$today}'{$bCond}")->fetchColumn();
$todaysSales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount - adjustment_amount),0) FROM orders WHERE order_status <> 'cancelled' AND order_date = '{$today}'{$bCond}")->fetchColumn();
$totalPendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('new','confirmed','processing','ready_for_delivery','partially_delivered'){$bCond}")->fetchColumn();
$pendingDeliveries = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status <> 'cancelled' AND delivery_status IN ('pending','ready','partially_delivered'){$bCond}")->fetchColumn();
$totalOutstanding = (float)$pdo->query(
    "SELECT COALESCE(SUM(o.total_amount - o.adjustment_amount),0)
     - COALESCE((SELECT SUM(p.amount) FROM payments p INNER JOIN orders o2 ON o2.id = p.order_id WHERE p.status='completed' AND o2.order_status<>'cancelled'" . ($branchId > 0 ? " AND o2.branch_id=" . (int)$branchId : "") . "),0)
     FROM orders o WHERE o.order_status <> 'cancelled'{$oBCond}"
)->fetchColumn();
$todaysAdvance = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed' AND payment_stage IN ('first_advance','secondary_advance','additional_advance') AND payment_date = '{$today}'{$bCond}")->fetchColumn();
$todaysBalanceCol = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed' AND payment_stage = 'balance_payment' AND payment_date = '{$today}'{$bCond}")->fetchColumn();
$monthlyRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount - adjustment_amount),0) FROM orders WHERE order_status <> 'cancelled' AND order_date BETWEEN '{$monthStart}' AND '{$monthEnd}'{$bCond}")->fetchColumn();
$totalBranches = (int)$pdo->query("SELECT COUNT(*) FROM branches WHERE status='active'")->fetchColumn();

// Chart 1: Daily Sales (last 14 days or selected range)
$dailyRows = $pdo->query("SELECT order_date AS d, COALESCE(SUM(total_amount - adjustment_amount),0) AS val FROM orders WHERE order_status <> 'cancelled' AND order_date BETWEEN '{$from}' AND '{$to}'{$bCond} GROUP BY order_date ORDER BY order_date ASC")->fetchAll();
// Chart 2: Monthly Revenue (last 6 months)
$monthlyRows = $pdo->query("SELECT DATE_FORMAT(order_date, '%Y-%m') AS m, COALESCE(SUM(total_amount - adjustment_amount),0) AS val FROM orders WHERE order_status <> 'cancelled'{$bCond} GROUP BY m ORDER BY m DESC LIMIT 6")->fetchAll();
$monthlyRows = array_reverse($monthlyRows);
// Chart 3: Order Status
$statusRows = $pdo->query("SELECT order_status AS s, COUNT(*) AS c FROM orders WHERE order_date BETWEEN '{$from}' AND '{$to}'{$bCond} GROUP BY order_status")->fetchAll();
// Chart 4: Payment Method Breakdown
$pmRows = $pdo->query("SELECT pm.method_name AS m, COALESCE(SUM(p.amount),0) AS val FROM payments p INNER JOIN payment_methods pm ON pm.id = p.payment_method_id WHERE p.status='completed' AND p.payment_date BETWEEN '{$from}' AND '{$to}'" . ($branchId > 0 ? " AND p.branch_id=" . (int)$branchId : "") . " GROUP BY pm.id")->fetchAll();
// Chart 5: Branch Performance
$brRows = $pdo->query("SELECT b.branch_name AS name, COALESCE(SUM(o.total_amount - o.adjustment_amount),0) AS val FROM branches b LEFT JOIN orders o ON o.branch_id = b.id AND o.order_status <> 'cancelled' AND o.order_date BETWEEN '{$from}' AND '{$to}' WHERE b.status='active' GROUP BY b.id ORDER BY val DESC")->fetchAll();
// Chart 6: Salesperson Performance
$spRows = $pdo->query("SELECT s.employee_name AS name, COALESCE(SUM(o.total_amount - o.adjustment_amount),0) AS val FROM salespersons s LEFT JOIN orders o ON o.salesperson_id = s.id AND o.order_status <> 'cancelled' AND o.order_date BETWEEN '{$from}' AND '{$to}'{$oBCond} WHERE s.status='active' GROUP BY s.id ORDER BY val DESC LIMIT 6")->fetchAll();
// Chart 7: Order Type Distribution
$otRows = $pdo->query("SELECT ot.type_name AS name, COUNT(o.id) AS c FROM order_types ot LEFT JOIN orders o ON o.order_type_id = ot.id AND o.order_status <> 'cancelled' AND o.order_date BETWEEN '{$from}' AND '{$to}'{$oBCond} GROUP BY ot.id")->fetchAll();

// Widgets
$recentOrders = $pdo->query("SELECT o.id, o.order_number, o.order_date, o.total_amount, o.order_status, c.customer_name, c.mobile_number FROM orders o INNER JOIN customers c ON c.id = o.customer_id WHERE 1=1{$oBCond} ORDER BY o.id DESC LIMIT 6")->fetchAll();
$pendingDelivList = $pdo->query("SELECT o.id, o.order_number, o.expected_delivery_date, o.total_amount, o.adjustment_amount, c.customer_name, c.mobile_number, (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id=o.id AND p.status='completed') AS paid FROM orders o INNER JOIN customers c ON c.id = o.customer_id WHERE o.order_status<>'cancelled' AND o.delivery_status IN ('pending','ready','partially_delivered'){$oBCond} ORDER BY o.expected_delivery_date ASC, o.id DESC LIMIT 6")->fetchAll();
$todaysPayments = $pdo->query("SELECT p.payment_number, p.amount, p.payment_stage, pm.method_name, c.customer_name FROM payments p INNER JOIN payment_methods pm ON pm.id=p.payment_method_id INNER JOIN customers c ON c.id=p.customer_id WHERE p.status='completed' AND p.payment_date='{$today}'" . ($branchId > 0 ? " AND p.branch_id=" . (int)$branchId : "") . " ORDER BY p.id DESC LIMIT 6")->fetchAll();
$recentCustomers = $pdo->query("SELECT id, customer_code, customer_name, mobile_number, created_at FROM customers WHERE status='active' ORDER BY id DESC LIMIT 5")->fetchAll();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND stock_quantity <= minimum_stock")->fetchColumn();
$overdueCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status<>'cancelled' AND delivery_status IN ('pending','ready','partially_delivered') AND expected_delivery_date < '{$today}'{$bCond}")->fetchColumn();
$birthdayCount = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE status='active' AND date_of_birth IS NOT NULL AND MONTH(date_of_birth)=MONTH('{$today}')")->fetchColumn();

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="vd-page-title">Dashboard</h1>
        <small class="text-muted"><?= e(get_setting('shop_name', 'VISION Plus Optics')) ?> · Live Business Overview</small>
    </div>
    <form method="get" class="d-flex gap-2 flex-wrap align-items-center">
        <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
        <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
        <?php if (!$branchScope): ?>
        <select name="branch_id" class="form-select form-select-sm" style="width:auto;">
            <option value="">All Branches</option>
            <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?>
        </select>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    </form>
</div>

<!-- 10 KPI Summary Cards -->
<div class="row g-3 mb-3">
    <?php
    $kpis = [
        ['Total Customers', number_format($totalCustomers), 'bi-people text-white', 'bg-primary', 'kpi-indigo'],
        ["Today's Orders", number_format($todaysOrders), 'bi-bag-check text-white', 'bg-info', 'kpi-cyan'],
        ["Today's Sales", format_money($todaysSales), 'bi-currency-rupee text-white', 'bg-success', 'kpi-emerald'],
        ['Pending Orders', number_format($totalPendingOrders), 'bi-hourglass-split text-white', 'bg-warning', 'kpi-amber'],
        ['Pending Deliveries', number_format($pendingDeliveries), 'bi-box-seam text-white', 'bg-warning', 'kpi-orange'],
        ['Outstanding Balance', format_money($totalOutstanding), 'bi-exclamation-circle text-white', 'bg-danger', 'kpi-rose'],
        ["Today's Advance", format_money($todaysAdvance), 'bi-cash-coin text-white', 'bg-success', 'kpi-teal'],
        ["Today's Balance Col.", format_money($todaysBalanceCol), 'bi-wallet2 text-white', 'bg-info', 'kpi-sky'],
        ['Monthly Revenue', format_money($monthlyRevenue), 'bi-graph-up-arrow text-white', 'bg-primary', 'kpi-violet'],
        ['Total Branches', number_format($totalBranches), 'bi-building text-white', 'bg-secondary', 'kpi-slate'],
    ];
    foreach ($kpis as [$lbl, $val, $ic, $bg, $colorCls]): ?>
    <div class="col-6 col-md-4 col-xl-2-4" style="flex: 0 0 auto;">
        <div class="vd-kpi-card <?= e($colorCls) ?> d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="vd-kpi-label"><?= e($lbl) ?></div>
                <div class="vd-kpi-value"><?= e($val) ?></div>
            </div>
            <div class="vd-kpi-icon <?= e($bg) ?> shadow-sm"><i class="bi <?= e($ic) ?>"></i></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<style>@media (min-width: 1200px) { .col-xl-2-4 { width: 20%; } }</style>

<!-- Notifications Bar -->
<?php if ($overdueCount > 0 || $lowStockCount > 0 || $birthdayCount > 0): ?>
<div class="vd-card p-3 mb-3 d-flex flex-wrap gap-3 align-items-center">
    <span class="fw-semibold" style="font-size:13px;"><i class="bi bi-bell text-primary me-1"></i>Important Notifications:</span>
    <?php if ($overdueCount > 0): ?><a href="<?= e(app_url('modules/deliveries/index.php?filter=overdue')) ?>" class="badge bg-danger-subtle text-danger text-decoration-none py-2 px-3"><?= $overdueCount ?> Overdue Deliveries</a><?php endif; ?>
    <?php if ($lowStockCount > 0): ?><a href="<?= e(app_url('modules/inventory/index.php')) ?>" class="badge bg-warning-subtle text-warning text-decoration-none py-2 px-3"><?= $lowStockCount ?> Low-Stock Products</a><?php endif; ?>
    <?php if ($birthdayCount > 0): ?><a href="<?= e(app_url('modules/marketing/index.php?tab=birthdays')) ?>" class="badge bg-info-subtle text-info text-decoration-none py-2 px-3"><?= $birthdayCount ?> Customer Birthdays This Month</a><?php endif; ?>
</div>
<?php endif; ?>

<!-- Charts Row 1 -->
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Daily Sales</h2><div style="position:relative;height:210px;"><canvas id="chartDailySales"></canvas></div></div></div>
    <div class="col-lg-6"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Monthly Revenue (Last 6 Months)</h2><div style="position:relative;height:210px;"><canvas id="chartMonthlyRev"></canvas></div></div></div>
</div>

<!-- Charts Row 2 -->
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Order Status</h2><div style="position:relative;height:210px;"><canvas id="chartOrderStatus"></canvas></div></div></div>
    <div class="col-md-4"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Payment Method Breakdown</h2><div style="position:relative;height:210px;"><canvas id="chartPaymentMethods"></canvas></div></div></div>
    <div class="col-md-4"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Order Type Distribution</h2><div style="position:relative;height:210px;"><canvas id="chartOrderTypes"></canvas></div></div></div>
</div>

<!-- Charts Row 3 -->
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Branch Performance</h2><div style="position:relative;height:210px;"><canvas id="chartBranches"></canvas></div></div></div>
    <div class="col-lg-6"><div class="vd-card p-3"><h2 class="vd-card-title mb-2">Top Salespersons</h2><div style="position:relative;height:210px;"><canvas id="chartSalespersons"></canvas></div></div></div>
</div>

<!-- Dashboard Widgets -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Recent Orders</h2><a href="<?= e(app_url('modules/orders/index.php')) ?>" class="btn btn-outline-primary btn-sm">View All</a></div>
            <div class="table-responsive"><table class="table vd-table table-sm">
                <thead><tr><th>Order #</th><th>Customer</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recentOrders as $ro): ?>
                    <tr>
                        <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$ro['id'])) ?>" class="text-decoration-none fw-medium"><?= e($ro['order_number']) ?></a></td>
                        <td><?= e($ro['customer_name']) ?> <?= render_whatsapp_link($ro['mobile_number']) ?></td>
                        <td class="text-end"><?= e(format_money($ro['total_amount'])) ?></td>
                        <td><?= order_status_badge($ro['order_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentOrders): ?><tr><td colspan="4" class="text-center text-muted py-3">No orders yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Pending Deliveries & Outstanding Balances</h2><a href="<?= e(app_url('modules/reports/pending_delivery.php')) ?>" class="btn btn-outline-primary btn-sm">Full Report</a></div>
            <div class="table-responsive"><table class="table vd-table table-sm">
                <thead><tr><th>Order #</th><th>Customer</th><th>Expected</th><th class="text-end">Balance</th></tr></thead>
                <tbody>
                <?php foreach ($pendingDelivList as $pd): $bal = round((float)$pd['total_amount'] - (float)$pd['adjustment_amount'] - (float)$pd['paid'], 2); ?>
                    <tr>
                        <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$pd['id'])) ?>" class="text-decoration-none fw-medium"><?= e($pd['order_number']) ?></a></td>
                        <td><?= e($pd['customer_name']) ?> <?= render_whatsapp_link($pd['mobile_number']) ?></td>
                        <td><?= e(format_date($pd['expected_delivery_date'])) ?></td>
                        <td class="text-end <?= $bal > 0 ? 'text-danger fw-medium' : 'text-success' ?>"><?= e(format_money($bal)) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pendingDelivList): ?><tr><td colspan="4" class="text-center text-muted py-3">No pending deliveries.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Today's Payments</h2><a href="<?= e(app_url('modules/transactions/index.php')) ?>" class="btn btn-outline-primary btn-sm">Transactions</a></div>
            <div class="table-responsive"><table class="table vd-table table-sm">
                <thead><tr><th>Receipt #</th><th>Customer</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($todaysPayments as $tp): ?>
                    <tr><td><code><?= e($tp['payment_number']) ?></code></td><td><?= e($tp['customer_name']) ?></td><td><?= e($tp['method_name']) ?></td><td class="text-end text-success fw-medium"><?= e(format_money($tp['amount'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$todaysPayments): ?><tr><td colspan="4" class="text-center text-muted py-3">No payments recorded today.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Recent Customers</h2><a href="<?= e(app_url('modules/customers/index.php')) ?>" class="btn btn-outline-primary btn-sm">All Customers</a></div>
            <div class="table-responsive"><table class="table vd-table table-sm">
                <thead><tr><th>Code</th><th>Customer</th><th>Phone</th><th>Joined</th></tr></thead>
                <tbody>
                <?php foreach ($recentCustomers as $rc): ?>
                    <tr>
                        <td><code><?= e($rc['customer_code']) ?></code></td>
                        <td><a href="<?= e(app_url('modules/customers/view.php?id=' . (int)$rc['id'])) ?>" class="text-decoration-none fw-medium"><?= e($rc['customer_name']) ?></a> <?= render_whatsapp_link($rc['mobile_number']) ?></td>
                        <td><?= e($rc['mobile_number']) ?></td>
                        <td><?= e(format_date($rc['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentCustomers): ?><tr><td colspan="4" class="text-center text-muted py-3">No customers yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const palette = ['#7367F0', '#00CFE8', '#28C76F', '#FF9F43', '#EA5455', '#8B5CF6', '#14B8A6'];
    function makeChart(id, type, labels, data, label, horizontal = false) {
        const el = document.getElementById(id);
        if (!el) return;
        const isCircular = ['doughnut', 'pie', 'polarArea'].includes(type);
        new Chart(el, {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: data,
                    backgroundColor: type === 'line' ? 'rgba(115,103,240,0.16)' : palette,
                    borderColor: type === 'line' ? '#7367F0' : '#ffffff',
                    borderWidth: type === 'line' ? 2.5 : 1,
                    borderRadius: type === 'bar' ? 6 : 0,
                    fill: type === 'line',
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: horizontal ? 'y' : 'x',
                plugins: { legend: { display: isCircular, position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: !isCircular ? { x: { beginAtZero: true }, y: { beginAtZero: true } } : {}
            }
        });
    }

    makeChart('chartDailySales', 'line', <?= json_encode(array_column($dailyRows, 'd')) ?>, <?= json_encode(array_map('floatval', array_column($dailyRows, 'val'))) ?>, 'Sales');
    makeChart('chartMonthlyRev', 'bar', <?= json_encode(array_column($monthlyRows, 'm')) ?>, <?= json_encode(array_map('floatval', array_column($monthlyRows, 'val'))) ?>, 'Revenue');
    makeChart('chartOrderStatus', 'bar', <?= json_encode(array_map(fn($x) => ucwords(str_replace('_',' ',$x)), array_column($statusRows, 's'))) ?>, <?= json_encode(array_map('intval', array_column($statusRows, 'c'))) ?>, 'Orders', true);
    makeChart('chartPaymentMethods', 'doughnut', <?= json_encode(array_column($pmRows, 'm')) ?>, <?= json_encode(array_map('floatval', array_column($pmRows, 'val'))) ?>, 'Amount');
    makeChart('chartOrderTypes', 'polarArea', <?= json_encode(array_column($otRows, 'name')) ?>, <?= json_encode(array_map('intval', array_column($otRows, 'c'))) ?>, 'Orders');
    makeChart('chartBranches', 'bar', <?= json_encode(array_column($brRows, 'name')) ?>, <?= json_encode(array_map('floatval', array_column($brRows, 'val'))) ?>, 'Sales');
    makeChart('chartSalespersons', 'bar', <?= json_encode(array_column($spRows, 'name')) ?>, <?= json_encode(array_map('floatval', array_column($spRows, 'val'))) ?>, 'Sales', true);
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
