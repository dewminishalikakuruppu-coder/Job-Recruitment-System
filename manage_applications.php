<?php
session_start();
require_once 'db.php';

if(!isset($_SESSION['company_id'])){
    header("Location: company_login.php");
    exit();
}


require_once 'includes/company_access_check.php';
$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : 'Company';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle status update (Accept/Reject/Delete)
if(isset($_POST['action']) && isset($_POST['app_id'])){
    $app_id = $conn->real_escape_string($_POST['app_id']);
    $action = $_POST['action'];
    if ($action === 'delete') {
        $delete_query = "DELETE FROM applications WHERE id='$app_id'";
        if($conn->query($delete_query)){
            $_SESSION['success'] = "Application deleted successfully!";
        }
    } else {
        $new_status = ($action === 'accept') ? 'Selected' : 'Rejected';
        $update_query = "UPDATE applications SET status='$new_status' WHERE id='$app_id'";
        if($conn->query($update_query)){
            $message = $new_status === 'Selected' ? "Application accepted successfully!" : "Application rejected successfully!";
            $_SESSION['success'] = $message;
        }
    }
    header("Location: manage_applications.php" . ($search !== '' ? '?search=' . urlencode($search) : ''));
    exit();
}

// Fetch all applications for company's jobs
$companyNameSafe = $conn->real_escape_string($companyName);
$applications = [];
$jobs_list = [];

$query = "
SELECT 
    a.id,
    a.user_id,
    a.job_id,
    a.status,
    a.applied_at as applied_date,
    j.job_title,
    j.compay_name,
    j.deadline as closing_date,
    u.full_name,
    u.email,
    u.phone
FROM applications a
JOIN jobs j ON a.job_id = j.id
JOIN users u ON a.user_id = u.id
WHERE j.compay_name = '$companyNameSafe'
";
if ($search !== '') {
    $search_safe = $conn->real_escape_string($search);
    $query .= " AND (LOWER(u.full_name) LIKE LOWER('%$search_safe%') OR LOWER(u.email) LIKE LOWER('%$search_safe%') OR LOWER(j.job_title) LIKE LOWER('%$search_safe%') OR LOWER(a.status) LIKE LOWER('%$search_safe%'))";
}
$query .= " ORDER BY (j.deadline < CURDATE()) DESC, a.applied_at DESC";

$result = $conn->query($query);
if($result){
    $applications = $result->fetch_all(MYSQLI_ASSOC);
}

// Get jobs list
$jobs_query = "SELECT id, job_title, deadline FROM jobs WHERE compay_name = '$companyNameSafe' ORDER BY (deadline < CURDATE()) DESC, id DESC";
$jobs_result = $conn->query($jobs_query);
if($jobs_result){
    $jobs_list = $jobs_result->fetch_all(MYSQLI_ASSOC);
}

$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
if(isset($_SESSION['success'])){
    unset($_SESSION['success']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Applications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
    body{display:flex;background:#f4f7fb;color:#0f172a}
    
    .sidebar{width:250px;height:100vh;background:linear-gradient(180deg,#0f2b5b,#0b1f3f);color:#fff;padding:24px;position:fixed;overflow-y:auto}
    .logo{display:flex;flex-direction:column;align-items:center;text-align:center;margin-bottom:30px}
    .brand-icon{width:54px;height:54px;border-radius:16px;background:#fff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;margin-bottom:10px}
    .logo h2{font-size:24px;margin-bottom:4px}
    .logo p{font-size:13px;color:#cbd5e1}
    .menu{display:flex;flex-direction:column;gap:8px;margin-top:20px}
    .menu a{display:flex;align-items:center;gap:12px;color:#e2e8f0;text-decoration:none;padding:12px 14px;border-radius:12px;transition:0.3s}
    .menu a:hover,.menu a.active{background:rgba(255,255,255,0.15);color:#fff}
    
    .main{margin-left:250px;width:calc(100% - 250px);padding:24px}
    .topbar{margin-bottom:24px;padding:20px 24px;background:white;border-radius:20px;box-shadow:0 12px 30px rgba(15,23,42,.06)}
    .topbar h1{font-size:28px;margin-bottom:6px}
    .topbar p{color:#64748b}
    
    .success-message{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:15px 20px;border-radius:12px;margin-bottom:20px}
    
    .table-container{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06);overflow-x:auto}
    .table-container h2{margin-bottom:16px;font-size:20px}
    
    .job-selector{margin-bottom:20px;display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:15px}
    .job-item{background:white;border:2px solid #e2e8f0;padding:16px;border-radius:12px;cursor:pointer;transition:all 0.3s;text-decoration:none;color:inherit}
    .job-item:hover{border-color:#2563eb;background:#f0f9ff;transform:translateY(-2px)}
    .job-item.active{border-color:#2563eb;background:#eff6ff}
    .job-item h3{color:#111827;margin-bottom:8px;font-weight:600}
    .job-count{display:inline-block;background:#2563eb;color:white;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600}
    .job-meta{color:#64748b;font-size:13px}
    
    .table-container h2{margin-bottom:16px;font-size:20px}
    
    table{width:100%;border-collapse:collapse}
    th{background:#f8fafc;color:#64748b;padding:14px 12px;text-align:left;font-size:13px;text-transform:uppercase;letter-spacing:.08em;border-bottom:2px solid #e2e8f0}
    td{padding:14px 12px;border-bottom:1px solid #e2e8f0}
    
    tr:hover{background:#f8fafc}
    
    .applicant-name{font-weight:600;color:#111827}
    .job-title{color:#2563eb;font-weight:600}
    
    .status{padding:6px 12px;border-radius:999px;font-size:12px;font-weight:600;display:inline-block}
    .status.pending{background:#fef3c7;color:#92400e}
    .status.selected{background:#d1fae5;color:#065f46}
    .status.rejected{background:#fee2e2;color:#991b1b}
    
    .actions{display:flex;gap:8px;flex-wrap:wrap}
    .btn{padding:8px 12px;border:none;border-radius:8px;cursor:pointer;font-size:12px;font-weight:600;transition:0.3s;text-decoration:none;display:inline-block}
    .btn-accept{background:#10b981;color:white}
    .btn-accept:hover{background:#059669;transform:translateY(-2px)}
    .btn-reject{background:#ef4444;color:white}
    .btn-reject:hover{background:#dc2626;transform:translateY(-2px)}
    .btn-view{background:#3b82f6;color:white}
    .btn-view:hover{background:#2563eb;transform:translateY(-2px)}
    
    .no-data{text-align:center;padding:40px;color:#64748b}
    
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px}
    .stat-card{background:white;padding:16px;border-radius:12px;box-shadow:0 4px 12px rgba(15,23,42,.06)}
    .stat-card h3{color:#64748b;font-size:13px;margin-bottom:8px}
    .stat-card .number{font-size:24px;font-weight:700;color:#0f172a}
    
    @media(max-width:900px){
        .sidebar{width:220px}
        .main{margin-left:220px;width:calc(100% - 220px)}
        .actions{flex-direction:column}
        .btn{width:100%}
    }
</style>
</head>
<body>

<div class="sidebar">
    <div class="logo">
        <div class="brand-icon">J</div>
        <h2>JobNest</h2>
        <p>Company Portal</p>
    </div>
    <div class="menu">
        <a href="companys.php"><i class="fa-solid fa-house"></i> Overview</a>
        <a href="postjob.php"><i class="fa-solid fa-paper-plane"></i> Post Job</a>
        <a href="manage_applications.php" class="active"><i class="fa-solid fa-file-lines"></i> Applications</a>
        <a href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
        <a href="analtis.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main">
    <div class="topbar">
        <h1>Manage Applications</h1>
        <p>Review and manage all applications for your job postings.</p>
    </div>
    
    <?php if($success_message): ?>
    <div class="success-message">
        <i class="fa-solid fa-check-circle"></i> <?php echo $success_message; ?>
    </div>
    <?php endif; ?>
    
    <div class="stats">
        <div class="stat-card">
            <h3>Total Applications</h3>
            <div class="number"><?php echo count($applications); ?></div>
        </div>
        <div class="stat-card">
            <h3>Pending</h3>
            <div class="number"><?php echo count(array_filter($applications, fn($a) => $a['status'] === 'Pending')); ?></div>
        </div>
        <div class="stat-card">
            <h3>Selected</h3>
            <div class="number"><?php echo count(array_filter($applications, fn($a) => $a['status'] === 'Selected')); ?></div>
        </div>
        <div class="stat-card">
            <h3>Rejected</h3>
            <div class="number"><?php echo count(array_filter($applications, fn($a) => $a['status'] === 'Rejected')); ?></div>
        </div>
    </div>
    
    <div class="table-container">
        <h2>All Applications</h2>
        
        <form method="GET" style="margin-bottom:20px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search applicant, email, job title or status" style="flex:1;min-width:220px;padding:12px;border-radius:10px;border:1px solid #d1d5db;">
            <button type="submit" class="btn btn-primary" style="padding:12px 18px;">Search</button>
            <?php if($search !== ''): ?>
            <a href="manage_applications.php" class="btn btn-secondary" style="padding:12px 18px;">Clear</a>
            <?php endif; ?>
        </form>
        
        <?php if(count($jobs_list) > 0): ?>
        <div class="job-selector">
            <h3 style="grid-column:1/-1;margin-bottom:10px;">Select a Job to View Applicants:</h3>
            <?php foreach($jobs_list as $job): 
                $job_app_count = count(array_filter($applications, fn($a) => $a['job_id'] == $job['id']));
                $is_expired = strtotime($job['deadline']) < time();
            ?>
            <a href="view_job_applicants.php?job_id=<?php echo $job['id']; ?>" class="job-item" <?php if($is_expired) echo 'style="border-color:#f87171;background:#fef2f2;"'; ?>>
                <h3><?php echo htmlspecialchars($job['job_title']); ?></h3>
                <p class="job-meta">
                    <span class="job-count"><?php echo $job_app_count; ?> Applicants</span>
                    <span style="margin-left: 10px; font-weight: 600; color: <?php echo $is_expired ? '#dc2626' : '#4b5563'; ?>;">
                        Closing: <?php echo date('d M Y', strtotime($job['deadline'])); ?>
                    </span>
                </p>
            </a>
            <?php endforeach; ?>
        </div>
        <hr style="margin:20px 0;border:none;border-top:1px solid #e2e8f0;">
        <?php endif; ?>
        <?php if(count($applications) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Job Title</th>
                    <th>Applied Date</th>
                    <th>Closing Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($applications as $app): ?>
                <tr>
                    <td class="applicant-name"><?php echo htmlspecialchars($app['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($app['email']); ?></td>
                    <td><?php echo htmlspecialchars($app['phone']); ?></td>
                    <td class="job-title"><?php echo htmlspecialchars($app['job_title']); ?></td>
                    <td><?php echo date('d M Y', strtotime($app['applied_date'])); ?></td>
                    <td><?php echo date('d M Y', strtotime($app['closing_date'])); ?></td>
                    <td>
                        <span class="status <?php echo strtolower($app['status']); ?>">
                            <?php echo htmlspecialchars($app['status']); ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="applicant_profile.php?id=<?php echo $app['id']; ?>&job=<?php echo $app['job_id']; ?>" class="btn btn-view">
                                <i class="fa-solid fa-eye"></i> View
                            </a>
                            <a href="edit_application.php?id=<?php echo $app['id']; ?>" class="btn btn-secondary">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </a>
                            <?php if($app['status'] === 'Pending'): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Accept this application?');">
                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="btn btn-accept">
                                    <i class="fa-solid fa-check"></i> Accept
                                </button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this application?');">
                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-reject">
                                    <i class="fa-solid fa-times"></i> Reject
                                </button>
                            </form>
                            <?php elseif($app['status'] === 'Selected'): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this application?');">
                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-reject">
                                    <i class="fa-solid fa-times"></i> Reject
                                </button>
                            </form>
                            <?php endif; ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this application permanently?');">
                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">
            <i class="fa-solid fa-inbox" style="font-size:48px;color:#cbd5e1;margin-bottom:10px;display:block;"></i>
            <p>No applications yet. Your applications will appear here.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
