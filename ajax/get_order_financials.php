<?php
require_once __DIR__ . '/../includes/permissions.php';
require_permission('orders.view');
header('Content-Type: application/json; charset=utf-8');

$orderId = (int)($_GET['order_id'] ?? 0);
echo json_encode(get_order_financials($orderId));
