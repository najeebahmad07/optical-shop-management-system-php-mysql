<?php
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

if (current_user()) {
    redirect('dashboard');
}

$error = '';
if (is_post()) {
    verify_csrf();
    $res = attempt_login($_POST['username'] ?? '', $_POST['password'] ?? '');
    if ($res['ok']) {
        redirect('dashboard');
    }
    $error = $res['error'] ?? 'Login failed.';
}

$timeoutMsg = isset($_GET['timeout']) ? 'Your session expired due to inactivity. Please log in again.' : '';
$shopName = get_setting('shop_name', 'VISION Plus Optics');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Vision Plus | <?= e($shopName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/visiondesk.css')) ?>" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-stretch" style="background: #FFFFFF;">
    <div class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <!-- Left Side: Login Illustration & Branding -->
            <div class="col-lg-7 d-none d-lg-flex flex-column justify-content-center align-items-center p-5" style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 55%, #F4F3FF 100%);">
                <div style="max-width: 520px;" class="text-center">
                    <img src="<?= e(app_url('assets/images/login-illustration.jpg')) ?>" alt="Login Illustration" class="img-fluid mb-4" style="max-height: 360px; object-fit: contain; mix-blend-mode: multiply;">
                    <h2 class="fw-bold mb-2" style="color: #4B465C; font-size: 24px;">Welcome to Vision Plus</h2>
                    <p class="text-muted mb-0" style="font-size: 14px;">
                        Complete Optical Shop Management for <strong><?= e($shopName) ?></strong> — Orders, Prescriptions, Multi-Advance Transactions, Deliveries &amp; Reports.
                    </p>
                </div>
            </div>

            <!-- Right Side: Login Form -->
            <div class="col-lg-5 d-flex align-items-center justify-content-center p-4 p-md-5 bg-white">
                <div class="w-100" style="max-width: 390px;">
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <div class="vd-brand-icon" style="width:42px;height:42px;font-size:20px;">
                            <i class="bi bi-eyeglasses"></i>
                        </div>
                        <div>
                            <h1 class="vd-page-title mb-0">Vision Plus</h1>
                            <div class="text-muted" style="font-size: 12.5px;"><?= e($shopName) ?></div>
                        </div>
                    </div>

                    <h2 class="vd-section-title mb-1">Sign in to your account</h2>
                    <p class="text-muted mb-4" style="font-size: 13px;">Enter your username and password to continue</p>

                    <?php if ($timeoutMsg): ?>
                        <div class="alert alert-warning py-2" style="font-size:13px;"><?= e($timeoutMsg) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2" style="font-size:13px;"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" autocomplete="off">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input type="text" name="username" id="username" class="form-control py-2" required autofocus value="<?= e($_POST['username'] ?? '') ?>" placeholder="Enter username">
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label class="form-label mb-1" for="password">Password</label>
                                <a href="<?= e(app_url('forgot_password')) ?>" class="text-decoration-none" style="font-size:12px;">Forgot password?</a>
                            </div>
                            <input type="password" name="password" id="password" class="form-control py-2" required placeholder="••••••••">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 mt-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
