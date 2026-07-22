<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'Shop';

$search = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$sql = "
    SELECT p.*, i.quantity_in_stock, c.name AS category_name
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.product_id
    LEFT JOIN categories c ON c.category_id = p.category_id
    WHERE p.status = 'active'
";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?) ";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ? ";
    $params[] = $categoryId;
    $types .= 'i';
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

include __DIR__ . '/../includes/header.php';
?>

<div class="row">
  <div class="col-md-3 mb-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold">Categories</h6>
        <ul class="list-unstyled mb-0">
          <li class="mb-1"><a href="/customer/products.php" class="text-decoration-none <?= $categoryId === 0 ? 'fw-bold' : '' ?>">All Products</a></li>
          <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
            <li class="mb-1">
              <a href="/customer/products.php?category=<?= (int)$cat['category_id'] ?>"
                 class="text-decoration-none <?= $categoryId === (int)$cat['category_id'] ? 'fw-bold' : '' ?>">
                <?= clean($cat['name']) ?>
              </a>
            </li>
          <?php endwhile; ?>
        </ul>
      </div>
    </div>
  </div>

  <div class="col-md-9">
    <h4 class="mb-3"><?= $search !== '' ? 'Results for "' . clean($search) . '"' : 'All Products' ?></h4>

    <div class="row row-cols-2 row-cols-md-3 g-3">
      <?php if (mysqli_num_rows($products) === 0): ?>
        <p class="text-muted">No products found. Try a different search or category.</p>
      <?php endif; ?>

      <?php while ($p = mysqli_fetch_assoc($products)): ?>
        <div class="col">
          <div class="card product-card">
            <a href="/customer/product.php?id=<?= (int)$p['product_id'] ?>">
              <img src="/uploads/products/<?= clean($p['image']) ?>" class="card-img-top" alt="<?= clean($p['name']) ?>"
                   onerror="this.src='/assets/img/placeholder.png'">
            </a>
            <div class="card-body">
              <span class="badge bg-light text-dark mb-1"><?= clean($p['category_name'] ?? 'Uncategorized') ?></span>
              <h6 class="card-title"><a href="/customer/product.php?id=<?= (int)$p['product_id'] ?>" class="text-decoration-none text-dark"><?= clean($p['name']) ?></a></h6>
              <p class="price-tag mb-1"><?= ksh($p['price']) ?></p>
              <?php if ((int)$p['quantity_in_stock'] <= 0): ?>
                <span class="badge bg-secondary">Out of stock</span>
              <?php else: ?>
                <form method="post" action="/customer/cart.php">
                  <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                  <input type="hidden" name="action" value="add">
                  <button class="btn btn-sm btn-primary w-100" type="submit">Add to Cart</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
