<?php
session_start();
require_once 'db.php';

// Check if company is logged in
if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}


require_once 'includes/company_access_check.php';
$company_id = $_SESSION['company_id'];
$company_name = $_SESSION['company_name'] ?? 'Company';

// Get company info
$company_result = $conn->query("SELECT * FROM companies WHERE id='$company_id'");
$company = $company_result->fetch_assoc();

// Get latest payment (active or pending)
$payment_result = $conn->query("
    SELECT * FROM payments 
    WHERE company_id='$company_id' 
    ORDER BY created_at DESC 
    LIMIT 1
");
$payment = $payment_result->num_rows > 0 ? $payment_result->fetch_assoc() : null;

// Check if membership is active
$has_active_membership = false;
if ($payment && in_array($payment['status'], ['verified', 'completed']) && strtotime($payment['expiry_date']) >= time()) {
    $has_active_membership = true;
}

// Get company's posted jobs
$jobs_result = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE compay_name='$company_name'");
$jobs_count = $jobs_result->fetch_assoc()['total'];

// Get company's applications
$apps_result = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN a.status='Selected' THEN 1 ELSE 0 END) as selected,
    SUM(CASE WHEN a.status='Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN a.status='Rejected' THEN 1 ELSE 0 END) as rejected
FROM applications a
JOIN jobs j ON a.job_id = j.id
WHERE j.company_id = $company_id");
$apps = $apps_result->fetch_assoc();

// Get plan limits
$plan_limits = [
    'Premium' => 5,
    'Gold' => 20,
    'Platinum' => 999
];

$current_limit = $has_active_membership && $payment ? ($plan_limits[$payment['plan_type']] ?? 0) : 0;

$applications_list_result = $conn->query("SELECT a.full_name, j.job_title, a.matching_score, a.skills_match, a.qualification_match, a.experience_match, a.status, j.deadline FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.company_id = $company_id ORDER BY (j.deadline < CURDATE()) DESC, a.id DESC LIMIT 10");
$applications_list = [];
while ($app_row = $applications_list_result->fetch_assoc()) {
    $applications_list[] = $app_row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Dashboard - Job Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #eef2ff, #dbeafe, #f8fafc);
            color: #1e293b;
            line-height: 1.6;
        }

        /* NAVBAR */
        .navbar {
            background: #0f172a;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            color: white;
            font-size: 24px;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand i {
            color: #2563eb;
        }

        .navbar-nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar-nav a {
            color: #cbd5e1;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 6px;
            transition: 0.3s;
        }

        .navbar-nav a:hover,
        .navbar-nav a.active {
            background: rgba(37, 99, 235, 0.2);
            color: white;
        }

        .navbar-nav .logout-btn {
            background: #dc2626;
            color: white;
            padding: 10px 16px;
        }

        .navbar-nav .logout-btn:hover {
            background: #b91c1c;
        }

        /* CONTAINER */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* PAGE HEADER */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .page-header h1 {
            font-size: 2rem;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        .btn-success {
            background: #16a34a;
            color: white;
        }

        .btn-success:hover {
            background: #15803d;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        /* PAYMENT STATUS CARD */
        .payment-status-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            border-left: 5px solid;
        }

        .payment-status-card.active {
            border-left-color: #16a34a;
        }

        .payment-status-card.active .status-badge {
            background: #dcfce7;
            color: #15803d;
        }

        .payment-status-card.pending {
            border-left-color: #f59e0b;
        }

        .payment-status-card.pending .status-badge {
            background: #fef3c7;
            color: #92400e;
        }

        .payment-status-card.inactive {
            border-left-color: #94a3b8;
        }

        .payment-status-card.inactive .status-badge {
            background: #f1f5f9;
            color: #64748b;
        }

        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .payment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
        }

        .detail-label {
            font-size: 0.9rem;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 1.3rem;
            color: #0f172a;
            font-weight: 700;
        }

        .payment-message {
            background: #f0fdf4;
            border-left: 4px solid #16a34a;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            color: #15803d;
        }

        .payment-message.warning {
            background: #fffbeb;
            border-left-color: #f59e0b;
            color: #92400e;
        }

        .payment-message.error {
            background: #fef2f2;
            border-left-color: #dc2626;
            color: #991b1b;
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #2563eb;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #64748b;
            font-weight: 600;
        }

        /* DASHBOARD GRID */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .panel {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }

        .panel h3 {
            color: #0f172a;
            margin-bottom: 20px;
            font-size: 1.3rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }

        .quick-links {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .quick-link {
            padding: 12px 15px;
            background: #f8fafc;
            border-radius: 6px;
            text-decoration: none;
            color: #2563eb;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 3px solid transparent;
        }

        .quick-link:hover {
            background: #eff6ff;
            border-left-color: #2563eb;
        }

        .feature-list {
            list-style: none;
        }

        .feature-list li {
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #475569;
        }

        .feature-list li:last-child {
            border-bottom: none;
        }

        .feature-list i {
            color: #2563eb;
            font-weight: 700;
        }

        .disabled-feature {
            color: #cbd5e1;
            opacity: 0.6;
        }

        .disabled-feature i {
            color: #cbd5e1;
        }

        /* ALERTS */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #dcfce7;
            color: #15803d;
            border-left: 4px solid #16a34a;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        .alert-info {
            background: #dbeafe;
            color: #0c4a6e;
            border-left: 4px solid #2563eb;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }

            .page-header .action-buttons {
                flex-direction: column;
                width: 100%;
            }

            .page-header .action-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-briefcase"></i>
                JobNest
            </a>
            <div class="navbar-nav">
                <a href="index.php">Home</a>
                <a href="companys.php" class="active">Dashboard</a>
                <a href="postjob.php">Post Job</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- CONTAINER -->
    <div class="container">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <h1>
                <i class="fas fa-chart-line"></i>
                Company Dashboard
            </h1>
            <div class="action-buttons">
                <?php if ($has_active_membership): ?>
                    <a href="postjob.php" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i> Post New Job
                    </a>
                <?php else: ?>
                    <a href="company_membership.php" class="btn btn-warning">
                        <i class="fas fa-credit-card"></i> Get Membership
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- PAYMENT STATUS -->
        <?php if (!$payment): ?>
            <!-- NO PAYMENT MADE YET -->
            <div class="payment-status-card inactive">
                <div class="status-header">
                    <h2><i class="fas fa-credit-card"></i> Membership Status</h2>
                    <span class="status-badge">
                        <i class="fas fa-times-circle"></i> No Active Membership
                    </span>
                </div>
                <div class="payment-message error">
                    <i class="fas fa-exclamation-circle"></i>
                    You don't have an active membership yet. To post jobs, you need to upgrade to a paid plan.
                </div>
                <div class="payment-details">
                    <div class="detail-item">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">Inactive</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Posted Jobs</div>
                        <div class="detail-value">0 / 0</div>
                    </div>
                </div>
                <a href="company_membership.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right"></i> Browse Membership Plans
                </a>
            </div>

        <?php elseif ($payment['status'] == 'pending'): ?>
            <!-- PAYMENT PENDING (AWAITING APPROVAL) -->
            <div class="payment-status-card pending">
                <div class="status-header">
                    <h2><i class="fas fa-hourglass-half"></i> Payment Pending</h2>
                    <span class="status-badge">
                        <i class="fas fa-clock"></i> Awaiting Admin Approval
                    </span>
                </div>
                <div class="payment-message warning">
                    <i class="fas fa-info-circle"></i>
                    Your payment slip has been received. Our admin team will verify it within 24 hours. You'll receive an email once it's approved.
                </div>
                <div class="payment-details">
                    <div class="detail-item">
                        <div class="detail-label">Plan</div>
                        <div class="detail-value"><?php echo htmlspecialchars($payment['plan_type']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Amount</div>
                        <div class="detail-value">Rs. <?php echo number_format($payment['amount']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Payment Method</div>
                        <div class="detail-value"><?php echo ucfirst($payment['method']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Submitted On</div>
                        <div class="detail-value"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></div>
                    </div>
                </div>
                <div style="padding: 15px; background: #f0fdf4; border-radius: 6px; margin-top: 15px;">
                    <p style="color: #15803d; margin: 0; font-weight: 600;">
                        â ³ While you wait for approval, you can:
                    </p>
                    <ul style="margin-top: 10px; color: #15803d; margin-left: 20px;">
                        <li>Complete your company profile</li>
                        <li>Review job posting guidelines</li>
                        <li>Prepare job descriptions</li>
                    </ul>
                </div>
            </div>

        <?php elseif (in_array($payment['status'], ['verified', 'completed']) && strtotime($payment['expiry_date']) >= time()): ?>
            <!-- ACTIVE MEMBERSHIP -->
            <div class="payment-status-card active">
                <div class="status-header">
                    <h2><i class="fas fa-check-circle"></i> Membership Active</h2>
                    <span class="status-badge">
                        <i class="fas fa-check-circle"></i> Premium Member
                    </span>
                </div>
                <div class="payment-message">
                    <i class="fas fa-check-circle"></i>
                    âœ“ Your membership is active! You can now post jobs.
                </div>
                <div class="payment-details">
                    <div class="detail-item">
                        <div class="detail-label">Plan</div>
                        <div class="detail-value"><?php echo htmlspecialchars($payment['plan_type']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Jobs Posted</div>
                        <div class="detail-value"><?php echo $jobs_count; ?> / <?php echo $current_limit == 999 ? 'âˆž' : $current_limit; ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Valid Until</div>
                        <div class="detail-value"><?php echo date('M d, Y', strtotime($payment['expiry_date'])); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Days Remaining</div>
                        <div class="detail-value"><?php echo max(0, floor((strtotime($payment['expiry_date']) - time()) / (60 * 60 * 24))); ?></div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- MEMBERSHIP EXPIRED -->
            <div class="payment-status-card inactive">
                <div class="status-header">
                    <h2><i class="fas fa-times-circle"></i> Membership Expired</h2>
                    <span class="status-badge">
                        <i class="fas fa-times-circle"></i> Expired
                    </span>
                </div>
                <div class="payment-message error">
                    <i class="fas fa-exclamation-circle"></i>
                    Your membership has expired. To continue posting jobs, please renew your membership.
                </div>
                <div class="payment-details">
                    <div class="detail-item">
                        <div class="detail-label">Expired On</div>
                        <div class="detail-value"><?php echo date('M d, Y', strtotime($payment['expiry_date'])); ?></div>
                    </div>
                </div>
                <a href="company_membership.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right"></i> Renew Membership
                </a>
            </div>
        <?php endif; ?>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
                <div class="stat-number"><?php echo $jobs_count; ?></div>
                <div class="stat-label">Posted Jobs</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-number"><?php echo $apps['total'] ?? 0; ?></div>
                <div class="stat-label">Total Applications</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number"><?php echo $apps['selected'] ?? 0; ?></div>
                <div class="stat-label">Selected Candidates</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-number"><?php echo $apps['pending'] ?? 0; ?></div>
                <div class="stat-label">Pending Applications</div>
            </div>
        </div>

        <div class="panel" style="margin-bottom: 25px;">
            <h3><i class="fas fa-users"></i> Recent Applications</h3>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <th style="padding:10px; text-align:left;">Applicant Name</th>
                            <th style="padding:10px; text-align:left;">Applied Job</th>
                            <th style="padding:10px; text-align:left;">Matching Score</th>
                            <th style="padding:10px; text-align:left;">Skill Match</th>
                            <th style="padding:10px; text-align:left;">Qualification Match</th>
                            <th style="padding:10px; text-align:left;">Experience Match</th>
                            <th style="padding:10px; text-align:left;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications_list as $app_item): ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:10px;"><?php echo htmlspecialchars($app_item['full_name']); ?></td>
                            <td style="padding:10px;"><?php echo htmlspecialchars($app_item['job_title']); ?></td>
                            <td style="padding:10px;"><?php echo (int)$app_item['matching_score']; ?>%</td>
                            <td style="padding:10px;"><?php echo (int)$app_item['skills_match']; ?>%</td>
                            <td style="padding:10px;"><?php echo (int)$app_item['qualification_match']; ?>%</td>
                            <td style="padding:10px;"><?php echo (int)$app_item['experience_match']; ?>%</td>
                            <td style="padding:10px;"><?php echo htmlspecialchars($app_item['status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DASHBOARD GRID -->
        <div class="dashboard-grid">
            <!-- QUICK ACTIONS -->
            <div class="panel">
                <h3><i class="fas fa-lightning-bolt"></i> Quick Actions</h3>
                <div class="quick-links">
                    <?php if ($has_active_membership): ?>
                        <a href="postjob.php" class="quick-link">
                            <i class="fas fa-plus"></i> Post New Job
                        </a>
                        <a href="view_job_applicants.php" class="quick-link">
                            <i class="fas fa-users"></i> Manage Applications
                        </a>
                    <?php else: ?>
                        <a href="company_membership.php" class="quick-link" style="color: #f59e0b;">
                            <i class="fas fa-credit-card"></i> Upgrade Membership
                        </a>
                    <?php endif; ?>
                    <a href="messages.php" class="quick-link">
                        <i class="fas fa-envelope"></i> Messages
                    </a>
                </div>
            </div>

            <!-- MEMBERSHIP INFO -->
            <div class="panel">
                <h3><i class="fas fa-info-circle"></i> Your Plan</h3>
                <?php if ($payment && $has_active_membership): ?>
                    <div class="feature-list">
                        <li>
                            <i class="fas fa-check"></i>
                            <strong><?php echo htmlspecialchars($payment['plan_type']); ?> Plan</strong>
                        </li>
                        <li>
                            <i class="fas fa-briefcase"></i>
                            Up to <?php echo $current_limit == 999 ? 'Unlimited' : $current_limit; ?> Job Posts
                        </li>
                        <li>
                            <i class="fas fa-calendar-alt"></i>
                            Valid until <?php echo date('M d, Y', strtotime($payment['expiry_date'])); ?>
                        </li>
                        <li>
                            <i class="fas fa-headset"></i>
                            Priority Support
                        </li>
                        <li>
                            <i class="fas fa-chart-bar"></i>
                            Full Analytics Dashboard
                        </li>
                    </div>
                    <a href="company_membership.php" class="btn btn-secondary" style="margin-top: 15px; width: 100%; justify-content: center;">
                        Upgrade / Renew Plan
                    </a>
                <?php elseif ($payment && $payment['status'] == 'pending'): ?>
                    <div style="text-align: center; padding: 20px; color: #64748b;">
                        <i class="fas fa-hourglass-half" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                        <p>Your payment is awaiting approval.</p>
                        <p style="margin-top: 10px; font-size: 0.9rem;">Features will be available once approved.</p>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 20px; color: #64748b;">
                        <i class="fas fa-lock" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                        <p>No active membership</p>
                        <a href="company_membership.php" class="btn btn-primary" style="margin-top: 15px; justify-content: center;">
                            Get Started
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SUPPORT -->
            <div class="panel">
                <h3><i class="fas fa-life-ring"></i> Support</h3>
                <div class="feature-list">
                    <li>
                        <i class="fas fa-envelope"></i>
                        Email: <a href="mailto:support@jobportal.com" style="color: #2563eb; text-decoration: none;">support@jobportal.com</a>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        Phone: <strong>+94 11 234 5678</strong>
                    </li>
                    <li>
                        <i class="fas fa-comments"></i>
                        WhatsApp: <strong>+94 77 123 4567</strong>
                    </li>
                    <li style="padding: 15px 0; border-bottom: none;">
                        <i class="fas fa-info-circle" style="color: #2563eb;"></i>
                        <span style="color: #64748b; font-size: 0.9rem;">Response within 2-4 hours (Business hours)</span>
                    </li>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

