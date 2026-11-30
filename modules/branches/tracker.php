<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_once __DIR__ . '/../../includes/breadcrumbs.php';
require_permission('branches.tracker');

$pdo = db();
$branchScope = user_branch_scope();

if (is_post()) {
    verify_csrf();
    require_permission('branches.targets');
    $branchId = (int)($_POST['branch_id'] ?? 0);
    $year = (int)($_POST['target_year'] ?? date('Y'));
    $month = (int)($_POST['target_month'] ?? date('n'));
    $amount = max(0, (float)($_POST['target_amount'] ?? 0));

    if ($branchId > 0 && $month >= 1 && $month <= 12) {
        $pdo->prepare(
            'INSERT INTO branch_targets (branch_id, target_year, target_month, target_amount, created_by)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE target_amount = VALUES(target_amount)'
        )->execute([$branchId, $year, $month, $amount, current_user()['id'] ?? null]);
        log_activity('branches', 'set_target', "Set branch ID {$branchId} target for {$year}-{$month} to {$amount}");
        set_flash('success', 'Branch target saved.');
    }
    redirect('modules/branches/tracker.php?view=monthly&year=' . $year . '&month=' . $month);
}

$view = $_GET['view'] ?? 'monthly'; // daily, monthly, fy
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));
$today = date('Y-m-d');

$branches = $pdo->query("SELECT * FROM branches WHERE status='active'" . ($branchScope ? " AND id = " . (int)$branchScope : "") . " ORDER BY branch_name")->fetchAll();
$rows = [];

foreach ($branches as $b) {
    $bid = (int)$b['id'];
    if ($view === 'daily') {
        $sales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount - adjustment_amount),0) FROM orders WHERE branch_id={$bid} AND order_status<>'cancelled' AND order_date='{$today}'")->fetchColumn();
        $target = round((float)$b['monthly_target'] / (int)date('t'), 2);
    } elseif ($view === 'fy') {
        // Indian FY: Apr 1 to Mar 31
        $fyStartYear = $month >= 4 ? $year : $year - 1;
        $fyStart = "{$fyStartYear}-04-01";
        $fyEnd = ($fyStartYear + 1) . "-03-31";
        $sales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount - adjustment_amount),0) FROM orders WHERE branch_id={$bid} AND order_status<>'cancelled' AND order_date BETWEEN '{$fyStart}' AND '{$fyEnd}'")->fetchColumn();
        $tStmt = $pdo->prepare("SELECT COALESCE(SUM(target_amount), 0) FROM branch_targets WHERE branch_id=? AND ((target_year=? AND target_month>=4) OR (target_year=? AND target_month<=3))");
        $tStmt->execute([$bid, $fyStartYear, $fyStartYear + 1]);
        $target = (float)$tStmt->fetchColumn();
        if ($target <= 0) $target = (float)$b['monthly_target'] * 12;
    } else {
        $mStart = sprintf('%04d-%02d-01', $year, $month);
        $mEnd = date('Y-m-t', strtotime($mStart));
        $sales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount - adjustment_amount),0) FROM orders WHERE branch_id={$bid} AND order_status<>'cancelled' AND order_date BETWEEN '{$mStart}' AND '{$mEnd}'")->fetchColumn();
        $tStmt = $pdo->prepare('SELECT target_amount FROM branch_targets WHERE branch_id=? AND target_year=? AND target_month=?');
        $tStmt->execute([$bid, $year, $month]);
        $tVal = $tStmt->fetchColumn();
        $target = $tVal !== false ? (float)$tVal : (float)$b['monthly_target'];
    }

    $remaining = max(0, round($target - $sales, 2));
    $pct = $target > 0 ? round(($sales / $target) * 100, 1) : 0.0;
    $rows[] = [
        'branch_id' => $bid,
        'branch_name' => $b['branch_name'],
        'branch_code' => $b['branch_code'],
        'target' => $target,
        'sales' => $sales,
        'remaining' => $remaining,
        'pct' => $pct,
    ];
}

usort($rows, static fn($a, $b) => $b['sales'] <=> $a['sales']);

$pageTitle = 'Branch Tracker';
include __DIR__ . '/../../includes/header.php';
render_breadcrumbs([['label' => 'Branch Tracker']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="vd-page-title">Branch Tracker & Targets</h1>
    <div class="btn-group btn-group-sm">
        <a href="?view=daily" class="btn <?= $view === 'daily' ? 'btn-primary' : 'btn-outline-primary' ?>">Daily</a>
        <a href="?view=monthly&year=<?= $year ?>&month=<?= $month ?>" class="btn <?= $view === 'monthly' ? 'btn-primary' : 'btn-outline-primary' ?>">Monthly</a>
        <a href="?view=fy&year=<?= $year ?>&month=<?= $month ?>" class="btn <?= $view === 'fy' ? 'btn-primary' : 'btn-outline-primary' ?>">Financial Year</a>
    </div>
</div>

<?php if (has_permission('branches.targets') && $view === 'monthly'): ?>
<div class="vd-card p-3 mb-3">
    <h2 class="vd-card-title mb-2">Configure Monthly Branch Target</h2>
    <form method="post" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-3">
            <label class="form-label">Branch</label>
            <select name="branch_id" class="form-select form-select-sm" required>
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['branch_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">Year</label><input type="number" name="target_year" class="form-control form-control-sm" value="<?= $year ?>"></div>
        <div class="col-md-2">
            <label class="form-label">Month</label>
            <select name="target_month" class="form-select form-select-sm">
                <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= e(date('F', mktime(0,0,0,$m,1))) ?></option><?php endfor; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label">Target Amount</label><input type="number" step="0.01" min="0" name="target_amount" class="form-control form-control-sm" required></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Save Target</button></div>
    </form>
</div>
<?php endif; ?>

<div class="vd-card">
    <div class="table-responsive">
        <table class="table vd-table">
            <thead><tr><th>Rank</th><th>Branch</th><th class="text-end">Target</th><th class="text-end">Current Sales</th><th class="text-end">Remaining</th><th style="min-width:180px;">Achievement</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $idx => $r): ?>
                <tr>
                    <td><span class="badge bg-primary-subtle text-primary">#<?= $idx + 1 ?></span></td>
                    <td class="fw-medium"><?= e($r['branch_name']) ?> <small class="text-muted">(<?= e($r['branch_code']) ?>)</small></td>
                    <td class="text-end"><?= e(format_money($r['target'])) ?></td>
                    <td class="text-end text-success fw-medium"><?= e(format_money($r['sales'])) ?></td>
                    <td class="text-end <?= $r['remaining'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($r['remaining'])) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <div class="progress-bar <?= $r['pct'] >= 100 ? 'bg-success' : ($r['pct'] >= 60 ? 'bg-primary' : 'bg-warning') ?>" style="width: <?= min(100, $r['pct']) ?>%"></div>
                            </div>
                            <small class="fw-medium"><?= e((string)$r['pct']) ?>%</small>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
