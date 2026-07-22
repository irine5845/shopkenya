<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Payments';

$payments = mysqli_query($conn, "
    SELECT p.*, o.order_id, u.full_name
    FROM payments p
    JOIN orders o ON o.order_id = p.order_id
    JOIN users u ON u.user_id = o.user_id
    ORDER BY p.created_at DESC
");

include __DIR__ . '/../includes/admin_header.php';
?>

<h4 class="mb-3">M-Pesa Payments</h4>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Amount</th><th>Receipt No.</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php while ($p = mysqli_fetch_assoc($payments)): ?>
          <tr>
            <td><a href="/admin/orders.php">#<?= (int)$p['order_id'] ?></a></td>
            <td><?= clean($p['full_name']) ?></td>
            <td><?= clean($p['phone_number']) ?></td>
            <td><?= ksh($p['amount']) ?></td>
            <td><?= clean($p['mpesa_receipt_number'] ?? '-') ?></td>
            <td>
              <span class="badge bg-<?= $p['status'] === 'completed' ? 'success' : ($p['status'] === 'failed' ? 'danger' : 'secondary') ?>">
                <?= clean($p['status']) ?>
              </span>
            </td>
            <td class="small"><?= date('M j, Y g:i A', strtotime($p['created_at'])) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
