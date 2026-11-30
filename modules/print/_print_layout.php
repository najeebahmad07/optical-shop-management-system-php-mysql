<?php
function print_header(string $docTitle): void
{
    $shopName = get_setting('shop_name', 'VISION Plus Optics');
    $shopAddr = get_setting('shop_address', '');
    $shopPhone = get_setting('shop_phone', '');
    $shopLogo = get_setting('shop_logo', '');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?= e($docTitle) ?> — <?= e($shopName) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { font-family: 'Inter', Arial, sans-serif; font-size: 13px; color: #1E293B; background: #F5F7FB; padding: 20px; }
            .receipt-box { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 28px; }
            .brand-header { border-bottom: 2px solid #172554; padding-bottom: 14px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; }
            .brand-name { font-size: 20px; font-weight: 700; color: #172554; }
            @media print {
                body { background: #fff; padding: 0; }
                .receipt-box { border: none; padding: 0; max-width: 100%; }
                .no-print { display: none !important; }
            }
        </style>
    </head>
    <body>
    <div class="receipt-box">
        <div class="no-print mb-3 text-end">
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print Document</button>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Close</button>
        </div>
        <div class="brand-header">
            <div class="d-flex align-items-center gap-3">
                <?php if ($shopLogo && file_exists(VISIONDESK_ROOT . '/' . $shopLogo)): ?>
                    <img src="<?= e(app_url($shopLogo)) ?>" alt="Logo" style="height:48px;">
                <?php endif; ?>
                <div>
                    <div class="brand-name"><?= e($shopName) ?></div>
                    <?php if ($shopAddr): ?><div class="text-muted"><?= e($shopAddr) ?></div><?php endif; ?>
                    <?php if ($shopPhone): ?><div class="text-muted">Ph: <?= e($shopPhone) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="text-end">
                <div class="fw-bold text-uppercase text-primary"><?= e($docTitle) ?></div>
                <small class="text-muted">Printed: <?= e(date('d-m-Y H:i')) ?></small>
            </div>
        </div>
    <?php
}

function print_footer(): void
{
    ?>
        <div class="mt-4 pt-3 border-top d-flex justify-content-between text-muted" style="font-size:12px;">
            <div>Thank you for choosing <?= e(get_setting('shop_name', 'VISION Plus Optics')) ?>!</div>
            <div>Authorized Signature</div>
        </div>
    </div>
    </body>
    </html>
    <?php
}
