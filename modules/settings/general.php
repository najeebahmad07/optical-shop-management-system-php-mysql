<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('settings.general');

if (is_post()) {
    verify_csrf();
    $keys = [
        'shop_name', 'shop_address', 'shop_phone', 'whatsapp_country_code',
        'currency_symbol', 'date_format', 'timezone', 'financial_year',
        'order_prefix', 'invoice_prefix', 'allow_partial_delivery', 'require_full_payment_on_delivery'
    ];
    foreach ($keys as $k) {
        if ($k === 'allow_partial_delivery' || $k === 'require_full_payment_on_delivery') {
            set_setting($k, isset($_POST[$k]) ? '1' : '0');
        } else {
            set_setting($k, trim($_POST[$k] ?? ''));
        }
    }

    if (!empty($_FILES['shop_logo']['name'])) {
        $res = handle_secure_upload($_FILES['shop_logo'], 'branding', [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ], 1048576);
        if ($res['ok']) {
            set_setting('shop_logo', $res['path']);
        } else {
            set_flash('warning', 'Settings saved, but logo upload failed: ' . $res['error']);
            redirect('modules/settings/general.php');
        }
    }

    log_activity('settings', 'update', 'Updated general shop settings');
    set_flash('success', 'General settings updated successfully.');
    redirect('modules/settings/general.php');
}

$pageTitle = 'General Settings';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Settings'], ['label' => 'General Settings']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="vd-page-title">General Settings</h1></div>
<div class="vd-card p-4" style="max-width: 820px;">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Shop Name</label><input type="text" name="shop_name" class="form-control" value="<?= e(get_setting('shop_name', 'VISION Plus Optics')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Shop Phone</label><input type="text" name="shop_phone" class="form-control" value="<?= e(get_setting('shop_phone', '')) ?>"></div>
            <div class="col-12"><label class="form-label">Shop Address</label><textarea name="shop_address" class="form-control" rows="2"><?= e(get_setting('shop_address', '')) ?></textarea></div>
            <div class="col-md-4"><label class="form-label">WhatsApp Country Code</label><input type="text" name="whatsapp_country_code" class="form-control" value="<?= e(get_setting('whatsapp_country_code', '91')) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Currency Symbol</label><input type="text" name="currency_symbol" class="form-control" value="<?= e(get_setting('currency_symbol', '₹')) ?>" required></div>
            <div class="col-md-4">
                <label class="form-label">Date Format</label>
                <select name="date_format" class="form-select">
                    <?php foreach (['d-m-Y' => 'DD-MM-YYYY', 'Y-m-d' => 'YYYY-MM-DD', 'd/m/Y' => 'DD/MM/YYYY', 'm/d/Y' => 'MM/DD/YYYY'] as $f => $lbl): ?>
                        <option value="<?= e($f) ?>" <?= get_setting('date_format', 'd-m-Y') === $f ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Timezone</label><input type="text" name="timezone" class="form-control" value="<?= e(get_setting('timezone', 'Asia/Kolkata')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Financial Year</label><input type="text" name="financial_year" class="form-control" value="<?= e(get_setting('financial_year', '2026-27')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Order Prefix</label><input type="text" name="order_prefix" class="form-control" value="<?= e(get_setting('order_prefix', 'VP-ORD-')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Invoice Prefix</label><input type="text" name="invoice_prefix" class="form-control" value="<?= e(get_setting('invoice_prefix', 'VP-INV-')) ?>"></div>
            <div class="col-md-8"><label class="form-label">Shop Logo (PNG/JPG/WEBP, max 1MB)</label><input type="file" name="shop_logo" class="form-control" accept="image/png,image/jpeg,image/webp"></div>
            <div class="col-md-6">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_partial_delivery" id="allowPartial" value="1" <?= get_setting('allow_partial_delivery', '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="allowPartial">Allow Partial Delivery</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="require_full_payment_on_delivery" id="reqFullPay" value="1" <?= get_setting('require_full_payment_on_delivery', '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="reqFullPay">Require Full Payment Before Delivery</label>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
