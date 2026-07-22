<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Dashboard';

$stats = [];
$stats['total_products'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM products"))['c'];
$stats['total_orders'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM orders"))['c'];
$stats['total_customers'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM users WHERE role='customer'"))['c'];
$stats['total_revenue'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) t FROM orders WHERE order_status IN ('paid','processing','shipped','delivered')"))['t'];

$lowStock = mysqli_query($conn, "
    SELECT p.name, i.quantity_in_stock, i.reorder_level
    FROM inventory i JOIN products p ON p.product_id = i.product_id
    WHERE i.quantity_in_stock <= i.reorder_level
    ORDER BY i.quantity_in_stock ASC
    LIMIT 8
");

$recentOrders = mysqli_query($conn, "
    SELECT o.*, u.full_name FROM orders o
    JOIN users u ON u.user_id = o.user_id
    ORDER BY o.created_at DESC LIMIT 8
");

include __DIR__ . '/../includes/admin_header.php';
?>

<h4 class="mb-4">Dashboard</h4>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="dashboard-stat stat-green">
      <div class="small">Total Revenue</div>
      <div class="fs-4 fw-bold"><?= ksh($stats['total_revenue']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="dashboard-stat stat-blue">
      <div class="small">Total Orders</div>
      <div class="fs-4 fw-bold"><?= (int)$stats['total_orders'] ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="dashboard-stat stat-orange">
      <div class="small">Products Listed</div>
      <div class="fs-4 fw-bold"><?= (int)$stats['total_products'] ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="dashboard-stat stat-purple">
      <div class="small">Registered Customers</div>
      <div class="fs-4 fw-bold"><?= (int)$stats['total_customers'] ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-7">
    <div class="card p-3">
      <h6 class="mb-3">Recent Orders</h6>
      <table class="table table-sm">
        <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php while ($o = mysqli_fetch_assoc($recentOrders)): ?>
            <tr>
              <td><a href="/admin/orders.php?id=<?= (int)$o['order_id'] ?>">#<?= (int)$o['order_id'] ?></a></td>
              <td><?= clean($o['full_name']) ?></td>
              <td><?= ksh($o['total_amount']) ?></td>
              <td><span class="badge bg-secondary order-status-badge"><?= clean($o['order_status']) ?></span></td>
              <td><?= date('M j', strtotime($o['created_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <a href="/admin/orders.php" class="small">View all orders &rarr;</a>
    </div>
  </div>

  <div class="col-md-5">
    <div class="card p-3">
      <h6 class="mb-3">Low Stock Alerts</h6>
      <?php if (mysqli_num_rows($lowStock) === 0): ?>
        <p class="text-muted small">All products are well stocked.</p>
      <?php endif; ?>
      <?php while ($item = mysqli_fetch_assoc($lowStock)): ?>
        <div class="d-flex justify-content-between border-bottom py-1">
          <span><?= clean($item['name']) ?></span>
          <span class="badge badge-stock-low text-white"><?= (int)$item['quantity_in_stock'] ?> left</span>
        </div>
      <?php endwhile; ?>
      <a href="/admin/inventory.php" class="small mt-2 d-inline-block">Manage inventory &rarr;</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
