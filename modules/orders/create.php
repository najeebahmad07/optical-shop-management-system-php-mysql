<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('orders.create');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    $customerId = (int)($_POST['customer_id'] ?? 0);
    $newCustName = trim($_POST['new_customer_name'] ?? '');
    $newCustPhone = trim($_POST['new_customer_phone'] ?? '');
    $branchId = $branchScope ?: (int)($_POST['branch_id'] ?? 0);
    $salespersonId = !empty($_POST['salesperson_id']) ? (int)$_POST['salesperson_id'] : null;
    $orderTypeId = (int)($_POST['order_type_id'] ?? 0);
    $orderDate = $_POST['order_date'] ?? date('Y-m-d');
    $expectedDelivery = !empty($_POST['expected_delivery_date']) ? $_POST['expected_delivery_date'] : null;
    $discountAmount = max(0, (float)($_POST['discount_amount'] ?? 0));
    $orderNotes = trim($_POST['notes'] ?? '');
    $firstAdvance = max(0, (float)($_POST['first_advance'] ?? 0));
    $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0);
    $paymentRef = trim($_POST['transaction_ref'] ?? '');

    $itemNames = $_POST['item_name'] ?? [];
    $itemProductIds = $_POST['product_id'] ?? [];
    $itemFrames = $_POST['frame_details'] ?? [];
    $itemLenses = $_POST['lens_details'] ?? [];
    $itemQtys = $_POST['quantity'] ?? [];
    $itemPrices = $_POST['unit_price'] ?? [];

    if ($customerId <= 0 && ($newCustName === '' || $newCustPhone === '')) {
        set_flash('danger', 'Please select an existing customer or enter new customer name and mobile.');
        redirect('modules/orders/create.php');
    }
    if ($branchId <= 0 || $orderTypeId <= 0) {
        set_flash('danger', 'Branch and Order Type are required.');
        redirect('modules/orders/create.php');
    }

    $items = [];
    $subtotal = 0.0;
    for ($i = 0; $i < count($itemNames); $i++) {
        $name = trim($itemNames[$i] ?? '');
        $qty = max(1, (int)($itemQtys[$i] ?? 1));
        $price = max(0, (float)($itemPrices[$i] ?? 0));
        if ($name === '' && empty($itemProductIds[$i])) {
            continue;
        }
        $lineTotal = round($qty * $price, 2);
        $subtotal += $lineTotal;
        $items[] = [
            'product_id' => !empty($itemProductIds[$i]) ? (int)$itemProductIds[$i] : null,
            'item_name' => $name !== '' ? $name : 'Optical Item',
            'frame_details' => trim($itemFrames[$i] ?? ''),
            'lens_details' => trim($itemLenses[$i] ?? ''),
            'quantity' => $qty,
            'unit_price' => $price,
            'line_total' => $lineTotal,
        ];
    }

    if (empty($items)) {
        set_flash('danger', 'Please add at least one order item.');
        redirect('modules/orders/create.php');
    }

    $totalAmount = max(0, round($subtotal - $discountAmount, 2));
    if ($firstAdvance > $totalAmount) {
        set_flash('danger', 'First advance cannot exceed total order value.');
        redirect('modules/orders/create.php');
    }
    if ($firstAdvance > 0 && $paymentMethodId <= 0) {
        set_flash('danger', 'Please select a payment method for the first advance.');
        redirect('modules/orders/create.php');
    }

    try {
        $pdo->beginTransaction();

        if ($customerId <= 0) {
            $custCode = generate_sequence_number('customers', 'customer_code', 'CUST-');
            $pdo->prepare('INSERT INTO customers (customer_code, customer_name, mobile_number, branch_id, created_by) VALUES (?,?,?,?,?)')
                ->execute([$custCode, $newCustName, $newCustPhone, $branchId, current_user()['id'] ?? null]);
            $customerId = (int)$pdo->lastInsertId();
        }

        $orderNumber = generate_sequence_number('orders', 'order_number', get_setting('order_prefix', 'VP-ORD-') ?: 'VP-ORD-');
        $pdo->prepare(
            "INSERT INTO orders (order_number, order_date, customer_id, branch_id, salesperson_id, order_type_id, subtotal, discount_amount, total_amount, expected_delivery_date, order_status, delivery_status, notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?, 'confirmed', 'pending', ?, ?)"
        )->execute([
            $orderNumber, $orderDate, $customerId, $branchId, $salespersonId, $orderTypeId,
            $subtotal, $discountAmount, $totalAmount, $expectedDelivery, $orderNotes, current_user()['id'] ?? null
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $oiStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, item_name, frame_details, lens_details, quantity, unit_price, line_total) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($items as $it) {
            $oiStmt->execute([$orderId, $it['product_id'], $it['item_name'], $it['frame_details'], $it['lens_details'], $it['quantity'], $it['unit_price'], $it['line_total']]);
            if ($it['product_id']) {
                $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?')->execute([$it['quantity'], $it['product_id']]);
                $balAfter = (int)$pdo->query('SELECT stock_quantity FROM products WHERE id = ' . (int)$it['product_id'])->fetchColumn();
                $pdo->prepare("INSERT INTO stock_movements (product_id, branch_id, movement_type, quantity_change, balance_after, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'sale', ?, ?, 'order', ?, ?, ?)")
                    ->execute([$it['product_id'], $branchId, -$it['quantity'], $balAfter, $orderId, 'Order ' . $orderNumber, current_user()['id'] ?? null]);
            }
        }

        // Save optical prescription if any field provided
        $rxFields = ['re_sph','re_cyl','re_axis','re_add','le_sph','le_cyl','le_axis','le_add','pd','lens_type','lens_brand','frame_brand','frame_model'];
        $hasRx = false;
        foreach ($rxFields as $rf) {
            if (trim($_POST[$rf] ?? '') !== '') {
                $hasRx = true;
                break;
            }
        }
        if ($hasRx) {
            $pdo->prepare(
                'INSERT INTO prescriptions (order_id, customer_id, re_sph, re_cyl, re_axis, re_add, le_sph, le_cyl, le_axis, le_add, pd, lens_type, lens_brand, frame_brand, frame_model)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $orderId, $customerId,
                trim($_POST['re_sph'] ?? ''), trim($_POST['re_cyl'] ?? ''), trim($_POST['re_axis'] ?? ''), trim($_POST['re_add'] ?? ''),
                trim($_POST['le_sph'] ?? ''), trim($_POST['le_cyl'] ?? ''), trim($_POST['le_axis'] ?? ''), trim($_POST['le_add'] ?? ''),
                trim($_POST['pd'] ?? ''), trim($_POST['lens_type'] ?? ''), trim($_POST['lens_brand'] ?? ''),
                trim($_POST['frame_brand'] ?? ''), trim($_POST['frame_model'] ?? '')
            ]);
        }

        if ($firstAdvance > 0) {
            $payNum = generate_sequence_number('payments', 'payment_number', 'PAY-');
            $pdo->prepare(
                "INSERT INTO payments (payment_number, order_id, customer_id, branch_id, payment_date, payment_stage, payment_method_id, amount, transaction_ref, received_by, status, notes)
                 VALUES (?, ?, ?, ?, ?, 'first_advance', ?, ?, ?, ?, 'completed', 'First advance at order creation')"
            )->execute([$payNum, $orderId, $customerId, $branchId, $orderDate, $paymentMethodId, $firstAdvance, $paymentRef ?: null, current_user()['id'] ?? null]);
        }

        $pdo->commit();
        log_activity('orders', 'create', "Created order {$orderNumber} (Total: {$totalAmount})", 'order', $orderId);
        set_flash('success', "Order {$orderNumber} created successfully.");
        redirect('modules/orders/view.php?id=' . $orderId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Order create failed: ' . $e->getMessage());
        set_flash('danger', 'Unable to create order. Please verify inputs and try again.');
        redirect('modules/orders/create.php');
    }
}

$preCustomerId = (int)($_GET['customer_id'] ?? 0);
$preCustomer = null;
if ($preCustomerId > 0) {
    $s = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $s->execute([$preCustomerId]);
    $preCustomer = $s->fetch();
}

$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$salespersons = $pdo->query("SELECT id, employee_name FROM salespersons WHERE status='active' ORDER BY employee_name")->fetchAll();
$orderTypes = $pdo->query("SELECT id, type_name, requires_prescription FROM order_types WHERE status='active' ORDER BY is_system DESC, type_name")->fetchAll();
$paymentMethods = $pdo->query("SELECT id, method_name FROM payment_methods WHERE status='active' ORDER BY sort_order, method_name")->fetchAll();
$products = $pdo->query("SELECT id, product_name, sku, selling_price FROM products WHERE status='active' ORDER BY product_name")->fetchAll();

$pageTitle = 'Create Order';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Orders', 'url' => 'modules/orders/index.php'], ['label' => 'Create Order']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Create New Order</h1></div>

<form method="post" id="orderForm">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="vd-card p-3 mb-3">
                <h2 class="vd-card-title mb-3">1. Customer & Order Info</h2>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Select Existing Customer</label>
                        <input type="text" id="custSearch" class="form-control" placeholder="Type name or phone..." value="<?= e($preCustomer ? ($preCustomer['customer_name'] . ' (' . $preCustomer['mobile_number'] . ')') : '') ?>">
                        <input type="hidden" name="customer_id" id="customerId" value="<?= (int)($preCustomer['id'] ?? 0) ?>">
                        <div id="custResults" class="list-group position-absolute shadow-sm" style="z-index:1000; max-height:200px; overflow:auto;"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Or New Customer Name</label>
                        <input type="text" name="new_customer_name" id="newCustName" class="form-control" placeholder="If new customer">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">New Customer Phone</label>
                        <input type="text" name="new_customer_phone" id="newCustPhone" class="form-control" placeholder="10-digit mobile">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Order Date *</label>
                        <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Branch *</label>
                        <select name="branch_id" class="form-select" required <?= $branchScope ? 'readonly' : '' ?>>
                            <?php foreach ($branches as $b): ?>
                                <?php if ($branchScope && (int)$b['id'] !== $branchScope) continue; ?>
                                <option value="<?= (int)$b['id'] ?>"><?= e($b['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Order Type *</label>
                        <select name="order_type_id" id="orderTypeSelect" class="form-select" required>
                            <?php foreach ($orderTypes as $ot): ?>
                                <option value="<?= (int)$ot['id'] ?>" data-rx="<?= (int)$ot['requires_prescription'] ?>"><?= e($ot['type_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Salesperson</label>
                        <select name="salesperson_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($salespersons as $sp): ?>
                                <option value="<?= (int)$sp['id'] ?>"><?= e($sp['employee_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="vd-card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="vd-card-title">2. Order Items</h2>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn"><i class="bi bi-plus-lg me-1"></i>Add Item</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm vd-table" id="itemsTable">
                        <thead><tr><th>Product (Optional)</th><th>Item / Description *</th><th>Frame / Lens Details</th><th style="width:75px;">Qty</th><th style="width:110px;">Unit Price</th><th style="width:100px;" class="text-end">Total</th><th></th></tr></thead>
                        <tbody>
                            <tr class="item-row">
                                <td>
                                    <select name="product_id[]" class="form-select form-select-sm prod-select">
                                        <option value="">Custom Item</option>
                                        <?php foreach ($products as $pr): ?>
                                            <option value="<?= (int)$pr['id'] ?>" data-name="<?= e($pr['product_name']) ?>" data-price="<?= e((string)$pr['selling_price']) ?>"><?= e($pr['product_name']) ?> (<?= e($pr['sku']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="text" name="item_name[]" class="form-control form-control-sm item-name" required placeholder="e.g. Full Rim Specs"></td>
                                <td>
                                    <input type="text" name="frame_details[]" class="form-control form-control-sm mb-1" placeholder="Frame details">
                                    <input type="text" name="lens_details[]" class="form-control form-control-sm" placeholder="Lens details">
                                </td>
                                <td><input type="number" name="quantity[]" class="form-control form-control-sm item-qty" min="1" value="1"></td>
                                <td><input type="number" name="unit_price[]" class="form-control form-control-sm item-price" step="0.01" min="0" value="0.00"></td>
                                <td class="text-end fw-medium item-line-total">0.00</td>
                                <td><button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="bi bi-trash"></i></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="vd-card p-3 mb-3" id="rxCard">
                <h2 class="vd-card-title mb-2">3. Optical Prescription (Optional)</h2>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <div class="fw-medium mb-1" style="font-size:12.5px;">Right Eye (RE / OD)</div>
                        <div class="row g-1">
                            <div class="col-3"><input type="text" name="re_sph" class="form-control form-control-sm" placeholder="SPH"></div>
                            <div class="col-3"><input type="text" name="re_cyl" class="form-control form-control-sm" placeholder="CYL"></div>
                            <div class="col-3"><input type="text" name="re_axis" class="form-control form-control-sm" placeholder="AXIS"></div>
                            <div class="col-3"><input type="text" name="re_add" class="form-control form-control-sm" placeholder="ADD"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="fw-medium mb-1" style="font-size:12.5px;">Left Eye (LE / OS)</div>
                        <div class="row g-1">
                            <div class="col-3"><input type="text" name="le_sph" class="form-control form-control-sm" placeholder="SPH"></div>
                            <div class="col-3"><input type="text" name="le_cyl" class="form-control form-control-sm" placeholder="CYL"></div>
                            <div class="col-3"><input type="text" name="le_axis" class="form-control form-control-sm" placeholder="AXIS"></div>
                            <div class="col-3"><input type="text" name="le_add" class="form-control form-control-sm" placeholder="ADD"></div>
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-2"><input type="text" name="pd" class="form-control form-control-sm" placeholder="PD"></div>
                    <div class="col-md-3"><input type="text" name="lens_type" class="form-control form-control-sm" placeholder="Lens Type"></div>
                    <div class="col-md-3"><input type="text" name="lens_brand" class="form-control form-control-sm" placeholder="Lens Brand"></div>
                    <div class="col-md-2"><input type="text" name="frame_brand" class="form-control form-control-sm" placeholder="Frame Brand"></div>
                    <div class="col-md-2"><input type="text" name="frame_model" class="form-control form-control-sm" placeholder="Frame Model"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="vd-card p-3 sticky-top" style="top: 74px;">
                <h2 class="vd-card-title mb-3">4. Summary & First Advance</h2>
                <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong id="lblSubtotal">0.00</strong></div>
                <div class="mb-2">
                    <label class="form-label">Discount</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" id="discountInput" class="form-control form-control-sm" value="0.00">
                </div>
                <div class="d-flex justify-content-between mb-3 pt-2 border-top">
                    <span class="fw-semibold">Order Total</span>
                    <strong class="text-primary fs-6" id="lblTotal">0.00</strong>
                </div>
                <div class="mb-2">
                    <label class="form-label">First Advance Paid</label>
                    <input type="number" step="0.01" min="0" name="first_advance" id="advanceInput" class="form-control" value="0.00">
                </div>
                <div class="mb-2">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method_id" class="form-select">
                        <?php foreach ($paymentMethods as $pm): ?>
                            <option value="<?= (int)$pm['id'] ?>"><?= e($pm['method_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Transaction Ref (Optional)</label>
                    <input type="text" name="transaction_ref" class="form-control form-control-sm" placeholder="UPI / Card ref">
                </div>
                <div class="d-flex justify-content-between mb-3 pt-2 border-top">
                    <span>Balance Remaining</span>
                    <strong class="text-danger" id="lblBalance">0.00</strong>
                </div>
                <div class="mb-2">
                    <label class="form-label">Expected Delivery Date</label>
                    <input type="date" name="expected_delivery_date" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label">Order Notes</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2">Save Order</button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const custSearch = document.getElementById('custSearch');
    const custId = document.getElementById('customerId');
    const custResults = document.getElementById('custResults');
    let timer = null;

    custSearch.addEventListener('input', function () {
        custId.value = '0';
        clearTimeout(timer);
        const q = this.value.trim();
        if (q.length < 1) { custResults.innerHTML = ''; return; }
        timer = setTimeout(() => {
            fetch('<?= e(app_url('ajax/search_customers.php')) ?>?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(rows => {
                    custResults.innerHTML = '';
                    rows.forEach(c => {
                        const a = document.createElement('a');
                        a.href = '#';
                        a.className = 'list-group-item list-group-item-action py-1 px-2';
                        a.style.fontSize = '12.5px';
                        a.textContent = c.customer_name + ' (' + c.mobile_number + ')';
                        a.addEventListener('click', function (ev) {
                            ev.preventDefault();
                            custId.value = c.id;
                            custSearch.value = c.customer_name + ' (' + c.mobile_number + ')';
                            custResults.innerHTML = '';
                        });
                        custResults.appendChild(a);
                    });
                });
        }, 200);
    });

    function recalc() {
        let subtotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const line = qty * price;
            row.querySelector('.item-line-total').textContent = line.toFixed(2);
            subtotal += line;
        });
        const disc = parseFloat(document.getElementById('discountInput').value) || 0;
        const total = Math.max(0, subtotal - disc);
        const adv = parseFloat(document.getElementById('advanceInput').value) || 0;
        const bal = Math.max(0, total - adv);

        document.getElementById('lblSubtotal').textContent = subtotal.toFixed(2);
        document.getElementById('lblTotal').textContent = total.toFixed(2);
        document.getElementById('lblBalance').textContent = bal.toFixed(2);
    }

    function bindRow(row) {
        row.querySelector('.prod-select').addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.value) {
                row.querySelector('.item-name').value = opt.dataset.name || '';
                row.querySelector('.item-price').value = opt.dataset.price || '0.00';
                recalc();
            }
        });
        row.querySelector('.item-qty').addEventListener('input', recalc);
        row.querySelector('.item-price').addEventListener('input', recalc);
        row.querySelector('.remove-row').addEventListener('click', function () {
            if (document.querySelectorAll('.item-row').length > 1) {
                row.remove();
                recalc();
            }
        });
    }

    document.querySelectorAll('.item-row').forEach(bindRow);
    document.getElementById('addItemBtn').addEventListener('click', function () {
        const tbody = document.querySelector('#itemsTable tbody');
        const clone = tbody.querySelector('.item-row').cloneNode(true);
        clone.querySelectorAll('input').forEach(inp => { inp.value = inp.classList.contains('item-qty') ? '1' : (inp.classList.contains('item-price') ? '0.00' : ''); });
        clone.querySelector('.prod-select').selectedIndex = 0;
        clone.querySelector('.item-line-total').textContent = '0.00';
        tbody.appendChild(clone);
        bindRow(clone);
    });
    document.getElementById('discountInput').addEventListener('input', recalc);
    document.getElementById('advanceInput').addEventListener('input', recalc);
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
