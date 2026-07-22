<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'My Cart';
requireLogin();

$userId = $_SESSION['user_id'];
$cartId = getOrCreateCartId($conn, $userId);

// Handle POST actions: add, update, remove
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        // check stock
        $stmt = mysqli_prepare($conn, "SELECT quantity_in_stock FROM inventory WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $productId);
        mysqli_stmt_execute($stmt);
        $stock = mysqli_stmt_get_result($stmt)->fetch_assoc();

        if (!$stock || $stock['quantity_in_stock'] < $qty) {
            setFlash('danger', 'Sorry, not enough stock available for that quantity.');
        } else {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO cart_items (cart_id, product_id, quantity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
            ");
            mysqli_stmt_bind_param($stmt, 'iii', $cartId, $productId, $qty);
            mysqli_stmt_execute($stmt);
            setFlash('success', 'Product added to cart.');
        }
    } elseif ($action === 'update' && $productId > 0) {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $stmt = mysqli_prepare($conn, "UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?");
        mysqli_stmt_bind_param($stmt, 'iii', $qty, $cartId, $productId);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Cart updated.');
    } elseif ($action === 'remove' && $productId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $cartId, $productId);
        mysqli_stmt_execute($stmt);
        setFlash('success', 'Item removed from cart.');
    }

    redirect('/customer/cart.php');
}

$stmt = mysqli_prepare($conn, "
    SELECT ci.*, p.name, p.price, p.image, i.quantity_in_stock
    FROM cart_items ci
    JOIN products p ON p.product_id = ci.product_id
    LEFT JOIN inventory i ON i.product_id = p.product_id
    WHERE ci.cart_id = ?
    ORDER BY ci.added_at DESC
");
mysqli_stmt_bind_param($stmt, 'i', $cartId);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);

$total = 0;
$rows = [];
while ($row = mysqli_fetch_assoc($items)) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $rows[] = $row;
}

include __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">My Shopping Cart</h4>

<?php if (empty($rows)): ?>
  <div class="text-center py-5">
    <p class="text-muted">Your cart is empty.</p>
    <a href="/customer/products.php" class="btn btn-primary">Continue Shopping</a>
  </div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle bg-white">
      <thead>
        <tr>
          <th>Product</th>
          <th>Price</th>
          <th style="width:140px;">Quantity</th>
          <th>Subtotal</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $item): ?>
          <tr>
            <td class="d-flex align-items-center gap-2">
              <img src="/uploads/products/<?= clean($item['image']) ?>" alt="" width="50" height="50" style="object-fit:cover;border-radius:6px;" onerror="this.src='/assets/img/placeholder.png'">
              <a href="/customer/product.php?id=<?= (int)$item['product_id'] ?>" class="text-decoration-none text-dark"><?= clean($item['name']) ?></a>
            </td>
            <td><?= ksh($item['price']) ?></td>
            <td>
              <form method="post" class="d-flex">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['quantity_in_stock'] ?>" class="form-control form-control-sm" style="width:70px;">
                <button class="btn btn-sm btn-outline-secondary ms-1" type="submit">Update</button>
              </form>
            </td>
            <td><?= ksh($item['subtotal']) ?></td>
            <td>
              <form method="post">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Remove this item from your cart?">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-end">
    <div class="card p-3" style="min-width: 300px;">
      <div class="d-flex justify-content-between mb-2">
        <span>Total</span>
        <strong class="price-tag"><?= ksh($total) ?></strong>
      </div>
      <a href="/customer/checkout.php" class="btn btn-primary w-100">Proceed to Checkout</a>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
