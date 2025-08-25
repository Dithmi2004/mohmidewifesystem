<?php
include 'includes/db.php';
include 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$midwife_id = $_SESSION['midwife_id'] ?? null;
if (!$midwife_id) {
    header("Location: login.php");
    exit;
}

// Get PHM details
$query = "SELECT m.name, a.id as area_id, a.phm_area 
          FROM midwives m 
          LEFT JOIN areas a ON m.area_id = a.id 
          WHERE m.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $midwife_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$phm_name = $user['name'];
$phm_area = $user['phm_area'];
$area_id  = $user['area_id'];

// Handle Mother submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $household_id = $_POST['household_id'];
    $full_name    = $_POST['full_name'];
    $nic          = $_POST['nic'];
    $phone        = $_POST['phone'];
    $tt_history   = $_POST['tt_history'];
    $edd          = $_POST['edd'];

    $insert = $conn->prepare("INSERT INTO mothers (household_id, full_name, nic, phone, tt_history, edd) VALUES (?, ?, ?, ?, ?, ?)");
    $insert->bind_param("isssss", $household_id, $full_name, $nic, $phone, $tt_history, $edd);
    $insert->execute();

    header("Location: registerMother.php");
    exit;
}

// Get households for dropdown
$households = $conn->query("SELECT * FROM households WHERE area_id = $area_id ORDER BY created_at DESC");

// Get registered mothers
$mothers = $conn->query("SELECT m.*, h.address 
                         FROM mothers m 
                         JOIN households h ON m.household_id = h.id 
                         WHERE h.area_id = $area_id 
                         ORDER BY m.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Mother Registration - MOH Midwife System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap + Tailwind -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Use the same dashboard theme -->
  <link rel="stylesheet" href="dashboard.css">
</head>
<body class="bg-gray-100">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-teal-600 px-4">
    <a class="navbar-brand text-white fw-bold" href="#">MOH Midwife System</a>
    <button id="sidebarToggle" class="text-white ms-3 d-lg-none border-0 bg-transparent fs-3">☰</button>
    <div class="ms-auto d-flex align-items-center">
      <span class="text-white me-3">
        <?= htmlspecialchars($phm_name) ?>
        <span class="badge bg-light text-dark">PHM</span>
        <?= htmlspecialchars($phm_area) ?>
      </span>
      <a href="welcome.html" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </nav>

  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar bg-white shadow-md w-64 p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 d-lg-none">
        <h5 class="fw-bold mb-0"><?= htmlspecialchars($phm_name) ?></h5>
        <button id="closeSidebar" class="btn btn-sm btn-light">❌</button>
      </div>
      <p class="text-sm text-gray-600 d-lg-none"><?= htmlspecialchars($phm_area) ?></p>
        <h5 class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></h5>
      <p class="text-sm text-gray-600 d-none d-lg-block"><?= htmlspecialchars($phm_area) ?></p>
      <ul class="nav flex-column mt-4">
        <li class="nav-item"><a href="dashboard.php" class="nav-link">🏠 Dashboard</a></li>
        <li class="nav-item"><a href="registerHousehold.php" class="nav-link">📝 Registration</a></li>
        <li class="nav-item"><a href="clinic.php" class="nav-link">📅 Clinics</a></li>
          <li class="nav-item"><a href="vaccineSchedule.php" class="nav-link">💉 Vaccines</a></li>
        <li class="nav-item"><a href="report.php" class="nav-link">📊 Reports</a></li>
      </ul>
    </div>

    <!-- Overlay -->
    <div class="sidebar-overlay"></div>

    <!-- Main Content -->
    <main class="flex-grow-1 p-6">
      <h2 class="fw-bold mb-4">Registration</h2>

      <!-- Tabs -->
      <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
          <a class="nav-link" href="registerHousehold.php">🏠 Household</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="registerMother.php">👩 Mother</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="registerChild.php">🧒 Child</a>
        </li>
      </ul>

      <!-- Add Mother Form -->
      <div class="card shadow-sm p-4 mb-5">
        <h4 class="mb-3">Add New Mother</h4>
        <form method="POST">
          <div class="row mb-3">
            <div class="col-md-6">
              <label>Household</label>
              <select name="household_id" class="form-control" required>
                <option value="">Select Household</option>
                <?php while ($row = $households->fetch_assoc()) { ?>
                  <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['address']) ?></option>
                <?php } ?>
              </select>
              <label class="mt-3">Full Name</label>
              <input type="text" name="full_name" class="form-control" required>
              <label class="mt-3">NIC Number</label>
              <input type="text" name="nic" class="form-control">
            </div>
            <div class="col-md-6">
              <label>Contact Number</label>
              <input type="text" name="phone" class="form-control">
              <label class="mt-3">TT History</label>
              <input type="text" name="tt_history" class="form-control">
              <label class="mt-3">Expected Delivery Date (EDD)</label>
              <input type="date" name="edd" class="form-control">
            </div>
          </div>
          <button type="submit" class="btn btn-success">+ Add Mother</button>
        </form>
      </div>

      <!-- Registered Mothers -->
      <div class="card shadow-sm p-4">
        <h4>Registered Mothers</h4>
        <table class="table mt-3">
          <thead>
            <tr>
              <th>Name</th>
              <th>NIC</th>
              <th>Contact</th>
              <th>EDD</th>
              <th>Household</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($mothers && $mothers->num_rows > 0) {
              while ($row = $mothers->fetch_assoc()) { ?>
                <tr>
                  <td><?= htmlspecialchars($row['full_name']) ?></td>
                  <td><?= htmlspecialchars($row['nic']) ?></td>
                  <td><?= htmlspecialchars($row['phone']) ?></td>
                  <td><?= htmlspecialchars($row['edd']) ?></td>
                  <td><?= htmlspecialchars($row['address']) ?></td>
                </tr>
              <?php }
            } else { ?>
              <tr><td colspan="5" class="text-center">No mothers registered</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <!-- Sidebar JS -->
  <script src="dashboard.js"></script>
</body>
</html>
