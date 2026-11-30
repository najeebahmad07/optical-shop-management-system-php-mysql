<?php
$user = current_user();
?>
<header class="vd-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-light btn-sm" id="vdSidebarToggle" title="Toggle Sidebar" aria-label="Toggle sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-none d-sm-block">
            <span class="vd-topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 ms-auto">
        <?php if (has_permission('orders.create')): ?>
        <a href="<?= e(app_url('modules/orders/create.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i><span class="d-none d-md-inline">New Order</span>
        </a>
        <?php endif; ?>

        <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Select Theme">
                <i class="bi bi-palette me-1"></i><span class="d-none d-md-inline" id="vdThemeLabel">Light Indigo</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:13px;">
                <li><button type="button" class="dropdown-item vd-theme-option" data-theme-val="light"><i class="bi bi-circle-fill me-2" style="color:#7367F0;"></i>Light Indigo</button></li>
                <li><button type="button" class="dropdown-item vd-theme-option" data-theme-val="dark"><i class="bi bi-circle-fill me-2" style="color:#25293C;"></i>Midnight Dark</button></li>
                <li><button type="button" class="dropdown-item vd-theme-option" data-theme-val="ocean"><i class="bi bi-circle-fill me-2" style="color:#0EA5E9;"></i>Ocean Blue</button></li>
                <li><button type="button" class="dropdown-item vd-theme-option" data-theme-val="emerald"><i class="bi bi-circle-fill me-2" style="color:#10B981;"></i>Emerald Mint</button></li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="vd-avatar"><?= e(strtoupper(substr($user['full_name'] ?? 'U', 0, 1))) ?></span>
                <span class="d-none d-md-inline text-start">
                    <span class="d-block fw-medium lh-1" style="font-size: 13px;"><?= e($user['full_name'] ?? '') ?></span>
                    <small class="text-muted" style="font-size: 11px;"><?= e($user['role_name'] ?? '') ?><?= !empty($user['branch_name']) ? ' · ' . e($user['branch_name']) : '' ?></small>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= e(app_url('profile.php')) ?>"><i class="bi bi-person-gear me-2"></i>My Profile & Password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= e(app_url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</header>
