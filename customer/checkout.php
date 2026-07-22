<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'Checkout';
requireLogin();

$userId = $_SESSION['user_id'];
$cartId = getOrCreateCartId($conn, $userId);

// Load cart items
$stmt = mysqli_prepare($conn, "
    SELECT ci.*, p.name, p.price, i.quantity_in_stock
    FROM cart_items ci
    JOIN products p ON p.product_id = ci.product_id
    LEFT JOIN inventory i ON i.product_id = p.product_id
    WHERE ci.cart_id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $cartId);
mysqli_stmt_execute($stmt);
$cartItems = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);

if (empty($cartItems)) {
    setFlash('danger', 'Your cart is empty. Add products before checking out.');
    redirect('/customer/products.php');
}

$total = 0;
foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Existing saved addresses
$addrStmt = mysqli_prepare($conn, "SELECT * FROM delivery_addresses WHERE user_id = ? ORDER BY is_default DESC, address_id DESC");
mysqli_stmt_bind_param($addrStmt, 'i', $userId);
mysqli_stmt_execute($addrStmt);
$addresses = mysqli_stmt_get_result($addrStmt)->fetch_all(MYSQLI_ASSOC);

$errors = [];
$orderPlaced = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient = trim($_POST['recipient_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $county = trim($_POST['county'] ?? '');
    $town = trim($_POST['town'] ?? '');
    $street = trim($_POST['street_address'] ?? '');
    $couponCode = trim($_POST['coupon_code'] ?? '');

    if (!preg_match('/^0[17][0-9]{8}$/', $phone)) {
        $errors[] = 'Enter a valid M-Pesa phone number, e.g. 0712345678.';
    }
    if ($recipient === '' || $county === '' || $town === '' || $street === '') {
        $errors[] = 'Please complete all delivery address fields.';
    }

    $discountPercent = 0;
    $couponId = null;
    if ($couponCode !== '') {
        $cStmt = mysqli_prepare($conn, "SELECT * FROM coupons WHERE code = ? AND status='active' AND (expiry_date IS NULL OR expiry_date >= CURDATE())");
        mysqli_stmt_bind_param($cStmt, 's', $couponCode);
        mysqli_stmt_execute($cStmt);
        $coupon = mysqli_stmt_get_result($cStmt)->fetch_assoc();
        if ($coupon) {
            $discountPercent = (float)$coupon['discount_percent'];
            $couponId = $coupon['coupon_id'];
        } else {
            $errors[] = 'Invalid or expired coupon code.';
        }
    }

    if (empty($errors)) {
        // Re-check stock before placing order
        foreach ($cartItems as $item) {
            if ($item['quantity_in_stock'] < $item['quantity']) {
                $errors[] = 'Insufficient stock for ' . $item['name'] . '.';
            }
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            // Save delivery address
            $stmt = mysqli_prepare($conn, "
                INSERT INTO delivery_addresses (user_id, recipient_name, phone, county, town, street_address, is_default)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");
            mysqli_stmt_bind_param($stmt, 'isssss', $userId, $recipient, $phone, $county, $town, $street);
            mysqli_stmt_execute($stmt);
            $addressId = mysqli_insert_id($conn);

            $finalTotal = round($total * (1 - $discountPercent / 100), 2);

            $stmt = mysqli_prepare($conn, "
                INSERT INTO orders (user_id, address_id, coupon_id, total_amount, order_status)
                VALUES (?, ?, ?, ?, 'pending')
            ");
            mysqli_stmt_bind_param($stmt, 'iiid', $userId, $addressId, $couponId, $finalTotal);
            mysqli_stmt_execute($stmt);
            $orderId = mysqli_insert_id($conn);

            foreach ($cartItems as $item) {
                $stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, 'iiid', $orderId, $item['product_id'], $item['quantity'], $item['price']);
                mysqli_stmt_execute($stmt);

                if (!reduceStock($conn, $item['product_id'], $item['quantity'])) {
                    throw new Exception('Stock update failed for product ' . $item['product_id']);
                }
            }

            // Clear cart
            $stmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE cart_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $cartId);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);

            notifyUser($conn, $userId, "Order #$orderId placed successfully. Awaiting payment confirmation.");

            $orderPlaced = ['order_id' => $orderId, 'amount' => $finalTotal, 'phone' => $phone];
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Could not place your order. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">Checkout</h4>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= clean($error) ?></div>
<?php endforeach; ?>

<?php if ($orderPlaced): ?>
  <div class="card p-4 mb-3">
    <h5>Order #<?= (int)$orderPlaced['order_id'] ?> placed &mdash; <?= ksh($orderPlaced['amount']) ?></h5>
    <p class="text-muted">Click below to pay via M-Pesa. You'll receive an STK push prompt on your phone.</p>
    <button class="btn btn-primary" id="pay-btn"
            data-order-id="<?= (int)$orderPlaced['order_id'] ?>"
            data-amount="<?= (float)$orderPlaced['amount'] ?>"
            data-phone="<?= clean($orderPlaced['phone']) ?>">
      Pay <?= ksh($orderPlaced['amount']) ?> with M-Pesa
    </button>
    <div id="mpesa-status" class="mt-3"></div>
  </div>

  <script>
  document.getElementById('pay-btn').addEventListener('click', function () {
    const btn = this;
    btn.disabled = true;
    btn.textContent = 'Sending STK push...';
    fetch('/mpesa/stk_push.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        order_id: btn.dataset.orderId,
        amount: btn.dataset.amount,
        phone: btn.dataset.phone
      })
    })
    .then(res => res.json())
    .then(data => {
      const statusBox = document.getElementById('mpesa-status');
      if (data.success) {
        statusBox.innerHTML = '<div class="alert alert-info">Check your phone and enter your M-Pesa PIN to complete payment.</div>';
        pollMpesaStatus(data.checkout_request_id, btn.dataset.orderId);
      } else {
        statusBox.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Could not initiate payment.') + '</div>';
        btn.disabled = false;
        btn.textContent = 'Retry Payment';
      }
    })
    .catch(() => {
      document.getElementById('mpesa-status').innerHTML = '<div class="alert alert-danger">Network error. Please try again.</div>';
      btn.disabled = false;
    });
  });
  </script>

<?php else: ?>

  <div class="row g-4">
    <div class="col-md-7">
      <div class="card p-4">
        <h6 class="mb-3">Delivery Details</h6>
        <form method="post" id="checkout-form">
          <?php if (!empty($addresses)): ?>
            <div class="mb-3">
              <label class="form-label">Use a saved address</label>
              <select class="form-select" id="saved-address">
                <option value="">-- Enter new address --</option>
                <?php foreach ($addresses as $a): ?>
                  <option value="<?= (int)$a['address_id'] ?>"
                    data-name="<?= clean($a['recipient_name']) ?>"
                    data-phone="<?= clean($a['phone']) ?>"
                    data-county="<?= clean($a['county']) ?>"
                    data-town="<?= clean($a['town']) ?>"
                    data-street="<?= clean($a['street_address']) ?>">
                    <?= clean($a['recipient_name']) ?> - <?= clean($a['town']) ?>, <?= clean($a['county']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Recipient Name</label>
            <input type="text" name="recipient_name" id="recipient_name" class="form-control" value="<?= clean($_SESSION['full_name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">M-Pesa Phone Number</label>
            <input type="text" name="phone" id="phone" class="form-control" placeholder="0712345678" required>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">County</label>
              <input type="text" name="county" id="county" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Town</label>
              <input type="text" name="town" id="town" class="form-control" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Street Address</label>
            <input type="text" name="street_address" id="street_address" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Coupon Code (optional)</label>
            <input type="text" name="coupon_code" class="form-control" placeholder="e.g. WELCOME10">
          </div>
          <button type="submit" class="btn btn-primary w-100">Place Order</button>
        </form>
      </div>
    </div>

    <div class="col-md-5">
      <div class="card p-4">
        <h6 class="mb-3">Order Summary</h6>
        <?php foreach ($cartItems as $item): ?>
          <div class="d-flex justify-content-between small mb-1">
            <span><?= clean($item['name']) ?> &times; <?= (int)$item['quantity'] ?></span>
            <span><?= ksh($item['price'] * $item['quantity']) ?></span>
          </div>
        <?php endforeach; ?>
        <hr>
        <div class="d-flex justify-content-between fw-bold">
          <span>Total</span>
          <span><?= ksh($total) ?></span>
        </div>
      </div>
    </div>
  </div>

  <script>
  const savedSelect = document.getElementById('saved-address');
  if (savedSelect) {
    savedSelect.addEventListener('change', function () {
      const opt = this.options[this.selectedIndex];
      if (!opt.value) return;
      document.getElementById('recipient_name').value = opt.dataset.name || '';
      document.getElementById('phone').value = opt.dataset.phone || '';
      document.getElementById('county').value = opt.dataset.county || '';
      document.getElementById('town').value = opt.dataset.town || '';
      document.getElementById('street_address').value = opt.dataset.street || '';
    });
  }
  </script>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
