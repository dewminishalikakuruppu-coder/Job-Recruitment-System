<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['company_id'])) {
    header('Location: company_login.php');
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$selected_application_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;

$apps_result = $conn->query("SELECT a.id, a.full_name, a.job_title, a.matching_score, a.status, a.report FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.company_id = $company_id ORDER BY a.matching_score DESC, a.id DESC");
$apps = [];
while ($row = $apps_result->fetch_assoc()) {
    $apps[] = $row;
}

$evaluation_rows = [];
if ($selected_application_id > 0) {
    $evaluation_result = $conn->query("SELECT requirement_name, requirement_type, required_value, applicant_value, comparison_operator, result, score, remarks FROM application_evaluation WHERE application_id = $selected_application_id ORDER BY id");
    while ($row = $evaluation_result->fetch_assoc()) {
        $evaluation_rows[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matching Engine Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container py-4">
    <h2 class="mb-4">Applicant Ranking</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                <th>Applicant</th>
                <th>Job</th>
                <th>Score</th>
                <th>Status</th>
                <th>Total Requirements</th>
                <th>Matched</th>
                <th>Not Matched</th>
                <th>Evaluation</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($apps as $index => $app): ?>
            <?php
                $total_requirements = 0;
                $matched_requirements = 0;
                $not_matched_requirements = 0;
                $summary_result = $conn->query("SELECT COUNT(*) AS total_count, SUM(CASE WHEN result = 'Matched' THEN 1 ELSE 0 END) AS matched_count, SUM(CASE WHEN result = 'Not Matched' THEN 1 ELSE 0 END) AS not_matched_count FROM application_evaluation WHERE application_id = " . (int)$app['id']);
                if ($summary_result && $summary_result->num_rows > 0) {
                    $summary = $summary_result->fetch_assoc();
                    $total_requirements = (int)($summary['total_count'] ?? 0);
                    $matched_requirements = (int)($summary['matched_count'] ?? 0);
                    $not_matched_requirements = (int)($summary['not_matched_count'] ?? 0);
                }
            ?>
            <tr>
                <td><?php echo $index + 1; ?></td>
                <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                <td><?php echo (int)$app['matching_score']; ?>%</td>
                <td><?php echo htmlspecialchars($app['status']); ?></td>
                <td><?php echo $total_requirements; ?></td>
                <td><?php echo $matched_requirements; ?></td>
                <td><?php echo $not_matched_requirements; ?></td>
                <td>
                    <a href="dynamic_matching_engine.php?view=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-primary">View Evaluation</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (!empty($evaluation_rows)): ?>
    <div class="card mt-4">
        <div class="card-header">Requirement Comparison Results</div>
        <div class="card-body">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Requirement</th>
                        <th>Required Value</th>
                        <th>Applicant Value</th>
                        <th>Operator</th>
                        <th>Result</th>
                        <th>Score</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($evaluation_rows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['requirement_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['required_value']); ?></td>
                        <td><?php echo htmlspecialchars($row['applicant_value']); ?></td>
                        <td><?php echo htmlspecialchars($row['comparison_operator']); ?></td>
                        <td><?php echo htmlspecialchars($row['result']); ?></td>
                        <td><?php echo (int)$row['score']; ?></td>
                        <td><?php echo htmlspecialchars($row['remarks']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
