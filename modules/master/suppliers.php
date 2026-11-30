<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['supplier_name'] ?? '');
    $contact = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $wa = trim($_POST['whatsapp_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $gst = trim($_POST['gst_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        set_flash('danger', 'Supplier name is required.');
    } else {
        if ($id > 0) {
            $pdo->prepare('UPDATE suppliers SET supplier_name=?, contact_person=?, phone=?, whatsapp_number=?, email=?, address=?, gst_number=?, notes=?, status=? WHERE id=?')
                ->execute([$name, $contact, $phone, $wa, $email, $address, $gst, $notes, $status, $id]);
            log_activity('master', 'update', "Updated supplier: {$name}", 'supplier', $id);
            set_flash('success', 'Supplier updated.');
        } else {
            $pdo->prepare('INSERT INTO suppliers (supplier_name, contact_person, phone, whatsapp_number, email, address, gst_number, notes, status) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$name, $contact, $phone, $wa, $email, $address, $gst, $notes, $status]);
            log_activity('master', 'create', "Created supplier: {$name}", 'supplier', (int)$pdo->lastInsertId());
            set_flash('success', 'Supplier created.');
        }
    }
    redirect('modules/master/suppliers.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM suppliers ORDER BY supplier_name')->fetchAll();
$pageTitle = 'Supplier Master';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'Supplier Master']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Supplier Master</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit Supplier' : 'Add Supplier' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Supplier Name *</label><input type="text" name="supplier_name" class="form-control" required value="<?= e($editRow['supplier_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control" value="<?= e($editRow['contact_person'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($editRow['phone'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">WhatsApp</label><input type="text" name="whatsapp_number" class="form-control" value="<?= e($editRow['whatsapp_number'] ?? '') ?>"></div>
                </div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($editRow['email'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">GST Number (Optional)</label><input type="text" name="gst_number" class="form-control" value="<?= e($editRow['gst_number'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($editRow['address'] ?? '') ?></textarea></div>
                <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($editRow['notes'] ?? '') ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Supplier' ?></button>
                    <?php if ($editRow): ?><a href="suppliers.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">All Suppliers (<?= count($rows) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Supplier</th><th>Contact</th><th>Phone / WhatsApp</th><th>GST</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['supplier_name']) ?></td>
                            <td><?= e($r['contact_person'] ?: '—') ?></td>
                            <td>
                                <?= e($r['phone'] ?: '—') ?>
                                <?= render_whatsapp_link($r['whatsapp_number'] ?: $r['phone']) ?>
                            </td>
                            <td><?= e($r['gst_number'] ?: '—') ?></td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No suppliers found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
