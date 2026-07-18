<?php
session_start();
require_once 'db.php';

$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : 'Company';

$totalVacancies = 0;
$totalApplications = 0;
$selectedCandidates = 0;
$rejectedCandidates = 0;
$pendingApplications = 0;
$jobActivity = [];
$chartLabels = [];
$chartApplications = [];
$chartSelected = [];

if ($conn && !empty($companyName)) {
    $companyNameSafe = $conn->real_escape_string($companyName);

    $totalVacanciesResult = $conn->query("SELECT COALESCE(SUM(CAST(vacancies AS UNSIGNED)), 0) AS total FROM jobs WHERE compay_name = '$companyNameSafe'");
    $totalVacancies = $totalVacanciesResult ? (int)$totalVacanciesResult->fetch_assoc()['total'] : 0;

    $totalApplicationsResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe'");
    $totalApplications = $totalApplicationsResult ? (int)$totalApplicationsResult->fetch_assoc()['total'] : 0;

    $selectedCandidatesResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe' AND a.status = 'Selected'");
    $selectedCandidates = $selectedCandidatesResult ? (int)$selectedCandidatesResult->fetch_assoc()['total'] : 0;

    $rejectedCandidatesResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe' AND a.status = 'Rejected'");
    $rejectedCandidates = $rejectedCandidatesResult ? (int)$rejectedCandidatesResult->fetch_assoc()['total'] : 0;

    $pendingApplicationsResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe' AND a.status = 'Pending'");
    $pendingApplications = $pendingApplicationsResult ? (int)$pendingApplicationsResult->fetch_assoc()['total'] : 0;

    $activityResult = $conn->query("SELECT j.job_title, COUNT(a.id) AS total_applications, SUM(CASE WHEN a.status = 'Selected' THEN 1 ELSE 0 END) AS selected_count, SUM(CASE WHEN a.status = 'Pending' THEN 1 ELSE 0 END) AS pending_count FROM jobs j LEFT JOIN applications a ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe' GROUP BY j.id ORDER BY total_applications DESC, j.job_title ASC LIMIT 5");
    $jobActivity = $activityResult ? $activityResult->fetch_all(MYSQLI_ASSOC) : [];

    foreach ($jobActivity as $row) {
        $chartLabels[] = $row['job_title'];
        $chartApplications[] = (int)$row['total_applications'];
        $chartSelected[] = (int)$row['selected_count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analytics Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
    body{display:flex;background:#f4f7fb;color:#0f172a}
    .sidebar{width:250px;height:100vh;background:linear-gradient(180deg,#0f2b5b,#0b1f3f);color:#fff;padding:24px;position:fixed}
    .logo{display:flex;flex-direction:column;align-items:center;text-align:center;margin-bottom:30px}
    .brand-icon{width:54px;height:54px;border-radius:16px;background:#fff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;margin-bottom:10px}
    .logo h2{font-size:24px;margin-bottom:4px}
    .logo p{font-size:13px;color:#cbd5e1}
    .menu{display:flex;flex-direction:column;gap:8px;margin-top:20px}
    .menu a{display:flex;align-items:center;gap:12px;color:#e2e8f0;text-decoration:none;padding:12px 14px;border-radius:12px;transition:0.3s}
    .menu a:hover,.menu a.active{background:rgba(255,255,255,0.15)}
    .main{margin-left:250px;width:calc(100% - 250px);padding:24px}
    .top{margin-bottom:24px;padding:20px 24px;background:white;border-radius:20px;box-shadow:0 12px 30px rgba(15,23,42,.06)}
    .top h1{font-size:28px;margin-bottom:6px}
    .top p{color:#64748b}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:20px}
    .card{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06)}
    .card i{font-size:30px;margin-bottom:12px}
    .card h3{color:#64748b;margin-bottom:8px}
    .card h1{font-size:30px;color:#0f172a}
    .blue{color:#2563eb}.green{color:#16a34a}.orange{color:#f59e0b}.red{color:#dc2626}
    .charts{display:grid;grid-template-columns:1fr 1fr;gap:20px}.chart-box{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06)}.chart-box h2{margin-bottom:16px}
    .table-box{background:white;padding:20px;border-radius:18px;margin-top:20px;box-shadow:0 10px 25px rgba(15,23,42,.06)}
    table{width:100%;border-collapse:collapse}th,td{padding:12px 10px;border-bottom:1px solid #e2e8f0;text-align:left}th{background:#f8fafc;color:#64748b;font-size:13px;text-transform:uppercase;letter-spacing:.08em}
    @media(max-width:900px){.sidebar{width:220px}.main{margin-left:220px;width:calc(100% - 220px)}.charts{grid-template-columns:1fr}}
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
        <a href="manage_applications.php"><i class="fa-solid fa-file-lines"></i> Applications</a>
        <a href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
        <a href="analtis.php" class="active"><i class="fa-solid fa-chart-line"></i> Analytics</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>
<div class="main">
    <div class="top">
        <h1>Analytics Dashboard</h1>
        <p>Monitor hiring trends and application performance for <?php echo htmlspecialchars($companyName); ?>.</p>
    </div>
    <div class="stats-grid">
        <div class="card"><i class="fa-solid fa-briefcase blue"></i><h3>Total Vacancies</h3><h1><?php echo (int)$totalVacancies; ?></h1></div>
        <div class="card"><i class="fa-solid fa-users green"></i><h3>Total Applications</h3><h1><?php echo (int)$totalApplications; ?></h1></div>
        <div class="card"><i class="fa-solid fa-user-check orange"></i><h3>Selected Candidates</h3><h1><?php echo (int)$selectedCandidates; ?></h1></div>
        <div class="card"><i class="fa-solid fa-user-xmark red"></i><h3>Rejected Candidates</h3><h1><?php echo (int)$rejectedCandidates; ?></h1></div>
    </div>
    <div class="charts">
        <div class="chart-box"><h2>Application Overview</h2><canvas id="barChart"></canvas></div>
        <div class="chart-box"><h2>Hiring Ratio</h2><canvas id="pieChart"></canvas></div>
    </div>
    <div class="table-box">
        <h2 style="margin-bottom:16px;">Recent Activity</h2>
        <table>
            <tr><th>Role</th><th>Applications</th><th>Selected</th><th>Pending</th></tr>
            <?php if(!empty($jobActivity)){ foreach($jobActivity as $row){ ?>
            <tr>
                <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                <td><?php echo (int)$row['total_applications']; ?></td>
                <td><?php echo (int)$row['selected_count']; ?></td>
                <td><?php echo (int)$row['pending_count']; ?></td>
            </tr>
            <?php } } else { ?>
            <tr><td colspan="4">No job activity found yet.</td></tr>
            <?php } ?>
        </table>
    </div>
</div>
<script>
const labels = <?php echo json_encode($chartLabels); ?>;
const applicationData = <?php echo json_encode($chartApplications); ?>;
const selectedData = <?php echo json_encode($chartSelected); ?>;

new Chart(document.getElementById('barChart'),{
    type:'bar',
    data:{
        labels: labels.length ? labels : ['No Data'],
        datasets:[
            {label:'Applications', data: applicationData.length ? applicationData : [0], backgroundColor:'#2563eb'},
            {label:'Selected', data: selectedData.length ? selectedData : [0], backgroundColor:'#16a34a'}
        ]
    },
    options:{responsive:true}
});

new Chart(document.getElementById('pieChart'),{type:'pie',data:{labels:['Selected','Rejected','Pending'],datasets:[{data:[<?php echo (int)$selectedCandidates; ?>,<?php echo (int)$rejectedCandidates; ?>,<?php echo (int)$pendingApplications; ?>],backgroundColor:['#16a34a','#dc2626','#f59e0b']}]},options:{responsive:true}});
</script>
</body>
</html>