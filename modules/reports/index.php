<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_once __DIR__ . '/_report_helpers.php';
require_permission('reports.view');

$pdo = db();
$branchScope = user_branch_scope();
$report = $_GET['report'] ?? '';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$branchId = $branchScope ?: (int)($_GET['branch_id'] ?? 0);

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$pageTitle = 'Reports Center';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Reports']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <h1 class="vd-page-title">Reports Center</h1>
</div>

<div class="row g-3 mb-4 no-print">
    <?php
    $coreReports = [
        ['pending_delivery.php', 'Pending Delivery Report', 'Full cash/card/GPay advance & balance breakdown for pending deliveries', 'bi-hourglass-split text-warning'],
        ['daily_orders.php', 'Daily Order Report', 'Daily orders with order value, advances, balance, and salesperson', 'bi-calendar-check text-primary'],
        ['second_advance.php', 'Second Advance Report', 'Secondary & additional advance payments with cash/card/GPay split', 'bi-cash-stack text-info'],
        ['delivery_report.php', 'Delivery Report', 'Delivered orders with balance paid on delivery and remaining balance', 'bi-box-seam text-success'],
        ['financial_summary.php', 'Overall Financial Summary', 'Total orders, value, Cash/Card/GPay collections & balance yet to realise', 'bi-pie-chart text-primary'],
    ];
    foreach ($coreReports as [$url, $title, $desc, $icon]): ?>
    <div class="col-md-4 col-lg-4">
        <a href="<?= e($url) ?>" class="text-decoration-none">
            <div class="vd-kpi-card d-flex gap-3 align-items-start">
                <div class="vd-kpi-icon bg-light"><i class="bi <?= e($icon) ?>"></i></div>
                <div>
                    <div class="vd-card-title mb-1"><?= e($title) ?></div>
                    <div class="text-muted" style="font-size:12px;"><?= e($desc) ?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="vd-card p-3 mb-3 no-print">
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="btn-group btn-group-sm flex-wrap">
            <?php
            $extraReports = [
                'outstanding' => 'Customer Outstanding',
                'branch_sales' => 'Branch Sales',
                'salesperson' => 'Salesperson Performance',
                'monthly_sales' => 'Monthly Sales',
                'product_sales' => 'Product Sales',
                'expenses' => 'Expense Report',
                'stock' => 'Stock Report',
            ];
            foreach ($extraReports as $k => $lbl): ?>
                <a href="?report=<?= e($k) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&branch_id=<?= $branchId ?>" class="btn <?= $report === $k ? 'btn-primary' : 'btn-outline-primary' ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if ($report !== ''): ?>
    <form method="get" class="row g-2 align-items-end mt-2 pt-2 border-top">
        <input type="hidden" name="report" value="<?= e($report) ?>">
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>"></div>
        <?php if (!$branchScope): ?>
        <div class="col-md-3"><label class="form-label">Branch</label><select name="branch_id" class="form-select form-select-sm"><option value="">All Branches</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Run Report</button></div>
        <div class="col-md-3 text-end"><button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button></div>
    </form>
    <?php endif; ?>
</div>

<?php if ($report === 'outstanding'):
    $rows = $pdo->query(
        "SELECT c.id, c.customer_code, c.customer_name, c.mobile_number,
                COALESCE(SUM(o.total_amount - o.adjustment_amount), 0) AS total_billed,
                COALESCE((SELECT SUM(p.amount) FROM payments p INNER JOIN orders o2 ON o2.id = p.order_id WHERE p.customer_id = c.id AND p.status='completed' AND o2.order_status <> 'cancelled'), 0) AS total_paid
         FROM customers c
         INNER JOIN orders o ON o.customer_id = c.id AND o.order_status <> 'cancelled'
         GROUP BY c.id
         HAVING (total_billed - total_paid) > 0.01
         ORDER BY (total_billed - total_paid) DESC"
    )->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Customer Outstanding Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Code</th><th>Customer</th><th>Phone</th><th class="text-end">Total Billed</th><th class="text-end">Total Paid</th><th class="text-end">Outstanding</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $bal = $r['total_billed'] - $r['total_paid']; ?>
            <tr>
                <td><code><?= e($r['customer_code']) ?></code></td>
                <td><a href="<?= e(app_url('modules/customers/view.php?id=' . (int)$r['id'])) ?>" class="text-decoration-none fw-medium"><?= e($r['customer_name']) ?></a> <?= render_whatsapp_link($r['mobile_number']) ?></td>
                <td><?= e($r['mobile_number']) ?></td>
                <td class="text-end"><?= e(format_money($r['total_billed'])) ?></td>
                <td class="text-end text-success"><?= e(format_money($r['total_paid'])) ?></td>
                <td class="text-end text-danger fw-semibold"><?= e(format_money($bal)) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No outstanding customer balances.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php elseif ($report === 'branch_sales'):
    $stmt = $pdo->prepare(
        "SELECT b.branch_name, COUNT(o.id) AS order_count, COALESCE(SUM(o.total_amount - o.adjustment_amount), 0) AS total_sales
         FROM branches b
         LEFT JOIN orders o ON o.branch_id = b.id AND o.order_status <> 'cancelled' AND o.order_date BETWEEN ? AND ?
         GROUP BY b.id ORDER BY total_sales DESC"
    );
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Branch Sales Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Branch</th><th class="text-end">Orders</th><th class="text-end">Total Sales</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?><tr><td class="fw-medium"><?= e($r['branch_name']) ?></td><td class="text-end"><?= (int)$r['order_count'] ?></td><td class="text-end fw-medium"><?= e(format_money($r['total_sales'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</div>
<?php elseif ($report === 'salesperson'):
    $stmt = $pdo->prepare(
        "SELECT s.employee_name, s.employee_code, COUNT(o.id) AS order_count, COALESCE(SUM(o.total_amount - o.adjustment_amount), 0) AS total_sales
         FROM salespersons s
         LEFT JOIN orders o ON o.salesperson_id = s.id AND o.order_status <> 'cancelled' AND o.order_date BETWEEN ? AND ?" . ($branchId > 0 ? " AND o.branch_id = " . (int)$branchId : "") . "
         GROUP BY s.id ORDER BY total_sales DESC"
    );
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Salesperson Performance</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Code</th><th>Salesperson</th><th class="text-end">Orders</th><th class="text-end">Total Sales</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?><tr><td><code><?= e($r['employee_code']) ?></code></td><td class="fw-medium"><?= e($r['employee_name']) ?></td><td class="text-end"><?= (int)$r['order_count'] ?></td><td class="text-end fw-medium"><?= e(format_money($r['total_sales'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</div>
<?php elseif ($report === 'monthly_sales'):
    $rows = $pdo->query(
        "SELECT DATE_FORMAT(order_date, '%Y-%m') AS ym, COUNT(*) AS order_count, COALESCE(SUM(total_amount - adjustment_amount), 0) AS total_sales
         FROM orders WHERE order_status <> 'cancelled' " . ($branchId > 0 ? " AND branch_id = " . (int)$branchId : "") . "
         GROUP BY ym ORDER BY ym DESC LIMIT 12"
    )->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Monthly Sales Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Month</th><th class="text-end">Orders</th><th class="text-end">Total Sales</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?><tr><td class="fw-medium"><?= e($r['ym']) ?></td><td class="text-end"><?= (int)$r['order_count'] ?></td><td class="text-end fw-medium"><?= e(format_money($r['total_sales'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</div>
<?php elseif ($report === 'product_sales'):
    $stmt = $pdo->prepare(
        "SELECT oi.item_name, SUM(oi.quantity) AS qty_sold, COALESCE(SUM(oi.line_total), 0) AS revenue
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         WHERE o.order_status <> 'cancelled' AND o.order_date BETWEEN ? AND ?" . ($branchId > 0 ? " AND o.branch_id = " . (int)$branchId : "") . "
         GROUP BY oi.item_name ORDER BY revenue DESC"
    );
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Product Sales Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Item / Product</th><th class="text-end">Qty Sold</th><th class="text-end">Revenue</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?><tr><td class="fw-medium"><?= e($r['item_name']) ?></td><td class="text-end"><?= (int)$r['qty_sold'] ?></td><td class="text-end fw-medium"><?= e(format_money($r['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</div>
<?php elseif ($report === 'expenses'):
    $stmt = $pdo->prepare(
        "SELECT ec.category_name, COUNT(e.id) AS cnt, COALESCE(SUM(e.amount), 0) AS total_amt
         FROM expense_categories ec
         LEFT JOIN expenses e ON e.category_id = ec.id AND e.expense_date BETWEEN ? AND ?" . ($branchId > 0 ? " AND e.branch_id = " . (int)$branchId : "") . "
         GROUP BY ec.id ORDER BY total_amt DESC"
    );
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Expense Summary Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>Category</th><th class="text-end">Entries</th><th class="text-end">Total Amount</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?><tr><td class="fw-medium"><?= e($r['category_name']) ?></td><td class="text-end"><?= (int)$r['cnt'] ?></td><td class="text-end fw-medium"><?= e(format_money($r['total_amt'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
</div>
<?php elseif ($report === 'stock'):
    $rows = $pdo->query("SELECT p.sku, p.product_name, pc.category_name, p.stock_quantity, p.minimum_stock, p.selling_price FROM products p LEFT JOIN product_categories pc ON pc.id = p.category_id WHERE p.status='active' ORDER BY p.stock_quantity ASC")->fetchAll();
?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Current Stock Report</h2></div>
    <div class="table-responsive"><table class="table vd-table">
        <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th class="text-end">Stock</th><th class="text-end">Min Stock</th><th class="text-end">Selling Price</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr>
                <td><code><?= e($r['sku']) ?></code></td>
                <td class="fw-medium"><?= e($r['product_name']) ?></td>
                <td><?= e($r['category_name'] ?: '—') ?></td>
                <td class="text-end"><span class="badge <?= (int)$r['stock_quantity'] <= (int)$r['minimum_stock'] ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>"><?= (int)$r['stock_quantity'] ?></span></td>
                <td class="text-end"><?= (int)$r['minimum_stock'] ?></td>
                <td class="text-end"><?= e(format_money($r['selling_price'])) ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
