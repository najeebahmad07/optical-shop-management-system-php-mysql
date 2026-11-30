<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('master.manage');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $key = strtolower(preg_replace('/[^a-z0-9_]+/', '_', trim($_POST['template_key'] ?? '')));
    $name = trim($_POST['template_name'] ?? '');
    $body = trim($_POST['message_body'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '' || $body === '') {
        set_flash('danger', 'Template name and message body are required.');
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE whatsapp_templates SET template_name=?, message_body=?, status=? WHERE id=?')->execute([$name, $body, $status, $id]);
                set_flash('success', 'WhatsApp template updated.');
            } else {
                $pdo->prepare('INSERT INTO whatsapp_templates (template_key, template_name, message_body, status) VALUES (?,?,?,?)')->execute([$key ?: uniqid('tpl_'), $name, $body, $status]);
                set_flash('success', 'WhatsApp template created.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Template key already exists.');
        }
    }
    redirect('modules/master/whatsapp_templates.php');
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM whatsapp_templates WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$rows = $pdo->query('SELECT * FROM whatsapp_templates ORDER BY id')->fetchAll();
$pageTitle = 'WhatsApp Templates';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Master'], ['label' => 'WhatsApp Templates']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">WhatsApp Message Templates</h1></div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-2"><?= $editRow ? 'Edit Template' : 'Add Template' ?></h2>
            <p class="text-muted mb-3" style="font-size:12px;">Available placeholders: <code>{customer_name}</code>, <code>{order_number}</code>, <code>{total_amount}</code>, <code>{balance}</code>, <code>{status}</code></p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <?php if (!$editRow): ?>
                <div class="mb-2"><label class="form-label">Template Key *</label><input type="text" name="template_key" class="form-control" required placeholder="e.g. birthday_wish"></div>
                <?php endif; ?>
                <div class="mb-2"><label class="form-label">Template Name *</label><input type="text" name="template_name" class="form-control" required value="<?= e($editRow['template_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Message Body *</label><textarea name="message_body" class="form-control" rows="4" required><?= e($editRow['message_body'] ?? '') ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($editRow['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editRow['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update' : 'Save Template' ?></button>
                    <?php if ($editRow): ?><a href="whatsapp_templates.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Configured Templates</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Key</th><th>Name</th><th>Message</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><code><?= e($r['template_key']) ?></code></td>
                            <td class="fw-medium"><?= e($r['template_name']) ?></td>
                            <td><small><?= e($r['message_body']) ?></small></td>
                            <td><span class="badge rounded-pill <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
