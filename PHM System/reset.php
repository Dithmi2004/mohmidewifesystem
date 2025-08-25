<?php
include 'includes/db.php'; // database connection

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (empty($email) || empty($newPassword) || empty($confirmPassword)) {
        $message = "<div class='alert alert-danger'>All fields are required.</div>";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "<div class='alert alert-danger'>Passwords do not match.</div>";
    } else {
        // Check if email exists
        $query = "SELECT id FROM midwives WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $message = "<div class='alert alert-danger'>No account found with that email.</div>";
        } else {
            // Hash new password
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            // Update password
            $update = "UPDATE midwives SET password_hash = ? WHERE email = ?";
            $updateStmt = $conn->prepare($update);
            $updateStmt->bind_param("ss", $hashedPassword, $email);

            if ($updateStmt->execute()) {
                $message = "<div class='alert alert-success'>Password has been reset successfully.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error updating password. Please try again.</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Password Reset</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .btn-green {
      background-color: #28a745; /* Bootstrap green */
      color: white;
      border: none;
      transition: 0.3s;
    }
    .btn-green:hover {
      background-color: #218838; /* darker green */
      color: #fff;
    }
  </style>
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">

<div class="card shadow p-4" style="max-width: 400px; width: 100%;">
  <h3 class="text-center text-success">Reset Password</h3>
  <?php echo $message; ?>
  <form method="POST" action="">
    <div class="mb-3">
      <label for="email" class="form-label">Email Address</label>
      <input type="email" name="email" id="email" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="new_password" class="form-label">New Password</label>
      <input type="password" name="new_password" id="new_password" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="confirm_password" class="form-label">Confirm Password</label>
      <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-green w-100">Reset Password</button>
  </form>
  <div class="text-center mt-3">
    <a href="signin.php" class="text-success">Back to Login</a>
  </div>
</div>

</body>
</html>
