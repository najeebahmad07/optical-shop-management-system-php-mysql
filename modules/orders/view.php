<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('orders.view');

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT o.*, c.customer_name, c.mobile_number, c.customer_code, ot.type_name, b.branch_name, s.employee_name AS salesperson_name
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     INNER JOIN order_types ot ON ot.id = o.order_type_id
     INNER JOIN branches b ON b.id = o.branch_id
     LEFT JOIN salespersons s ON s.id = o.salesperson_id
     WHERE o.id = ?'
);
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    set_flash('danger', 'Order not found.');
    redirect('modules/orders/index.php');
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_status') {
        require_permission('orders.edit');
        $newStatus = $_POST['order_status'] ?? $order['order_status'];
        $allowed = ['new','confirmed','processing','ready_for_delivery','partially_delivered','delivered'];
        if (in_array($newStatus, $allowed, true)) {
            $delivStatus = $order['delivery_status'];
            if ($newStatus === 'ready_for_delivery') $delivStatus = 'ready';
            if ($newStatus === 'delivered') $delivStatus = 'delivered';
            if ($newStatus === 'partially_delivered') $delivStatus = 'partially_delivered';

            $pdo->prepare('UPDATE orders SET order_status=?, delivery_status=?, updated_by=? WHERE id=?')
                ->execute([$newStatus, $delivStatus, current_user()['id'] ?? null, $id]);
            log_activity('orders', 'status_change', "Changed order {$order['order_number']} status to {$newStatus}", 'order', $id);
            set_flash('success', 'Order status updated.');
        }
        redirect('modules/orders/view.php?id=' . $id);
    }

    if ($action === 'cancel_order') {
        require_permission('orders.cancel');
        if ($order['order_status'] !== 'cancelled') {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE orders SET order_status='cancelled', delivery_status='cancelled', updated_by=? WHERE id=?")
                    ->execute([current_user()['id'] ?? null, $id]);
                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                $itemsStmt->execute([$id]);
                foreach ($itemsStmt->fetchAll() as $it) {
                    $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?')->execute([$it['quantity'], $it['product_id']]);
                    $balAfter = (int)$pdo->query('SELECT stock_quantity FROM products WHERE id = ' . (int)$it['product_id'])->fetchColumn();
                    $pdo->prepare("INSERT INTO stock_movements (product_id, branch_id, movement_type, quantity_change, balance_after, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'sale_cancel', ?, ?, 'order', ?, ?, ?)")
                        ->execute([$it['product_id'], $order['branch_id'], $it['quantity'], $balAfter, $id, 'Cancelled ' . $order['order_number'], current_user()['id'] ?? null]);
                }
                $pdo->commit();
                log_activity('orders', 'cancel', "Cancelled order {$order['order_number']}", 'order', $id);
                set_flash('warning', 'Order cancelled and product stock restored.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Failed to cancel order.');
            }
        }
        redirect('modules/orders/view.php?id=' . $id);
    }
}

$fin = get_order_financials($id);
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

$rxStmt = $pdo->prepare('SELECT * FROM prescriptions WHERE order_id = ?');
$rxStmt->execute([$id]);
$rx = $rxStmt->fetch();

$payStmt = $pdo->prepare(
    'SELECT p.*, pm.method_name, u.full_name AS received_by_name
     FROM payments p
     INNER JOIN payment_methods pm ON pm.id = p.payment_method_id
     LEFT JOIN users u ON u.id = p.received_by
     WHERE p.order_id = ?
     ORDER BY p.id ASC'
);
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$paymentMethods = $pdo->query("SELECT id, method_name FROM payment_methods WHERE status='active' ORDER BY sort_order, method_name")->fetchAll();
$waMsg = get_whatsapp_template('order_update', [
    'customer_name' => $order['customer_name'],
    'order_number' => $order['order_number'],
    'total_amount' => format_money($order['total_amount']),
    'balance' => format_money($fin['balance']),
    'status' => ucwords(str_replace('_', ' ', $order['order_status'])),
]);

$pageTitle = 'Order ' . $order['order_number'];
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Orders', 'url' => 'modules/orders/index.php'], ['label' => $order['order_number']]]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="vd-page-title d-flex align-items-center gap-2">
            <?= e($order['order_number']) ?> <?= order_status_badge($order['order_status']) ?>
        </h1>
        <small class="text-muted">Order Date: <?= e(format_date($order['order_date'])) ?> · Branch: <?= e($order['branch_name']) ?> · Type: <?= e($order['type_name']) ?></small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?= render_whatsapp_link($order['mobile_number'], $waMsg, 'WhatsApp Customer') ?>
        <a href="<?= e(app_url('modules/print/order_receipt.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print Receipt</a>
        <?php if (has_permission('orders.edit') && $order['order_status'] !== 'cancelled'): ?>
            <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit Order</a>
        <?php endif; ?>
        <?php if (has_permission('deliveries.manage') && !in_array($order['order_status'], ['delivered', 'cancelled'], true)): ?>
            <a href="<?= e(app_url('modules/deliveries/index.php?deliver_order=' . $id)) ?>" class="btn btn-success btn-sm"><i class="bi bi-box-seam me-1"></i>Process Delivery</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="vd-card mb-3">
            <div class="vd-card-header"><h2 class="vd-card-title">Order Items</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Item</th><th>Frame / Lens Details</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="fw-medium"><?= e($it['item_name']) ?></td>
                            <td>
                                <?php if ($it['frame_details']): ?><div><small>Frame: <?= e($it['frame_details']) ?></small></div><?php endif; ?>
                                <?php if ($it['lens_details']): ?><div><small>Lens: <?= e($it['lens_details']) ?></small></div><?php endif; ?>
                            </td>
                            <td class="text-end"><?= (int)$it['quantity'] ?></td>
                            <td class="text-end"><?= e(format_money($it['unit_price'])) ?></td>
                            <td class="text-end fw-medium"><?= e(format_money($it['line_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end"><?= e(format_money($order['subtotal'])) ?></td></tr>
                        <?php if ((float)$order['discount_amount'] > 0): ?>
                        <tr><td colspan="4" class="text-end">Discount</td><td class="text-end text-danger">- <?= e(format_money($order['discount_amount'])) ?></td></tr>
                        <?php endif; ?>
                        <tr><td colspan="4" class="text-end">Order Total</td><td class="text-end text-primary"><?= e(format_money($order['total_amount'])) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($rx): ?>
        <div class="vd-card p-3 mb-3">
            <h2 class="vd-card-title mb-2">Optical Prescription</h2>
            <div class="table-responsive">
                <table class="table table-sm vd-table">
                    <thead><tr><th>Eye</th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead>
                    <tbody>
                        <tr><th>Right (RE)</th><td><?= e($rx['re_sph'] ?: '—') ?></td><td><?= e($rx['re_cyl'] ?: '—') ?></td><td><?= e($rx['re_axis'] ?: '—') ?></td><td><?= e($rx['re_add'] ?: '—') ?></td></tr>
                        <tr><th>Left (LE)</th><td><?= e($rx['le_sph'] ?: '—') ?></td><td><?= e($rx['le_cyl'] ?: '—') ?></td><td><?= e($rx['le_axis'] ?: '—') ?></td><td><?= e($rx['le_add'] ?: '—') ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-2" style="font-size:12.5px;">
                <strong>PD:</strong> <?= e($rx['pd'] ?: '—') ?> |
                <strong>Lens:</strong> <?= e($rx['lens_type'] ?: '—') ?> (<?= e($rx['lens_brand'] ?: '—') ?>) |
                <strong>Frame:</strong> <?= e($rx['frame_brand'] ?: '—') ?> <?= e($rx['frame_model'] ?: '') ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Payment History</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Receipt #</th><th>Date</th><th>Stage</th><th>Method</th><th>Ref</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><code><?= e($p['payment_number']) ?></code></td>
                            <td><?= e(format_date($p['payment_date'])) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $p['payment_stage']))) ?></td>
                            <td><?= e($p['method_name']) ?></td>
                            <td><?= e($p['transaction_ref'] ?: '—') ?></td>
                            <td class="text-end fw-medium"><?= e(format_money($p['amount'])) ?></td>
                            <td><span class="badge rounded-pill <?= $p['status'] === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                            <td class="text-end"><a href="<?= e(app_url('modules/print/payment_receipt.php?id=' . (int)$p['id'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Print Receipt"><i class="bi bi-printer"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments): ?><tr><td colspan="8" class="text-center text-muted py-3">No payments recorded yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="vd-card p-3 mb-3">
            <h2 class="vd-card-title mb-2">Customer & Financial Summary</h2>
            <div class="mb-2">
                <a href="<?= e(app_url('modules/customers/view.php?id=' . (int)$order['customer_id'])) ?>" class="fw-semibold text-decoration-none"><?= e($order['customer_name']) ?></a>
                <div class="text-muted" style="font-size:12.5px;"><?= e($order['mobile_number']) ?> · <?= e($order['customer_code']) ?></div>
            </div>
            <table class="table table-sm vd-table">
                <tr><td>Order Value</td><td class="text-end fw-medium"><?= e(format_money($fin['order_total'])) ?></td></tr>
                <tr><td>First Advance</td><td class="text-end"><?= e(format_money($fin['first_advance'])) ?></td></tr>
                <tr><td>Secondary Advance</td><td class="text-end"><?= e(format_money($fin['secondary_advance'])) ?></td></tr>
                <tr><td>Additional / Balance Paid</td><td class="text-end"><?= e(format_money($fin['additional_advance'] + $fin['balance_paid'])) ?></td></tr>
                <tr><td>Total Paid</td><td class="text-end text-success fw-semibold"><?= e(format_money($fin['total_paid'])) ?></td></tr>
                <tr><th>Outstanding Balance</th><th class="text-end <?= $fin['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($fin['balance'])) ?></th></tr>
            </table>
        </div>

        <?php if (has_permission('payments.create') && $fin['balance'] > 0 && $order['order_status'] !== 'cancelled'): ?>
        <div class="vd-card p-3 mb-3">
            <h2 class="vd-card-title mb-2">Record Advance / Balance Payment</h2>
            <form method="post" action="<?= e(app_url('modules/payments/record.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $id ?>">
                <input type="hidden" name="idempotency_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <div class="mb-2">
                    <label class="form-label">Payment Stage</label>
                    <select name="payment_stage" class="form-select form-select-sm" required>
                        <?php if ($fin['first_advance'] <= 0): ?><option value="first_advance">First Advance</option><?php endif; ?>
                        <option value="secondary_advance" <?= ($fin['first_advance'] > 0 && $fin['secondary_advance'] <= 0) ? 'selected' : '' ?>>Secondary Advance</option>
                        <option value="additional_advance">Additional Advance</option>
                        <option value="balance_payment">Final Balance Payment</option>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Date</label><input type="date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6"><label class="form-label">Amount *</label><input type="number" step="0.01" min="0.01" max="<?= e((string)$fin['balance']) ?>" name="amount" class="form-control form-control-sm" value="<?= e((string)$fin['balance']) ?>" required></div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method_id" class="form-select form-select-sm" required>
                        <?php foreach ($paymentMethods as $pm): ?><option value="<?= (int)$pm['id'] ?>"><?= e($pm['method_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label">Transaction Ref</label><input type="text" name="transaction_ref" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Record Payment</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (has_permission('orders.edit') && $order['order_status'] !== 'cancelled'): ?>
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-2">Update Order Status</h2>
            <form method="post" class="d-flex gap-2 mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <select name="order_status" class="form-select form-select-sm">
                    <?php foreach (['new','confirmed','processing','ready_for_delivery','partially_delivered','delivered'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
            </form>
            <?php if (has_permission('orders.cancel')): ?>
            <form method="post" onsubmit="return confirm('Cancel this order and restore stock?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel_order">
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel Order</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
