<?php
include 'includes/db.php';
include 'includes/auth.php';

// ✅ Start session if not already started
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

// Input params
$type = $_GET['type'] ?? 'eligible';
$month = $_GET['month'] ?? date('Y-m');
$vaccine_id = $_GET['vaccine_id'] ?? 1;
$monthDate = $month . "-01";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MOH Midwife System - Reports</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
</head>
<body class="bg-gray-100">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-teal-600 px-4">
    <a class="navbar-brand text-white fw-bold" href="#">MOH Midwife System</a>
    <button id="sidebarToggle" class="text-white ms-3 d-lg-none border-0 bg-transparent fs-3">☰</button>
    <div class="ms-auto d-flex align-items-center">
      <span class="text-white me-3">
        <?= htmlspecialchars($user['name']); ?> 
        <span class="badge bg-light text-dark">PHM</span>
        <?= htmlspecialchars($user['phm_area']); ?>
      </span>
      <a href="welcome.html" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </nav>

  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar bg-white shadow-md w-64 p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 d-lg-none">
        <h5 class="fw-bold mb-0"><?= htmlspecialchars($user['name']); ?></h5>
        <button id="closeSidebar" class="btn btn-sm btn-light">❌</button>
      </div>
      <p class="text-sm text-gray-600 d-lg-none"><?= htmlspecialchars($user['phm_area']); ?></p>
         <h5 class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></h5>
      <p class="text-sm text-gray-600 d-none d-lg-block"><?= htmlspecialchars($user['phm_area']); ?></p>
      <ul class="nav flex-column mt-4">
        <li class="nav-item"><a href="dashboard.php" class="nav-link">🏠 Dashboard</a></li>
        <li class="nav-item"><a href="registerHousehold.php" class="nav-link">📝 Registration</a></li>
        <li class="nav-item"><a href="clinic.php" class="nav-link">📅 Clinics</a></li>
        <li class="nav-item"><a href="vaccineSchedule.php" class="nav-link">💉 Vaccines</a></li>
        <li class="nav-item"><a href="report.php" class="nav-link active">📊 Reports</a></li>
      </ul>
    </div>

    <!-- Overlay -->
    <div class="sidebar-overlay"></div>

    <div class="flex-grow-1 p-6">
      <h2 class="fw-bold mb-4">Reports</h2>

      <!-- Report Tabs -->
      <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <div class="d-flex flex-wrap gap-2">
          <a href="report.php?type=eligible" class="btn <?= $type=='eligible'?'btn-success':'btn-outline-secondary'; ?>">📋 Eligible Children</a>
          <a href="report.php?type=status" class="btn <?= $type=='status'?'btn-success':'btn-outline-secondary'; ?>">⚠️ Vaccination Status</a>
          <div class="ms-auto d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">🖨️ Print</button>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <form method="get" class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <input type="hidden" name="type" value="<?= $type ?>">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Month</label>
            <input type="month" name="month" value="<?= htmlspecialchars($month) ?>" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label">Vaccine</label>
            <select name="vaccine_id" class="form-select">
              <?php
              $vax = $conn->query("SELECT id,name FROM vaccinations");
              while($v = $vax->fetch_assoc()) {
                $sel = ($vaccine_id == $v['id']) ? 'selected' : '';
                echo "<option value='{$v['id']}' $sel>".htmlspecialchars($v['name'])."</option>";
              }
              ?>
            </select>
          </div>
          <div class="col-md-2">
            <button class="btn btn-success w-100">🔍 Search</button>
          </div>
        </div>
      </form>

      <!-- Results -->
      <div class="bg-white rounded-xl shadow-sm p-4">
        <?php
        if($type=='eligible') {
          echo "<h5 class='fw-bold mb-3'>Eligible Children - ".htmlspecialchars($month)."</h5>";

          $sql = "
            SELECT c.full_name AS child_name, c.dob, m.full_name AS mother_name, m.phone
            FROM children c
            JOIN mothers m ON c.mother_id = m.id
            JOIN vaccinations v ON v.id = ?
            LEFT JOIN child_vaccinations cv ON cv.child_id=c.id AND cv.vaccination_id=v.id
            WHERE TIMESTAMPDIFF(MONTH, c.dob, DATE(?)) >= v.months_after_birth
              AND (cv.status IS NULL OR cv.status <> 'Done')
          ";
          $stmt = $conn->prepare($sql);
          $stmt->bind_param("is", $vaccine_id, $monthDate);
          $stmt->execute();
          $res = $stmt->get_result();

          if($res->num_rows>0) {
            echo "<table class='table table-bordered'>
                    <thead><tr>
                      <th>Child Name</th><th>DOB</th><th>Mother</th><th>Phone</th>
                    </tr></thead><tbody>";
            while($row=$res->fetch_assoc()) {
              echo "<tr>
                      <td>".htmlspecialchars($row['child_name'])."</td>
                      <td>".$row['dob']."</td>
                      <td>".htmlspecialchars($row['mother_name'])."</td>
                      <td>".htmlspecialchars($row['phone'])."</td>
                    </tr>";
            }
            echo "</tbody></table>";
          } else {
            echo "<p class='text-muted'>No eligible children found for this vaccine/month.</p>";
          }

        } elseif($type=='status') {
          echo "<h5 class='fw-bold mb-3'>Vaccination Status - ".htmlspecialchars($month)."</h5>";

          // ✅ Received
          $sql1 = "
            SELECT c.full_name AS child_name, c.dob, m.full_name AS mother_name, m.phone, cv.date_given
            FROM child_vaccinations cv
            JOIN children c ON cv.child_id=c.id
            JOIN mothers m ON c.mother_id=m.id
            WHERE cv.vaccination_id=? AND DATE_FORMAT(cv.date_given,'%Y-%m')=?
          ";
          $stmt1=$conn->prepare($sql1);
          $stmt1->bind_param("is",$vaccine_id,$month);
          $stmt1->execute();
          $got=$stmt1->get_result();

          // ❌ Not Received
          $sql2 = "
            SELECT c.full_name AS child_name, c.dob, m.full_name AS mother_name, m.phone
            FROM children c
            JOIN mothers m ON c.mother_id=m.id
            JOIN vaccinations v ON v.id=?
            LEFT JOIN child_vaccinations cv ON cv.child_id=c.id AND cv.vaccination_id=v.id
            WHERE TIMESTAMPDIFF(MONTH, c.dob, DATE(?)) >= v.months_after_birth
              AND (cv.date_given IS NULL OR DATE_FORMAT(cv.date_given,'%Y-%m')<>?)
          ";
          $stmt2=$conn->prepare($sql2);
          $stmt2->bind_param("iss",$vaccine_id,$monthDate,$month);
          $stmt2->execute();
          $not=$stmt2->get_result();

          echo "<h6 class='fw-bold mt-3'>✅ Received</h6>";
          if($got->num_rows>0) {
            echo "<table class='table table-bordered'>
                    <thead><tr><th>Child</th><th>DOB</th><th>Mother</th><th>Phone</th><th>Date Given</th></tr></thead><tbody>";
            while($row=$got->fetch_assoc()) {
              echo "<tr>
                      <td>".htmlspecialchars($row['child_name'])."</td>
                      <td>".$row['dob']."</td>
                      <td>".htmlspecialchars($row['mother_name'])."</td>
                      <td>".htmlspecialchars($row['phone'])."</td>
                      <td>".$row['date_given']."</td>
                    </tr>";
            }
            echo "</tbody></table>";
          } else echo "<p class='text-muted'>No records found.</p>";

          echo "<h6 class='fw-bold mt-4'>❌ Not Received</h6>";
          if($not->num_rows>0) {
            echo "<table class='table table-bordered'>
                    <thead><tr><th>Child</th><th>DOB</th><th>Mother</th><th>Phone</th></tr></thead><tbody>";
            while($row=$not->fetch_assoc()) {
              echo "<tr>
                      <td>".htmlspecialchars($row['child_name'])."</td>
                      <td>".$row['dob']."</td>
                      <td>".htmlspecialchars($row['mother_name'])."</td>
                      <td>".htmlspecialchars($row['phone'])."</td>
                    </tr>";
            }
            echo "</tbody></table>";
          } else echo "<p class='text-muted'>No pending children for this vaccine/month.</p>";
        }
        ?>
      </div>
    </div>
  </div>

  <script src="dashboard.js"></script>
</body>
</html>
