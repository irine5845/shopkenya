<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

$featured = mysqli_query($conn, "
    SELECT p.*, i.quantity_in_stock
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.product_id
    WHERE p.status = 'active'
    ORDER BY p.created_at DESC
    LIMIT 8
");

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

include __DIR__ . '/includes/header.php';
?>

<div class="hero text-center">
  <h1 class="display-5 fw-bold">Shop Online. Pay with M-Pesa. Get it Delivered.</h1>
  <p class="lead">ShopKenya connects local businesses with customers across Kenya through a fast, secure online store.</p>
  <a href="/customer/products.php" class="btn btn-warning btn-lg mt-2">Start Shopping</a>
</div>

<h4 class="mb-3">Shop by Category</h4>
<div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
  <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
    <div class="col">
      <a href="/customer/products.php?category=<?= (int)$cat['category_id'] ?>" class="text-decoration-none">
        <div class="card text-center py-4 product-card">
          <div class="fw-semibold text-dark"><?= clean($cat['name']) ?></div>
        </div>
      </a>
    </div>
  <?php endwhile; ?>
</div>

<h4 class="mb-3">Featured Products</h4>
<div class="row row-cols-2 row-cols-md-4 g-3">
  <?php while ($p = mysqli_fetch_assoc($featured)): ?>
    <div class="col">
      <div class="card product-card">
        <a href="/customer/product.php?id=<?= (int)$p['product_id'] ?>">
          <img src="/uploads/products/<?= clean($p['image']) ?>" class="card-img-top" alt="<?= clean($p['name']) ?>"
               onerror="this.src='/assets/img/Samsung-Galaxy-A15-5G.webp'">
        </a>
        <div class="card-body">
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

<?php include __DIR__ . '/includes/footer.php'; ?>
