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

// Handle registration form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $area_id = $_POST['area_id'];

    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!');</script>";
    } else {
        // Hash password (MD5 for testing; use bcrypt in production)
        $password_hash = md5($password);

        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM midwives WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            echo "<script>alert('Email already registered!');</script>";
        } else {
            $sql = "INSERT INTO midwives (name, email, password_hash, area_id) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $name, $email, $password_hash, $area_id);

            if ($stmt->execute()) {
                echo "<script>alert('Registration successful! Please sign in.'); window.location.href='signin.php';</script>";
                exit;
            } else {
                echo "<script>alert('Error: Could not register.');</script>";
            }
        }
    }
}

// Fetch areas for dropdown
$areas_result = $conn->query("SELECT id, moh_name, phm_area FROM areas ORDER BY moh_name, phm_area");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Midwife Registration - MOH System</title>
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
    <h1 class="text-2xl font-bold text-center mb-2">Midwife Registration</h1>
    <p class="text-center text-gray-600 mb-6">Create your account to access the MOH System</p>

    <form action="register.php" method="POST">
      <div class="mb-3">
        <input type="text" name="name" placeholder="Full Name" class="form-control p-2 rounded-lg" required>
      </div>
      <div class="mb-3">
        <input type="email" name="email" placeholder="Email" class="form-control p-2 rounded-lg" required>
      </div>
      <div class="mb-3 relative">
        <input type="password" id="password" name="password" placeholder="Password" class="form-control p-2 rounded-lg" required>
      </div>
      <div class="mb-3 relative">
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" class="form-control p-2 rounded-lg" required>
      </div>
      <div class="mb-3">
        <select name="area_id" class="form-control p-2 rounded-lg" required>
          <option value="">Select PHM Area</option>
          <?php while ($area = $areas_result->fetch_assoc()): ?>
            <option value="<?= $area['id'] ?>">
              <?= htmlspecialchars($area['moh_name'] . " - " . $area['phm_area']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-success w-100 mb-3">Register</button>
    </form>

    <div class="flex justify-between text-sm">
      <a href="signin.php" class="text-teal-600 hover:underline">Already have an account? Sign in</a>
      <a href="welcome.html" class="text-teal-600 hover:underline">Back to Home</a>
    </div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      document.querySelector('.fade-in').classList.add('show');
    });
  </script>
</body>
</html>
