<?php
/**
 * ShopKenya - Shared helper functions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/** Sanitize a string for safe output */
function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Format a number as Kenyan Shillings */
function ksh($amount) {
    return 'KSh ' . number_format((float)$amount, 2);
}

/** Redirect helper */
function redirect($url) {
    header("Location: $url");
    exit;
}

/** Is a customer logged in? */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/** Is the logged in user an admin? */
function isAdmin() {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

/** Force login for customer-only pages */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/customer/login.php');
    }
}

/** Force admin login for admin-only pages */
function requireAdmin() {
    if (!isAdmin()) {
        redirect('/admin/login.php');
    }
}

/** Get or create the current user's open shopping cart id */
function getOrCreateCartId($conn, $userId) {
    $stmt = mysqli_prepare($conn, "SELECT cart_id FROM shopping_cart WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        return $row['cart_id'];
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO shopping_cart (user_id) VALUES (?)");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    return mysqli_insert_id($conn);
}

/** Count items currently in a user's cart (for the navbar badge) */
function getCartItemCount($conn, $userId) {
    $stmt = mysqli_prepare($conn, "
        SELECT COALESCE(SUM(ci.quantity), 0) AS total
        FROM cart_items ci
        JOIN shopping_cart sc ON sc.cart_id = ci.cart_id
        WHERE sc.user_id = ?
    ");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

/** Simple flash-message system using session */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Log a notification for a user (e.g. order status changes) */
function notifyUser($conn, $userId, $message) {
    $stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, 'is', $userId, $message);
    mysqli_stmt_execute($stmt);
}

/** Reduce stock for a product; returns false if insufficient stock */
function reduceStock($conn, $productId, $qty) {
    $stmt = mysqli_prepare($conn, "SELECT quantity_in_stock FROM inventory WHERE product_id = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if (!$row || $row['quantity_in_stock'] < $qty) {
        return false;
    }

    $stmt = mysqli_prepare($conn, "UPDATE inventory SET quantity_in_stock = quantity_in_stock - ? WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $qty, $productId);
    return mysqli_stmt_execute($stmt);
}
