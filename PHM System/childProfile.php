<?php
include 'includes/db.php';
include 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$child_id = $_GET['id'] ?? null;
if (!$child_id) {
    header("Location: registerChild.php");
    exit;
}

// Fetch child info
$stmt = $conn->prepare("SELECT c.*, m.full_name as mother_name, h.address 
                        FROM children c
                        JOIN mothers m ON c.mother_id = m.id
                        JOIN households h ON c.household_id = h.id
                        WHERE c.id = ?");
$stmt->bind_param("i", $child_id);
$stmt->execute();
$result = $stmt->get_result();
$child = $result->fetch_assoc();
if (!$child) {
    header("Location: registerChild.php");
    exit;
}

/* ---------------- Weight Update ---------------- */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['weighing_date']) && isset($_POST['weight'])) {
    $weighing_date = $_POST['weighing_date'];
    $weight = $_POST['weight'];

    // Try update first
    $stmt = $conn->prepare("UPDATE child_weights SET weight=? WHERE child_id=? AND weighing_date=?");
    $stmt->bind_param("dis", $weight, $child_id, $weighing_date);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        // If no record updated, insert new
        $stmt = $conn->prepare("INSERT INTO child_weights (child_id, weighing_date, weight) VALUES (?, ?, ?)");
        $stmt->bind_param("isd", $child_id, $weighing_date, $weight);
        $stmt->execute();
    }

    header("Location: childProfile.php?id=$child_id");
    exit;
}

/* ---------------- Vaccination Update ---------------- */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_vaccine'])) {
    $vaccine_id = $_POST['vaccine_id'];
    $status = $_POST['status'];

    if ($status === 'Done') {
        // First try update
        $stmt = $conn->prepare("UPDATE child_vaccinations SET status='Done', date_given=CURDATE() 
                                WHERE child_id=? AND vaccination_id=?");
        $stmt->bind_param("ii", $child_id, $vaccine_id);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO child_vaccinations (child_id, vaccination_id, status, date_given)
                                    VALUES (?, ?, 'Done', CURDATE())");
            $stmt->bind_param("ii", $child_id, $vaccine_id);
            $stmt->execute();
        }
    } else {
        // Pending/Upcoming
        $stmt = $conn->prepare("UPDATE child_vaccinations SET status=?, date_given=NULL 
                                WHERE child_id=? AND vaccination_id=?");
        $stmt->bind_param("sii", $status, $child_id, $vaccine_id);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO child_vaccinations (child_id, vaccination_id, status, date_given)
                                    VALUES (?, ?, ?, NULL)");
            $stmt->bind_param("iis", $child_id, $vaccine_id, $status);
            $stmt->execute();
        }
    }

    header("Location: childProfile.php?id=$child_id");
    exit;
}

/* ---------------- Fetch Weight History ---------------- */
$stmt = $conn->prepare("SELECT * FROM child_weights WHERE child_id = ? ORDER BY weighing_date ASC");
$stmt->bind_param("i", $child_id);
$stmt->execute();
$weights = $stmt->get_result();

/* ---------------- Fetch Vaccinations ---------------- */
$vac_query = "
    SELECT v.id, v.name, v.description, v.months_after_birth,
           DATE_ADD(c.dob, INTERVAL v.months_after_birth MONTH) AS due_date,
           cv.date_given,
           cv.status
    FROM vaccinations v
    JOIN children c ON c.id = ?
    LEFT JOIN child_vaccinations cv 
        ON v.id = cv.vaccination_id AND cv.child_id = ?
    ORDER BY v.months_after_birth ASC
";
$stmt = $conn->prepare($vac_query);
$stmt->bind_param("ii", $child_id, $child_id);
$stmt->execute();
$vacinations = $stmt->get_result();

if (!$vacinations) {
    echo "Query failed: " . htmlspecialchars($conn->error);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($child['full_name']) ?> - Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="dashboard.css">
</head>
<body class="bg-gray-100">

<div class="container my-4">
    <a href="registerChild.php" class="btn btn-secondary mb-3">← Back to Child Registration</a>

    <div class="card shadow-sm p-4 mb-4">
        <h3><?= htmlspecialchars($child['full_name']) ?>'s Profile</h3>
        <p><strong>CHDR Number:</strong> <?= htmlspecialchars($child['chdr_no']) ?></p>
        <p><strong>Mother:</strong> <?= htmlspecialchars($child['mother_name']) ?></p>
        <p><strong>DOB:</strong> <?= htmlspecialchars($child['dob']) ?> | 
           <strong>Sex:</strong> <?= $child['sex'] == 'M' ? 'Male' : 'Female' ?></p>
        <p><strong>Birth Weight:</strong> <?= htmlspecialchars($child['birth_weight']) ?> kg</p>
    </div>

    <!-- Weight Section -->
    <div class="card shadow-sm p-4 mb-4">
        <h4>Monthly Weight</h4>
        <form method="POST" class="row g-3 mb-3">
            <div class="col-md-4">
                <label>Date of Weighing</label>
                <input type="date" name="weighing_date" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label>Weight (kg)</label>
                <input type="number" step="0.01" name="weight" class="form-control" required>
            </div>
            <div class="col-md-4 align-self-end">
                <button type="submit" class="btn btn-success w-100">Add/Update Weight</button>
            </div>
        </form>

        <table class="table table-bordered mt-3">
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Weight (kg)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $weights->data_seek(0);
                while ($w = $weights->fetch_assoc()) { ?>
                    <tr>
                        <td><?= date('F Y', strtotime($w['weighing_date'])) ?></td>
                        <td><?= $w['weight'] ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <canvas id="weightChart" class="mt-3" height="100"></canvas>
    </div>

    <!-- Vaccination Section -->
    <div class="card shadow-sm p-4 mb-4">
        <h4>Vaccinations</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Vaccine</th>
                    <th>Reason</th>
                    <th>Due After Birth</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Date Given</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($v = $vacinations->fetch_assoc()) { ?>
                    <tr>
                        <td><?= htmlspecialchars($v['name']) ?></td>
                        <td><?= htmlspecialchars($v['description']) ?></td>
                        <td><?= $v['months_after_birth'] ?> months</td>
                        <td><?= htmlspecialchars($v['due_date']) ?></td>
                        <td>
                            <form method="POST" class="d-flex">
                                <input type="hidden" name="vaccine_id" value="<?= $v['id'] ?>">
                                <select name="status" class="form-select form-select-sm me-2">
                                    <option value="Upcoming" <?= $v['status'] === 'Upcoming' ? 'selected' : '' ?>>Upcoming</option>
                                    <option value="Pending" <?= $v['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Done" <?= $v['status'] === 'Done' ? 'selected' : '' ?>>Done</option>
                                </select>
                                <button type="submit" name="update_vaccine" class="btn btn-sm btn-primary">Update</button>
                            </form>
                        </td>
                        <td><?= $v['date_given'] ? date('Y-m-d', strtotime($v['date_given'])) : '-' ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const ctx = document.getElementById('weightChart').getContext('2d');
const labels = <?php 
    $weights->data_seek(0);
    $labels = [];
    while($w = $weights->fetch_assoc()){ $labels[] = date('M Y', strtotime($w['weighing_date'])); }
    echo json_encode($labels);
?>;
const data = <?php 
    $weights->data_seek(0);
    $data = [];
    while($w = $weights->fetch_assoc()){ $data[] = $w['weight']; }
    echo json_encode($data);
?>;

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Weight (kg)',
            data: data,
            borderColor: 'rgba(75, 192, 192, 1)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: true } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

</body>
</html>
