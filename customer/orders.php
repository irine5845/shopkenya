<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'My Orders';
requireLogin();

$userId = $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "
    SELECT o.*, p.status AS payment_status, p.mpesa_receipt_number
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.order_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../includes/header.php';

$statusColors = [
    'pending' => 'secondary',
    'paid' => 'info',
    'processing' => 'primary',
    'shipped' => 'warning',
    'delivered' => 'success',
    'cancelled' => 'danger',
];
?>

<h4 class="mb-3">My Orders</h4>

<?php if (empty($orders)): ?>
  <div class="text-center py-5">
    <p class="text-muted">You haven't placed any orders yet.</p>
    <a href="/customer/products.php" class="btn btn-primary">Start Shopping</a>
  </div>
<?php else: ?>
  <div class="accordion" id="ordersAccordion">
    <?php foreach ($orders as $i => $order): ?>
      <div class="accordion-item mb-2">
        <h2 class="accordion-header">
          <button class="accordion-button <?= $i === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#order<?= $order['order_id'] ?>">
            Order #<?= (int)$order['order_id'] ?> &nbsp;
            <span class="badge bg-<?= $statusColors[$order['order_status']] ?? 'secondary' ?> order-status-badge ms-2"><?= clean($order['order_status']) ?></span>
            <span class="ms-auto text-muted small"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
          </button>
        </h2>
        <div id="order<?= $order['order_id'] ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#ordersAccordion">
          <div class="accordion-body">
            <?php
            $itemStmt = mysqli_prepare($conn, "
                SELECT oi.*, pr.name, pr.image FROM order_items oi
                JOIN products pr ON pr.product_id = oi.product_id
                WHERE oi.order_id = ?
            ");
            mysqli_stmt_bind_param($itemStmt, 'i', $order['order_id']);
            mysqli_stmt_execute($itemStmt);
            $items = mysqli_stmt_get_result($itemStmt);
            ?>
            <table class="table table-sm mb-2">
              <tbody>
                <?php while ($item = mysqli_fetch_assoc($items)): ?>
                  <tr>
                    <td><?= clean($item['name']) ?></td>
                    <td><?= (int)$item['quantity'] ?> &times; <?= ksh($item['unit_price']) ?></td>
                    <td class="text-end"><?= ksh($item['quantity'] * $item['unit_price']) ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
            <p class="mb-1"><strong>Total:</strong> <?= ksh($order['total_amount']) ?></p>
            <p class="mb-1"><strong>Payment status:</strong> <?= clean($order['payment_status'] ?? 'pending') ?>
              <?php if (!empty($order['mpesa_receipt_number'])): ?>
                (Receipt: <?= clean($order['mpesa_receipt_number']) ?>)
              <?php endif; ?>
            </p>
            <?php if ($order['order_status'] === 'pending' && ($order['payment_status'] ?? 'pending') !== 'completed'): ?>
              <a href="/customer/checkout.php" class="btn btn-sm btn-outline-primary mt-2">Retry Payment</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
