<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $value = $_POST['value'];
    $hours = $_POST['duration_hours'];
    $days = $_POST['duration_days'];

    // Generate random code
    $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));

    $stmt = $conn->prepare("INSERT INTO vouchers (code, value, duration_hours, duration_days, status) VALUES (?, ?, ?, ?, 'unused')");
    $stmt->bind_param("sdii", $code, $value, $hours, $days);
    $stmt->execute();

    $success = "✅ Voucher created! Code: " . $code;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg p-4">
                <h3 class="text-center mb-3">🛠 Generate Voucher</h3>

                <?php if (isset($success)) { ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php } ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Value (KSh)</label>
                        <input type="number" step="0.01" name="value" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration (Hours)</label>
                        <input type="number" name="duration_hours" class="form-control" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration (Days)</label>
                        <input type="number" name="duration_days" class="form-control" value="0">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Generate Voucher</button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
