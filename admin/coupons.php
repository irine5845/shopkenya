<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon'])) {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $discount = (float)($_POST['discount_percent'] ?? 0);
    $expiry = $_POST['expiry_date'] ?: null;

    if ($code === '' || $discount <= 0 || $discount > 100) {
        setFlash('danger', 'Enter a valid coupon code and discount percentage (1-100).');
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO coupons (code, discount_percent, expiry_date) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sds', $code, $discount, $expiry);
        if (mysqli_stmt_execute($stmt)) {
            setFlash('success', 'Coupon created.');
        } else {
            setFlash('danger', 'A coupon with that code already exists.');
        }
    }
    redirect('/admin/coupons.php');
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = mysqli_prepare($conn, "UPDATE coupons SET status = IF(status='active','inactive','active') WHERE coupon_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    redirect('/admin/coupons.php');
}

$coupons = mysqli_query($conn, "SELECT * FROM coupons ORDER BY coupon_id DESC");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="mb-3">Create Coupon</h6>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Coupon Code</label>
          <input type="text" name="code" class="form-control" placeholder="e.g. WELCOME10" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Discount (%)</label>
          <input type="number" step="0.01" min="1" max="100" name="discount_percent" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Expiry Date (optional)</label>
          <input type="date" name="expiry_date" class="form-control">
        </div>
        <button type="submit" name="save_coupon" class="btn btn-primary w-100">Create Coupon</button>
      </form>
    </div>
  </div>

  <div class="col-md-8">
    <div class="card p-3">
      <h6 class="mb-3">All Coupons</h6>
      <table class="table">
        <thead><tr><th>Code</th><th>Discount</th><th>Expiry</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php while ($c = mysqli_fetch_assoc($coupons)): ?>
            <tr>
              <td><code><?= clean($c['code']) ?></code></td>
              <td><?= (float)$c['discount_percent'] ?>%</td>
              <td><?= $c['expiry_date'] ? date('M j, Y', strtotime($c['expiry_date'])) : 'No expiry' ?></td>
              <td><span class="badge bg-<?= $c['status'] === 'active' ? 'success' : 'secondary' ?>"><?= clean($c['status']) ?></span></td>
              <td><a href="?toggle=<?= (int)$c['coupon_id'] ?>" class="btn btn-sm btn-outline-secondary">Toggle</a></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
