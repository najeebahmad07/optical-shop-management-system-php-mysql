<?php
require_once __DIR__ . '/../includes/permissions.php';
require_permission('customers.view');
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$like = '%' . $q . '%';
$stmt = db()->prepare(
    "SELECT id, customer_code, customer_name, mobile_number
     FROM customers
     WHERE status = 'active' AND (customer_name LIKE ? OR mobile_number LIKE ? OR customer_code LIKE ?)
     ORDER BY customer_name
     LIMIT 15"
);
$stmt->execute([$like, $like, $like]);
echo json_encode($stmt->fetchAll());
