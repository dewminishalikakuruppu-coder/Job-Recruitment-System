<?php
session_start();
require_once 'db.php';

// Check if company is logged in
if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$company_name = $_SESSION['company_name'] ?? 'Company';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$payment_verified = false;
$payment_plan = 'Premium';
$payment_amount = 0;
$payment_expiry = '';
$payment_transaction = '';

if ($order_id > 0) {
    // Sandbox Auto-Verification Fallback for localhost testing
    if (defined('PAYHERE_IS_SANDBOX') && PAYHERE_IS_SANDBOX) {
        $payment_query = $conn->query("SELECT * FROM payments WHERE id = '$order_id' AND company_id = '$company_id'");
        if ($payment_query && $payment_query->num_rows > 0) {
            $payment_data = $payment_query->fetch_assoc();
            
            // If it is still pending, verify it automatically
            if ($payment_data['status'] == 'pending') {
                $plan = $payment_data['plan_type'];
                
                $plans = [
                    'Premium' => ['validity' => 30],
                    'Gold' => ['validity' => 90],
                    'Platinum' => ['validity' => 180]
                ];
                $selected_plan = $plans[$plan] ?? $plans['Premium'];
                $validity = $selected_plan['validity'];
                $expiry_date = date('Y-m-d', strtotime("+$validity days"));
                $transaction_id = 'SANDBOX-' . strtoupper(uniqid());
                
                // Update database
                $conn->query("UPDATE payments SET status = 'completed', expiry_date = '$expiry_date', transaction_id = '$transaction_id', verified_at = NOW() WHERE id = '$order_id'");
                
                // Add admin notification
                $company_name_safe = $conn->real_escape_string($company_name);
                $conn->query("INSERT INTO admin_notifications (title, message) VALUES ('Sandbox PayHere Payment', 'Sandbox PayHere payment for $plan plan was automatically verified for $company_name_safe.')");
            }
        }
    }
    
    // Fetch latest status
    $payment_query = $conn->query("SELECT * FROM payments WHERE id = '$order_id' AND company_id = '$company_id'");
    if ($payment_query && $payment_query->num_rows > 0) {
        $payment_data = $payment_query->fetch_assoc();
        if (in_array($payment_data['status'], ['completed', 'verified'])) {
            $payment_verified = true;
            $payment_plan = $payment_data['plan_type'];
            $payment_amount = $payment_data['amount'];
            $payment_expiry = $payment_data['expiry_date'];
            $payment_transaction = $payment_data['transaction_id'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Job Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #e0f2fe, #f0fdf4);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
            text-align: center;
            border-top: 5px solid #22c55e;
        }

        .success-header {
            padding: 30px 20px 20px;
        }

        .success-icon-wrapper {
            width: 70px;
            height: 70px;
            background: #dcfce7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: #22c55e;
            font-size: 2.2rem;
            animation: bounceIn 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); opacity: 0.8; }
            70% { transform: scale(0.9); opacity: 0.9; }
            100% { transform: scale(1); opacity: 1; }
        }

        .success-header h1 {
            font-size: 1.5rem;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .success-header p {
            color: #64748b;
            font-size: 0.95rem;
        }

        .receipt-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            margin: 0 25px 25px;
            padding: 20px;
            text-align: left;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 0.92rem;
        }

        .receipt-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .receipt-row:first-child {
            padding-top: 0;
        }

        .receipt-label {
            color: #64748b;
            font-weight: 500;
        }

        .receipt-value {
            color: #0f172a;
            font-weight: 600;
        }

        .receipt-value.price {
            color: #22c55e;
        }

        .btn-group {
            padding: 0 25px 30px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn {
            width: 100%;
            padding: 11px 16px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: #22c55e;
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: #16a34a;
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .sandbox-notice {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 12px;
            margin: 0 25px 20px;
            font-size: 0.85rem;
            color: #b45309;
            display: flex;
            gap: 8px;
            text-align: left;
        }

        .sandbox-notice i {
            font-size: 1.1rem;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <!-- HEADER -->
        <div class="success-header">
            <div class="success-icon-wrapper">
                <i class="fas fa-check-circle"></i>
            </div>
            <?php if ($payment_verified): ?>
                <h1>Payment Successful!</h1>
                <p>Thank you for your purchase. Your membership has been activated successfully.</p>
            <?php else: ?>
                <h1 style="color: #ea580c;"><i class="fas fa-spinner fa-spin" style="color: #ea580c;"></i> Payment Pending Verification</h1>
                <p>Your payment has been initialized. If you completed payment, it will be updated automatically in a few moments.</p>
            <?php endif; ?>
        </div>

        <?php if (defined('PAYHERE_IS_SANDBOX') && PAYHERE_IS_SANDBOX && $payment_verified): ?>
            <!-- SANDBOX NOTICE -->
            <div class="sandbox-notice">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Sandbox Mode:</strong> Payment was verified automatically on redirect for localhost testing. In production, verification is handled securely via background Instant Payment Notification (IPN).
                </div>
            </div>
        <?php endif; ?>

        <!-- RECEIPT -->
        <div class="receipt-card">
            <div class="receipt-row">
                <span class="receipt-label">Company Name</span>
                <span class="receipt-value"><?php echo htmlspecialchars($company_name); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Membership Plan</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment_plan); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Amount Paid</span>
                <span class="receipt-value price">LKR <?php echo number_format($payment_amount); ?></span>
            </div>
            <?php if ($payment_verified): ?>
                <div class="receipt-row">
                    <span class="receipt-label">Transaction ID</span>
                    <span class="receipt-value"><?php echo htmlspecialchars($payment_transaction); ?></span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-label">Membership Expiry</span>
                    <span class="receipt-value"><?php echo htmlspecialchars(date('d M Y', strtotime($payment_expiry))); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- ACTIONS -->
        <div class="btn-group">
            <a href="postjob.php" class="btn btn-primary">Start Posting Jobs</a>
            <a href="companys.php" class="btn btn-secondary">Go to Dashboard</a>
        </div>
    </div>
</body>
</html>
