<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        setFlash('danger', 'Category name is required.');
    } else {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE categories SET name=?, description=? WHERE category_id=?");
            mysqli_stmt_bind_param($stmt, 'ssi', $name, $description, $id);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (name, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $name, $description);
        }
        if (mysqli_stmt_execute($stmt)) {
            setFlash('success', 'Category saved.');
        } else {
            setFlash('danger', 'A category with that name may already exist.');
        }
    }
    redirect('/admin/categories.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE category_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Category deleted.');
    redirect('/admin/categories.php');
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM categories WHERE category_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $editCategory = mysqli_stmt_get_result($stmt)->fetch_assoc();
}

$categories = mysqli_query($conn, "
    SELECT c.*, COUNT(p.product_id) AS product_count
    FROM categories c LEFT JOIN products p ON p.category_id = c.category_id
    GROUP BY c.category_id ORDER BY c.name
");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="mb-3"><?= $editCategory ? 'Edit Category' : 'Add Category' ?></h6>
      <form method="post">
        <input type="hidden" name="category_id" value="<?= (int)($editCategory['category_id'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control" value="<?= clean($editCategory['name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2"><?= clean($editCategory['description'] ?? '') ?></textarea>
        </div>
        <button type="submit" name="save_category" class="btn btn-primary w-100">Save</button>
        <?php if ($editCategory): ?>
          <a href="/admin/categories.php" class="btn btn-link w-100">Cancel edit</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-md-8">
    <div class="card p-3">
      <h6 class="mb-3">All Categories</h6>
      <table class="table">
        <thead><tr><th>Name</th><th>Description</th><th>Products</th><th></th></tr></thead>
        <tbody>
          <?php while ($c = mysqli_fetch_assoc($categories)): ?>
            <tr>
              <td><?= clean($c['name']) ?></td>
              <td class="small text-muted"><?= clean($c['description']) ?></td>
              <td><?= (int)$c['product_count'] ?></td>
              <td class="text-nowrap">
                <a href="?edit=<?= (int)$c['category_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                <a href="?delete=<?= (int)$c['category_id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this category?">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
