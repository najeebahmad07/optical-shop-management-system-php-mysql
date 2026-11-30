<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('deliveries.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    require_permission('deliveries.manage');

    $orderId = (int)($_POST['order_id'] ?? 0);
    $deliveryDate = $_POST['delivery_date'] ?? date('Y-m-d');
    $deliveryType = ($_POST['delivery_type'] ?? 'full') === 'partial' ? 'partial' : 'full';
    $balancePaidNow = max(0, round((float)($_POST['balance_paid_now'] ?? 0), 2));
    $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0);
    $paymentRef = trim($_POST['transaction_ref'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order || $order['order_status'] === 'cancelled') {
            throw new RuntimeException('Order not found or cancelled.');
        }

        $fin = get_order_financials($orderId);
        $reqFullPay = get_setting('require_full_payment_on_delivery', '0') === '1';
        if ($reqFullPay && $deliveryType === 'full' && ($fin['balance'] - $balancePaidNow) > 0.01) {
            throw new RuntimeException('Full payment is required before marking this order as delivered.');
        }
        if ($balancePaidNow > $fin['balance'] + 0.01) {
            throw new RuntimeException('Payment exceeds outstanding balance.');
        }

        $paymentId = null;
        if ($balancePaidNow > 0) {
            if ($paymentMethodId <= 0) {
                throw new RuntimeException('Please select a payment method for the balance payment.');
            }
            $payNum = generate_sequence_number('payments', 'payment_number', 'PAY-');
            $pdo->prepare(
                "INSERT INTO payments (payment_number, order_id, customer_id, branch_id, payment_date, payment_stage, payment_method_id, amount, transaction_ref, received_by, status, notes)
                 VALUES (?, ?, ?, ?, ?, 'balance_payment', ?, ?, ?, ?, 'completed', 'Balance collected during delivery')"
            )->execute([$payNum, $orderId, $order['customer_id'], $order['branch_id'], $deliveryDate, $paymentMethodId, $balancePaidNow, $paymentRef ?: null, current_user()['id'] ?? null]);
            $paymentId = (int)$pdo->lastInsertId();
        }

        $delNum = generate_sequence_number('deliveries', 'delivery_number', 'DEL-');
        $pdo->prepare(
            'INSERT INTO deliveries (delivery_number, order_id, branch_id, delivery_date, delivery_type, balance_paid_now, payment_id, delivered_by, notes)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([$delNum, $orderId, $order['branch_id'], $deliveryDate, $deliveryType, $balancePaidNow, $paymentId, current_user()['id'] ?? null, $notes]);

        $newOrderStatus = $deliveryType === 'partial' ? 'partially_delivered' : 'delivered';
        $newDelivStatus = $deliveryType === 'partial' ? 'partially_delivered' : 'delivered';
        $pdo->prepare('UPDATE orders SET order_status=?, delivery_status=?, delivered_date=?, updated_by=? WHERE id=?')
            ->execute([$newOrderStatus, $newDelivStatus, $deliveryDate, current_user()['id'] ?? null, $orderId]);

        $pdo->commit();
        log_activity('deliveries', 'deliver', "Processed {$deliveryType} delivery {$delNum} for {$order['order_number']}", 'order', $orderId);
        set_flash('success', "Delivery {$delNum} recorded for {$order['order_number']}.");
        redirect('modules/deliveries/index.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', $e->getMessage());
        redirect('modules/deliveries/index.php?deliver_order=' . $orderId);
    }
}

$deliverOrderId = (int)($_GET['deliver_order'] ?? 0);
$deliverOrder = null;
$deliverFin = null;
if ($deliverOrderId > 0) {
    $s = $pdo->prepare('SELECT o.*, c.customer_name, c.mobile_number FROM orders o INNER JOIN customers c ON c.id = o.customer_id WHERE o.id = ?');
    $s->execute([$deliverOrderId]);
    $deliverOrder = $s->fetch();
    if ($deliverOrder) {
        $deliverFin = get_order_financials($deliverOrderId);
    }
}

$filter = $_GET['filter'] ?? 'pending';
$where = ["o.order_status <> 'cancelled'"];
$params = [];
if ($branchScope) {
    $where[] = 'o.branch_id = ?';
    $params[] = $branchScope;
}
if ($filter === 'pending') {
    $where[] = "o.delivery_status IN ('pending','ready','partially_delivered')";
} elseif ($filter === 'ready') {
    $where[] = "o.delivery_status = 'ready'";
} elseif ($filter === 'overdue') {
    $where[] = "o.delivery_status IN ('pending','ready','partially_delivered') AND o.expected_delivery_date IS NOT NULL AND o.expected_delivery_date < CURDATE()";
} elseif ($filter === 'delivered') {
    $where[] = "o.delivery_status = 'delivered'";
}

$sql = "SELECT o.*, c.customer_name, c.mobile_number, ot.type_name, b.branch_name,
        (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.order_id = o.id AND p.status = 'completed') AS total_paid
        FROM orders o
        INNER JOIN customers c ON c.id = o.customer_id
        INNER JOIN order_types ot ON ot.id = o.order_type_id
        INNER JOIN branches b ON b.id = o.branch_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY o.expected_delivery_date ASC, o.order_date DESC
        LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$paymentMethods = $pdo->query("SELECT id, method_name FROM payment_methods WHERE status='active' ORDER BY sort_order, method_name")->fetchAll();
$pageTitle = 'Delivery Management';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Deliveries']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Delivery Management</h1>
    <div class="btn-group btn-group-sm">
        <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>">Pending</a>
        <a href="?filter=ready" class="btn <?= $filter === 'ready' ? 'btn-primary' : 'btn-outline-primary' ?>">Ready</a>
        <a href="?filter=overdue" class="btn <?= $filter === 'overdue' ? 'btn-danger' : 'btn-outline-danger' ?>">Overdue</a>
        <a href="?filter=delivered" class="btn <?= $filter === 'delivered' ? 'btn-success' : 'btn-outline-success' ?>">Delivered</a>
    </div>
</div>

<?php if ($deliverOrder && has_permission('deliveries.manage')): ?>
<div class="vd-card p-3 mb-3 border-primary">
    <h2 class="vd-card-title mb-2">Confirm Delivery: <?= e($deliverOrder['order_number']) ?> — <?= e($deliverOrder['customer_name']) ?></h2>
    <div class="alert alert-info py-2 mb-3" style="font-size:13px;">
        Order Total: <strong><?= e(format_money($deliverFin['order_total'])) ?></strong> |
        Paid So Far: <strong><?= e(format_money($deliverFin['total_paid'])) ?></strong> |
        Outstanding Balance: <strong class="text-danger"><?= e(format_money($deliverFin['balance'])) ?></strong>
    </div>
    <form method="post" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$deliverOrder['id'] ?>">
        <div class="col-md-2"><label class="form-label">Delivery Date</label><input type="date" name="delivery_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-2">
            <label class="form-label">Delivery Type</label>
            <select name="delivery_type" class="form-select form-select-sm">
                <option value="full">Full Delivery</option>
                <?php if (get_setting('allow_partial_delivery', '1') === '1'): ?><option value="partial">Partial Delivery</option><?php endif; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Balance Paid Now</label><input type="number" step="0.01" min="0" max="<?= e((string)$deliverFin['balance']) ?>" name="balance_paid_now" class="form-control form-control-sm" value="<?= e((string)$deliverFin['balance']) ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Payment Method</label>
            <select name="payment_method_id" class="form-select form-select-sm">
                <?php foreach ($paymentMethods as $pm): ?><option value="<?= (int)$pm['id'] ?>"><?= e($pm['method_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Delivery notes"></div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-success btn-sm w-100">Confirm</button>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Order ID</th><th>Order Date</th><th>Expected</th><th>Customer</th><th>Type</th><th>Branch</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Delivery</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <?php
                    $bal = round((float)$o['total_amount'] - (float)$o['adjustment_amount'] - (float)$o['total_paid'], 2);
                    $readyMsg = get_whatsapp_template('order_ready', [
                        'customer_name' => $o['customer_name'],
                        'order_number' => $o['order_number'],
                        'total_amount' => format_money($o['total_amount']),
                        'balance' => format_money($bal),
                        'status' => 'Ready for Delivery',
                    ]);
                ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$o['id'])) ?>" class="fw-medium text-decoration-none"><?= e($o['order_number']) ?></a></td>
                    <td><?= e(format_date($o['order_date'])) ?></td>
                    <td><?= e(format_date($o['expected_delivery_date'])) ?></td>
                    <td><?= e($o['customer_name']) ?> <?= render_whatsapp_link($o['mobile_number'], $readyMsg, 'Send Ready Msg') ?></td>
                    <td><?= e($o['type_name']) ?></td>
                    <td><?= e($o['branch_name']) ?></td>
                    <td class="text-end"><?= e(format_money($o['total_amount'])) ?></td>
                    <td class="text-end text-success"><?= e(format_money($o['total_paid'])) ?></td>
                    <td class="text-end <?= $bal > 0 ? 'text-danger fw-medium' : '' ?>"><?= e(format_money($bal)) ?></td>
                    <td><?= delivery_status_badge($o['delivery_status']) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($o['delivery_status'] !== 'delivered' && has_permission('deliveries.manage')): ?>
                            <a href="?deliver_order=<?= (int)$o['id'] ?>" class="btn btn-success btn-sm">Deliver</a>
                        <?php else: ?>
                            <a href="<?= e(app_url('modules/print/delivery_receipt.php?id=' . (int)$o['id'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="11" class="text-center text-muted py-4">No orders matching this filter.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
