<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Inventory';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $productId = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity_in_stock'];
    $reorder = (int)$_POST['reorder_level'];

    $stmt = mysqli_prepare($conn, "UPDATE inventory SET quantity_in_stock = ?, reorder_level = ? WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, 'iii', $qty, $reorder, $productId);
    mysqli_stmt_execute($stmt);

    setFlash('success', 'Inventory updated.');
    redirect('/admin/inventory.php');
}

$filter = $_GET['filter'] ?? '';
$sql = "
    SELECT p.product_id, p.name, i.quantity_in_stock, i.reorder_level
    FROM products p
    JOIN inventory i ON i.product_id = p.product_id
";
if ($filter === 'low') {
    $sql .= " WHERE i.quantity_in_stock <= i.reorder_level ";
}
$sql .= " ORDER BY p.name";
$inventory = mysqli_query($conn, $sql);

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4>Inventory Management</h4>
  <div>
    <a href="/admin/inventory.php" class="btn btn-sm btn-outline-secondary <?= $filter === '' ? 'active' : '' ?>">All</a>
    <a href="/admin/inventory.php?filter=low" class="btn btn-sm btn-outline-danger <?= $filter === 'low' ? 'active' : '' ?>">Low Stock Only</a>
  </div>
</div>

<div class="card p-3">
  <table class="table align-middle">
    <thead><tr><th>Product</th><th>In Stock</th><th>Reorder Level</th><th>Update</th></tr></thead>
    <tbody>
      <?php while ($item = mysqli_fetch_assoc($inventory)): ?>
        <tr class="<?= $item['quantity_in_stock'] <= $item['reorder_level'] ? 'table-danger' : '' ?>">
          <td><?= clean($item['name']) ?></td>
          <td><?= (int)$item['quantity_in_stock'] ?></td>
          <td><?= (int)$item['reorder_level'] ?></td>
          <td>
            <form method="post" class="d-flex gap-2 align-items-center">
              <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
              <input type="number" name="quantity_in_stock" value="<?= (int)$item['quantity_in_stock'] ?>" class="form-control form-control-sm" style="width:90px;">
              <input type="number" name="reorder_level" value="<?= (int)$item['reorder_level'] ?>" class="form-control form-control-sm" style="width:90px;">
              <button type="submit" name="update_stock" class="btn btn-sm btn-primary">Save</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
