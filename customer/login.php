<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'Login';

if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/dashboard.php' : '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid email or password.';
    } elseif ($user['status'] === 'disabled') {
        $errors[] = 'This account has been disabled. Contact support.';
    } else {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : '/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="mb-3">Login to ShopKenya</h4>

        <?php foreach ($errors as $error): ?>
          <div class="alert alert-danger py-2"><?= clean($error) ?></div>
        <?php endforeach; ?>

        <form method="post">
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        <p class="mt-3 mb-0 text-center">Don't have an account? <a href="/customer/register.php">Register here</a></p>
        <p class="text-center text-muted small mt-2">Admin demo login: admin@shopkenya.co.ke / Admin@123</p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
