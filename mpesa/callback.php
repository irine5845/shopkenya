<?php
/**
 * ShopKenya - M-Pesa STK Push Callback
 *
 * Safaricom's Daraja API sends the final payment result to the URL
 * configured as MPESA_CALLBACK_URL. This endpoint must be publicly
 * reachable over HTTPS (use ngrok or a live domain during development).
 */

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

// Always log the raw callback for debugging/auditing
file_put_contents(__DIR__ . '/callback_log.txt', date('c') . ' ' . $raw . PHP_EOL, FILE_APPEND);

$callback = $payload['Body']['stkCallback'] ?? null;

if (!$callback) {
    http_response_code(400);
    echo json_encode(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback payload']);
    exit;
}

$checkoutRequestId = $callback['CheckoutRequestID'] ?? '';
$resultCode = $callback['ResultCode'] ?? null;
$resultDesc = $callback['ResultDesc'] ?? '';

$mpesaReceipt = null;
$amountPaid = null;

if ($resultCode === 0 && !empty($callback['CallbackMetadata']['Item'])) {
    foreach ($callback['CallbackMetadata']['Item'] as $item) {
        if ($item['Name'] === 'MpesaReceiptNumber') {
            $mpesaReceipt = $item['Value'];
        }
        if ($item['Name'] === 'Amount') {
            $amountPaid = $item['Value'];
        }
    }
}

$status = ($resultCode === 0) ? 'completed' : 'failed';

$stmt = mysqli_prepare($conn, "
    UPDATE payments
    SET status = ?, result_code = ?, result_desc = ?, mpesa_receipt_number = ?
    WHERE checkout_request_id = ?
");
mysqli_stmt_bind_param($stmt, 'sssss', $status, $resultCode, $resultDesc, $mpesaReceipt, $checkoutRequestId);
mysqli_stmt_execute($stmt);

// Update the related order status
$stmt = mysqli_prepare($conn, "SELECT order_id FROM payments WHERE checkout_request_id = ?");
mysqli_stmt_bind_param($stmt, 's', $checkoutRequestId);
mysqli_stmt_execute($stmt);
$payment = mysqli_stmt_get_result($stmt)->fetch_assoc();

if ($payment) {
    $orderId = $payment['order_id'];
    $newOrderStatus = $status === 'completed' ? 'paid' : 'pending';

    $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE order_id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $newOrderStatus, $orderId);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "SELECT user_id FROM orders WHERE order_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $order = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if ($order) {
        $message = $status === 'completed'
            ? "Payment for Order #$orderId received successfully. Thank you!"
            : "Payment for Order #$orderId failed: $resultDesc";
        notifyUser($conn, $order['user_id'], $message);
    }
}

// Acknowledge receipt to Safaricom
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Callback received successfully']);
