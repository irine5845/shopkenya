<?php
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'My Profile';
requireLogin();

$userId = $_SESSION['user_id'];
$errors = [];
$success = null;

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_stmt_get_result($stmt)->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($fullName === '' || !preg_match('/^0[17][0-9]{8}$/', $phone)) {
            $errors[] = 'Please provide a valid name and phone number.';
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $fullName, $phone, $userId);
            mysqli_stmt_execute($stmt);
            $_SESSION['full_name'] = $fullName;
            $success = 'Profile updated successfully.';
            $user['full_name'] = $fullName;
            $user['phone'] = $phone;
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $hash, $userId);
            mysqli_stmt_execute($stmt);
            $success = 'Password changed successfully.';
        }
    }
}

// delivery addresses
$addrStmt = mysqli_prepare($conn, "SELECT * FROM delivery_addresses WHERE user_id = ? ORDER BY is_default DESC");
mysqli_stmt_bind_param($addrStmt, 'i', $userId);
mysqli_stmt_execute($addrStmt);
$addresses = mysqli_stmt_get_result($addrStmt)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">My Profile</h4>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= clean($error) ?></div>
<?php endforeach; ?>
<?php if ($success): ?>
  <div class="alert alert-success"><?= clean($success) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-md-6">
    <div class="card p-4">
      <h6 class="mb-3">Account Details</h6>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" value="<?= clean($user['full_name']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" value="<?= clean($user['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control" value="<?= clean($user['phone']) ?>" required>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <div class="card p-4 mt-4">
      <h6 class="mb-3">Change Password</h6>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" name="change_password" class="btn btn-outline-primary">Change Password</button>
      </form>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card p-4">
      <h6 class="mb-3">Saved Delivery Addresses</h6>
      <?php if (empty($addresses)): ?>
        <p class="text-muted small">No saved addresses yet. Addresses are saved automatically when you check out.</p>
      <?php endif; ?>
      <?php foreach ($addresses as $a): ?>
        <div class="border rounded p-2 mb-2">
          <strong><?= clean($a['recipient_name']) ?></strong> <?= $a['is_default'] ? '<span class="badge bg-success">Default</span>' : '' ?>
          <div class="small text-muted"><?= clean($a['phone']) ?></div>
          <div class="small"><?= clean($a['street_address']) ?>, <?= clean($a['town']) ?>, <?= clean($a['county']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
