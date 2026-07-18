<?php
session_start();
require_once 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: Userlogin.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* COUNTS */
$applied = $conn->query("
SELECT COUNT(*) total
FROM applications
WHERE user_id='$user_id'
")->fetch_assoc()['total'];

$selected = $conn->query("
SELECT COUNT(*) total
FROM applications
WHERE user_id='$user_id'
AND status='Selected'
")->fetch_assoc()['total'];

$pending = $conn->query("
SELECT COUNT(*) total
FROM applications
WHERE user_id='$user_id'
AND status='Pending'
")->fetch_assoc()['total'];

$rejected = $conn->query("
SELECT COUNT(*) total
FROM applications
WHERE user_id='$user_id'
AND status='Rejected'
")->fetch_assoc()['total'];

/* USER */
$user = $conn->query("
SELECT *
FROM users
WHERE id='$user_id'
")->fetch_assoc();

$user_name = $user && isset($user['full_name']) ? $user['full_name'] : 'User';

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Job Seeker Dashboard</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    display:flex;
    background:#eef2f7;
}

/* SIDEBAR */

.sidebar{
    width:250px;
    height:100vh;
    background:#0b2d6b;
    color:white;
    padding:20px;
    position:fixed;
}

.logo{
    margin-bottom:40px;
    display:flex;
    align-items:center;
    gap:10px;
}

.logo-icon{
    color:#facc15;
}

.logo h2{
    margin:0;
    font-size:24px;
}

.menu a{
    display:flex;
    align-items:center;
    gap:12px;
    color:white;
    text-decoration:none;
    padding:14px;
    border-radius:12px;
    margin-bottom:12px;
    transition:0.3s;
}

.menu a:hover{
    background:#1d4ed8;
}

.menu .active{
    background:#2563eb;
}

/* MAIN */

.main{
    margin-left:250px;
    width:calc(100% - 250px);
    padding:25px;
}

.top{
    margin-bottom:25px;
}

.top h1{
    font-size:32px;
}

.top p{
    color:#666;
    margin-top:8px;
}

/* CARDS */

.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:25px;
}

.card{
    background:white;
    padding:25px;
    border-radius:18px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.card i{
    font-size:35px;
    margin-bottom:15px;
}

.card h3{
    margin-bottom:10px;
}

.card h1{
    font-size:38px;
}

.blue{
    color:#2563eb;
}

.green{
    color:#16a34a;
}

.red{
    color:#dc2626;
}

.orange{
    color:#f59e0b;
}

/* CONTENT */

.content{
    display:grid;
    grid: template columns 4fr 1fr; /*  2fr 1fr */
    gap:25px;
}

.table-box{
    width:100%;
    overflow-x:auto;
}

table{
    width:100%;
    min-width:950px;   /* කලින් 800px */
    border-collapse:collapse;
}
table th,
table td{
    padding:15px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

.status{
    padding:6px 14px;
    border-radius:20px;
    color:white;
    font-size:14px;
}

.pending{
    background:#f59e0b;
}

.selected{
    background:#16a34a;
}

.rejected{
    background:#dc2626;
}

/* NOTIFICATIONS */

.alert{
    background:#dcfce7;
    color:#166534;
    padding:12px 16px;
    border-radius:10px;
    margin-bottom:20px;
    border:1px solid #86efac;
}

.action-btn{
    display:inline-block;
    background:#2563eb;
    color:white;
    text-decoration:none;
    padding:10px 16px;
    border-radius:10px;
    margin-bottom:20px;
}

.action-btn:hover{
    background:#1d4ed8;
}

.notifications{
    background:white;
    border-radius:18px;
    padding:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.notifications h2{
    margin-bottom:20px;
}

.note{
    background:#f3f4f6;
    padding:15px;
    border-radius:12px;
    margin-bottom:15px;
}

.note h4{
    margin-bottom:8px;
}

.note p{
    color:#555;
}

/* RESPONSIVE */

@media(max-width:900px){

    .content{
        grid-template-columns:1fr;
    }

    .sidebar{
        width:200px;
    }

    .main{
        margin-left:200px;
    }

}
.download-btn{
    background:#2563eb;
    color:#fff;
    padding:8px 14px;
    border-radius:8px;
    text-decoration:none;
    font-size:14px;
    transition:.3s;
}

.download-btn:hover{
    background:#1d4ed8;
}
</style>
</head>
<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-briefcase fa-3x logo-icon"></i>
        <h2>JobNest</h2>
    </div>
<div style="margin-top:20px;text-align:center;">
    <h3><?php echo htmlspecialchars($user_name); ?></h3>
</div>
    <div class="menu">
        <a href="home.php"><i class="fa-solid fa-file"></i> Home</a>
        <a href="#"class="active"><i class="fa-solid fa-file"></i> Applicants</a>
        <a href="home.php"><i class="fa-solid fa-paper-plane"></i> Apply Job</a>
        <a href="applicantmessagr.php"><i class="fa-solid fa-message"></i> Messages</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

</div>

<!-- MAIN -->

<div class="main">

    <?php if(!empty($success_message)){ ?>
    <div class="alert"><?php echo htmlspecialchars($success_message); ?></div>
    <?php } ?>

    <div class="top">
        <h1>Welcome Back!</h1>
        <p>Track your job applications and interview updates.</p>
    </div>

    <!-- CARDS -->

    <div class="cards">

    <div class="card">
        <i class="fa-solid fa-file blue"></i>
        <h3>Applied Jobs</h3>
        <h1><?php echo $applied; ?></h1>
    </div>

    <div class="card">
        <i class="fa-solid fa-circle-check green"></i>
        <h3>Selected Jobs</h3>
        <h1><?php echo $selected; ?></h1>
    </div>

    <div class="card">
        <i class="fa-solid fa-circle-xmark red"></i>
        <h3>Rejected Jobs</h3>
        <h1><?php echo $rejected; ?></h1>
    </div>

    <div class="card">
        <i class="fa-solid fa-clock orange"></i>
        <h3>Pending Jobs</h3>
        <h1><?php echo $pending; ?></h1>
    </div>

</div>

    <!-- CONTENT -->

    <div class="content">

        <!-- TABLE -->

        <div class="table-box">

            <h2>Applied Jobs Overview</h2>

<table>

<tr>
    <th>Job Title</th>
    <th>Company</th>
    <th>Status</th>
    <th>Matching Score</th>
    <th>Report</th>
</tr>
<?php

$sql = "
SELECT applications.id AS application_id,
       jobs.job_title,
       jobs.compay_name AS company_name,
       applications.status,
       applications.matching_score,
       applications.report
FROM applications
JOIN jobs
ON applications.job_id = jobs.id
WHERE applications.user_id='$user_id'
ORDER BY applications.applied_at DESC
";

$result = $conn->query($sql);

if(!$result){
    die("SQL Error: " . $conn->error);
}

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){

    // ✅ ADD THIS HERE
    $status = $row['status'];

    if($status == "Selected"){
        $statusClass = "selected";
        $statusLabel = "Selected";
    }
    elseif($status == "Rejected"){
        $statusClass = "rejected";
        $statusLabel = "Rejected";
    }
    else{
        $statusClass = "pending";
        $statusLabel = "Pending";
    }
    ?>
<tr>

<td><?php echo htmlspecialchars($row['job_title']); ?></td>

<td><?php echo htmlspecialchars($row['company_name']); ?></td>

<td>
<span class="status <?php echo $statusClass; ?>">
<?php echo htmlspecialchars($statusLabel); ?>
</span>
</td>

<td><?php echo (int)$row['matching_score']; ?>%</td>

<td>
<a href="download_report.php?id=<?php echo $row['application_id']; ?>"
class="download-btn">
<i class="fa fa-download"></i> Download PDF
</a>
</td>

</tr>

<?php }
} else { ?>
<tr>
    <td colspan="4">No applications yet.</td>
</tr>
<?php } ?>

</table>

        <!-- NOTIFICATIONS -->

        <div class="notifications">

<h2>Notifications</h2>

<div class="note">
<h4>Applied Jobs</h4>
<p>You have applied for <?php echo $applied; ?> jobs.</p>
</div>

<div class="note">
<h4>Selected Jobs</h4>
<p>You have been selected for <?php echo $selected; ?> jobs.</p>
</div>

<div class="note">
<h4>Pending Reviews</h4>
<p><?php echo $pending; ?> applications are under review.</p>
</div>

</div>
        </div>

    </div>

</div>


</body>
</html>