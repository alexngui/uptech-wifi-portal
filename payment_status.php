<?php
include 'db.php';

$phone = $_GET['phone'] ?? '';

// Check if payment was successful
$stmt = $conn->prepare("SELECT status, package_id, mpesa_receipt, created_at FROM transactions WHERE phone = ? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Status</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <?php if ($transaction && $transaction['status'] === 'paid'): ?>
                            <div class="alert alert-success">
                                <h4>✅ Payment Successful!</h4>
                                <p>M-Pesa Receipt: <?php echo $transaction['mpesa_receipt']; ?></p>
                                <p>You can now enjoy your internet access.</p>
                            </div>
                        <?php elseif ($transaction && $transaction['status'] === 'pending'): ?>
                            <div class="alert alert-warning">
                                <h4>⏳ Payment Pending</h4>
                                <p>Your payment is still being processed.</p>
                                <p>This page will refresh automatically...</p>
                            </div>
                            <script>
                                setTimeout(() => {
                                    window.location.reload();
                                }, 5000);
                            </script>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <h4>❌ Payment Not Found</h4>
                                <p>No transaction found for this phone number.</p>
                            </div>
                        <?php endif; ?>
                        <a href="index.php" class="btn btn-primary">Return to Portal</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
