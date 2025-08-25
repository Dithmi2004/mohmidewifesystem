<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "phmsystem";
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Hash password (MD5 for testing; use bcrypt in production)
    $password_hash = md5($password);

    // Check midwives table
    $sql = "SELECT * FROM midwives WHERE email=? AND password_hash=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $password_hash);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
    // Midwife login
    $row = $result->fetch_assoc();
    $_SESSION['user_type'] = 'midwife';
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['midwife_id'] = $row['id'];   // ✅ add this line
    $_SESSION['user_name'] = $row['name'];
    $_SESSION['area_id'] = $row['area_id'];

    header("Location: dashboard.php");
    exit;


    } else {
        // Check admins table
        $sql_admin = "SELECT * FROM admins WHERE email=? AND password_hash=?";
        $stmt_admin = $conn->prepare($sql_admin);
        $stmt_admin->bind_param("ss", $email, $password_hash);
        $stmt_admin->execute();
        $result_admin = $stmt_admin->get_result();

        if ($result_admin->num_rows == 1) {
            // Admin login
            $row = $result_admin->fetch_assoc();
            $_SESSION['user_type'] = 'admin';
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];

            header("Location: adminDash.php"); // separate dashboard for admin
            exit;
        } else {
            echo "<script>alert('Invalid email or password'); window.location.href='signin.php';</script>";
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In - MOH System</title>
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .fade-in {
      opacity: 0;
      transform: translateY(-10px);
      transition: opacity 0.6s ease, transform 0.6s ease;
    }
    .fade-in.show {
      opacity: 1;
      transform: translateY(0);
    }
  </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

  <div class="w-full max-w-md bg-white shadow-lg rounded-lg p-8 fade-in">
    <h1 class="text-2xl font-bold text-center mb-2">MOH System Login</h1>
    <p class="text-center text-gray-600 mb-6">Sign in as Midwife</p>

    <form action="signin.php" method="POST">
      <div class="mb-4">
        <input type="email" name="email" placeholder="Email" class="form-control p-2 rounded-lg" required>
      </div>
      <div class="mb-4 relative">
        <input type="password" id="password" name="password" placeholder="Password" class="form-control p-2 rounded-lg" required>
        <button type="button" id="togglePassword" class="absolute top-2 right-3 text-gray-500 bg-transparent border-0">👁️</button>
      </div>
      <button type="submit" class="btn btn-primary w-100 mb-3">Sign in</button>
    </form>

    <div class="flex justify-between text-sm">
      <a href="reset.php" class="text-teal-600 hover:underline">Forgot Password?</a>
      <a href="welcome.html" class="text-teal-600 hover:underline">Back to Home</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      document.querySelector('.fade-in').classList.add('show');

      const togglePassword = document.getElementById('togglePassword');
      const passwordField = document.getElementById('password');

      togglePassword.addEventListener('click', () => {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        togglePassword.textContent = type === 'password' ? '👁️' : '🙈';
      });
    });
  </script>
</body>
</html>
