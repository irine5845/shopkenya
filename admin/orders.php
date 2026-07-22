<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $status = $_POST['order_status'];
    $allowed = ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($status, $allowed)) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE order_id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $status, $orderId);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "SELECT user_id FROM orders WHERE order_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $orderId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_stmt_get_result($stmt)->fetch_assoc();
        if ($order) {
            notifyUser($conn, $order['user_id'], "Your Order #$orderId status has been updated to: " . ucfirst($status));
        }
        setFlash('success', "Order #$orderId status updated to $status.");
    }
    redirect('/admin/orders.php');
}

$statusFilter = $_GET['status'] ?? '';
$sql = "
    SELECT o.*, u.full_name, u.phone, pay.status AS payment_status, pay.mpesa_receipt_number
    FROM orders o
    JOIN users u ON u.user_id = o.user_id
    LEFT JOIN payments pay ON pay.order_id = o.order_id
";
if ($statusFilter !== '') {
    $sql .= " WHERE o.order_status = '" . mysqli_real_escape_string($conn, $statusFilter) . "' ";
}
$sql .= " ORDER BY o.created_at DESC";
$orders = mysqli_query($conn, $sql);

include __DIR__ . '/../includes/admin_header.php';

$statuses = ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4>Orders</h4>
  <select onchange="location.href='/admin/orders.php' + (this.value ? '?status=' + this.value : '')" class="form-select form-select-sm" style="width:200px;">
    <option value="">All statuses</option>
    <?php foreach ($statuses as $s): ?>
      <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
</div>

<div class="card p-3">
  <table class="table align-middle">
    <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
    <tbody>
      <?php while ($o = mysqli_fetch_assoc($orders)): ?>
        <tr>
          <td>#<?= (int)$o['order_id'] ?></td>
          <td><?= clean($o['full_name']) ?><br><span class="small text-muted"><?= clean($o['phone']) ?></span></td>
          <td><?= ksh($o['total_amount']) ?></td>
          <td>
            <span class="badge bg-<?= ($o['payment_status'] ?? 'pending') === 'completed' ? 'success' : 'secondary' ?>">
              <?= clean($o['payment_status'] ?? 'pending') ?>
            </span>
            <?php if (!empty($o['mpesa_receipt_number'])): ?>
              <div class="small text-muted"><?= clean($o['mpesa_receipt_number']) ?></div>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-info order-status-badge"><?= clean($o['order_status']) ?></span></td>
          <td class="small"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
              <select name="order_status" class="form-select form-select-sm">
                <?php foreach ($statuses as $s): ?>
                  <option value="<?= $s ?>" <?= $o['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="update_status" class="btn btn-sm btn-primary">Go</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
