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
$query = "SELECT m.name, a.phm_area 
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

// Handle clinic creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date     = $_POST['date'];
    $location = $_POST['location'];
    $notes    = $_POST['notes'];

    $insert = $conn->prepare("INSERT INTO clinic_sessions (phm_id, date, location, notes) VALUES (?, ?, ?, ?)");
    $insert->bind_param("isss", $midwife_id, $date, $location, $notes);
    $insert->execute();

    header("Location: clinic.php");
    exit;
}

// Fetch upcoming clinics
$clinics = $conn->query("SELECT * FROM clinic_sessions 
                         WHERE phm_id = $midwife_id AND date >= CURDATE() 
                         ORDER BY date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Clinics - MOH Midwife System</title>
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
        <li class="nav-item"><a href="clinic.php" class="nav-link active">📅 Clinics</a></li>
          <li class="nav-item"><a href="vaccineSchedule.php" class="nav-link">💉 Vaccines</a></li>
        <li class="nav-item"><a href="report.php" class="nav-link">📊 Reports</a></li>
      </ul>
    </div>

    <!-- Overlay -->
    <div class="sidebar-overlay"></div>

    <!-- Main Content -->
    <main class="flex-grow-1 p-6">
      <h2 class="fw-bold mb-4">Clinic Management</h2>

      <!-- Tabs -->
      <ul class="nav nav-tabs mb-4" id="clinicTabs">
        <li class="nav-item">
          <a class="nav-link active" data-bs-toggle="tab" href="#upcoming">Upcoming Clinics</a>
        </li>
        <li class="nav-item">
          <a id="createTab" class="nav-link" data-bs-toggle="tab" href="#create">Create Clinic</a>
        </li>
      </ul>

      <div class="tab-content">
        <!-- Upcoming Clinics -->
        <div class="tab-pane fade show active" id="upcoming">
          <div class="card shadow-sm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h4 class="mb-0"><a href="#upcoming">Upcoming Clinic Sessions</a></h4>
              <a href="javascript:void(0)" class="btn btn-success" onclick="openCreateClinic()">+ New Clinic</a>
            </div>

            <?php if ($clinics && $clinics->num_rows > 0) { ?>
              <table class="table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Notes</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($row = $clinics->fetch_assoc()) { ?>
                    <tr>
                      <td><?= htmlspecialchars($row['date']) ?></td>
                      <td><?= htmlspecialchars($row['location']) ?></td>
                      <td><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            <?php } else { ?>
              <div class="text-center py-5">
                <div class="fs-1 mb-3">📅</div>
                <p>No upcoming clinics scheduled.</p>
                <a href="javascript:void(0)" class="btn btn-success" onclick="openCreateClinic()">+ Schedule a Clinic</a>
              </div>
            <?php } ?>
          </div>
        </div>

        <!-- Create Clinic -->
        <div class="tab-pane fade" id="create">
          <div class="card shadow-sm p-4">
            <h4 class="mb-3">Create Clinic Session</h4>
            <form method="POST">
              <div class="mb-3">
                <label>Date</label>
                <input type="date" name="date" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Location</label>
                <input type="text" name="location" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Notes</label>
                <textarea name="notes" class="form-control"></textarea>
              </div>
              <button type="submit" class="btn btn-success">+ Add Clinic</button>
            </form>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="dashboard.js"></script>

  <script>
    function openCreateClinic() {
      // Activate the Create Clinic tab
      document.getElementById("createTab").click();

      // Smooth scroll to the form
      document.getElementById("create").scrollIntoView({ behavior: "smooth" });
    }
  </script>
</body>
</html>
