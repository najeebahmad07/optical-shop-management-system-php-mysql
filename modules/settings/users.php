<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('settings.users');

$pdo = db();
if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save_user') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '') ?: null;
        $phone = trim($_POST['phone'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 0);
        $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive', 'locked'], true) ? $_POST['status'] : 'active';
        $password = $_POST['password'] ?? '';

        if ($fullName === '' || $username === '' || $roleId <= 0) {
            set_flash('danger', 'Full name, username, and role are required.');
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE users SET full_name=?, username=?, email=?, phone=?, role_id=?, branch_id=?, status=? WHERE id=?')
                        ->execute([$fullName, $username, $email, $phone, $roleId, $branchId, $status, $id]);
                    if ($password !== '') {
                        if (strlen($password) < 8) {
                            set_flash('warning', 'User updated, but password skipped (must be at least 8 characters).');
                            redirect('modules/settings/users.php');
                        }
                        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_BCRYPT), $id]);
                    }
                    log_activity('settings', 'update_user', "Updated user: {$username}", 'user', $id);
                    set_flash('success', 'User updated successfully.');
                } else {
                    if (strlen($password) < 8) {
                        set_flash('danger', 'Password must be at least 8 characters for new users.');
                        redirect('modules/settings/users.php');
                    }
                    $pdo->prepare('INSERT INTO users (full_name, username, email, phone, role_id, branch_id, status, password_hash) VALUES (?,?,?,?,?,?,?,?)')
                        ->execute([$fullName, $username, $email, $phone, $roleId, $branchId, $status, password_hash($password, PASSWORD_BCRYPT)]);
                    log_activity('settings', 'create_user', "Created user: {$username}", 'user', (int)$pdo->lastInsertId());
                    set_flash('success', 'User created successfully.');
                }
            } catch (PDOException $e) {
                set_flash('danger', 'Username or email already exists.');
            }
        }
        redirect('modules/settings/users.php');
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}

$roles = $pdo->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$branches = $pdo->query("SELECT id, branch_name FROM branches WHERE status='active' ORDER BY branch_name")->fetchAll();
$users = $pdo->query('SELECT u.*, r.name AS role_name, b.branch_name FROM users u INNER JOIN roles r ON r.id = u.role_id LEFT JOIN branches b ON b.id = u.branch_id ORDER BY u.id')->fetchAll();

$pageTitle = 'Users & Roles';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Settings'], ['label' => 'Users & Roles']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">Users & Role Management</h1></div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3"><?= $editRow ? 'Edit User' : 'Add User' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required value="<?= e($editRow['full_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required value="<?= e($editRow['username'] ?? '') ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($editRow['email'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($editRow['phone'] ?? '') ?>"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">Role *</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int)$r['id'] ?>" <?= (int)($editRow['role_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Branch</label>
                        <select name="branch_id" class="form-select">
                            <option value="">All Branches</option>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int)$b['id'] ?>" <?= (int)($editRow['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label"><?= $editRow ? 'New Password (leave blank to keep)' : 'Password * (min 8 chars)' ?></label>
                    <input type="password" name="password" class="form-control" <?= $editRow ? '' : 'required minlength="8"' ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'locked' => 'Locked'] as $k => $v): ?>
                            <option value="<?= e($k) ?>" <?= ($editRow['status'] ?? 'active') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $editRow ? 'Update User' : 'Create User' ?></button>
                    <?php if ($editRow): ?><a href="users.php" class="btn btn-outline-secondary btn-sm">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">System Users (<?= count($users) ?>)</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Branch</th><th>Last Login</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="fw-medium"><?= e($u['full_name']) ?></td>
                            <td><code><?= e($u['username']) ?></code></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($u['role_name']) ?></span></td>
                            <td><?= e($u['branch_name'] ?: 'All') ?></td>
                            <td><small><?= e(format_datetime($u['last_login_at'])) ?></small></td>
                            <td><span class="badge rounded-pill <?= $u['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                            <td class="text-end"><a href="?edit=<?= (int)$u['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
