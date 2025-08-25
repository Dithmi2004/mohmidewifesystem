<?php
include 'includes/db.php'; // Database connection

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $moh_name = trim($_POST['moh_name']);
    $phm_area = trim($_POST['phm_area']);
    $gn_division = trim($_POST['gn_division']);

    if (empty($moh_name) || empty($phm_area) || empty($gn_division)) {
        $message = "<div class='alert alert-danger'>All fields are required.</div>";
    } else {
        // Insert into areas table
        $stmt = $conn->prepare("INSERT INTO areas (moh_name, phm_area, gn_division) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $moh_name, $phm_area, $gn_division);

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Area added successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error adding area. Please try again.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Area - MOH System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 d-flex align-items-center justify-content-center min-vh-100">

<div class="card shadow p-5" style="max-width: 500px; width: 100%;">
    <h3 class="text-center text-teal-600 mb-4">Add New Area</h3>
    <?php echo $message; ?>
    <form method="POST" action="">
        <div class="mb-3">
            <label for="moh_name" class="form-label">MOH Name</label>
            <input type="text" name="moh_name" id="moh_name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="phm_area" class="form-label">PHM Area</label>
            <input type="text" name="phm_area" id="phm_area" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="gn_division" class="form-label">GN Division</label>
            <input type="text" name="gn_division" id="gn_division" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success w-100 fw-bold">Add Area</button>
    </form>
    <div class="text-center mt-3">
        <a href="welcome.html" class="text-teal-600 hover:underline">Back to Home</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
