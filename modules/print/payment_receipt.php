<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/_print_layout.php';
require_permission('payments.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT p.*, o.order_number, o.total_amount, c.customer_name, c.mobile_number, pm.method_name, b.branch_name
     FROM payments p
     INNER JOIN orders o ON o.id = p.order_id
     INNER JOIN customers c ON c.id = p.customer_id
     INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
     INNER JOIN branches b ON b.id = p.branch_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) exit('Payment not found.');

$fin = get_order_financials((int)$p['order_id']);
$title = $p['payment_stage'] === 'balance_payment' ? 'Final Payment Receipt' : 'Advance Payment Receipt';
print_header($title);
?>
<div class="row mb-3">
    <div class="col-6">
        <div><strong>Customer:</strong> <?= e($p['customer_name']) ?></div>
        <div><strong>Phone:</strong> <?= e($p['mobile_number']) ?></div>
        <div><strong>Branch:</strong> <?= e($p['branch_name']) ?></div>
    </div>
    <div class="col-6 text-end">
        <div><strong>Receipt #:</strong> <?= e($p['payment_number']) ?></div>
        <div><strong>Order #:</strong> <?= e($p['order_number']) ?></div>
        <div><strong>Date:</strong> <?= e(format_date($p['payment_date'])) ?></div>
    </div>
</div>
<table class="table table-bordered table-sm mb-3">
    <tr><th>Payment Stage</th><td><?= e(ucwords(str_replace('_', ' ', $p['payment_stage']))) ?></td></tr>
    <tr><th>Payment Method</th><td><?= e($p['method_name']) ?> <?= $p['transaction_ref'] ? '(' . e($p['transaction_ref']) . ')' : '' ?></td></tr>
    <tr><th>Amount Received</th><td class="fw-bold fs-6 text-success"><?= e(format_money($p['amount'])) ?></td></tr>
    <tr><th>Order Total</th><td><?= e(format_money($fin['order_total'])) ?></td></tr>
    <tr><th>Total Paid to Date</th><td><?= e(format_money($fin['total_paid'])) ?></td></tr>
    <tr><th>Remaining Balance</th><td class="fw-bold text-danger"><?= e(format_money($fin['balance'])) ?></td></tr>
</table>
<?php print_footer(); ?>
