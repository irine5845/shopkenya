<?php
/**
 * ShopKenya - Payment status polling endpoint.
 * Front-end JS (pollMpesaStatus in main.js) hits this every few seconds
 * after an STK push is sent, to find out once the callback has updated the DB.
 */

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'unknown']);
    exit;
}

$checkoutRequestId = trim($_GET['checkout_request_id'] ?? '');

if ($checkoutRequestId === '') {
    echo json_encode(['status' => 'unknown']);
    exit;
}

$stmt = mysqli_prepare($conn, "
    SELECT p.status FROM payments p
    JOIN orders o ON o.order_id = p.order_id
    WHERE p.checkout_request_id = ? AND o.user_id = ?
");
mysqli_stmt_bind_param($stmt, 'si', $checkoutRequestId, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$payment = mysqli_stmt_get_result($stmt)->fetch_assoc();

echo json_encode(['status' => $payment['status'] ?? 'pending']);
