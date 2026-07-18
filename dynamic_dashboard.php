<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['company_id'])) {
    header('Location: company_login.php');
    exit();
}


require_once 'includes/company_access_check.php';
$company_id = (int)$_SESSION['company_id'];
$company_name = $_SESSION['company_name'] ?? '';

$apps_result = $conn->query("SELECT a.id, a.full_name, j.job_title, a.matching_score, a.skills_match, a.qualification_match, a.experience_match, a.status FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.company_id = $company_id ORDER BY a.id DESC");
$applications = [];
while ($row = $apps_result->fetch_assoc()) {
    $applications[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container py-4">
    <h2 class="mb-4">Company Dashboard</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Applicant Name</th>
                <th>Applied Job</th>
                <th>Matching Score</th>
                <th>Skill Match</th>
                <th>Qualification Match</th>
                <th>Experience Match</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applications as $application) { ?>
            <tr>
                <td><?php echo htmlspecialchars($application['full_name']); ?></td>
                <td><?php echo htmlspecialchars($application['job_title']); ?></td>
                <td><?php echo (int)$application['matching_score']; ?>%</td>
                <td><?php echo (int)$application['skills_match']; ?>%</td>
                <td><?php echo (int)$application['qualification_match']; ?>%</td>
                <td><?php echo (int)$application['experience_match']; ?>%</td>
                <td><?php echo htmlspecialchars($application['status']); ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
</body>
</html>

