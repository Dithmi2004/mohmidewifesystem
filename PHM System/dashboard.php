<?php
include 'includes/db.php';
include 'includes/auth.php';

$midwife_id = $_SESSION['user_id']; // use user_id consistently

// Get midwife info
$query = "SELECT m.name, a.phm_area, m.area_id
          FROM midwives m 
          LEFT JOIN areas a ON m.area_id = a.id 
          WHERE m.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $midwife_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$area_id = $user['area_id'];

// Count children in midwife's PHM area
$countQuery = "SELECT COUNT(c.id) AS total_children
               FROM children c
               INNER JOIN households h ON c.household_id = h.id
               WHERE h.area_id = ?";
$countStmt = $conn->prepare($countQuery);
$countStmt->bind_param("i", $area_id);
$countStmt->execute();
$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();
$totalChildren = $countRow['total_children'] ?? 0;

// Count upcoming clinics for this midwife
$clinicQuery = "SELECT COUNT(id) AS upcoming_clinics
                FROM clinic_sessions
                WHERE phm_id = ? AND date >= CURDATE()";
$clinicStmt = $conn->prepare($clinicQuery);
$clinicStmt->bind_param("i", $midwife_id);
$clinicStmt->execute();
$clinicResult = $clinicStmt->get_result();
$clinicRow = $clinicResult->fetch_assoc();
$upcomingClinics = $clinicRow['upcoming_clinics'] ?? 0;

// Count vaccinations given in the last 30 days for this PHM area
$vaccinationQuery = "SELECT COUNT(cv.id) AS given_vaccinations
                     FROM child_vaccinations cv
                     INNER JOIN children c ON cv.child_id = c.id
                     INNER JOIN households h ON c.household_id = h.id
                     WHERE h.area_id = ?
                       AND cv.status = 'Done'
                       AND cv.date_given >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$vaccinationStmt = $conn->prepare($vaccinationQuery);
$vaccinationStmt->bind_param("i", $area_id);
$vaccinationStmt->execute();
$vaccinationResult = $vaccinationStmt->get_result();
$vaccinationRow = $vaccinationResult->fetch_assoc();
$givenVaccinations = $vaccinationRow['given_vaccinations'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MOH Midwife System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    .summary-card {
      cursor: pointer;
      transition: transform 0.2s;
    }
    .summary-card:hover {
      transform: scale(1.05);
    }
    .sidebar {
      position: fixed;
      top: 0;
      left: -250px;
      height: 100%;
      width: 250px;
      background: white;
      transition: left 0.3s;
      z-index: 1000;
    }
    .sidebar.active {
      left: 0;
    }
    .sidebar-toggle {
      cursor: pointer;
    }
    @media (min-width: 992px) {
      .sidebar {
        position: static;
        left: 0;
        height: auto;
        width: 16rem;
      }
    }
    .sidebar-overlay {
      display: none;
      position: fixed;
      top:0;
      left:0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 999;
    }
    .sidebar-overlay.active { display: block; }
  </style>
</head>
<body class="bg-gray-100">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-teal-600 px-4">
    <a class="navbar-brand text-white fw-bold" href="#">MOH Midwife System</a>
    <div class="ms-auto d-flex align-items-center">
      <span class="text-white me-3">
        <?php echo htmlspecialchars($user['name']); ?> 
        <span class="badge bg-light text-dark">PHM</span>
        <?php echo htmlspecialchars($user['phm_area']); ?>
      </span>
      <span class="text-white me-3 sidebar-toggle d-lg-none"><i class="fa fa-bars fa-lg"></i></span>
      <a href="welcome.html" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </nav>

  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar shadow-md p-4" id="sidebar">
      <div class="d-flex justify-content-between align-items-center mb-3 d-lg-none">
        <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($user['name']); ?></h5>
        <button id="closeSidebar" class="btn btn-sm btn-light">❌</button>
      </div>
      <div class="mb-4 text-center">
        <h5 class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></h5>
        <p class="mb-0 text-dark"><?php echo htmlspecialchars($user['phm_area']); ?></p>
      </div>
      <ul class="nav flex-column mt-4">
        <li class="nav-item"><a href="dashboard.php" class="nav-link active fw-bold">🏠 Dashboard</a></li>
        <li class="nav-item"><a href="registerHousehold.php" class="nav-link fw-bold">📝 Registration</a></li>
        <li class="nav-item"><a href="clinic.php" class="nav-link fw-bold">📅 Clinics</a></li>
        <li class="nav-item"><a href="vaccineSchedule.php" class="nav-link fw-bold">💉 Vaccines</a></li>
        <li class="nav-item"><a href="report.php" class="nav-link fw-bold">📊 Reports</a></li>
      </ul>
    </div>

    <div id="sidebarOverlay" class="sidebar-overlay"></div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-6">
      <h2 class="fw-bold mb-4">Dashboard</h2>

      <!-- Top Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="card shadow-sm summary-card" onclick="window.location.href='registerChild.php'">
          <div class="card-body text-center">
            <i class="fa-solid fa-children fa-2x text-primary mb-2"></i>
            <h6 class="text-muted">Children in my area</h6>
            <h3><?php echo $totalChildren; ?></h3>
          </div>
        </div>

        <div class="card shadow-sm summary-card" onclick="window.location.href='clinic.php'">
          <div class="card-body text-center">
            <i class="fa-solid fa-hospital-user fa-2x text-purple-600 mb-2"></i>
            <h6 class="text-muted">Upcoming clinics</h6>
            <h3><?php echo $upcomingClinics; ?></h3>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="card shadow-sm mb-6">
        <div class="card-body">
          <h5 class="fw-bold mb-3">Recent Activity</h5>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-3 bg-green-50 rounded shadow-sm">
              <h6 class="text-green-600 fw-bold">✔ Vaccinations Given</h6>
              <p><strong><?php echo $givenVaccinations; ?></strong> in the last 30 days</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Sidebar Toggle Script -->
  <script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.querySelector('.sidebar-toggle');
    const closeBtn = document.getElementById('closeSidebar');

    toggle.addEventListener('click', () => {
      sidebar.classList.add('active');
      overlay.classList.add('active');
    });

    closeBtn.addEventListener('click', () => {
      sidebar.classList.remove('active');
      overlay.classList.remove('active');
    });

    overlay.addEventListener('click', () => {
      sidebar.classList.remove('active');
      overlay.classList.remove('active');
    });
  </script>
  <script src="dashboard.js"></script>
</body>
</html>
