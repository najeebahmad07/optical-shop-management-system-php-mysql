<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/_print_layout.php';
require_permission('deliveries.view');

$orderId = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT o.*, c.customer_name, c.mobile_number, ot.type_name, b.branch_name FROM orders o INNER JOIN customers c ON c.id=o.customer_id INNER JOIN order_types ot ON ot.id=o.order_type_id INNER JOIN branches b ON b.id=o.branch_id WHERE o.id=?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) exit('Order not found.');

$fin = get_order_financials($orderId);
$delStmt = $pdo->prepare('SELECT * FROM deliveries WHERE order_id = ? ORDER BY id DESC LIMIT 1');
$delStmt->execute([$orderId]);
$del = $delStmt->fetch();

print_header('Delivery Receipt');
?>
<div class="row mb-3">
    <div class="col-6">
        <div><strong>Customer:</strong> <?= e($order['customer_name']) ?></div>
        <div><strong>Phone:</strong> <?= e($order['mobile_number']) ?></div>
        <div><strong>Order Type:</strong> <?= e($order['type_name']) ?></div>
    </div>
    <div class="col-6 text-end">
        <div><strong>Order #:</strong> <?= e($order['order_number']) ?></div>
        <div><strong>Delivery #:</strong> <?= e($del['delivery_number'] ?? '—') ?></div>
        <div><strong>Delivery Date:</strong> <?= e(format_date($del['delivery_date'] ?? $order['delivered_date'])) ?></div>
    </div>
</div>
<table class="table table-bordered table-sm mb-3">
    <tr><th>Order Value</th><td class="text-end"><?= e(format_money($fin['order_total'])) ?></td></tr>
    <tr><th>Total Paid</th><td class="text-end text-success"><?= e(format_money($fin['total_paid'])) ?></td></tr>
    <tr><th>Balance Paid on Delivery</th><td class="text-end"><?= e(format_money($del['balance_paid_now'] ?? 0)) ?></td></tr>
    <tr><th>Remaining Balance</th><th class="text-end text-danger"><?= e(format_money($fin['balance'])) ?></th></tr>
</table>
<?php print_footer(); ?>
