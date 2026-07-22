<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$flash = getFlash();
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' - ShopKenya Admin' : 'ShopKenya Admin' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark" style="background-color:#1c1c1c;">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="/admin/dashboard.php">Shop<span class="text-warning">Kenya</span> Admin</a>
    <div>
      <a href="/index.php" class="btn btn-sm btn-outline-light me-2" target="_blank">View Store</a>
      <a href="/customer/logout.php" class="btn btn-sm btn-warning">Logout</a>
    </div>
  </div>
</nav>

<div class="d-flex">
  <div class="sidebar-admin p-3" style="width: 230px;">
    <a href="/admin/dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="/admin/products.php" class="<?= $current === 'products.php' ? 'active' : '' ?>">Products</a>
    <a href="/admin/categories.php" class="<?= $current === 'categories.php' ? 'active' : '' ?>">Categories</a>
    <a href="/admin/inventory.php" class="<?= $current === 'inventory.php' ? 'active' : '' ?>">Inventory</a>
    <a href="/admin/orders.php" class="<?= $current === 'orders.php' ? 'active' : '' ?>">Orders</a>
    <a href="/admin/payments.php" class="<?= $current === 'payments.php' ? 'active' : '' ?>">Payments</a>
    <a href="/admin/users.php" class="<?= $current === 'users.php' ? 'active' : '' ?>">Customers</a>
    <a href="/admin/coupons.php" class="<?= $current === 'coupons.php' ? 'active' : '' ?>">Coupons</a>
    <a href="/admin/reports.php" class="<?= $current === 'reports.php' ? 'active' : '' ?>">Reports</a>
  </div>

  <div class="flex-grow-1 p-4">
    <?php if ($flash): ?>
      <div class="alert alert-<?= clean($flash['type']) ?> alert-dismissible fade show">
        <?= clean($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
