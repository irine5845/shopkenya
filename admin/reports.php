<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Reports';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS order_count, COALESCE(SUM(total_amount),0) AS revenue
    FROM orders
    WHERE order_status IN ('paid','processing','shipped','delivered')
    AND DATE(created_at) BETWEEN ? AND ?
");
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$summary = mysqli_stmt_get_result($stmt)->fetch_assoc();

$stmt = mysqli_prepare($conn, "
    SELECT p.name, SUM(oi.quantity) AS units_sold, SUM(oi.quantity * oi.unit_price) AS total_revenue
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    JOIN products p ON p.product_id = oi.product_id
    WHERE o.order_status IN ('paid','processing','shipped','delivered')
    AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY p.product_id
    ORDER BY total_revenue DESC
    LIMIT 10
");
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$topProducts = mysqli_stmt_get_result($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT DATE(created_at) AS day, COUNT(*) AS orders, SUM(total_amount) AS revenue
    FROM orders
    WHERE order_status IN ('paid','processing','shipped','delivered')
    AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY day DESC
");
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$dailySales = mysqli_stmt_get_result($stmt);

include __DIR__ . '/../includes/admin_header.php';
?>

<h4 class="mb-3">Sales Reports</h4>

<form method="get" class="row g-2 mb-4">
  <div class="col-auto">
    <label class="form-label small">From</label>
    <input type="date" name="from" class="form-control" value="<?= clean($from) ?>">
  </div>
  <div class="col-auto">
    <label class="form-label small">To</label>
    <input type="date" name="to" class="form-control" value="<?= clean($to) ?>">
  </div>
  <div class="col-auto d-flex align-items-end">
    <button type="submit" class="btn btn-primary">Filter</button>
  </div>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="dashboard-stat stat-green">
      <div class="small">Total Revenue (period)</div>
      <div class="fs-4 fw-bold"><?= ksh($summary['revenue']) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="dashboard-stat stat-blue">
      <div class="small">Paid Orders (period)</div>
      <div class="fs-4 fw-bold"><?= (int)$summary['order_count'] ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-6">
    <div class="card p-3">
      <h6 class="mb-3">Top Selling Products</h6>
      <table class="table table-sm">
        <thead><tr><th>Product</th><th>Units Sold</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($topProducts)): ?>
            <tr>
              <td><?= clean($row['name']) ?></td>
              <td><?= (int)$row['units_sold'] ?></td>
              <td><?= ksh($row['total_revenue']) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card p-3">
      <h6 class="mb-3">Daily Sales Breakdown</h6>
      <table class="table table-sm">
        <thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($dailySales)): ?>
            <tr>
              <td><?= date('M j, Y', strtotime($row['day'])) ?></td>
              <td><?= (int)$row['orders'] ?></td>
              <td><?= ksh($row['revenue']) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
