<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Products';

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $reorder = (int)($_POST['reorder_level'] ?? 5);
    $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';

    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $imageName = 'product_' . time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../uploads/products/' . $imageName);
        }
    }

    if ($name === '' || $price <= 0) {
        setFlash('danger', 'Product name and a valid price are required.');
    } else {
        if ($productId > 0) {
            if ($imageName) {
                $stmt = mysqli_prepare($conn, "UPDATE products SET category_id=?, name=?, description=?, price=?, image=?, status=? WHERE product_id=?");
                mysqli_stmt_bind_param($stmt, 'issdssi', $categoryId, $name, $description, $price, $imageName, $status, $productId);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE products SET category_id=?, name=?, description=?, price=?, status=? WHERE product_id=?");
                mysqli_stmt_bind_param($stmt, 'issdsi', $categoryId, $name, $description, $price, $status, $productId);
            }
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($conn, "
                INSERT INTO inventory (product_id, quantity_in_stock, reorder_level) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity_in_stock = VALUES(quantity_in_stock), reorder_level = VALUES(reorder_level)
            ");
            mysqli_stmt_bind_param($stmt, 'iii', $productId, $stock, $reorder);
            mysqli_stmt_execute($stmt);

            setFlash('success', 'Product updated successfully.');
        } else {
            $imageName = $imageName ?: 'default.png';
            $stmt = mysqli_prepare($conn, "INSERT INTO products (category_id, name, description, price, image, status) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'issdss', $categoryId, $name, $description, $price, $imageName, $status);
            mysqli_stmt_execute($stmt);
            $newId = mysqli_insert_id($conn);

            $stmt = mysqli_prepare($conn, "INSERT INTO inventory (product_id, quantity_in_stock, reorder_level) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iii', $newId, $stock, $reorder);
            mysqli_stmt_execute($stmt);

            setFlash('success', 'Product added successfully.');
        }
    }
    redirect('/admin/products.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Product deleted.');
    redirect('/admin/products.php');
}

// Load product for editing
$editProduct = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "
        SELECT p.*, i.quantity_in_stock, i.reorder_level FROM products p
        LEFT JOIN inventory i ON i.product_id = p.product_id
        WHERE p.product_id = ?
    ");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $editProduct = mysqli_stmt_get_result($stmt)->fetch_assoc();
}

$products = mysqli_query($conn, "
    SELECT p.*, i.quantity_in_stock, c.name AS category_name FROM products p
    LEFT JOIN inventory i ON i.product_id = p.product_id
    LEFT JOIN categories c ON c.category_id = p.category_id
    ORDER BY p.created_at DESC
");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4>Products</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()">+ Add Product</button>
</div>

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php while ($p = mysqli_fetch_assoc($products)): ?>
          <tr>
            <td><img src="/uploads/products/<?= clean($p['image']) ?>" width="45" height="45" style="object-fit:cover;border-radius:6px;" onerror="this.src='/assets/img/placeholder.png'"></td>
            <td><?= clean($p['name']) ?></td>
            <td><?= clean($p['category_name'] ?? '-') ?></td>
            <td><?= ksh($p['price']) ?></td>
            <td><?= (int)$p['quantity_in_stock'] ?></td>
            <td><span class="badge bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>"><?= clean($p['status']) ?></span></td>
            <td class="text-nowrap">
              <a href="?edit=<?= (int)$p['product_id'] ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#productModal">Edit</a>
              <a href="?delete=<?= (int)$p['product_id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this product permanently?">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title"><?= $editProduct ? 'Edit Product' : 'Add Product' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="product_id" value="<?= (int)($editProduct['product_id'] ?? 0) ?>">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Product Name</label>
              <input type="text" name="name" class="form-control" value="<?= clean($editProduct['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Category</label>
              <select name="category_id" class="form-select">
                <option value="">-- None --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int)$c['category_id'] ?>" <?= (($editProduct['category_id'] ?? null) == $c['category_id']) ? 'selected' : '' ?>>
                    <?= clean($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="3"><?= clean($editProduct['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Price (KSh)</label>
              <input type="number" step="0.01" name="price" class="form-control" value="<?= clean($editProduct['price'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Stock Quantity</label>
              <input type="number" name="stock" class="form-control" value="<?= clean($editProduct['quantity_in_stock'] ?? 0) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Reorder Level</label>
              <input type="number" name="reorder_level" class="form-control" value="<?= clean($editProduct['reorder_level'] ?? 5) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Image</label>
              <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="active" <?= ($editProduct['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($editProduct['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="save_product" class="btn btn-primary">Save Product</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function resetForm() {
  document.querySelector('#productModal form').reset();
  document.querySelector('#productModal input[name="product_id"]').value = 0;
}
<?php if ($editProduct): ?>
  document.addEventListener('DOMContentLoaded', function () {
    new bootstrap.Modal(document.getElementById('productModal')).show();
  });
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
