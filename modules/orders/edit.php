<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('orders.edit');

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order || $order['order_status'] === 'cancelled') {
    set_flash('danger', 'Order not found or cancelled.');
    redirect('modules/orders/index.php');
}

if (is_post()) {
    verify_csrf();
    $orderDate = $_POST['order_date'] ?? $order['order_date'];
    $salespersonId = !empty($_POST['salesperson_id']) ? (int)$_POST['salesperson_id'] : null;
    $orderTypeId = (int)($_POST['order_type_id'] ?? $order['order_type_id']);
    $expectedDelivery = !empty($_POST['expected_delivery_date']) ? $_POST['expected_delivery_date'] : null;
    $discount = max(0, (float)($_POST['discount_amount'] ?? 0));
    $total = max(0, round((float)$order['subtotal'] - $discount, 2));
    $notes = trim($_POST['notes'] ?? '');

    $pdo->prepare('UPDATE orders SET order_date=?, salesperson_id=?, order_type_id=?, expected_delivery_date=?, discount_amount=?, total_amount=?, notes=?, updated_by=? WHERE id=?')
        ->execute([$orderDate, $salespersonId, $orderTypeId, $expectedDelivery, $discount, $total, $notes, current_user()['id'] ?? null, $id]);

    // Update or insert prescription
    $rxExists = (bool)$pdo->query("SELECT id FROM prescriptions WHERE order_id = {$id}")->fetchColumn();
    $rxParams = [
        trim($_POST['re_sph'] ?? ''), trim($_POST['re_cyl'] ?? ''), trim($_POST['re_axis'] ?? ''), trim($_POST['re_add'] ?? ''),
        trim($_POST['le_sph'] ?? ''), trim($_POST['le_cyl'] ?? ''), trim($_POST['le_axis'] ?? ''), trim($_POST['le_add'] ?? ''),
        trim($_POST['pd'] ?? ''), trim($_POST['lens_type'] ?? ''), trim($_POST['lens_brand'] ?? ''),
        trim($_POST['frame_brand'] ?? ''), trim($_POST['frame_model'] ?? '')
    ];
    if ($rxExists) {
        $pdo->prepare('UPDATE prescriptions SET re_sph=?, re_cyl=?, re_axis=?, re_add=?, le_sph=?, le_cyl=?, le_axis=?, le_add=?, pd=?, lens_type=?, lens_brand=?, frame_brand=?, frame_model=? WHERE order_id=?')
            ->execute(array_merge($rxParams, [$id]));
    } elseif (implode('', $rxParams) !== '') {
        $pdo->prepare('INSERT INTO prescriptions (order_id, customer_id, re_sph, re_cyl, re_axis, re_add, le_sph, le_cyl, le_axis, le_add, pd, lens_type, lens_brand, frame_brand, frame_model) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute(array_merge([$id, $order['customer_id']], $rxParams));
    }

    log_activity('orders', 'update', "Edited order {$order['order_number']}", 'order', $id, ['total_amount' => $order['total_amount']], ['total_amount' => $total]);
    set_flash('success', 'Order updated successfully.');
    redirect('modules/orders/view.php?id=' . $id);
}

$rxStmt = $pdo->prepare('SELECT * FROM prescriptions WHERE order_id = ?');
$rxStmt->execute([$id]);
$rx = $rxStmt->fetch() ?: [];
$salespersons = $pdo->query("SELECT id, employee_name FROM salespersons WHERE status='active' ORDER BY employee_name")->fetchAll();
$orderTypes = $pdo->query("SELECT id, type_name FROM order_types WHERE status='active' ORDER BY type_name")->fetchAll();

$pageTitle = 'Edit Order ' . $order['order_number'];
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Orders', 'url' => 'modules/orders/index.php'], ['label' => $order['order_number'], 'url' => 'modules/orders/view.php?id=' . $id], ['label' => 'Edit']]);
?>
<h1 class="vd-page-title mb-3">Edit Order <?= e($order['order_number']) ?></h1>
<div class="vd-card p-4" style="max-width: 820px;">
    <form method="post">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label class="form-label">Order Date</label><input type="date" name="order_date" class="form-control" value="<?= e($order['order_date']) ?>"></div>
            <div class="col-md-4">
                <label class="form-label">Order Type</label>
                <select name="order_type_id" class="form-select">
                    <?php foreach ($orderTypes as $ot): ?><option value="<?= (int)$ot['id'] ?>" <?= (int)$order['order_type_id'] === (int)$ot['id'] ? 'selected' : '' ?>><?= e($ot['type_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Salesperson</label>
                <select name="salesperson_id" class="form-select">
                    <option value="">-- Select --</option>
                    <?php foreach ($salespersons as $sp): ?><option value="<?= (int)$sp['id'] ?>" <?= (int)$order['salesperson_id'] === (int)$sp['id'] ? 'selected' : '' ?>><?= e($sp['employee_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Expected Delivery</label><input type="date" name="expected_delivery_date" class="form-control" value="<?= e($order['expected_delivery_date'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Discount (Subtotal: <?= e(format_money($order['subtotal'])) ?>)</label><input type="number" step="0.01" min="0" name="discount_amount" class="form-control" value="<?= e((string)$order['discount_amount']) ?>"></div>
            <div class="col-md-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($order['notes'] ?? '') ?></textarea></div>
        </div>
        <h2 class="vd-card-title mb-2">Optical Prescription</h2>
        <div class="row g-2 mb-3">
            <div class="col-md-3"><label class="form-label">RE SPH</label><input type="text" name="re_sph" class="form-control form-control-sm" value="<?= e($rx['re_sph'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">RE CYL</label><input type="text" name="re_cyl" class="form-control form-control-sm" value="<?= e($rx['re_cyl'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">RE AXIS</label><input type="text" name="re_axis" class="form-control form-control-sm" value="<?= e($rx['re_axis'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">RE ADD</label><input type="text" name="re_add" class="form-control form-control-sm" value="<?= e($rx['re_add'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">LE SPH</label><input type="text" name="le_sph" class="form-control form-control-sm" value="<?= e($rx['le_sph'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">LE CYL</label><input type="text" name="le_cyl" class="form-control form-control-sm" value="<?= e($rx['le_cyl'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">LE AXIS</label><input type="text" name="le_axis" class="form-control form-control-sm" value="<?= e($rx['le_axis'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">LE ADD</label><input type="text" name="le_add" class="form-control form-control-sm" value="<?= e($rx['le_add'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label">PD</label><input type="text" name="pd" class="form-control form-control-sm" value="<?= e($rx['pd'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">Lens Type</label><input type="text" name="lens_type" class="form-control form-control-sm" value="<?= e($rx['lens_type'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">Lens Brand</label><input type="text" name="lens_brand" class="form-control form-control-sm" value="<?= e($rx['lens_brand'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label">Frame Brand</label><input type="text" name="frame_brand" class="form-control form-control-sm" value="<?= e($rx['frame_brand'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label">Frame Model</label><input type="text" name="frame_model" class="form-control form-control-sm" value="<?= e($rx['frame_model'] ?? '') ?>"></div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
            <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
