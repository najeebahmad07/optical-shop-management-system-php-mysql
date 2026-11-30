<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/_print_layout.php';
require_permission('customers.view');

$cid = (int)($_GET['customer_id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->execute([$cid]);
$c = $stmt->fetch();
if (!$c) exit('Customer not found.');

$orders = $pdo->prepare("SELECT o.*, ot.type_name, (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id=o.id AND p.status='completed') AS paid FROM orders o INNER JOIN order_types ot ON ot.id=o.order_type_id WHERE o.customer_id=? AND o.order_status<>'cancelled' ORDER BY o.order_date DESC");
$orders->execute([$cid]);
$orders = $orders->fetchAll();

print_header('Customer Statement');
?>
<div class="mb-3">
    <div><strong>Customer:</strong> <?= e($c['customer_name']) ?> (<code><?= e($c['customer_code']) ?></code>)</div>
    <div><strong>Phone:</strong> <?= e($c['mobile_number']) ?></div>
    <?php if ($c['address']): ?><div><strong>Address:</strong> <?= e($c['address']) ?></div><?php endif; ?>
</div>
<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>Order #</th><th>Date</th><th>Type</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
    <tbody>
    <?php $tTot = $tPaid = 0; foreach ($orders as $o):
        $tot = (float)$o['total_amount'] - (float)$o['adjustment_amount'];
        $paid = (float)$o['paid'];
        $tTot += $tot; $tPaid += $paid;
    ?>
        <tr>
            <td><?= e($o['order_number']) ?></td>
            <td><?= e(format_date($o['order_date'])) ?></td>
            <td><?= e($o['type_name']) ?></td>
            <td class="text-end"><?= e(format_money($tot)) ?></td>
            <td class="text-end"><?= e(format_money($paid)) ?></td>
            <td class="text-end"><?= e(format_money($tot - $paid)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><th colspan="3">TOTALS</th><th class="text-end"><?= e(format_money($tTot)) ?></th><th class="text-end"><?= e(format_money($tPaid)) ?></th><th class="text-end text-danger"><?= e(format_money($tTot - $tPaid)) ?></th></tr>
    </tfoot>
</table>
<?php print_footer(); ?>
