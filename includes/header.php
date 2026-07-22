<?php
require_once __DIR__ . '/functions.php';
$cartCount = isLoggedIn() ? getCartItemCount($conn, $_SESSION['user_id']) : 0;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' - ShopKenya' : 'ShopKenya - Online Shopping Made Easy' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/index.php">Shop<span class="text-warning">Kenya</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <form class="d-flex flex-grow-1 mx-lg-4 my-2 my-lg-0" action="/customer/products.php" method="get">
        <input class="form-control" type="search" name="q" placeholder="Search products..." value="<?= clean($_GET['q'] ?? '') ?>">
        <button class="btn btn-warning ms-2" type="submit">Search</button>
      </form>
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="/customer/products.php">Shop</a></li>
        <?php if (isLoggedIn()): ?>
          <li class="nav-item"><a class="nav-link position-relative" href="/customer/cart.php">Cart
            <?php if ($cartCount > 0): ?>
              <span class="badge rounded-pill bg-danger"><?= $cartCount ?></span>
            <?php endif; ?>
          </a></li>
          <li class="nav-item"><a class="nav-link" href="/customer/orders.php">My Orders</a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= clean($_SESSION['full_name']) ?></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="/customer/profile.php">My Profile</a></li>
              <?php if (isAdmin()): ?>
              <li><a class="dropdown-item" href="/admin/dashboard.php">Admin Dashboard</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="/customer/logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/customer/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-warning ms-2" href="/customer/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-3">
  <?php if ($flash): ?>
    <div class="alert alert-<?= clean($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= clean($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
</div>
