<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
require_once __DIR__ . '/includes/alerts.php';
require_once __DIR__ . '/includes/breadcrumbs.php';

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            set_flash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            set_flash('danger', 'New password and confirmation do not match.');
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
            log_activity('auth', 'password_change', 'User changed own password', 'user', (int)$user['id']);
            set_flash('success', 'Password updated successfully.');
        }
        redirect('profile.php');
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/includes/header.php';
render_breadcrumbs([['label' => 'My Profile']]);
?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="vd-card p-4">
            <h2 class="vd-section-title mb-3">Account Information</h2>
            <table class="table table-sm vd-table">
                <tr><th>Full Name</th><td><?= e($user['full_name']) ?></td></tr>
                <tr><th>Username</th><td><?= e($user['username']) ?></td></tr>
                <tr><th>Role</th><td><span class="badge bg-primary-subtle text-primary"><?= e($user['role_name']) ?></span></td></tr>
                <tr><th>Branch</th><td><?= e($user['branch_name'] ?? 'All Branches') ?></td></tr>
                <tr><th>Email</th><td><?= e($user['email'] ?? '—') ?></td></tr>
                <tr><th>Last Login</th><td><?= e(format_datetime($user['last_login_at'])) ?></td></tr>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="vd-card p-4">
            <h2 class="vd-section-title mb-3">Change Password</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">New Password (min 8 characters)</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
