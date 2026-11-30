<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('inventory.view');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    require_permission('inventory.manage');
    $action = $_POST['action'] ?? '';

    if ($action === 'adjust_stock') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $branchId = $branchScope ?: (int)($_POST['branch_id'] ?? 1);
        $type = ($_POST['adjust_type'] ?? 'in') === 'out' ? 'adjustment_out' : 'adjustment_in';
        $qty = max(1, (int)($_POST['quantity'] ?? 0));
        $notes = trim($_POST['notes'] ?? 'Manual stock adjustment');
        $delta = $type === 'adjustment_out' ? -$qty : $qty;

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?')->execute([$delta, $productId]);
            $bal = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = {$productId}")->fetchColumn();
            if ($bal < 0) {
                throw new RuntimeException('Insufficient stock for outward adjustment.');
            }
            $pdo->prepare('INSERT INTO stock_movements (product_id, branch_id, movement_type, quantity_change, balance_after, reference_type, notes, created_by) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$productId, $branchId, $type, $delta, $bal, 'adjustment', $notes, current_user()['id'] ?? null]);
            $pdo->commit();
            log_activity('inventory', 'adjust', "Stock adjusted ({$delta}) for product ID {$productId}", 'product', $productId);
            set_flash('success', 'Stock adjusted successfully.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
        redirect('modules/inventory/index.php');
    }

    if ($action === 'record_purchase') {
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $branchId = $branchScope ?: (int)($_POST['branch_id'] ?? 1);
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 0));
        $unitCost = max(0, (float)($_POST['unit_cost'] ?? 0));
        $invNo = trim($_POST['invoice_number'] ?? '');
        $pDate = $_POST['purchase_date'] ?? date('Y-m-d');

        if ($supplierId <= 0 || $productId <= 0) {
            set_flash('danger', 'Supplier and Product are required.');
            redirect('modules/inventory/index.php');
        }

        $pdo->beginTransaction();
        try {
            $purNum = generate_sequence_number('purchases', 'purchase_number', 'PUR-');
            $total = round($qty * $unitCost, 2);
            $pdo->prepare('INSERT INTO purchases (purchase_number, supplier_id, branch_id, purchase_date, invoice_number, total_amount, created_by) VALUES (?,?,?,?,?,?,?)')
                ->execute([$purNum, $supplierId, $branchId, $pDate, $invNo ?: null, $total, current_user()['id'] ?? null]);
            $purId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_cost, line_total) VALUES (?,?,?,?,?)')
                ->execute([$purId, $productId, $qty, $unitCost, $total]);

            $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ?, purchase_price = ? WHERE id = ?')->execute([$qty, $unitCost, $productId]);
            $bal = (int)$pdo->query("SELECT stock_quantity FROM products WHERE id = {$productId}")->fetchColumn();
            $pdo->prepare("INSERT INTO stock_movements (product_id, branch_id, movement_type, quantity_change, balance_after, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'purchase', ?, ?, 'purchase', ?, ?, ?)")
                ->execute([$productId, $branchId, $qty, $bal, $purId, 'Purchase ' . $purNum, current_user()['id'] ?? null]);

            $pdo->commit();
            log_activity('inventory', 'purchase', "Recorded purchase {$purNum} (+{$qty} units)", 'purchase', $purId);
            set_flash('success', "Purchase {$purNum} recorded and stock updated.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', 'Failed to record purchase.');
        }
        redirect('modules/inventory/index.php');
    }
}

$products = $pdo->query("SELECT p.*, pc.category_name, b.brand_name FROM products p LEFT JOIN product_categories pc ON pc.id = p.category_id LEFT JOIN brands b ON b.id = p.brand_id WHERE p.status='active' ORDER BY p.stock_quantity ASC, p.product_name")->fetchAll();
$lowStock = array_filter($products, static fn($p) => (int)$p['stock_quantity'] <= (int)$p['minimum_stock']);
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status='active' ORDER BY supplier_name")->fetchAll();
$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$movements = $pdo->query('SELECT sm.*, p.product_name, p.sku, b.branch_name, u.full_name FROM stock_movements sm INNER JOIN products p ON p.id = sm.product_id LEFT JOIN branches b ON b.id = sm.branch_id LEFT JOIN users u ON u.id = sm.created_by ORDER BY sm.id DESC LIMIT 30')->fetchAll();

$pageTitle = 'Inventory Management';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Inventory']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Inventory & Stock Management</h1>
    <?php if ($lowStock): ?>
        <span class="badge bg-danger-subtle text-danger px-3 py-2"><i class="bi bi-exclamation-triangle me-1"></i><?= count($lowStock) ?> Low-Stock Products</span>
    <?php endif; ?>
</div>

<?php if (has_permission('inventory.manage')): ?>
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-2">Quick Purchase Entry</h2>
            <form method="post" class="row g-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="record_purchase">
                <div class="col-md-6">
                    <label class="form-label">Supplier *</label>
                    <select name="supplier_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Supplier --</option>
                        <?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Product *</label>
                    <select name="product_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= e($pr['product_name']) ?> (<?= e($pr['sku']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="purchase_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-3"><label class="form-label">Qty *</label><input type="number" name="quantity" class="form-control form-control-sm" min="1" value="1" required></div>
                <div class="col-md-3"><label class="form-label">Unit Cost</label><input type="number" step="0.01" min="0" name="unit_cost" class="form-control form-control-sm" value="0.00"></div>
                <div class="col-md-3"><label class="form-label">Invoice #</label><input type="text" name="invoice_number" class="form-control form-control-sm"></div>
                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Record Purchase</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-2">Stock Adjustment</h2>
            <form method="post" class="row g-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="adjust_stock">
                <div class="col-md-6">
                    <label class="form-label">Product *</label>
                    <select name="product_id" class="form-select form-select-sm" required>
                        <?php foreach ($products as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= e($pr['product_name']) ?> (Cur: <?= (int)$pr['stock_quantity'] ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="adjust_type" class="form-select form-select-sm">
                        <option value="in">Stock In (+)</option>
                        <option value="out">Stock Out (-)</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Qty *</label><input type="number" name="quantity" class="form-control form-control-sm" min="1" value="1" required></div>
                <div class="col-md-8"><label class="form-label">Reason / Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Audit, damaged, etc."></div>
                <div class="col-md-4 d-flex align-items-end"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Apply Adjustment</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Current Stock Levels</h2></div>
            <div class="table-responsive">
                <table class="table vd-table table-sm">
                    <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th class="text-end">Stock</th><th class="text-end">Min</th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $pr): ?>
                        <tr>
                            <td><code><?= e($pr['sku']) ?></code></td>
                            <td class="fw-medium"><?= e($pr['product_name']) ?></td>
                            <td><?= e($pr['category_name'] ?: '—') ?></td>
                            <td class="text-end"><span class="badge <?= (int)$pr['stock_quantity'] <= (int)$pr['minimum_stock'] ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>"><?= (int)$pr['stock_quantity'] ?></span></td>
                            <td class="text-end"><?= (int)$pr['minimum_stock'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$products): ?><tr><td colspan="5" class="text-center text-muted py-4">No products configured.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Recent Stock Movements</h2></div>
            <div class="table-responsive">
                <table class="table vd-table table-sm">
                    <thead><tr><th>Product</th><th>Type</th><th class="text-end">Change</th><th class="text-end">Bal</th></tr></thead>
                    <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td><div class="fw-medium"><?= e($m['product_name']) ?></div><small class="text-muted"><?= e(format_datetime($m['created_at'])) ?></small></td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= e($m['movement_type']) ?></span></td>
                            <td class="text-end <?= $m['quantity_change'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $m['quantity_change'] >= 0 ? '+' . $m['quantity_change'] : $m['quantity_change'] ?></td>
                            <td class="text-end"><?= (int)$m['balance_after'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$movements): ?><tr><td colspan="4" class="text-center text-muted py-4">No movements yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
