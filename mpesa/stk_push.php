<?php
/**
 * ShopKenya - Initiates an M-Pesa STK Push for a given order.
 * Called via fetch() from customer/checkout.php
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/MpesaClient.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in first.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = (int)($input['order_id'] ?? 0);
$amount = (float)($input['amount'] ?? 0);
$phone = trim($input['phone'] ?? '');

if ($orderId <= 0 || $amount <= 0 || !preg_match('/^0[17][0-9]{8}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment details.']);
    exit;
}

// Confirm the order belongs to the logged-in user
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, 'ii', $orderId, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$order = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

$mpesa = new MpesaClient();
$response = $mpesa->stkPush($phone, $amount, 'ShopKenya-Order-' . $orderId, 'ShopKenya Order Payment');

if (!empty($response['error']) || empty($response['CheckoutRequestID'])) {
    echo json_encode([
        'success' => false,
        'message' => $response['message'] ?? ($response['errorMessage'] ?? 'Could not initiate M-Pesa payment. Please verify API credentials in config/mpesa_config.php.'),
    ]);
    exit;
}

// Save a pending payment record
$stmt = mysqli_prepare($conn, "
    INSERT INTO payments (order_id, phone_number, amount, merchant_request_id, checkout_request_id, status)
    VALUES (?, ?, ?, ?, ?, 'pending')
");
mysqli_stmt_bind_param(
    $stmt,
    'issss',
    $orderId,
    $phone,
    $amount,
    $response['MerchantRequestID'],
    $response['CheckoutRequestID']
);
mysqli_stmt_execute($stmt);

echo json_encode([
    'success' => true,
    'checkout_request_id' => $response['CheckoutRequestID'],
    'message' => 'STK push sent. Enter your M-Pesa PIN on your phone to complete payment.',
]);
