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

// Fetch midwife info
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

// Fetch mothers list (for dropdown)
$mothers = $conn->query("SELECT id, full_name FROM mothers 
                         WHERE household_id IN (SELECT id FROM households WHERE area_id = $area_id) 
                         ORDER BY full_name ASC");

// Handle child submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['child_name'])) {
    $mother_id    = $_POST['mother'];
    $child_name   = $_POST['child_name'];
    $dob          = $_POST['dob'];
    $sex          = $_POST['sex'];
    $chdr_number  = $_POST['chdr_number'];
    $birth_weight = $_POST['birth_weight'];

    // Get mother’s household
    $stmt = $conn->prepare("SELECT household_id FROM mothers WHERE id = ?");
    $stmt->bind_param("i", $mother_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $mother = $res->fetch_assoc();
    $household_id = $mother['household_id'];

    // Insert child
    $insert = $conn->prepare("INSERT INTO children 
        (mother_id, household_id, chdr_no, full_name, dob, sex, birth_weight) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("iissssd", $mother_id, $household_id, $chdr_number, $child_name, $dob, $sex, $birth_weight);
    $insert->execute();

    header("Location: registerChild.php");
    exit;
}

// Handle search
$searchQuery = "";
if (!empty($_GET['search'])) {
    $searchTerm = $conn->real_escape_string($_GET['search']);
    $searchQuery = " AND (c.full_name LIKE '%$searchTerm%' OR c.chdr_no LIKE '%$searchTerm%')";
}

// Fetch registered children for this PHM
$children = $conn->query("SELECT c.*, m.full_name as mother_name
                          FROM children c
                          JOIN mothers m ON c.mother_id = m.id
                          WHERE c.household_id IN (SELECT id FROM households WHERE area_id = $area_id)
                          $searchQuery
                          ORDER BY c.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Child Registration - MOH Midwife System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap + Tailwind -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>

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
        <li class="nav-item"><a class="nav-link" href="registerHousehold.php">🏠 Household</a></li>
        <li class="nav-item"><a class="nav-link" href="registerMother.php">👩 Mother</a></li>
        <li class="nav-item"><a class="nav-link active" href="registerChild.php">🧒 Child</a></li>
      </ul>

      <!-- Add Child Form -->
      <div class="card shadow-sm p-4 mb-5">
        <h4 class="mb-3">Add New Child</h4>
        <form method="POST">
          <div class="row mb-3">
            <div class="col-md-6">
              <label>Mother</label>
              <select name="mother" class="form-control" required>
                <option value="">Select Mother</option>
                <?php while ($m = $mothers->fetch_assoc()) { ?>
                  <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="col-md-6">
              <label>Date of Birth</label>
              <input type="date" name="dob" class="form-control" required>
            </div>
          </div>

          <div class="row mb-3">
            <div class="col-md-6">
              <label>Child's Name</label>
              <input type="text" name="child_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label>Sex</label>
              <select name="sex" class="form-control" required>
                <option value="M">Male</option>
                <option value="F">Female</option>
              </select>
            </div>
          </div>

          <div class="row mb-3">
            <div class="col-md-6">
              <label>CHDR Number</label>
              <input type="text" name="chdr_number" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label>Birth Weight (kg)</label>
              <input type="number" step="0.01" name="birth_weight" class="form-control">
            </div>
          </div>

          <button type="submit" class="btn btn-success">+ Add Child</button>
        </form>
      </div>

      <!-- Search -->
      <form method="GET" class="mb-3">
        <div class="input-group">
          <input type="text" name="search" class="form-control" placeholder="Search by Name or CHDR Number" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
          <button class="btn btn-primary" type="submit">Search</button>
        </div>
      </form>

      <!-- Registered Children -->
      <div class="card shadow-sm p-4">
        <h4>Registered Children</h4>
        <table class="table mt-3">
          <thead>
            <tr>
              <th>Name</th>
              <th>CHDR</th>
              <th>Mother</th>
              <th>DOB</th>
              <th>Sex</th>
              <th>Birth Weight</th>
              <th>Profile</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($children && $children->num_rows > 0) {
              while ($row = $children->fetch_assoc()) { ?>
                <tr>
                  <td><?= htmlspecialchars($row['full_name']) ?></td>
                  <td><?= htmlspecialchars($row['chdr_no']) ?></td>
                  <td><?= htmlspecialchars($row['mother_name']) ?></td>
                  <td><?= htmlspecialchars($row['dob']) ?></td>
                  <td><?= $row['sex'] == 'M' ? 'Male' : 'Female' ?></td>
                  <td><?= htmlspecialchars($row['birth_weight']) ?></td>
                  <td><a href="childProfile.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info">Go to Profile</a></td>
                </tr>
              <?php }
            } else { ?>
              <tr><td colspan="7" class="text-center">No children registered</td></tr>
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
