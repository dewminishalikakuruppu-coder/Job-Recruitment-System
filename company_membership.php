<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$company_name = $_SESSION['company_name'] ?? 'Company';

$plans = [
    'Premium' => ['price' => 1500, 'validity' => 30, 'jobs' => 5],
    'Gold' => ['price' => 3000, 'validity' => 90, 'jobs' => 20],
    'Platinum' => ['price' => 5000, 'validity' => 180, 'jobs' => 999],
];

$active_membership = $conn->query("SELECT * FROM payments WHERE company_id='$company_id' AND status IN ('verified','completed') AND expiry_date >= CURDATE() ORDER BY expiry_date DESC LIMIT 1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Plans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: linear-gradient(135deg, #eef2ff, #dbeafe); color: #0f172a; min-height: 100vh; }
        .page { max-width: 1100px; margin: 0 auto; padding: 30px 20px 50px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin-bottom: 10px; font-size: 2rem; }
        .header p { color: #475569; font-size: 1rem; }
        .alert { background: #eff6ff; border-left: 4px solid #2563eb; padding: 12px 15px; border-radius: 8px; margin-bottom: 24px; }
        .instruction-card { background: linear-gradient(135deg, #1d4ed8, #2563eb); color: white; border-radius: 16px; padding: 20px 22px; margin-bottom: 24px; box-shadow: 0 10px 24px rgba(37, 99, 235, 0.2); }
        .instruction-card h3 { margin: 0 0 8px; font-size: 1.1rem; }
        .instruction-card p { margin: 0 0 10px; line-height: 1.6; color: #e0e7ff; }
        .instruction-card ul { margin: 0; padding-left: 18px; color: #e0e7ff; line-height: 1.7; }
        .plans { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .plan-card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 10px 24px rgba(15,23,42,0.08); border: 1px solid #e2e8f0; }
        .plan-card.popular { border: 2px solid #2563eb; transform: translateY(-4px); }
        .plan-name { font-size: 1.3rem; font-weight: bold; margin-bottom: 8px; }
        .price { font-size: 2rem; font-weight: bold; color: #2563eb; margin-bottom: 10px; }
        .plan-card ul { padding-left: 18px; color: #475569; line-height: 1.7; }
        .btn { display: inline-block; margin-top: 18px; padding: 10px 16px; border: none; border-radius: 999px; background: #2563eb; color: white; text-decoration: none; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #1d4ed8; }
        .btn.secondary { background: #64748b; }
        .btn.secondary:hover { background: #475569; }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <h1>Choose a Membership Plan</h1>
            <p>Activate your company membership to start posting jobs.</p>
        </div>

        <?php if ($active_membership->num_rows > 0): ?>
            <div class="alert">
                <strong>Active membership found:</strong> your current membership is active. You can continue to post jobs.
            </div>
        <?php else: ?>
            <div class="alert">
                <strong>Note:</strong> A valid membership is required before you can post jobs.
            </div>
        <?php endif; ?>

        <div class="instruction-card">
            <h3><i class="fas fa-info-circle"></i> How it works</h3>
            <p>Select a plan, complete the payment, and your membership will be activated instantly.</p>
            <ul>
                <li>Choose a plan that fits your hiring needs.</li>
                <li>Pay using card or bank slip upload.</li>
                <li>Once payment is completed, you can start posting jobs.</li>
            </ul>
        </div>

        <div class="plans">
            <?php foreach ($plans as $name => $data): ?>
                <div class="plan-card <?php echo $name === 'Gold' ? 'popular' : ''; ?>">
                    <div class="plan-name"><?php echo htmlspecialchars($name); ?></div>
                    <div class="price">LKR <?php echo number_format($data['price']); ?></div>
                    <ul>
                        <li><?php echo $data['jobs'] == 999 ? 'Unlimited' : $data['jobs']; ?> job posts</li>
                        <li><?php echo $data['validity']; ?> days validity</li>
                        <li>Access to company dashboard</li>
                    </ul>
                    <a href="payment.php?plan=<?php echo urlencode($name); ?>&method=card" class="btn">Choose <?php echo htmlspecialchars($name); ?></a>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align:center; margin-top:24px;">
            <a href="companys.php" class="btn secondary">Go to Dashboard</a>
        </div>
    </div>
</body>
</html>
