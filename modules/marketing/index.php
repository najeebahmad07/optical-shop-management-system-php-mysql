<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('marketing.view');

$pdo = db();
if (is_post()) {
    verify_csrf();
    require_permission('marketing.manage');
    $action = $_POST['action'] ?? '';
    if ($action === 'save_campaign') {
        $name = trim($_POST['campaign_name'] ?? '');
        $seg = $_POST['segment_type'] ?? 'all';
        $tplId = !empty($_POST['template_id']) ? (int)$_POST['template_id'] : null;
        $preview = trim($_POST['message_preview'] ?? '');
        if ($name !== '') {
            $pdo->prepare('INSERT INTO marketing_campaigns (campaign_name, segment_type, template_id, message_preview, created_by) VALUES (?,?,?,?,?)')
                ->execute([$name, $seg, $tplId, $preview, current_user()['id'] ?? null]);
            set_flash('success', 'Campaign record saved.');
        }
        redirect('modules/marketing/index.php');
    }
    if ($action === 'complete_followup') {
        $nid = (int)($_POST['note_id'] ?? 0);
        $pdo->prepare('UPDATE customer_notes SET is_completed = 1 WHERE id = ?')->execute([$nid]);
        set_flash('success', 'Follow-up marked as completed.');
        redirect('modules/marketing/index.php');
    }
}

$tab = $_GET['tab'] ?? 'payment_reminders';

// Birthdays this month
$birthdays = $pdo->query("SELECT id, customer_name, mobile_number, date_of_birth FROM customers WHERE status='active' AND date_of_birth IS NOT NULL AND MONTH(date_of_birth) = MONTH(CURDATE()) ORDER BY DAY(date_of_birth)")->fetchAll();

// Payment reminders (customers with pending balances)
$payReminders = $pdo->query(
    "SELECT o.id AS order_id, o.order_number, o.order_date, o.total_amount, o.adjustment_amount, c.id AS customer_id, c.customer_name, c.mobile_number,
            (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id = o.id AND p.status='completed') AS total_paid
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     WHERE o.order_status <> 'cancelled'
     HAVING (o.total_amount - o.adjustment_amount - total_paid) > 0.01
     ORDER BY o.order_date DESC LIMIT 50"
)->fetchAll();

// Follow-up reminders
$followUps = $pdo->query(
    "SELECT cn.*, c.customer_name, c.mobile_number
     FROM customer_notes cn
     INNER JOIN customers c ON c.id = cn.customer_id
     WHERE cn.is_completed = 0 AND cn.follow_up_date IS NOT NULL
     ORDER BY cn.follow_up_date ASC LIMIT 50"
)->fetchAll();

$templates = $pdo->query("SELECT * FROM whatsapp_templates WHERE status='active' ORDER BY id")->fetchAll();
$campaigns = $pdo->query('SELECT mc.*, wt.template_name FROM marketing_campaigns mc LEFT JOIN whatsapp_templates wt ON wt.id = mc.template_id ORDER BY mc.id DESC LIMIT 20')->fetchAll();

$pageTitle = 'Marketing & Follow-ups';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Marketing']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Marketing & Customer Outreach</h1>
    <div class="btn-group btn-group-sm">
        <a href="?tab=payment_reminders" class="btn <?= $tab === 'payment_reminders' ? 'btn-primary' : 'btn-outline-primary' ?>">Payment Reminders (<?= count($payReminders) ?>)</a>
        <a href="?tab=followups" class="btn <?= $tab === 'followups' ? 'btn-primary' : 'btn-outline-primary' ?>">Follow-ups (<?= count($followUps) ?>)</a>
        <a href="?tab=birthdays" class="btn <?= $tab === 'birthdays' ? 'btn-primary' : 'btn-outline-primary' ?>">Birthdays (<?= count($birthdays) ?>)</a>
        <a href="?tab=campaigns" class="btn <?= $tab === 'campaigns' ? 'btn-primary' : 'btn-outline-primary' ?>">Campaigns</a>
    </div>
</div>

<div class="alert alert-light border py-2 mb-3" style="font-size:12.5px;">
    <i class="bi bi-info-circle text-primary me-1"></i>
    <strong>WhatsApp Policy:</strong> Messages are prepared with your configured templates and opened in WhatsApp Web/App for individual review and sending. No automated unsolicited bulk messages are sent.
</div>

<?php if ($tab === 'payment_reminders'): ?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Payment Reminder List</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Order #</th><th>Order Date</th><th>Customer</th><th>Phone</th><th class="text-end">Balance</th><th class="text-end">Send Reminder</th></tr></thead>
            <tbody>
            <?php foreach ($payReminders as $pr):
                $bal = round((float)$pr['total_amount'] - (float)$pr['adjustment_amount'] - (float)$pr['total_paid'], 2);
                $msg = get_whatsapp_template('payment_reminder', [
                    'customer_name' => $pr['customer_name'],
                    'order_number' => $pr['order_number'],
                    'total_amount' => format_money($pr['total_amount']),
                    'balance' => format_money($bal),
                    'status' => 'Pending Balance',
                ]);
            ?>
                <tr>
                    <td><a href="<?= e(app_url('modules/orders/view.php?id=' . (int)$pr['order_id'])) ?>" class="fw-medium text-decoration-none"><?= e($pr['order_number']) ?></a></td>
                    <td><?= e(format_date($pr['order_date'])) ?></td>
                    <td><a href="<?= e(app_url('modules/customers/view.php?id=' . (int)$pr['customer_id'])) ?>" class="text-decoration-none"><?= e($pr['customer_name']) ?></a></td>
                    <td><?= e($pr['mobile_number']) ?></td>
                    <td class="text-end text-danger fw-medium"><?= e(format_money($bal)) ?></td>
                    <td class="text-end"><?= render_whatsapp_link($pr['mobile_number'], $msg, 'WhatsApp Reminder') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payReminders): ?><tr><td colspan="6" class="text-center text-muted py-4">No pending payment reminders.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($tab === 'followups'): ?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Pending Customer Follow-ups</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Follow-up Date</th><th>Customer</th><th>Type</th><th>Note</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($followUps as $fu): ?>
                <tr>
                    <td><?= e(format_date($fu['follow_up_date'])) ?></td>
                    <td><?= e($fu['customer_name']) ?> <?= render_whatsapp_link($fu['mobile_number']) ?></td>
                    <td><span class="badge bg-info-subtle text-info"><?= e(ucwords(str_replace('_', ' ', $fu['note_type']))) ?></span></td>
                    <td><?= e($fu['note']) ?></td>
                    <td class="text-end">
                        <?php if (has_permission('marketing.manage')): ?>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="complete_followup">
                            <input type="hidden" name="note_id" value="<?= (int)$fu['id'] ?>">
                            <button type="submit" class="btn btn-outline-success btn-sm">Mark Done</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$followUps): ?><tr><td colspan="5" class="text-center text-muted py-4">No pending follow-ups.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($tab === 'birthdays'): ?>
<div class="vd-card">
    <div class="vd-card-header"><h2 class="vd-card-title">Customer Birthdays This Month</h2></div>
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Customer</th><th>Phone</th><th>Date of Birth</th><th class="text-end">Send Wish</th></tr></thead>
            <tbody>
            <?php foreach ($birthdays as $bd):
                $wish = "Happy Birthday {$bd['customer_name']}! Wishing you a wonderful year ahead from VISION Plus Optics.";
            ?>
                <tr>
                    <td class="fw-medium"><?= e($bd['customer_name']) ?></td>
                    <td><?= e($bd['mobile_number']) ?></td>
                    <td><?= e(format_date($bd['date_of_birth'])) ?></td>
                    <td class="text-end"><?= render_whatsapp_link($bd['mobile_number'], $wish, 'Send Birthday Wish') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$birthdays): ?><tr><td colspan="4" class="text-center text-muted py-4">No customer birthdays this month.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($tab === 'campaigns'): ?>
<div class="row g-3">
    <?php if (has_permission('marketing.manage')): ?>
    <div class="col-lg-4">
        <div class="vd-card p-3">
            <h2 class="vd-card-title mb-3">Log Promotional Campaign</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_campaign">
                <div class="mb-2"><label class="form-label">Campaign Name *</label><input type="text" name="campaign_name" class="form-control form-control-sm" required></div>
                <div class="mb-2">
                    <label class="form-label">Target Segment</label>
                    <select name="segment_type" class="form-select form-select-sm">
                        <option value="all">All Active Customers</option>
                        <option value="specs_buyers">Spectacles Buyers</option>
                        <option value="contact_lens">Contact Lens Buyers</option>
                        <option value="birthdays">Monthly Birthdays</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">WhatsApp Template</label>
                    <select name="template_id" class="form-select form-select-sm">
                        <option value="">-- Custom Message --</option>
                        <?php foreach ($templates as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['template_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">Message Preview</label><textarea name="message_preview" class="form-control form-control-sm" rows="3"></textarea></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Save Campaign Record</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <div class="<?= has_permission('marketing.manage') ? 'col-lg-8' : 'col-12' ?>">
        <div class="vd-card">
            <div class="vd-card-header"><h2 class="vd-card-title">Campaign Records</h2></div>
            <div class="table-responsive">
                <table class="table vd-table">
                    <thead><tr><th>Campaign</th><th>Segment</th><th>Template</th><th>Created</th></tr></thead>
                    <tbody>
                    <?php foreach ($campaigns as $cp): ?>
                        <tr>
                            <td class="fw-medium"><?= e($cp['campaign_name']) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $cp['segment_type']))) ?></td>
                            <td><?= e($cp['template_name'] ?: 'Custom') ?></td>
                            <td><?= e(format_datetime($cp['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$campaigns): ?><tr><td colspan="4" class="text-center text-muted py-4">No campaigns logged yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
