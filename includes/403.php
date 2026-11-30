<?php
$pageTitle = 'Access Denied';
include __DIR__ . '/header.php';
?>
<div class="container-fluid py-5 text-center">
    <div class="card vd-card mx-auto" style="max-width: 480px;">
        <div class="card-body p-4">
            <div class="text-danger mb-3" style="font-size: 42px;"><i class="bi bi-shield-lock"></i></div>
            <h1 class="vd-page-title mb-2">Access Denied (403)</h1>
            <p class="text-muted mb-3">You do not have permission to access this module or perform this action.</p>
            <a href="<?= e(app_url('dashboard.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
