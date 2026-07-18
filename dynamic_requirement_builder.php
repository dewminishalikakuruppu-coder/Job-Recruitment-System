<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['company_id'])) {
    header('Location: company_login.php');
    exit();
}

$company_id = (int)$_SESSION['company_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_id = (int)($_POST['job_id'] ?? 0);
    $requirement_type_ids = $_POST['requirement_type_id'] ?? [];
    $values = $_POST['requirement_value'] ?? [];
    $operators = $_POST['comparison_operator'] ?? [];
    $required = $_POST['is_required'] ?? [];

    foreach ($requirement_type_ids as $index => $type_id) {
        $type_id = (int)$type_id;
        if ($type_id <= 0) {
            continue;
        }
        $value = $conn->real_escape_string(trim($values[$index] ?? ''));
        $operator = $conn->real_escape_string(trim($operators[$index] ?? '='));
        $is_required = isset($required[$index]) ? 1 : 0;
        $conn->query("INSERT INTO job_requirements (job_id, requirement_type_id, requirement_value, comparison_operator, is_required) VALUES ($job_id, $type_id, '$value', '$operator', $is_required)");
    }

    header('Location: postjob.php?step=done');
    exit();
}

$jobs = [];
$result = $conn->query("SELECT id, job_title FROM jobs WHERE company_id = $company_id ORDER BY id DESC");
while ($row = $result->fetch_assoc()) {
    $jobs[] = $row;
}

$requirement_types = [];
$rt_result = $conn->query("SELECT id, name, key_name, input_type FROM requirement_types ORDER BY name");
while ($row = $rt_result->fetch_assoc()) {
    $requirement_types[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Requirement Builder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container py-4">
    <h2 class="mb-3">Dynamic Requirement Builder</h2>
    <p class="text-muted">Add as many requirement types as needed for any job without editing code.</p>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Select Job</label>
            <select name="job_id" class="form-select" required>
                <option value="">Choose a job</option>
                <?php foreach ($jobs as $job): ?>
                <option value="<?php echo (int)$job['id']; ?>"><?php echo htmlspecialchars($job['job_title']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="card p-3 mb-3">
            <div class="row g-3" id="requirementRows">
                <div class="col-md-4">
                    <label class="form-label">Requirement Type</label>
                    <select name="requirement_type_id[]" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($requirement_types as $type): ?>
                        <option value="<?php echo (int)$type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Value</label>
                    <input type="text" name="requirement_value[]" class="form-control" placeholder="e.g. PHP, 2, MBBS">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Operator</label>
                    <select name="comparison_operator[]" class="form-select">
                        <option value="=">=</option>
                        <option value=">">&gt;</option>
                        <option value="<">&lt;</option>
                        <option value=">=">&gt;=</option>
                        <option value="<="><=</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Required</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="is_required[]" checked value="1">
                        <label class="form-check-label">Yes</label>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-secondary mt-3" onclick="addRequirementRow()">Add Requirement</button>
        </div>
        <button class="btn btn-primary">Save Requirements</button>
    </form>
</div>
<script>
function addRequirementRow(){
    const container = document.getElementById('requirementRows');
    const row = document.createElement('div');
    row.className = 'row g-3 mt-2';
    row.innerHTML = `
        <div class="col-md-4">
            <select name="requirement_type_id[]" class="form-select" required>
                <option value="">Select</option>
                <?php foreach ($requirement_types as $type): ?>
                <option value="<?php echo (int)$type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="requirement_value[]" class="form-control" placeholder="e.g. PHP, 2, MBBS">
        </div>
        <div class="col-md-2">
            <select name="comparison_operator[]" class="form-select">
                <option value="=">=</option>
                <option value=">">&gt;</option>
                <option value="<">&lt;</option>
                <option value=">=">&gt;=</option>
                <option value="<="><=</option>
            </select>
        </div>
        <div class="col-md-2">
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="is_required[]" checked value="1">
                <label class="form-check-label">Yes</label>
            </div>
        </div>`;
    container.appendChild(row);
}
</script>
</body>
</html>
