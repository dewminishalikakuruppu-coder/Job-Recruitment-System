<?php
session_start();
require_once 'db.php';
require_once 'includes/validation.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: Userlogin.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: home.php');
    exit();
}

function esc($conn, $value) {
    return $conn->real_escape_string(trim($value));
}

function compareRequirementValue($required_value, $applicant_value, $operator) {
    $required_value = trim((string)$required_value);
    $applicant_value = trim((string)$applicant_value);
    $operator = strtolower(trim((string)$operator));

    if ($operator === 'in') {
        $values = array_map('trim', explode(',', $required_value));
        return in_array($applicant_value, $values, true);
    }

    if ($operator === 'contains') {
        return strpos(strtolower($applicant_value), strtolower($required_value)) !== false;
    }

    if ($operator === 'between' && strpos($required_value, ',') !== false) {
        $parts = array_map('trim', explode(',', $required_value));
        if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $min = (float)$parts[0];
            $max = (float)$parts[1];
            $value = is_numeric($applicant_value) ? (float)$applicant_value : 0;
            return $value >= $min && $value <= $max;
        }
    }

    if (is_numeric($required_value) && is_numeric($applicant_value)) {
        $required_num = (float)$required_value;
        $applicant_num = (float)$applicant_value;
        switch ($operator) {
            case '>': return $applicant_num > $required_num;
            case '>=': return $applicant_num >= $required_num;
            case '<': return $applicant_num < $required_num;
            case '<=': return $applicant_num <= $required_num;
            case '!=':
            case '<>': return $applicant_num != $required_num;
            case '=':
            default: return $applicant_num == $required_num;
        }
    }

    switch ($operator) {
        case '!=':
        case '<>': return $applicant_value != $required_value;
        case '=':
        default: return strtolower($applicant_value) === strtolower($required_value);
    }
}

function getQualificationLevelValue($levelName) {
    $levelName = strtolower(trim($levelName));
    if (strpos($levelName, 'certificate') !== false || $levelName === 'o/l' || $levelName === 'a/l') {
        return 1;
    }
    if (strpos($levelName, 'diploma') !== false) {
        return 2;
    }
    if (strpos($levelName, 'degree') !== false || $levelName === 'degree' || $levelName === 'bachelor' || $levelName === 'bsc' || $levelName === 'bba' || $levelName === 'llb' || $levelName === 'mbbs') {
        return 3;
    }
    if (strpos($levelName, 'master') !== false || $levelName === 'mba') {
        return 4;
    }
    if (strpos($levelName, 'phd') !== false || $levelName === 'doctorate') {
        return 5;
    }
    if (strpos($levelName, 'professional') !== false || $levelName === 'acca' || $levelName === 'cima') {
        return 4;
    }
    return 1;
}

function normalizeQualificationText($value) {
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/[^a-z0-9\s]/', ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
}

function getQualificationFieldGroup($value) {
    $normalized = normalizeQualificationText($value);
    if ($normalized === '') {
        return '';
    }

    $fieldGroups = [
        'information technology' => ['information technology', 'it', 'ict', 'computer science', 'software engineering', 'computer systems', 'computer engineering', 'web development', 'network engineering'],
        'marketing' => ['marketing', 'digital marketing', 'sales marketing', 'brand management', 'advertising', 'business marketing'],
        'business management' => ['business management', 'business administration', 'management', 'administration', 'commerce'],
        'engineering' => ['engineering', 'civil engineering', 'mechanical engineering', 'electrical engineering', 'electronics engineering'],
        'finance' => ['finance', 'accounting', 'banking', 'economics', 'auditing'],
        'healthcare' => ['healthcare', 'nursing', 'medicine', 'pharmacy', 'health science', 'medical'],
        'education' => ['education', 'teaching', 'teacher education', 'education management'],
    ];

    foreach ($fieldGroups as $group => $aliases) {
        foreach ($aliases as $alias) {
            if ($normalized === $alias || strpos($normalized, $alias) !== false || strpos($alias, $normalized) !== false) {
                return $group;
            }
        }
    }

    return $normalized;
}

function compareQualificationFieldSimilarity($requiredField, $applicantField) {
    $requiredGroup = getQualificationFieldGroup($requiredField);
    $applicantGroup = getQualificationFieldGroup($applicantField);

    if ($requiredGroup !== '' && $applicantGroup !== '' && $requiredGroup === $applicantGroup) {
        return 1.0;
    }

    $requiredNormalized = normalizeQualificationText($requiredField);
    $applicantNormalized = normalizeQualificationText($applicantField);

    if ($requiredNormalized === '' || $applicantNormalized === '') {
        return 0.6;
    }

    if ($requiredNormalized === $applicantNormalized || strpos($requiredNormalized, $applicantNormalized) !== false || strpos($applicantNormalized, $requiredNormalized) !== false) {
        return 1.0;
    }

    $requiredTokens = array_filter(explode(' ', $requiredNormalized));
    $applicantTokens = array_filter(explode(' ', $applicantNormalized));
    $sharedTokens = array_intersect($requiredTokens, $applicantTokens);

    if (!empty($sharedTokens)) {
        return 0.75;
    }

    return 0.0;
}

function evaluateQualificationMatch($conn, $required_qual_value, $applicant_qual_id) {
    if (empty($applicant_qual_id) || $applicant_qual_id === 'NULL' || $applicant_qual_id === null) {
        return ['score' => 0, 'matched' => false, 'reason' => 'Applicant qualification is missing.'];
    }

    $applicant_qual = $conn->query("SELECT name, level_name, field_name, category FROM qualifications WHERE id = " . (int)$applicant_qual_id)->fetch_assoc();
    if (!$applicant_qual) {
        return ['score' => 0, 'matched' => false, 'reason' => 'Applicant qualification record could not be loaded.'];
    }

    $req_qual = null;
    if (is_numeric($required_qual_value)) {
        $req_qual = $conn->query("SELECT name, level_name, field_name, category FROM qualifications WHERE id = " . (int)$required_qual_value)->fetch_assoc();
    } else {
        $safe_val = $conn->real_escape_string(trim($required_qual_value));
        $req_qual = $conn->query("SELECT name, level_name, field_name, category FROM qualifications WHERE name = '$safe_val' LIMIT 1")->fetch_assoc();
        if (!$req_qual) {
            $req_level = 'Diploma';
            if (stripos($required_qual_value, 'degree') !== false || stripos($required_qual_value, 'bachelor') !== false) {
                $req_level = 'Degree';
            } elseif (stripos($required_qual_value, 'master') !== false || stripos($required_qual_value, 'mba') !== false) {
                $req_level = 'Master';
            } elseif (stripos($required_qual_value, 'certificate') !== false) {
                $req_level = 'Certificate';
            }
            $req_qual = ['name' => $required_qual_value, 'level_name' => $req_level, 'field_name' => '', 'category' => ''];
        }
    }

    if (!$req_qual) {
        return ['score' => 0, 'matched' => false, 'reason' => 'Required qualification record could not be loaded.'];
    }

    if (strtolower(trim($applicant_qual['name'])) === strtolower(trim($req_qual['name']))) {
        return ['score' => 100, 'matched' => true, 'reason' => 'Exact qualification match found.'];
    }

    $app_level_val = getQualificationLevelValue($applicant_qual['level_name']);
    $req_level_val = getQualificationLevelValue($req_qual['level_name']);

    $app_field = trim((string)($applicant_qual['field_name'] ?? $applicant_qual['category'] ?? ''));
    $req_field = trim((string)($req_qual['field_name'] ?? $req_qual['category'] ?? ''));
    $field_similarity = compareQualificationFieldSimilarity($req_field, $app_field);

    if ($app_level_val < $req_level_val) {
        return ['score' => 0, 'matched' => false, 'reason' => 'Applicant qualification level is lower than the required level.'];
    }

    if ($field_similarity >= 0.75) {
        return ['score' => 100, 'matched' => true, 'reason' => 'Qualification field and level are aligned.'];
    }

    if ($field_similarity >= 0.4) {
        return ['score' => 60, 'matched' => false, 'reason' => 'Applicant has a higher or equal qualification level, but the qualification field differs from the job requirement.'];
    }

    return ['score' => 40, 'matched' => false, 'reason' => 'Applicant qualification is not aligned with the required field.'];
}

$user_id = (int)$_SESSION['user_id'];
$job_id = (int)($_POST['job_id'] ?? 0);
$full_name = esc($conn, $_POST['full_name'] ?? '');
$email = esc($conn, $_POST['email'] ?? '');
$phone = esc($conn, $_POST['phone'] ?? '');
$address = esc($conn, $_POST['address'] ?? '');
$nic = esc($conn, $_POST['nic'] ?? '');
$dob = esc($conn, $_POST['dob'] ?? '');
$gender = esc($conn, $_POST['gender'] ?? '');
$qualification_id = isset($_POST['qualification_id']) && $_POST['qualification_id'] !== '' ? (int)$_POST['qualification_id'] : 'NULL';
if ($qualification_id === 0 || $qualification_id < 1) {
    $qualification_id = 'NULL';
}
$experience_years = (int)($_POST['experience_years'] ?? 0);
$qualification_grade = $conn->real_escape_string(trim($_POST['qualification_grade'] ?? ''));

// Server-side NIC and phone validation
if ($phone !== '' && !validate_srilanka_phone($phone)) {
    $_SESSION['error_message'] = 'Invalid phone number format. Use 0XXXXXXXXX.';
    header('Location: apply_job.php?id=' . $job_id);
    exit();
}
if ($nic !== '' && !validate_nic($nic)) {
    $_SESSION['error_message'] = 'Invalid NIC format.';
    header('Location: apply_job.php?id=' . $job_id);
    exit();
}
$cover_letter = esc($conn, $_POST['cover_letter'] ?? '');
$custom_answers = $conn->real_escape_string(json_encode($_POST['custom_answers'] ?? []));

$cv_path = '';
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
    $cvName = basename($_FILES['cv']['name']);
    $cv_path = time() . '_' . str_replace([' ', '/', '\\'], '_', $cvName);
    move_uploaded_file($_FILES['cv']['tmp_name'], $uploadDir . '/' . $cv_path);
}

$job_result = $conn->query("SELECT j.*, c.company_name FROM jobs j LEFT JOIN companies c ON c.id = j.company_id WHERE j.id = $job_id");
if (!$job_result || $job_result->num_rows === 0) {
    header('Location: home.php');
    exit();
}
$job = $job_result->fetch_assoc();
$job_title = esc($conn, $_POST['job_title'] ?? $job['job_title'] ?? '');

$selected_skill_ids = array_values(array_unique(array_map('intval', $_POST['skills'] ?? [])));
$selected_skill_names = [];
if (!empty($selected_skill_ids)) {
    $skill_ids_sql = implode(',', $selected_skill_ids);
    $skill_names_result = $conn->query("SELECT id, name FROM skills WHERE id IN ($skill_ids_sql)");
    while ($skill_row = $skill_names_result->fetch_assoc()) {
        $selected_skill_names[] = trim((string)$skill_row['name']);
    }
}
$job_skill_ids = [];
$job_skills_result = $conn->query("SELECT skill_id FROM job_skills WHERE job_id = $job_id");
while ($row = $job_skills_result->fetch_assoc()) {
    $job_skill_ids[] = (int)$row['skill_id'];
}

$requirement_results = [];
$matched_required_count = 0;
$required_requirement_count = 0;
$job_requirements_result = $conn->query("SELECT jr.id, jr.requirement_type_id, jr.requirement_value, jr.comparison_operator, jr.is_required, rt.name, rt.key_name FROM job_requirements jr JOIN requirement_types rt ON rt.id = jr.requirement_type_id WHERE jr.job_id = $job_id");
while ($requirement = $job_requirements_result->fetch_assoc()) {
    $key = trim((string)($requirement['key_name'] ?? ''));
    $requirement_name = trim((string)($requirement['name'] ?? 'Requirement'));
    $required_value = trim((string)($requirement['requirement_value'] ?? ''));
    $operator = trim((string)($requirement['comparison_operator'] ?? '='));
    $is_required = (int)($requirement['is_required'] ?? 1);
    $user_value = '';
    $passed = false;
    $detail = '';

    if ($is_required) {
        $required_requirement_count++;
    }

    if ($key === 'skill') {
        $user_value = implode(', ', $selected_skill_names);
        if (is_numeric($required_value)) {
            $passed = in_array((int)$required_value, $selected_skill_ids, true);
        } else {
            $passed = in_array(strtolower($required_value), array_map('strtolower', $selected_skill_names), true);
        }
        $detail = $passed ? 'Skill matched.' : 'Required skill not selected.';
    } elseif ($key === 'qualification') {
        $user_value = '';
        if ($qualification_id !== 'NULL') {
            $qualification = $conn->query("SELECT name FROM qualifications WHERE id = " . (int)$qualification_id)->fetch_assoc();
            $user_value = $qualification['name'] ?? '';
        }
        $qualification_evaluation = evaluateQualificationMatch($conn, $required_value, $qualification_id);
        $passed = (bool)($qualification_evaluation['matched'] ?? false);
        $detail = $qualification_evaluation['reason'] ?? 'Required qualification not met.';
    } elseif ($key === 'experience') {
        $user_value = (string)$experience_years;
        if (is_numeric($experience_years) && is_numeric($required_value)) {
            if ($operator === '<' || $operator === '<=') {
                $passed = compareRequirementValue($required_value, $user_value, $operator);
            } else {
                $passed = ((int)$experience_years >= (int)$required_value);
            }
        } else {
            $passed = compareRequirementValue($required_value, $user_value, $operator);
        }
        $detail = $passed ? 'Experience meets or exceeds the requirement.' : 'Experience is below the minimum.';
    } elseif ($key === 'license') {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'License provided.' : 'Required license not available.';
    } elseif ($key === 'certificate') {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'Certificate provided.' : 'Required certificate not available.';
    } elseif ($key === 'language') {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'Language requirement satisfied.' : 'Required language not provided.';
    } elseif ($key === 'portfolio') {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'Portfolio provided.' : 'Required portfolio not available.';
    } elseif ($key === 'physical') {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'Physical requirement satisfied.' : 'Physical requirement not met.';
    } else {
        $user_value = isset($_POST['dynamic_requirement'][$requirement['id']]) ? trim((string)$_POST['dynamic_requirement'][$requirement['id']]) : '';
        $passed = compareRequirementValue($required_value, $user_value, $operator);
        $detail = $passed ? 'Requirement satisfied.' : 'Requirement not provided.';
    }

    if ($passed && $is_required) {
        $matched_required_count++;
    }

    $requirement_results[] = [
        'name' => $requirement_name,
        'required_value' => $required_value,
        'applicant_value' => $user_value !== '' ? $user_value : 'Not provided',
        'matched' => $passed,
        'detail' => $detail,
        'required' => $is_required,
        'key' => $key,
        'operator' => $operator,
    ];
}

// Fetch additional requirements for job and evaluate applicant responses
$job_additional_requirements = [];
$jar = $conn->query("SELECT id, requirement_name FROM job_additional_requirements WHERE job_id = $job_id");
while ($r = $jar->fetch_assoc()) {
    $job_additional_requirements[] = $r;
}
$selected_additional_requirement_names = [];
if (isset($_POST['additional_req']) && is_array($_POST['additional_req'])) {
    $selected_additional_requirement_names = array_values(array_unique(array_filter(array_map(function ($value) {
        return trim((string)$value);
    }, $_POST['additional_req']))));
}
foreach ($job_additional_requirements as $ar) {
    $req_id = (int)$ar['id'];
    $req_name = trim((string)$ar['requirement_name']);
    $req_key = strtolower($req_name);
    $user_value = in_array($req_name, $selected_additional_requirement_names, true) ? $req_name : '';
    $file_provided = false;
    if (isset($_FILES['additional_file']) && isset($_FILES['additional_file']['error'][$req_id]) ) {
        $err = $_FILES['additional_file']['error'][$req_id];
        if ($err === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['additional_file']['tmp_name'][$req_id];
            $fileName = basename($_FILES['additional_file']['name'][$req_id]);
            $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName);
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($fileTmp, $uploadDir . '/' . $safeName)) {
                $file_provided = true;
                // store path in variable for later DB save
                $_POST['additional_uploaded_files'][$req_id] = $safeName;
            }
        }
    }

    $dropdownRequirements = [
        'o/l', 'a/l', 'degree', 'diploma', 'certificate', 'vocational qualification',
        'professional certification', 'medical registration', 'engineering certification',
        'driving license', 'heavy vehicle license', 'language proficiency', 'work experience',
        'portfolio required', 'technical skills', 'trade certification', 'safety certification',
        'computer literacy', 'communication skills', 'leadership skills', 'teamwork skills',
        'customer service skills'
    ];
    $isDropdown = in_array($req_key, $dropdownRequirements, true);
    $isOther = stripos($req_key, 'other') !== false;

    if ($isDropdown) {
        $passed = (strtolower($user_value) === 'yes') || ($user_value !== '' && strtolower($user_value) !== 'no');
        $detail = $passed ? $req_name . ' confirmed (' . $user_value . ').' : ($user_value === '' ? 'Additional requirement not provided.' : $req_name . ' not confirmed.');
    } elseif ($isOther) {
        $passed = ($user_value !== '') || $file_provided;
        $detail = $passed ? 'Other requirement provided.' : 'Other requirement not provided.';
    } else {
        $passed = ($user_value !== '') || $file_provided;
        $detail = $passed ? 'Additional requirement provided.' : 'Additional requirement not provided.';
    }

    $required_requirement_count++;
    $requirement_results[] = [
        'name' => $req_name,
        'required_value' => '',
        'applicant_value' => $user_value !== '' ? $user_value : ($file_provided ? 'File uploaded' : 'Not provided'),
        'matched' => $passed,
        'detail' => $detail,
        'required' => 1,
        'key' => 'additional'
    ];
    if ($passed) {
        $matched_required_count++;
    }
}

$skill_score = !empty($job_skill_ids) ? round((count(array_intersect($selected_skill_ids, $job_skill_ids)) / count($job_skill_ids)) * 100) : 100;
$qualification_match = 0;
if ($qualification_id !== 'NULL') {
    $job_qualification = $conn->query("SELECT q.id FROM qualifications q JOIN jobs j ON j.minimum_qualification_id = q.id WHERE j.id = $job_id")->fetch_assoc();
    if ($job_qualification) {
        $qualification_evaluation = evaluateQualificationMatch($conn, $job_qualification['id'], $qualification_id);
        $qualification_match = (int)($qualification_evaluation['score'] ?? 0);
    } else {
        $qualification_match = 100;
    }
} else {
    $job_qualification = $conn->query("SELECT q.id FROM jobs j JOIN qualifications q ON q.id = j.minimum_qualification_id WHERE j.id = $job_id")->fetch_assoc();
    if ($job_qualification) {
        $qualification_match = 0;
    } else {
        $qualification_match = 100;
    }
}
$min_exp = (int)($job['minimum_experience'] ?? 0);
$experience_match = $min_exp > 0 ? min(100, round(($experience_years / $min_exp) * 100)) : 100;

$requirement_average = $required_requirement_count > 0 ? round(($matched_required_count / $required_requirement_count) * 100) : 100;
$matching_score = (int)round(($skill_score * 0.3) + ($qualification_match * 0.2) + ($experience_match * 0.2) + ($requirement_average * 0.3));

$matching_debug = [
    'job_id' => $job_id,
    'job_title' => $job_title,
    'applicant' => [
        'user_id' => $user_id,
        'full_name' => $full_name,
        'email' => $email,
        'qualification_id' => $qualification_id,
        'experience_years' => $experience_years,
        'selected_skill_ids' => $selected_skill_ids,
        'selected_skill_names' => $selected_skill_names,
    ],
    'job_skill_ids' => $job_skill_ids,
    'qualification_match_score' => $qualification_match,
    'skill_score' => $skill_score,
    'experience_match_score' => $experience_match,
    'requirement_average' => $requirement_average,
    'total_matching_score' => $matching_score,
    'job_requirements' => $requirement_results,
    'additional_requirements' => $job_additional_requirements,
    'required_requirement_count' => $required_requirement_count,
    'matched_required_count' => $matched_required_count,
];
error_log('MATCH_DEBUG ' . json_encode($matching_debug));

$failed_any_essential = false;

// 1. Minimum Qualification check
if ($qualification_match < 60) {
    $failed_any_essential = true;
}
// 2. Minimum Experience check
if ($experience_years < $min_exp) {
    $failed_any_essential = true;
}
// 3. Dynamic requirements check
foreach ($requirement_results as $evaluation) {
    if (isset($evaluation['required']) && $evaluation['required'] == 1 && !$evaluation['matched']) {
        $failed_any_essential = true;
    }
}

if ($failed_any_essential) {
    $status = 'Rejected';
    $matching_score = min(49, $matching_score);
} else {
    $met_all_criteria = true;
    foreach ($requirement_results as $evaluation) {
        if (!$evaluation['matched']) {
            $met_all_criteria = false;
            break;
        }
    }
    
    if ($met_all_criteria) {
        $status = 'Selected';
        $matching_score = max(80, $matching_score);
    } else {
        if ($matching_score >= 80) {
            $status = 'Selected';
        } elseif ($matching_score >= 50) {
            $status = 'Pending';
        } else {
            $status = 'Rejected';
        }
    }
}

$report = json_encode($requirement_results);

$company_id_sql = $job['company_id'] !== null ? (int)$job['company_id'] : 'NULL';
$company_name_sql = $job['company_name'] !== null ? "'" . $conn->real_escape_string($job['company_name']) . "'" : 'NULL';
$qualification_sql = $qualification_id !== 'NULL' ? (int)$qualification_id : 'NULL';
$dob_sql = $dob !== '' ? "'" . $dob . "'" : 'NULL';
$cv_sql = $cv_path !== '' ? "'" . $conn->real_escape_string($cv_path) . "'" : 'NULL';
$cover_sql = $cover_letter !== '' ? "'" . $cover_letter . "'" : 'NULL';
$address_sql = $address !== '' ? "'" . $address . "'" : 'NULL';
$phone_sql = $phone !== '' ? "'" . $phone . "'" : 'NULL';
$nic_sql = $nic !== '' ? "'" . $nic . "'" : 'NULL';
$gender_sql = $gender !== '' ? "'" . $gender . "'" : 'NULL';

$applicant_insert_sql = "INSERT INTO applicants (user_id, phone, address, nic, dob, gender, qualification_id, experience_years) VALUES ($user_id, $phone_sql, $address_sql, $nic_sql, $dob_sql, $gender_sql, $qualification_sql, $experience_years) ON DUPLICATE KEY UPDATE phone = VALUES(phone), address = VALUES(address), nic = VALUES(nic), dob = VALUES(dob), gender = VALUES(gender), qualification_id = VALUES(qualification_id), experience_years = VALUES(experience_years)";
$conn->query($applicant_insert_sql);
$applicant_id = $conn->insert_id ?: $conn->query("SELECT id FROM applicants WHERE user_id = $user_id")->fetch_assoc()['id'];
// Prepare qualification grade SQL value
$qualification_grade_sql = $qualification_grade !== '' ? "'" . $qualification_grade . "'" : 'NULL';

$insert_application_sql = "INSERT INTO applications (
    user_id, applicant_id, job_id, job_title, company_id, company_name, full_name, email, phone, address, nic, dob, gender, qualification_id, qualification_grade, experience_years, cover_letter, cv_path, custom_answers, skills_match, qualification_match, experience_match, matching_score, status, report
) VALUES (
    $user_id, $applicant_id, $job_id, '$job_title', $company_id_sql, $company_name_sql, '$full_name', '$email', $phone_sql, $address_sql, $nic_sql, $dob_sql, $gender_sql, $qualification_sql, $qualification_grade_sql, $experience_years, $cover_sql, $cv_sql, '$custom_answers', $skill_score, $qualification_match, $experience_match, $matching_score, '$status', '$report'
)
";
if ($conn->query($insert_application_sql)) {
    $application_id = $conn->insert_id;

    foreach ($requirement_results as $evaluation) {
        $result_text = $evaluation['matched'] ? 'Matched' : 'Not Matched';
        $score_value = $evaluation['matched'] ? 100 : 0;

        $conn->query("INSERT INTO application_requirement_evaluations (application_id, requirement_type, requirement_name, required_value, applicant_value, match_result, score, notes, is_required) VALUES (
            $application_id,
            '" . $conn->real_escape_string($evaluation['key'] ?? '') . "',
            '" . $conn->real_escape_string($evaluation['name']) . "',
            '" . $conn->real_escape_string($evaluation['required_value']) . "',
            '" . $conn->real_escape_string($evaluation['applicant_value']) . "',
            '" . $conn->real_escape_string($result_text) . "',
            " . $score_value . ",
            '" . $conn->real_escape_string($evaluation['detail']) . "',
            " . ((int)($evaluation['required'] ?? 1)) . "
        )");

        $conn->query("INSERT INTO application_evaluation (application_id, requirement_name, requirement_type, required_value, applicant_value, comparison_operator, result, score, remarks) VALUES (
            $application_id,
            '" . $conn->real_escape_string($evaluation['name']) . "',
            '" . $conn->real_escape_string($evaluation['key'] ?? '') . "',
            '" . $conn->real_escape_string($evaluation['required_value']) . "',
            '" . $conn->real_escape_string($evaluation['applicant_value']) . "',
            '" . $conn->real_escape_string($evaluation['operator'] ?? '=') . "',
            '" . $conn->real_escape_string($result_text) . "',
            " . $score_value . ",
            '" . $conn->real_escape_string($evaluation['detail']) . "'
        )");
    }

    // Save any applicant responses for additional requirements
    if (!empty($job_additional_requirements)) {
        foreach ($job_additional_requirements as $ar) {
            $req_id = (int)$ar['id'];
            $response_input = $_POST['additional_req'][$req_id] ?? '';
            if (is_array($response_input)) {
                $response_input = implode(', ', array_filter(array_map('trim', $response_input), 'strlen'));
            }
            $response_text = $conn->real_escape_string(trim((string)$response_input));
            $file_path_sql = 'NULL';
            if (!empty($_POST['additional_uploaded_files'][$req_id])) {
                $file_path_sql = "'" . $conn->real_escape_string($_POST['additional_uploaded_files'][$req_id]) . "'";
            }
            $conn->query("INSERT INTO application_additional_responses (application_id, job_additional_requirement_id, response_text, file_path) VALUES ($application_id, $req_id, '$response_text', $file_path_sql)");
        }
    }

    foreach ($selected_skill_ids as $skill_id) {
        $conn->query("INSERT IGNORE INTO applicant_skills (user_id, skill_id) VALUES ($user_id, $skill_id)");
    }

    // --- Application Notification to User ---
    $jobUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/home.php';
    $subject = "Application Submitted Successfully: " . $job_title;
    $user_name = $full_name ? $full_name : 'Applicant';
    
    $email_html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px; }
            .header { background-color: #28a745; color: white; padding: 15px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { padding: 20px; }
            .btn { display: inline-block; background-color: #007bff; color: white !important; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 15px; }
            .footer { text-align: center; font-size: 12px; color: #777; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h2 style="margin: 0; color: white;">Application Successful!</h2>
            </div>
            <div class="content">
                <p>Hello ' . htmlspecialchars($user_name) . ',</p>
                <p>Your application for the position of <strong>' . htmlspecialchars($job_title) . '</strong> has been submitted successfully.</p>
                
                <p>We encourage you to explore and apply for other available job opportunities on our platform.</p>
                
                <div style="text-align: center;">
                    <a href="' . htmlspecialchars($jobUrl) . '" class="btn">Browse More Jobs</a>
                </div>
            </div>
            <div class="footer">
                <p>Thank you for using our Job Portal.</p>
            </div>
        </div>
    </body>
    </html>';
    
    sendPortalMail($email, $subject, $email_html, '', true);
    // ----------------------------------------

    $_SESSION['success_message'] = "Application submitted successfully. Status: $status";
    header('Location: applicant.php');
    exit();
}

$_SESSION['error_message'] = 'Unable to submit application.';
header('Location: apply_job.php?id=' . $job_id);
exit();
