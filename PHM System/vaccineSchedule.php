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

// Get midwife details
$query = "SELECT m.name, a.id as area_id, a.phm_area 
          FROM midwives m 
          LEFT JOIN areas a ON m.area_id = a.id 
          WHERE m.id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) { die("Prepare failed: " . $conn->error); }
$stmt->bind_param("i", $midwife_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$phm_name = $user['name'] ?? '';
$phm_area = $user['phm_area'] ?? '';
$area_id  = $user['area_id'] ?? null;

// Handle Add Vaccine
if (isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $months_after_birth = (int)($_POST['months_after_birth'] ?? 0);
    $doses_required = (int)($_POST['doses_required'] ?? 1);

    $stmt = $conn->prepare("INSERT INTO vaccinations (name, description, months_after_birth, doses_required, midwife_id) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) { die("Prepare failed: " . $conn->error); }
    $stmt->bind_param("ssiii", $name, $description, $months_after_birth, $doses_required, $midwife_id);
    $stmt->execute();
    $stmt->close();
    header("Location: vaccineSchedule.php");
    exit;
}

// Handle Update Vaccine
if (isset($_POST['update'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $months_after_birth = (int)($_POST['months_after_birth'] ?? 0);
    $doses_required = (int)($_POST['doses_required'] ?? 1);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE vaccinations SET name=?, description=?, months_after_birth=?, doses_required=? WHERE id=? AND midwife_id=?");
        if (!$stmt) { die("Prepare failed: " . $conn->error); }
        $stmt->bind_param("ssiiii", $name, $description, $months_after_birth, $doses_required, $id, $midwife_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: vaccineSchedule.php");
    exit;
}

// Handle Delete Vaccine
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM vaccinations WHERE id=? AND midwife_id=?");
        if (!$stmt) { die("Prepare failed: " . $conn->error); }
        $stmt->bind_param("ii", $id, $midwife_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: vaccineSchedule.php");
    exit;
}

// Search vaccines
$search = $_GET['search'] ?? '';
if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM vaccinations WHERE midwife_id=? AND (name LIKE ? OR description LIKE ?) ORDER BY months_after_birth ASC");
    if (!$stmt) { die("Prepare failed: " . $conn->error); }
    $like = "%" . $search . "%";
    $stmt->bind_param("iss", $midwife_id, $like, $like);
} else {
    $stmt = $conn->prepare("SELECT * FROM vaccinations WHERE midwife_id=? ORDER BY months_after_birth ASC");
    if (!$stmt) { die("Prepare failed: " . $conn->error); }
    $stmt->bind_param("i", $midwife_id);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Vaccine Schedule - MOH Midwife System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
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
      <li class="nav-item"><a href="vaccineSchedule.php" class="nav-link active">💉 Vaccines</a></li>
      <li class="nav-item"><a href="report.php" class="nav-link">📊 Reports</a></li>
    </ul>
  </div>

  <!-- Main Content -->
  <div class="flex-grow-1 p-6">
    <h2 class="fw-bold mb-3">💉 Vaccine Schedule</h2>

    <!-- Search -->
    <form class="mb-3 d-flex" method="GET">
      <input type="text" name="search" class="form-control me-2" placeholder="Search vaccines..." value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-primary">Search</button>
    </form>

    <!-- Add Vaccine Button -->
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">➕ Add Vaccine</button>

    <!-- Vaccine Table -->
    <div class="card shadow-sm">
      <div class="card-body">
        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Description</th>
              <th>Due After (Months)</th>
              <th>Doses Required</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['description']) ?></td>
              <td><?= (int)$row['months_after_birth'] ?> months</td>
              <td><?= (int)$row['doses_required'] ?></td>
              <td>
                <button class="btn btn-warning btn-sm edit-btn" data-bs-toggle="modal" data-bs-target="#editModal">✏️ Edit</button>
                <a href="vaccineSchedule.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this vaccine?')" class="btn btn-danger btn-sm">🗑️ Delete</a>
              </td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Add Vaccine Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Add Vaccine</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Due After (Months)</label>
            <input type="number" name="months_after_birth" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Doses Required</label>
            <input type="number" name="doses_required" class="form-control" value="1" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="add" class="btn btn-success">Add Vaccine</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Single Edit Vaccine Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" id="editForm">
        <div class="modal-header">
          <h5 class="modal-title">Edit Vaccine</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" id="edit_name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" id="edit_description" rows="3"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Due After (Months)</label>
            <input type="number" name="months_after_birth" class="form-control" id="edit_months_after_birth" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Doses Required</label>
            <input type="number" name="doses_required" class="form-control" id="edit_doses_required" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="update" class="btn btn-primary">Update</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="dashboard.js"></script>

<script>
  // Populate single Edit Modal dynamically
  document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const tr = btn.closest('tr');
      document.getElementById('edit_id').value = tr.children[0].textContent;
      document.getElementById('edit_name').value = tr.children[1].textContent;
      document.getElementById('edit_description').value = tr.children[2].textContent;
      document.getElementById('edit_months_after_birth').value = tr.children[3].textContent.replace(' months','');
      document.getElementById('edit_doses_required').value = tr.children[4].textContent;
    });
  });
</script>
</body>
</html>
