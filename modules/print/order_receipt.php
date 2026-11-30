<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/_print_layout.php';
require_permission('orders.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT o.*, c.customer_name, c.mobile_number, c.address, ot.type_name, b.branch_name, s.employee_name FROM orders o INNER JOIN customers c ON c.id=o.customer_id INNER JOIN order_types ot ON ot.id=o.order_type_id INNER JOIN branches b ON b.id=o.branch_id LEFT JOIN salespersons s ON s.id=o.salesperson_id WHERE o.id=?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) exit('Order not found.');

$fin = get_order_financials($id);
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

print_header('Order Receipt');
?>
<div class="row mb-3">
    <div class="col-6">
        <div><strong>Customer:</strong> <?= e($order['customer_name']) ?></div>
        <div><strong>Phone:</strong> <?= e($order['mobile_number']) ?></div>
        <?php if ($order['address']): ?><div><strong>Address:</strong> <?= e($order['address']) ?></div><?php endif; ?>
    </div>
    <div class="col-6 text-end">
        <div><strong>Order #:</strong> <?= e($order['order_number']) ?></div>
        <div><strong>Date:</strong> <?= e(format_date($order['order_date'])) ?></div>
        <div><strong>Type:</strong> <?= e($order['type_name']) ?></div>
        <div><strong>Branch:</strong> <?= e($order['branch_name']) ?></div>
    </div>
</div>
<table class="table table-bordered table-sm mb-3">
    <thead class="table-light"><tr><th>Item</th><th>Details</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr>
            <td><?= e($it['item_name']) ?></td>
            <td><?= e(trim($it['frame_details'] . ' ' . $it['lens_details']) ?: '—') ?></td>
            <td class="text-end"><?= (int)$it['quantity'] ?></td>
            <td class="text-end"><?= e(format_money($it['unit_price'])) ?></td>
            <td class="text-end"><?= e(format_money($it['line_total'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<div class="row justify-content-end">
    <div class="col-5">
        <table class="table table-sm">
            <tr><td>Subtotal</td><td class="text-end"><?= e(format_money($order['subtotal'])) ?></td></tr>
            <?php if ((float)$order['discount_amount'] > 0): ?><tr><td>Discount</td><td class="text-end">- <?= e(format_money($order['discount_amount'])) ?></td></tr><?php endif; ?>
            <tr><th>Order Total</th><th class="text-end"><?= e(format_money($fin['order_total'])) ?></th></tr>
            <tr><td>Total Paid</td><td class="text-end text-success"><?= e(format_money($fin['total_paid'])) ?></td></tr>
            <tr><th>Balance Due</th><th class="text-end text-danger"><?= e(format_money($fin['balance'])) ?></th></tr>
        </table>
    </div>
</div>
<?php print_footer(); ?>
