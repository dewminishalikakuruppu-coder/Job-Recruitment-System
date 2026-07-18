<?php
session_start();
require_once 'db.php';
require 'fpdf.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['company_id'])) {
    die("Login Required");
}

function safeText($value) {
    return trim((string)$value);
}

function addSectionHeader($pdf, $title, $bgColor = [15, 23, 42]) {
    $pdf->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(190, 8, strtoupper($title), 1, 1, 'C', true);
    $pdf->SetTextColor(0, 0, 0);
}

function addSummaryCard($pdf, $label, $value, $bgColor) {
    $pdf->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(95, 10, $label, 1, 0, 'C', true);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(95, 10, $value, 1, 1, 'C', true);
    $pdf->SetTextColor(0, 0, 0);
}

function addLabelValueRows($pdf, $rows) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(245, 248, 252);
    foreach ($rows as $row) {
        $pdf->Cell(60, 7, safeText($row['label']), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(130, 7, safeText($row['value']), 1, 1, 'L');
        $pdf->SetFont('Arial', 'B', 8);
    }
}

function addDualColumnText($pdf, $leftLabel, $leftValue, $rightLabel, $rightValue) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(245, 248, 252);
    $pdf->Cell(95, 7, safeText($leftLabel), 1, 0, 'L', true);
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(95, 7, safeText($leftValue), 1, 1, 'L');
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(95, 7, safeText($rightLabel), 1, 0, 'L', true);
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(95, 7, safeText($rightValue), 1, 1, 'L');
}

$id = intval($_GET['id'] ?? 0);

$application_query = "
    SELECT a.*, j.job_title, j.job_category, j.location, j.deadline, j.compay_name, j.minimum_experience, j.minimum_qualification_id,
           c.company_name AS company_label,
           u.full_name AS applicant_name,
           u.email AS applicant_email
    FROM applications a
    LEFT JOIN jobs j ON j.id = a.job_id
    LEFT JOIN companies c ON c.id = a.company_id
    LEFT JOIN users u ON u.id = a.user_id
    WHERE a.id = $id
";

if (isset($_SESSION['user_id'])) {
    $application_query .= " AND a.user_id = " . intval($_SESSION['user_id']);
}

$application_result = $conn->query($application_query);
if (!$application_result || $application_result->num_rows === 0) {
    die("Invalid Report");
}

$app = $application_result->fetch_assoc();
$job_id = (int)($app['job_id'] ?? 0);
$status = strtoupper(trim((string)($app['status'] ?? 'Pending')));
$matching_score = (int)($app['matching_score'] ?? 0);

$job_requirements_result = $conn->query("SELECT jr.id, jr.requirement_type_id, jr.requirement_value, jr.comparison_operator, jr.is_required, rt.name, rt.key_name, rt.input_type, rt.is_file
FROM job_requirements jr
JOIN requirement_types rt ON rt.id = jr.requirement_type_id
WHERE jr.job_id = $job_id
ORDER BY jr.id");
$job_requirements = [];
while ($row = $job_requirements_result->fetch_assoc()) {
    $job_requirements[] = $row;
}

$job_skill_names = [];
$job_skill_result = $conn->query("SELECT s.name FROM job_skills js JOIN skills s ON s.id = js.skill_id WHERE js.job_id = $job_id ORDER BY s.name");
while ($skill_row = $job_skill_result->fetch_assoc()) {
    $job_skill_names[] = safeText($skill_row['name']);
}

$applicant_skill_names = [];
$applicant_skill_result = $conn->query("SELECT s.name FROM applicant_skills aps JOIN skills s ON s.id = aps.skill_id WHERE aps.user_id = " . (int)($app['user_id'] ?? 0) . " ORDER BY s.name");
while ($skill_row = $applicant_skill_result->fetch_assoc()) {
    $applicant_skill_names[] = safeText($skill_row['name']);
}

$applicant_qualification = null;
if (!empty($app['qualification_id'])) {
    $applicant_qualification_result = $conn->query("SELECT name, field_name, level_name, category FROM qualifications WHERE id = " . (int)$app['qualification_id']);
    if ($applicant_qualification_result) {
        $applicant_qualification = $applicant_qualification_result->fetch_assoc();
    }
}

$job_qualification = null;
if (!empty($app['minimum_qualification_id'])) {
    $job_qualification_result = $conn->query("SELECT name, field_name, level_name, category FROM qualifications WHERE id = " . (int)$app['minimum_qualification_id']);
    if ($job_qualification_result) {
        $job_qualification = $job_qualification_result->fetch_assoc();
    }
}

$additional_response_rows = [];
$additional_response_result = $conn->query("SELECT ar.id, ar.job_additional_requirement_id, ar.response_text, ar.file_path, jar.requirement_name
FROM application_additional_responses ar
JOIN job_additional_requirements jar ON jar.id = ar.job_additional_requirement_id
WHERE ar.application_id = $id
ORDER BY ar.id");
if ($additional_response_result) {
    while ($row = $additional_response_result->fetch_assoc()) {
        $additional_response_rows[] = $row;
    }
}

$stored_evaluation_result = $conn->query("SELECT requirement_name, required_value, applicant_value, result, score, remarks FROM application_evaluation WHERE application_id = $id ORDER BY id");
$stored_evaluations = [];
if ($stored_evaluation_result) {
    while ($row = $stored_evaluation_result->fetch_assoc()) {
        $stored_evaluations[] = $row;
    }
}

$evaluations = [];
foreach ($stored_evaluations as $row) {
    $evaluations[] = [
        'name' => safeText($row['requirement_name'] ?? 'Requirement'),
        'required' => safeText($row['required_value'] ?? 'Not specified'),
        'applicant' => safeText($row['applicant_value'] ?? 'Not provided'),
        'passed' => strtolower(trim((string)($row['result'] ?? ''))) === 'matched',
        'detail' => safeText($row['remarks'] ?? ''),
    ];
}

$matched_count = count(array_filter($evaluations, function ($evaluation) {
    return !empty($evaluation['passed']);
}));
$not_matched_count = count($evaluations) - $matched_count;

$matched_requirement_names = [];
$not_matched_requirement_names = [];
foreach ($evaluations as $evaluation) {
    if (!empty($evaluation['passed'])) {
        $matched_requirement_names[] = $evaluation['name'];
    } else {
        $not_matched_requirement_names[] = $evaluation['name'];
    }
}

$status_reason = '';
if ($status === 'SELECTED') {
    $status_reason = 'Applicant demonstrates strong alignment with the role and satisfied the key job benchmarks.';
} elseif ($status === 'PENDING') {
    $status_reason = 'Applicant shows partial alignment and should be reviewed manually before a final decision is made.';
} else {
    $status_reason = 'Applicant does not meet enough of the required criteria for this role to proceed.';
}

$summary_text = '';
if ($status === 'SELECTED') {
    $summary_text = 'The applicant was marked as Selected because the profile aligns well with the role in terms of qualification, skills, experience, and the recorded requirement match.';
} elseif ($status === 'PENDING') {
    $summary_text = 'The applicant was marked as Pending because the profile shows partial alignment with the role and requires further human review.';
} else {
    $summary_text = 'The applicant was marked as Rejected because the profile did not satisfy enough of the core requirements to be considered for this opportunity.';
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 12);
$pdf->AddPage();

$pdf->SetFillColor(13, 61, 117);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 18);
$pdf->Cell(190, 12, 'Applicant Evaluation Report', 1, 1, 'C', true);
$pdf->Ln(1);

$score_bg = [13, 61, 117];
$status_bg = [39, 174, 96];
if ($status === 'PENDING') {
    $status_bg = [245, 158, 11];
} elseif ($status === 'REJECTED') {
    $status_bg = [220, 38, 38];
}
addSummaryCard($pdf, 'Match Score', $matching_score . '%', $score_bg);
addSummaryCard($pdf, 'Final Status', $status, $status_bg);
$pdf->Ln(4);

addSectionHeader($pdf, 'Applicant Information', [15, 23, 42]);
addLabelValueRows($pdf, [
    ['label' => 'Applicant Name', 'value' => safeText($app['applicant_name'] ?? $app['full_name'] ?? 'N/A')],
    ['label' => 'Email', 'value' => safeText($app['email'] ?? $app['applicant_email'] ?? 'N/A')],
    ['label' => 'Phone', 'value' => safeText($app['phone'] ?? 'N/A')],
    ['label' => 'Address', 'value' => safeText($app['address'] ?? 'N/A')],
    ['label' => 'NIC', 'value' => safeText($app['nic'] ?? 'N/A')],
    ['label' => 'DOB', 'value' => safeText($app['dob'] ?? 'N/A')],
    ['label' => 'Gender', 'value' => safeText($app['gender'] ?? 'N/A')],
    ['label' => 'Qualification', 'value' => safeText($applicant_qualification['name'] ?? 'N/A') . (!empty($applicant_qualification['field_name']) || !empty($applicant_qualification['level_name']) ? ' (' . safeText(($applicant_qualification['field_name'] ?? '') . ' ' . ($applicant_qualification['level_name'] ?? '')) . ')' : '')],
    ['label' => 'Experience', 'value' => (int)($app['experience_years'] ?? 0) . ' years'],
]);
$pdf->Ln(3);

addSectionHeader($pdf, 'Job Information', [15, 23, 42]);
addLabelValueRows($pdf, [
    ['label' => 'Job Title', 'value' => safeText($app['job_title'] ?? 'N/A')],
    ['label' => 'Company', 'value' => safeText($app['company_label'] ?? $app['company_name'] ?? $app['compay_name'] ?? 'N/A')],
    ['label' => 'Category', 'value' => safeText($app['job_category'] ?? 'N/A')],
    ['label' => 'Location', 'value' => safeText($app['location'] ?? 'N/A')],
    ['label' => 'Deadline', 'value' => safeText($app['deadline'] ?? 'N/A')],
    ['label' => 'Minimum Experience', 'value' => (int)($app['minimum_experience'] ?? 0) . ' years'],
    ['label' => 'Minimum Qualification', 'value' => safeText($job_qualification['name'] ?? 'N/A') . (!empty($job_qualification['field_name']) || !empty($job_qualification['level_name']) ? ' (' . safeText(($job_qualification['field_name'] ?? '') . ' ' . ($job_qualification['level_name'] ?? '')) . ')' : '')],
]);
$pdf->Ln(3);

addSectionHeader($pdf, 'Qualification Comparison', [49, 101, 140]);
$required_qualification_label = safeText($job_qualification['name'] ?? 'N/A') . (!empty($job_qualification['field_name']) || !empty($job_qualification['level_name']) ? ' (' . safeText(($job_qualification['field_name'] ?? '') . ' ' . ($job_qualification['level_name'] ?? '')) . ')' : '');
$applicant_qualification_label = safeText($applicant_qualification['name'] ?? 'N/A') . (!empty($applicant_qualification['field_name']) || !empty($applicant_qualification['level_name']) ? ' (' . safeText(($applicant_qualification['field_name'] ?? '') . ' ' . ($applicant_qualification['level_name'] ?? '')) . ')' : '');
addDualColumnText($pdf, 'Required Qualification', $required_qualification_label, 'Applicant Qualification', $applicant_qualification_label);
$pdf->Ln(3);

addSectionHeader($pdf, 'Skills Comparison', [49, 101, 140]);
addDualColumnText($pdf, 'Required Skills', !empty($job_skill_names) ? implode(', ', $job_skill_names) : 'No specific skills required', 'Applicant Skills', !empty($applicant_skill_names) ? implode(', ', $applicant_skill_names) : 'No skills recorded');
$pdf->Ln(3);

addSectionHeader($pdf, 'Experience Comparison', [49, 101, 140]);
addDualColumnText($pdf, 'Minimum Experience', (int)($app['minimum_experience'] ?? 0) . ' years', 'Applicant Experience', (int)($app['experience_years'] ?? 0) . ' years');
$pdf->Ln(3);

addSectionHeader($pdf, 'Additional Requirements Comparison', [49, 101, 140]);
if (!empty($additional_response_rows)) {
    foreach ($additional_response_rows as $row) {
        addDualColumnText($pdf, safeText($row['requirement_name'] ?? 'Additional Requirement'), safeText($row['response_text'] ?? ($row['file_path'] ?? 'File Attached')), ' ', ' ');
    }
} else {
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(190, 8, 'No additional requirement responses were recorded for this application.', 1, 1, 'L');
}
$pdf->Ln(3);

addSectionHeader($pdf, 'Requirements Matched', [22, 163, 74]);
$pdf->SetFont('Arial', '', 8);
if (!empty($matched_requirement_names)) {
    foreach ($matched_requirement_names as $name) {
        $pdf->Cell(190, 6, '- ' . $name, 0, 1, 'L');
    }
} else {
    $pdf->Cell(190, 6, '- No matched requirements found.', 0, 1, 'L');
}
$pdf->Ln(2);

addSectionHeader($pdf, 'Requirements Not Matched', [220, 38, 38]);
$pdf->SetFont('Arial', '', 8);
if (!empty($not_matched_requirement_names)) {
    foreach ($not_matched_requirement_names as $name) {
        $pdf->Cell(190, 6, '- ' . $name, 0, 1, 'L');
    }
} else {
    $pdf->Cell(190, 6, '- No unmet requirements found.', 0, 1, 'L');
}
$pdf->Ln(3);

addSectionHeader($pdf, 'Detailed Summary', [15, 23, 42]);
$pdf->SetFont('Arial', '', 8);
$pdf->MultiCell(190, 6, $summary_text . ' ' . $status_reason, 0, 'L');
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(190, 6, 'Requirement Evaluation Details', 0, 1, 'L');
$pdf->SetFont('Arial', '', 8);
foreach ($evaluations as $evaluation) {
    $result_marker = !empty($evaluation['passed']) ? 'MATCHED' : 'NOT MATCHED';
    $pdf->Cell(70, 6, safeText($evaluation['name']), 1, 0, 'L');
    $pdf->Cell(40, 6, safeText($evaluation['required']), 1, 0, 'L');
    $pdf->Cell(40, 6, safeText($evaluation['applicant']), 1, 0, 'L');
    $pdf->Cell(40, 6, $result_marker, 1, 1, 'L');
}

$pdf->Output('D', 'Application_Report.pdf');
?>