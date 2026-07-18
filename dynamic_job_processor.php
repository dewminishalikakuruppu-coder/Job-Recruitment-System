<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['company_id'])) {
    header('Location: company_login.php');
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$company_name = trim($_SESSION['company_name'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: postjob.php');
    exit();
}

$job_title = trim($_POST['job_title'] ?? '');
$job_category = trim($_POST['job_category'] ?? '');
$location = trim($_POST['location'] ?? '');
$job_type = trim($_POST['job_type'] ?? '');
$salary = trim($_POST['salary'] ?? '');
$deadline = trim($_POST['deadline'] ?? '');
$experience = trim($_POST['experience'] ?? '');
$minimum_experience = (int)($_POST['minimum_experience'] ?? 0);
$vacancies = (int)($_POST['vacancies'] ?? 1);
$description = trim($_POST['description'] ?? '');
$requirements = trim($_POST['requirements'] ?? '');
$qualification_id = isset($_POST['minimum_qualification_id']) ? (int)$_POST['minimum_qualification_id'] : null;
$preferred_grade = trim($_POST['preferred_qualification_grade'] ?? '');
$skills_list_json = $_POST['skills_list'] ?? '';
$selected_requirements = $_POST['requirements_list'] ?? [];
$requirement_values = $_POST['requirement_value'] ?? [];

// Only job_title and job_type are truly required — rest can be filled later
if ($job_title === '' || $job_type === '') {
    $_SESSION['error_message'] = 'Please fill in at least the Job Title and Job Type.';
    header('Location: postjob.php');
    exit();
}

// Truncate company name safely to prevent DB overflow (column is varchar(255) now)
$company_name = mb_substr($company_name, 0, 255);

$stmt = $conn->prepare("INSERT INTO jobs (company_id, compay_name, job_title, job_category, location, job_type, salary, deadline, experience, minimum_experience, vacancies, description, requirements, minimum_qualification_id, preferred_qualification_grade) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('issssssssisssis', $company_id, $company_name, $job_title, $job_category, $location, $job_type, $salary, $deadline, $experience, $minimum_experience, $vacancies, $description, $requirements, $qualification_id, $preferred_grade);

if (!$stmt->execute()) {
    $_SESSION['error_message'] = 'Unable to create the job post.';
    header('Location: postjob.php');
    exit();
}

$job_id = $stmt->insert_id;

$skills_list = json_decode($skills_list_json, true);
if (is_array($skills_list)) {
    foreach ($skills_list as $skill_name) {
        $skill_name = trim((string)$skill_name);
        if ($skill_name === '') continue;
        
        $safe_name = $conn->real_escape_string($skill_name);
        $check_skill = $conn->query("SELECT id FROM skills WHERE LOWER(name) = LOWER('$safe_name')");
        if ($check_skill && $check_skill->num_rows > 0) {
            $skill_id = (int)$check_skill->fetch_assoc()['id'];
        } else {
            $conn->query("INSERT INTO skills (name) VALUES ('$safe_name')");
            $skill_id = $conn->insert_id;
        }
        
        if ($skill_id > 0) {
            $conn->query("INSERT IGNORE INTO job_skills (job_id, skill_id) VALUES ($job_id, $skill_id)");
        }
    }
}

if (!empty($selected_requirements)) {
    $req_ids = array_map('intval', $selected_requirements);
    $req_ids = array_unique($req_ids);
    foreach ($req_ids as $req_id) {
        $required_value = trim((string)($requirement_values[$req_id] ?? ''));
        $conn->query("INSERT INTO job_requirements (job_id, requirement_type_id, requirement_value, comparison_operator, is_required) VALUES ($job_id, $req_id, '" . $conn->real_escape_string($required_value) . "', '=', 1)");
    }
}

// Save additional requirements selected by company
$additional_requirements = $_POST['additional_requirements'] ?? [];
$additional_requirements = array_map('trim', (array)$additional_requirements);
$is_other_selected = false;
foreach ($additional_requirements as $key => $req_name) {
    if (strcasecmp($req_name, 'Any Other Requirement') === 0) {
        $is_other_selected = true;
        unset($additional_requirements[$key]);
    }
}
$additional_requirements = array_filter($additional_requirements, function($v){ return $v !== ''; });
$other_text = trim($_POST['additional_other_text'] ?? '');
if ($other_text !== '') {
    $additional_requirements[] = $other_text;
} elseif ($is_other_selected) {
    $additional_requirements[] = 'Any Other Requirement';
}
if (!empty($additional_requirements)) {
    foreach ($additional_requirements as $req_name) {
        $safe = $conn->real_escape_string($req_name);
        $conn->query("INSERT INTO job_additional_requirements (job_id, requirement_name) VALUES ($job_id, '$safe')");
    }
}

// --- Job Notification to all users ---
$all_users = $conn->query("SELECT email, full_name FROM users WHERE email IS NOT NULL AND TRIM(email) != ''");
if ($all_users && $all_users->num_rows > 0) {
    $jobUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/job_details.php?id=' . $job_id;
    
    $subject = "New Job Opportunity: " . $job_title . " at " . $company_name;
    
    while ($user = $all_users->fetch_assoc()) {
        $to_email = $user['email'];
        $user_name = $user['full_name'] ? $user['full_name'] : 'Job Seeker';
        
        $email_html = '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px; }
                .header { background-color: #007bff; color: white; padding: 15px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 20px; }
                .job-details { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .btn { display: inline-block; background-color: #28a745; color: white !important; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 15px; }
                .footer { text-align: center; font-size: 12px; color: #777; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2 style="margin: 0; color: white;">New Job Posting!</h2>
                </div>
                <div class="content">
                    <p>Hello ' . htmlspecialchars($user_name) . ',</p>
                    <p>A new job opportunity that might interest you has just been posted on our Job Portal.</p>
                    
                    <div class="job-details">
                        <h3 style="margin-top: 0;">' . htmlspecialchars($job_title) . '</h3>
                        <p><strong>Company:</strong> ' . htmlspecialchars($company_name) . '</p>
                        <p><strong>Location:</strong> ' . htmlspecialchars($location) . '</p>
                        <p><strong>Job Type:</strong> ' . htmlspecialchars($job_type) . '</p>
                    </div>
                    
                    <div style="text-align: center;">
                        <a href="' . htmlspecialchars($jobUrl) . '" class="btn">View Job & Apply Now</a>
                    </div>
                </div>
                <div class="footer">
                    <p>Thank you for using our Job Portal.</p>
                </div>
            </div>
        </body>
        </html>';
        
        sendPortalMail($to_email, $subject, $email_html, '', true);
    }
}
// -------------------------------------

$_SESSION['success_message'] = 'Job "' . htmlspecialchars($job_title) . '" posted successfully!';
header('Location: home.php');
exit();
