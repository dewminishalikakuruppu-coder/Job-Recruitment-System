<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['company_id'])) {
    die("Login Required");
}

$id = intval($_GET['id'] ?? 0);
if ($id === 0) {
    header('Location: manage_applications.php');
    exit();
}

$application_query = "SELECT a.*, j.job_title, j.company_id AS job_company_id, j.compay_name AS company_name, u.full_name AS applicant_name, u.email AS applicant_email, u.phone AS applicant_phone, u.created_at AS user_created_at FROM applications a LEFT JOIN jobs j ON j.id = a.job_id LEFT JOIN users u ON u.id = a.user_id WHERE a.id = $id";
$application_result = $conn->query($application_query);
if (!$application_result || $application_result->num_rows === 0) {
    die("Application not found.");
}
$app = $application_result->fetch_assoc();

if (isset($_SESSION['company_id'])) {
    if ((int)$app['job_company_id'] !== (int)$_SESSION['company_id']) {
        header('Location: manage_applications.php');
        exit();
    }
} else {
    if ((int)$app['user_id'] !== (int)$_SESSION['user_id']) {
        die("Permission denied.");
    }
}

$report_link = "download_report.php?id={$app['id']}";
$back_link = isset($_SESSION['company_id']) ? 'manage_applications.php' : 'applicant.php';
$qualification_name = '';
if (!empty($app['qualification_id'])) {
    $qualification_row = $conn->query("SELECT name FROM qualifications WHERE id = " . (int)$app['qualification_id'])->fetch_assoc();
    if ($qualification_row) {
        $qualification_name = $qualification_row['name'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Applicant Profile</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
body{background:#f3f6ff;color:#102a43;}
.container{max-width:960px;margin:30px auto;padding:20px;background:#fff;border-radius:20px;box-shadow:0 18px 40px rgba(15,23,42,.08)}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.header h1{font-size:26px;color:#102a43}
.button-group a{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:10px;text-decoration:none;font-weight:700;transition:0.2s}
.btn-primary{background:#2563eb;color:#fff}
.btn-primary:hover{background:#1d4ed8}
.btn-secondary{background:#64748b;color:#fff}
.btn-secondary:hover{background:#475569}
.section{margin-top:24px}
.section h2{font-size:20px;margin-bottom:14px;color:#102a43}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.card{background:#f8fafc;border:1px solid #e2e8f0;padding:18px;border-radius:16px}
.card p{margin-bottom:10px;color:#334155}
.card p span{font-weight:700}
.badge{display:inline-block;padding:8px 14px;border-radius:999px;font-weight:700;font-size:13px}
.badge-pending{background:#fef3c7;color:#92400e}
.badge-selected{background:#d1fae5;color:#065f46}
.badge-rejected{background:#fee2e2;color:#991b1b}
@media(max-width:720px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>Applicant Profile</h1>
            <p style="color:#64748b;margin-top:5px;">Application for <?php echo htmlspecialchars($app['job_title']); ?></p>
        </div>
        <div class="button-group">
            <a href="<?php echo htmlspecialchars($back_link); ?>" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
            <a href="<?php echo htmlspecialchars($report_link); ?>" class="btn-primary" target="_blank"><i class="fa-solid fa-file-pdf"></i> Download Report</a>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <h2>Applicant Details</h2>
            <p><span>Name:</span> <?php echo htmlspecialchars($app['full_name'] ?: $app['applicant_name']); ?></p>
            <p><span>Email:</span> <?php echo htmlspecialchars($app['email'] ?: $app['applicant_email']); ?></p>
            <p><span>Phone:</span> <?php echo htmlspecialchars($app['phone'] ?: $app['applicant_phone']); ?></p>
            <p><span>Address:</span> <?php echo htmlspecialchars($app['address'] ?: 'Not provided'); ?></p>
            <p><span>Qualification:</span> <?php echo htmlspecialchars($qualification_name ?: 'Not set'); ?></p>
            <p><span>Experience:</span> <?php echo htmlspecialchars((int)$app['experience_years'] . ' years'); ?></p>
        </div>
        <div class="card">
            <h2>Application Info</h2>
            <p><span>Status:</span> <span class="badge badge-<?php echo strtolower($app['status']); ?>"><?php echo htmlspecialchars($app['status']); ?></span></p>
            <p><span>Applied:</span> <?php echo date('d M Y', strtotime($app['applied_at'])); ?></p>
            <p><span>Matching Score:</span> <?php echo htmlspecialchars((int)$app['matching_score']); ?>%</p>
            <p><span>Job Title:</span> <?php echo htmlspecialchars($app['job_title']); ?></p>
            <p><span>Company:</span> <?php echo htmlspecialchars($app['company_name']); ?></p>
            <?php if (!empty($app['cv_path'])): ?>
            <p><span>CV:</span> <a href="uploads/<?php echo rawurlencode($app['cv_path']); ?>" target="_blank" rel="noopener noreferrer">View / Download CV</a></p>
            <?php else: ?>
            <p><span>CV:</span> Not uploaded</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="section card" style="margin-top:24px;">
        <h2>Cover Letter</h2>
        <p><?php echo nl2br(htmlspecialchars($app['cover_letter'] ?: 'No cover letter provided.')); ?></p>
    </div>
</div>
</body>
</html>
