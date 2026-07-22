<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Customers';

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = mysqli_prepare($conn, "SELECT status FROM users WHERE user_id = ? AND role = 'customer'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if ($user) {
        $newStatus = $user['status'] === 'active' ? 'disabled' : 'active';
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $newStatus, $id);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Customer account status updated.');
    }
    redirect('/admin/users.php');
}

$customers = mysqli_query($conn, "
    SELECT u.*, COUNT(o.order_id) AS order_count, COALESCE(SUM(o.total_amount),0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.user_id
    WHERE u.role = 'customer'
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
");

include __DIR__ . '/../includes/admin_header.php';
?>

<h4 class="mb-3">Customers</h4>

<div class="card p-3">
  <table class="table align-middle">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Status</th><th>Joined</th><th></th></tr></thead>
    <tbody>
      <?php while ($c = mysqli_fetch_assoc($customers)): ?>
        <tr>
          <td><?= clean($c['full_name']) ?></td>
          <td><?= clean($c['email']) ?></td>
          <td><?= clean($c['phone']) ?></td>
          <td><?= (int)$c['order_count'] ?></td>
          <td><?= ksh($c['total_spent']) ?></td>
          <td><span class="badge bg-<?= $c['status'] === 'active' ? 'success' : 'danger' ?>"><?= clean($c['status']) ?></span></td>
          <td class="small"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
          <td>
            <a href="?toggle=<?= (int)$c['user_id'] ?>" class="btn btn-sm btn-outline-secondary"
               data-confirm="<?= $c['status'] === 'active' ? 'Disable' : 'Enable' ?> this customer's account?">
              <?= $c['status'] === 'active' ? 'Disable' : 'Enable' ?>
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
