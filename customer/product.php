<?php
require_once __DIR__ . '/../includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "
    SELECT p.*, i.quantity_in_stock, c.name AS category_name
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.product_id
    LEFT JOIN categories c ON c.category_id = p.category_id
    WHERE p.product_id = ? AND p.status = 'active'
");
mysqli_stmt_bind_param($stmt, 'i', $productId);
mysqli_stmt_execute($stmt);
$product = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="text-center py-5"><h3>Product not found</h3><a href="/customer/products.php" class="btn btn-primary mt-3">Back to Shop</a></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $product['name'];

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    requireLogin();
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');
    if ($rating >= 1 && $rating <= 5) {
        $stmt = mysqli_prepare($conn, "INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iiis', $productId, $_SESSION['user_id'], $rating, $comment);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Thank you for your review!');
        redirect('/customer/product.php?id=' . $productId);
    }
}

$reviewStmt = mysqli_prepare($conn, "
    SELECT r.*, u.full_name FROM reviews r
    JOIN users u ON u.user_id = r.user_id
    WHERE r.product_id = ? ORDER BY r.created_at DESC
");
mysqli_stmt_bind_param($reviewStmt, 'i', $productId);
mysqli_stmt_execute($reviewStmt);
$reviews = mysqli_stmt_get_result($reviewStmt);

$avgStmt = mysqli_prepare($conn, "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews WHERE product_id = ?");
mysqli_stmt_bind_param($avgStmt, 'i', $productId);
mysqli_stmt_execute($avgStmt);
$avg = mysqli_stmt_get_result($avgStmt)->fetch_assoc();

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-md-5">
    <img src="/uploads/products/<?= clean($product['image']) ?>" class="img-fluid rounded shadow-sm" alt="<?= clean($product['name']) ?>"
         onerror="this.src='/assets/img/placeholder.png'">
  </div>
  <div class="col-md-7">
    <span class="badge bg-light text-dark mb-2"><?= clean($product['category_name'] ?? 'Uncategorized') ?></span>
    <h2><?= clean($product['name']) ?></h2>
    <?php if ($avg['total'] > 0): ?>
      <p class="text-warning mb-2">
        <?= str_repeat('&#9733;', round($avg['avg_rating'])) . str_repeat('&#9734;', 5 - round($avg['avg_rating'])) ?>
        <span class="text-muted small">(<?= (int)$avg['total'] ?> review<?= $avg['total'] == 1 ? '' : 's' ?>)</span>
      </p>
    <?php endif; ?>
    <h3 class="price-tag"><?= ksh($product['price']) ?></h3>
    <p class="mt-3"><?= nl2br(clean($product['description'])) ?></p>

    <?php if ((int)$product['quantity_in_stock'] <= 0): ?>
      <p class="badge bg-secondary fs-6">Out of Stock</p>
    <?php else: ?>
      <p class="text-success small mb-2"><?= (int)$product['quantity_in_stock'] ?> units in stock</p>
      <form method="post" action="/customer/cart.php" class="d-flex align-items-center gap-2">
        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
        <input type="hidden" name="action" value="add">
        <input type="number" name="quantity" value="1" min="1" max="<?= (int)$product['quantity_in_stock'] ?>" class="form-control" style="width: 90px;">
        <button type="submit" class="btn btn-primary">Add to Cart</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">

<h5>Customer Reviews</h5>
<?php if (isLoggedIn()): ?>
<form method="post" class="card p-3 mb-3">
  <div class="mb-2">
    <label class="form-label">Your Rating</label>
    <select name="rating" class="form-select" style="max-width: 150px;" required>
      <option value="5">5 - Excellent</option>
      <option value="4">4 - Good</option>
      <option value="3">3 - Average</option>
      <option value="2">2 - Poor</option>
      <option value="1">1 - Very Poor</option>
    </select>
  </div>
  <div class="mb-2">
    <textarea name="comment" class="form-control" rows="2" placeholder="Share your experience with this product..."></textarea>
  </div>
  <button type="submit" name="submit_review" class="btn btn-sm btn-primary" style="width: fit-content;">Submit Review</button>
</form>
<?php else: ?>
  <p class="text-muted"><a href="/customer/login.php">Login</a> to leave a review.</p>
<?php endif; ?>

<?php if (mysqli_num_rows($reviews) === 0): ?>
  <p class="text-muted">No reviews yet. Be the first to review this product.</p>
<?php endif; ?>
<?php while ($r = mysqli_fetch_assoc($reviews)): ?>
  <div class="border-bottom py-2">
    <strong><?= clean($r['full_name']) ?></strong>
    <span class="text-warning"><?= str_repeat('&#9733;', $r['rating']) . str_repeat('&#9734;', 5 - $r['rating']) ?></span>
    <p class="mb-0"><?= nl2br(clean($r['comment'])) ?></p>
    <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
  </div>
<?php endwhile; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
