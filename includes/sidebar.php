<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$isActive = static function (string $needle) use ($currentPath): string {
    $clean = preg_replace('/\.php$/', '', $needle);
    return str_contains($currentPath, $clean) ? 'active' : '';
};
$isMasterOpen = str_contains($currentPath, '/modules/master/') || str_contains($currentPath, '/modules/settings/');
$isReportsOpen = str_contains($currentPath, '/modules/reports/');
$shopName = get_setting('shop_name', 'VISION Plus Optics');
$shopLogo = get_setting('shop_logo', '');
?>
<aside class="vd-sidebar" id="vdSidebar">
    <div class="vd-sidebar-brand">
        <a href="<?= e(app_url('dashboard')) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <?php if ($shopLogo && file_exists(VISIONDESK_ROOT . '/' . $shopLogo)): ?>
                <img src="<?= e(app_url($shopLogo)) ?>" alt="Logo" class="vd-brand-logo">
            <?php else: ?>
                <div class="vd-brand-icon"><i class="bi bi-eyeglasses"></i></div>
            <?php endif; ?>
            <div>
                <div class="vd-brand-title">Vision Plus</div>
                <div class="vd-brand-sub"><?= e($shopName) ?></div>
            </div>
        </a>
        <button type="button" class="btn btn-link text-secondary d-lg-none p-0 ms-auto" id="vdSidebarClose" aria-label="Close sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="vd-sidebar-nav">
        <div class="vd-nav-label">MAIN</div>
        <?php if (has_permission('dashboard.view')): ?>
        <a href="<?= e(app_url('dashboard')) ?>" class="vd-nav-link <?= $isActive('/dashboard') ?>">
            <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('orders.view')): ?>
        <a href="<?= e(app_url('modules/orders/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/orders/') ?>">
            <i class="bi bi-bag-check"></i><span>Orders</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('payments.view') || has_permission('orders.view')): ?>
        <a href="<?= e(app_url('modules/transactions/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/transactions/') ?>">
            <i class="bi bi-cash-coin"></i><span>Transactions</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('deliveries.view')): ?>
        <a href="<?= e(app_url('modules/deliveries/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/deliveries/') ?>">
            <i class="bi bi-box-seam"></i><span>Deliveries</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('customers.view')): ?>
        <a href="<?= e(app_url('modules/customers/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/customers/') ?>">
            <i class="bi bi-people"></i><span>Customers</span>
        </a>
        <?php endif; ?>

        <div class="vd-nav-label mt-3">OPERATIONS</div>
        <?php if (has_permission('branches.tracker')): ?>
        <a href="<?= e(app_url('modules/branches/tracker.php')) ?>" class="vd-nav-link <?= $isActive('/modules/branches/') ?>">
            <i class="bi bi-building-check"></i><span>Branch Tracker</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('inventory.view')): ?>
        <a href="<?= e(app_url('modules/inventory/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/inventory/') ?>">
            <i class="bi bi-boxes"></i><span>Inventory</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('expenses.view')): ?>
        <a href="<?= e(app_url('modules/expenses/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/expenses/') ?>">
            <i class="bi bi-receipt"></i><span>Expenses</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('marketing.view')): ?>
        <a href="<?= e(app_url('modules/marketing/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/marketing/') ?>">
            <i class="bi bi-megaphone"></i><span>Marketing</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('reports.export') || has_permission('master.manage')): ?>
        <a href="<?= e(app_url('modules/import_export/index.php')) ?>" class="vd-nav-link <?= $isActive('/modules/import_export/') ?>">
            <i class="bi bi-arrow-left-right"></i><span>Import / Export</span>
        </a>
        <?php endif; ?>

        <?php if (has_permission('reports.view')): ?>
        <div class="vd-nav-group">
            <a class="vd-nav-link vd-nav-toggle <?= $isReportsOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuReports" role="button" aria-expanded="<?= $isReportsOpen ? 'true' : 'false' ?>">
                <i class="bi bi-bar-chart-line"></i><span>Reports</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <div class="collapse <?= $isReportsOpen ? 'show' : '' ?>" id="menuReports">
                <div class="vd-submenu">
                    <a href="<?= e(app_url('modules/reports/pending_delivery')) ?>" class="vd-sub-link <?= $isActive('pending_delivery') ?>">Pending Delivery</a>
                    <a href="<?= e(app_url('modules/reports/daily_orders')) ?>" class="vd-sub-link <?= $isActive('daily_orders') ?>">Daily Orders</a>
                    <a href="<?= e(app_url('modules/reports/second_advance')) ?>" class="vd-sub-link <?= $isActive('second_advance') ?>">Second Advance</a>
                    <a href="<?= e(app_url('modules/reports/delivery_report')) ?>" class="vd-sub-link <?= $isActive('delivery_report') ?>">Delivery Report</a>
                    <a href="<?= e(app_url('modules/reports/financial_summary')) ?>" class="vd-sub-link <?= $isActive('financial_summary') ?>">Financial Summary</a>
                    <a href="<?= e(app_url('modules/reports/index')) ?>" class="vd-sub-link <?= $isActive('/modules/reports/index') ?>">All Reports</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (has_permission('master.manage') || has_permission('settings.general') || has_permission('settings.users')): ?>
        <div class="vd-nav-label mt-3">MASTER & ADMIN</div>
        <div class="vd-nav-group">
            <a class="vd-nav-link vd-nav-toggle <?= $isMasterOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuMaster" role="button" aria-expanded="<?= $isMasterOpen ? 'true' : 'false' ?>">
                <i class="bi bi-database-gear"></i><span>Master Module</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <div class="collapse <?= $isMasterOpen ? 'show' : '' ?>" id="menuMaster">
                <div class="vd-submenu">
                    <?php if (has_permission('master.manage')): ?>
                    <a href="<?= e(app_url('modules/customers/index.php')) ?>" class="vd-sub-link">Customer Master</a>
                    <a href="<?= e(app_url('modules/master/products.php')) ?>" class="vd-sub-link <?= $isActive('products.php') ?>">Product Master</a>
                    <a href="<?= e(app_url('modules/master/brands.php')) ?>" class="vd-sub-link <?= $isActive('brands.php') ?>">Brand Master</a>
                    <a href="<?= e(app_url('modules/master/suppliers.php')) ?>" class="vd-sub-link <?= $isActive('suppliers.php') ?>">Supplier Master</a>
                    <a href="<?= e(app_url('modules/master/branches.php')) ?>" class="vd-sub-link <?= $isActive('branches.php') ?>">Branch Master</a>
                    <a href="<?= e(app_url('modules/master/salespersons.php')) ?>" class="vd-sub-link <?= $isActive('salespersons.php') ?>">Salesperson Master</a>
                    <a href="<?= e(app_url('modules/master/order_types.php')) ?>" class="vd-sub-link <?= $isActive('order_types.php') ?>">Order Type Master</a>
                    <a href="<?= e(app_url('modules/master/payment_methods.php')) ?>" class="vd-sub-link <?= $isActive('payment_methods.php') ?>">Payment Method Master</a>
                    <a href="<?= e(app_url('modules/master/expense_categories.php')) ?>" class="vd-sub-link <?= $isActive('expense_categories.php') ?>">Expense Category Master</a>
                    <a href="<?= e(app_url('modules/master/whatsapp_templates.php')) ?>" class="vd-sub-link <?= $isActive('whatsapp_templates.php') ?>">WhatsApp Templates</a>
                    <?php endif; ?>
                    <?php if (has_permission('settings.general')): ?>
                    <a href="<?= e(app_url('modules/settings/general.php')) ?>" class="vd-sub-link <?= $isActive('general.php') ?>">General Settings</a>
                    <?php endif; ?>
                    <?php if (has_permission('settings.users')): ?>
                    <a href="<?= e(app_url('modules/settings/users.php')) ?>" class="vd-sub-link <?= $isActive('users.php') ?>">Users & Roles</a>
                    <?php endif; ?>
                    <?php if (has_permission('settings.audit')): ?>
                    <a href="<?= e(app_url('modules/settings/activity_logs.php')) ?>" class="vd-sub-link <?= $isActive('activity_logs.php') ?>">Activity Logs</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </nav>
</aside>
<div class="vd-sidebar-backdrop" id="vdSidebarBackdrop"></div>
