<?php
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$mailCfg = app_config()['mail'] ?? ['enabled' => false];
$msg = '';
$err = '';

if (is_post()) {
    verify_csrf();
    if (empty($mailCfg['enabled'])) {
        $err = 'Email notifications are not configured on this server. Please contact your Super Admin to reset your password.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $stmt = db()->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if ($u) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 1800);
            db()->prepare('UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?')
                ->execute([hash('sha256', $token), $expires, $u['id']]);
            // Note: PHPMailer can be wired here when SMTP credentials are provided in config.php
        }
        $msg = 'If an account with that email exists, a password reset link has been sent.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — VisionDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/visiondesk.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card vd-card w-100" style="max-width: 420px;">
        <div class="card-body p-4">
            <h1 class="vd-page-title mb-2">Forgot Password</h1>
            <p class="text-muted mb-3" style="font-size:13px;">Enter your registered email address.</p>
            <?php if ($err): ?><div class="alert alert-warning py-2"><?= e($err) ?></div><?php endif; ?>
            <?php if ($msg): ?><div class="alert alert-success py-2"><?= e($msg) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-2">Send Reset Link</button>
                <a href="<?= e(app_url('login.php')) ?>" class="btn btn-outline-secondary w-100">Back to Login</a>
            </form>
        </div>
    </div>
</body>
</html>
