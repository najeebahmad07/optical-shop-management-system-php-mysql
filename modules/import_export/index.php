<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_once __DIR__ . '/../reports/_report_helpers.php';
if (!has_permission('reports.export') && !has_permission('master.manage')) {
    require_permission('reports.export');
}

$pdo = db();

// Handle CSV Export or Sample Template Download
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    if ($type === 'sample_customers') {
        export_csv_download('sample_customers.csv', ['customer_name', 'mobile_number', 'alternate_phone', 'email', 'address', 'date_of_birth', 'gender', 'notes'], [
            ['Sathish Kumar', '9840111222', '', 'sathish@example.in', 'Anna Nagar, Chennai, TN', '1992-04-15', 'male', 'Sample customer']
        ]);
    }
    if ($type === 'sample_products') {
        export_csv_download('sample_products.csv', ['product_name', 'sku', 'product_code', 'model_number', 'purchase_price', 'selling_price', 'stock_quantity', 'minimum_stock'], [
            ['Titan Rimless Frame', 'TIT-RM-901', 'RM901', 'TR-901', '1500.00', '2900.00', '10', '3']
        ]);
    }
    if ($type === 'customers') {
        $rows = $pdo->query('SELECT customer_code, customer_name, mobile_number, alternate_phone, email, address, date_of_birth, gender, status, created_at FROM customers ORDER BY id DESC')->fetchAll(PDO::FETCH_NUM);
        export_csv_download('customers_export_' . date('Ymd') . '.csv', ['Customer Code', 'Name', 'Mobile', 'Alt Phone', 'Email', 'Address', 'DOB', 'Gender', 'Status', 'Created At'], $rows);
    }
    if ($type === 'orders') {
        $rows = $pdo->query('SELECT o.order_number, o.order_date, c.customer_name, c.mobile_number, ot.type_name, o.subtotal, o.discount_amount, o.total_amount, o.order_status, o.delivery_status FROM orders o INNER JOIN customers c ON c.id=o.customer_id INNER JOIN order_types ot ON ot.id=o.order_type_id ORDER BY o.id DESC')->fetchAll(PDO::FETCH_NUM);
        export_csv_download('orders_export_' . date('Ymd') . '.csv', ['Order #', 'Date', 'Customer', 'Phone', 'Order Type', 'Subtotal', 'Discount', 'Total', 'Order Status', 'Delivery Status'], $rows);
    }
    if ($type === 'transactions') {
        $rows = $pdo->query('SELECT p.payment_number, p.payment_date, o.order_number, c.customer_name, p.payment_stage, pm.method_name, p.amount, p.status FROM payments p INNER JOIN orders o ON o.id=p.order_id INNER JOIN customers c ON c.id=p.customer_id INNER JOIN payment_methods pm ON pm.id=p.payment_method_id ORDER BY p.id DESC')->fetchAll(PDO::FETCH_NUM);
        export_csv_download('transactions_export_' . date('Ymd') . '.csv', ['Receipt #', 'Date', 'Order #', 'Customer', 'Stage', 'Method', 'Amount', 'Status'], $rows);
    }
    if ($type === 'products') {
        $rows = $pdo->query('SELECT sku, product_name, product_code, model_number, purchase_price, selling_price, stock_quantity, minimum_stock, status FROM products ORDER BY product_name')->fetchAll(PDO::FETCH_NUM);
        export_csv_download('products_export_' . date('Ymd') . '.csv', ['SKU', 'Product Name', 'Code', 'Model', 'Purchase Price', 'Selling Price', 'Stock', 'Min Stock', 'Status'], $rows);
    }
    if ($type === 'expenses') {
        $rows = $pdo->query('SELECT e.expense_number, e.expense_date, ec.category_name, e.description, e.amount, pm.method_name, e.paid_by FROM expenses e INNER JOIN expense_categories ec ON ec.id=e.category_id INNER JOIN payment_methods pm ON pm.id=e.payment_method_id ORDER BY e.expense_date DESC')->fetchAll(PDO::FETCH_NUM);
        export_csv_download('expenses_export_' . date('Ymd') . '.csv', ['Expense #', 'Date', 'Category', 'Description', 'Amount', 'Method', 'Paid By'], $rows);
    }
}

// Handle CSV Import
if (is_post()) {
    verify_csrf();
    require_permission('master.manage');
    $importType = $_POST['import_type'] ?? '';
    $file = $_FILES['csv_file'] ?? null;

    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Please upload a valid CSV file.');
        redirect('modules/import_export/index.php');
    }

    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        set_flash('danger', 'Unable to read CSV file.');
        redirect('modules/import_export/index.php');
    }

    $header = fgetcsv($handle);
    $count = 0;
    $pdo->beginTransaction();
    try {
        if ($importType === 'customers') {
            $stmt = $pdo->prepare('INSERT INTO customers (customer_code, customer_name, mobile_number, alternate_phone, email, address, date_of_birth, gender, branch_id, notes, created_by) VALUES (?,?,?,?,?,?,?,?,1,?,?)');
            while (($row = fgetcsv($handle)) !== false) {
                $name = trim($row[0] ?? '');
                $mobile = trim($row[1] ?? '');
                if ($name === '' || $mobile === '') continue;
                $code = generate_sequence_number('customers', 'customer_code', 'CUST-');
                $dob = !empty($row[5]) ? $row[5] : null;
                $gender = in_array($row[6] ?? '', ['male', 'female', 'other'], true) ? $row[6] : '';
                $stmt->execute([$code, $name, $mobile, trim($row[2] ?? ''), trim($row[3] ?? '') ?: null, trim($row[4] ?? ''), $dob, $gender, trim($row[7] ?? ''), current_user()['id'] ?? null]);
                $count++;
            }
        } elseif ($importType === 'products') {
            $stmt = $pdo->prepare(
                'INSERT INTO products (product_name, sku, product_code, model_number, purchase_price, selling_price, stock_quantity, minimum_stock)
                 VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE product_name=VALUES(product_name), selling_price=VALUES(selling_price), stock_quantity=VALUES(stock_quantity)'
            );
            while (($row = fgetcsv($handle)) !== false) {
                $name = trim($row[0] ?? '');
                $sku = strtoupper(trim($row[1] ?? ''));
                if ($name === '' || $sku === '') continue;
                $stmt->execute([$name, $sku, trim($row[2] ?? ''), trim($row[3] ?? ''), (float)($row[4] ?? 0), (float)($row[5] ?? 0), (int)($row[6] ?? 0), (int)($row[7] ?? 5)]);
                $count++;
            }
        }
        $pdo->commit();
        fclose($handle);
        log_activity('import_export', 'import', "Imported {$count} {$importType} records via CSV");
        set_flash('success', "Successfully imported {$count} {$importType} records.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        fclose($handle);
        set_flash('danger', 'Import failed: ' . $e->getMessage());
    }
    redirect('modules/import_export/index.php');
}

$pageTitle = 'Import / Export';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Import / Export']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Import & Export Data</h1></div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="vd-card p-4">
            <h2 class="vd-section-title mb-2"><i class="bi bi-download text-primary me-1"></i> Export Data (CSV / Excel)</h2>
            <p class="text-muted mb-3" style="font-size:13px;">Download clean UTF-8 CSV files compatible with Microsoft Excel and Google Sheets.</p>
            <div class="d-grid gap-2">
                <a href="?export=customers" class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center"><span><i class="bi bi-people me-2"></i>Export Customers</span><i class="bi bi-file-earmark-spreadsheet"></i></a>
                <a href="?export=orders" class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center"><span><i class="bi bi-bag-check me-2"></i>Export Orders</span><i class="bi bi-file-earmark-spreadsheet"></i></a>
                <a href="?export=transactions" class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center"><span><i class="bi bi-cash-coin me-2"></i>Export Transactions</span><i class="bi bi-file-earmark-spreadsheet"></i></a>
                <a href="?export=products" class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center"><span><i class="bi bi-boxes me-2"></i>Export Products & Stock</span><i class="bi bi-file-earmark-spreadsheet"></i></a>
                <a href="?export=expenses" class="btn btn-outline-primary text-start d-flex justify-content-between align-items-center"><span><i class="bi bi-receipt me-2"></i>Export Expenses</span><i class="bi bi-file-earmark-spreadsheet"></i></a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="vd-card p-4">
            <h2 class="vd-section-title mb-2"><i class="bi bi-upload text-success me-1"></i> Import Data (CSV)</h2>
            <p class="text-muted mb-3" style="font-size:13px;">Upload CSV files using the sample templates below.</p>
            <div class="d-flex gap-2 mb-3">
                <a href="?export=sample_customers" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>Sample Customers CSV</a>
                <a href="?export=sample_products" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>Sample Products CSV</a>
            </div>
            <?php if (has_permission('master.manage')): ?>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Import Target</label>
                    <select name="import_type" class="form-select" required>
                        <option value="customers">Customers</option>
                        <option value="products">Products</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Select CSV File</label>
                    <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                </div>
                <button type="submit" class="btn btn-success"><i class="bi bi-cloud-upload me-1"></i>Import CSV</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
