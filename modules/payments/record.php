<?php
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/alerts.php';
require_permission('payments.create');

if (!is_post()) {
    redirect('modules/payments/index.php');
}
verify_csrf();

$pdo = db();
$orderId = (int)($_POST['order_id'] ?? 0);
$amount = round((float)($_POST['amount'] ?? 0), 2);
$paymentDate = $_POST['payment_date'] ?? date('Y-m-d');
$stage = $_POST['payment_stage'] ?? 'additional_advance';
$methodId = (int)($_POST['payment_method_id'] ?? 0);
$ref = trim($_POST['transaction_ref'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$idemKey = trim($_POST['idempotency_key'] ?? '') ?: null;

$allowedStages = ['first_advance', 'secondary_advance', 'additional_advance', 'balance_payment'];
if (!in_array($stage, $allowedStages, true) || $orderId <= 0 || $amount <= 0 || $methodId <= 0) {
    set_flash('danger', 'Invalid payment details.');
    redirect($orderId > 0 ? 'modules/orders/view.php?id=' . $orderId : 'modules/payments/index.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order || $order['order_status'] === 'cancelled') {
        throw new RuntimeException('Order not found or cancelled.');
    }

    if ($idemKey !== null) {
        $dup = $pdo->prepare('SELECT id FROM payments WHERE idempotency_key = ? LIMIT 1');
        $dup->execute([$idemKey]);
        if ($dup->fetchColumn()) {
            $pdo->rollBack();
            set_flash('info', 'Duplicate payment submission prevented.');
            redirect('modules/orders/view.php?id=' . $orderId);
        }
    }

    $fin = get_order_financials($orderId);
    if ($amount > $fin['balance'] + 0.01) {
        throw new RuntimeException('Payment amount exceeds remaining balance (' . format_money($fin['balance']) . ').');
    }

    $payNum = generate_sequence_number('payments', 'payment_number', 'PAY-');
    $pdo->prepare(
        "INSERT INTO payments (payment_number, order_id, customer_id, branch_id, payment_date, payment_stage, payment_method_id, amount, transaction_ref, received_by, status, notes, idempotency_key)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, ?)"
    )->execute([
        $payNum, $orderId, $order['customer_id'], $order['branch_id'], $paymentDate,
        $stage, $methodId, $amount, $ref ?: null, current_user()['id'] ?? null, $notes ?: null, $idemKey
    ]);
    $paymentId = (int)$pdo->lastInsertId();

    $pdo->commit();
    log_activity('payments', 'create', "Recorded {$stage} payment {$payNum} of {$amount} for {$order['order_number']}", 'payment', $paymentId);
    set_flash('success', "Payment {$payNum} (" . format_money($amount) . ") recorded.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', $e->getMessage());
}

redirect('modules/orders/view.php?id=' . $orderId);
