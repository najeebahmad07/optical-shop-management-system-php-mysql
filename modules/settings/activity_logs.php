<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('settings.audit');

$pdo = db();
$page = max(1, (int)($_GET['page'] ?? 1));
$module = trim($_GET['module'] ?? '');
$where = ['1=1'];
$params = [];
if ($module !== '') {
    $where[] = 'a.module = ?';
    $params[] = $module;
}
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM activity_logs a WHERE ' . implode(' AND ', $where));
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), 30, $page);

$stmt = $pdo->prepare(
    'SELECT a.*, u.username, u.full_name
     FROM activity_logs a
     LEFT JOIN users u ON u.id = a.user_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY a.id DESC
     LIMIT ' . $pg['per_page'] . ' OFFSET ' . $pg['offset']
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$pageTitle = 'Activity Logs';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Settings'], ['label' => 'Activity Logs']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="vd-page-title">Audit & Activity Logs</h1>
    <form method="get" class="d-flex gap-2">
        <select name="module" class="form-select form-select-sm">
            <option value="">All Modules</option>
            <?php foreach (['auth', 'customers', 'orders', 'payments', 'deliveries', 'inventory', 'expenses', 'master', 'settings'] as $m): ?>
                <option value="<?= e($m) ?>" <?= $module === $m ? 'selected' : '' ?>><?= e(ucfirst($m)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
    </form>
</div>
<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><small><?= e(format_datetime($l['created_at'])) ?></small></td>
                    <td><?= e($l['full_name'] ?: ($l['username'] ?: 'System')) ?></td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= e($l['module']) ?></span></td>
                    <td><code><?= e($l['action']) ?></code></td>
                    <td><?= e($l['description']) ?></td>
                    <td><small class="text-muted"><?= e($l['ip_address'] ?: '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-4">No activity logs recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
        <small class="text-muted">Total: <?= $pg['total_rows'] ?> entries</small>
        <?= render_pagination($pg, $_GET) ?>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
