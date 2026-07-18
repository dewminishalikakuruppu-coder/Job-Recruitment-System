<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "job_portal";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// PayHere Payment Gateway Configuration
define('PAYHERE_MERCHANT_ID', '1236790'); // Default Sandbox Merchant ID
define('PAYHERE_MERCHANT_SECRET', 'ODY4NDMwMTkxMTcwNDE0MDgzMjcwMzEyOTQxMjM3NDgxODc0ODk='); // Custom sandbox secret key (change as needed)
define('PAYHERE_IS_SANDBOX', true); // Set to false for production
// SMTP Configuration for Real Email Delivery (e.g. Gmail App Password)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'dewminishalikakuruppu@gmail.com');
define('SMTP_PASS', 'zjxryicvmuavpbnd');
define('SMTP_FROM', 'dewminishalikakuruppu@gmail.com');
define('SMTP_FROM_NAME', 'JobNest Portal');

function ensureColumn($conn, $table, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $column . "'");
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE `" . $table . "` ADD COLUMN `" . $column . "` " . $definition);
    }
}

function sendPortalMail($to, $subject, $message, $headers = '', $isHtml = false) {
    // If SMTP is configured, send a real email
    if (defined('SMTP_HOST') && SMTP_HOST !== '') {
        require_once __DIR__ . '/includes/smtp_mailer.php';
        $sent = sendSMTPMail($to, $subject, $message, $headers, $isHtml);
        if ($sent) {
            return true;
        }
        
        // Log SMTP failures for debugging
        $logDir = __DIR__ . '/emails';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile = $logDir . '/sent_emails.log';
        $logContent = "==================== [SMTP FAILURE] ====================\n";
        $logContent .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logContent .= "To: " . $to . "\n";
        $logContent .= "Subject: " . $subject . "\n";
        $logContent .= "Headers: " . $headers . "\n";
        $logContent .= "Message:\n" . $message . "\n";
        $logContent .= "========================================================\n\n";
        @file_put_contents($logFile, $logContent, FILE_APPEND);
        return false;
    }
    
    // Fallback: If native mail failed or SMTP not configured, log it to a file so it "works" locally
    $logDir = __DIR__ . '/emails';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/sent_emails.log';
    $logContent = "==================== [LOCAL OFFLINE MOCK] ====================\n";
    $logContent .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $logContent .= "To: " . $to . "\n";
    $logContent .= "Subject: " . $subject . "\n";
    $logContent .= "Headers: " . $headers . "\n";
    $logContent .= "Message:\n" . $message . "\n";
    $logContent .= "========================================================\n\n";
    
    @file_put_contents($logFile, $logContent, FILE_APPEND);
    return true; 
}

$conn->query("CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    account_type ENUM('user', 'company') NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS site_about_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_title VARCHAR(255) NOT NULL DEFAULT 'About JobPortal',
    hero_title VARCHAR(255) NOT NULL DEFAULT 'About JobPortal',
    hero_description TEXT NOT NULL,
    system_purpose TEXT NOT NULL,
    objectives TEXT NOT NULL,
    seeker_features TEXT NOT NULL,
    employer_features TEXT NOT NULL,
    technology_foundation TEXT NOT NULL,
    benefits TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("INSERT INTO site_about_content (
    id,
    page_title,
    hero_title,
    hero_description,
    system_purpose,
    objectives,
    seeker_features,
    employer_features,
    technology_foundation,
    benefits
) VALUES (
    1,
    'About JobPortal',
    'About JobPortal',
    'JobPortal is a professional online recruitment platform created to make hiring and job discovery faster, smarter, and more transparent. It connects skilled job seekers with employers who need capable talent.',
    'JobPortal supports the complete recruitment cycle by helping employers post vacancies, review applicants, and shortlist candidates while enabling job seekers to browse roles, apply, and manage their profiles.',
    'Reduce the time between job posting and candidate discovery\nImprove hiring quality through structured job matching\nMake recruitment accessible and user-friendly for both sides\nProvide a secure, scalable, and transparent hiring workflow',
    'Create and manage a profile\nSearch jobs by title, category, or keyword\nSubmit applications and track status\nReceive a more focused job discovery experience',
    'Post and manage job vacancies\nReview applicants in a central dashboard\nEvaluate matches using the smart hiring engine\nStreamline recruitment decisions and communication',
    'PHP and MySQL for the core application\nResponsive web UI for desktop and mobile\nJavaScript-based interactions for improved usability\nSecure password handling and account management',
    'Faster Hiring turnaround\nSmarter Candidate matching\nClearer Recruitment workflow\nBetter Opportunity discovery'
) ON DUPLICATE KEY UPDATE
    page_title = VALUES(page_title),
    hero_title = VALUES(hero_title),
    hero_description = VALUES(hero_description),
    system_purpose = VALUES(system_purpose),
    objectives = VALUES(objectives),
    seeker_features = VALUES(seeker_features),
    employer_features = VALUES(employer_features),
    technology_foundation = VALUES(technology_foundation),
    benefits = VALUES(benefits)");

$conn->query("CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS qualifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    field_name VARCHAR(255) NOT NULL,
    level_name VARCHAR(100) NOT NULL,
    category VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS requirement_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    key_name VARCHAR(100) NOT NULL UNIQUE,
    input_type VARCHAR(50) NOT NULL DEFAULT 'text',
    description TEXT NULL,
    is_file TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS languages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NULL,
    compay_name VARCHAR(255) NULL,
    job_title VARCHAR(255) NOT NULL,
    job_category VARCHAR(255) NULL,
    location VARCHAR(255) NULL,
    job_type VARCHAR(100) NULL,
    salary VARCHAR(100) NULL,
    deadline DATE NULL,
    experience VARCHAR(100) NULL,
    minimum_experience INT DEFAULT 0,
    vacancies INT DEFAULT 1,
    description TEXT NULL,
    requirements TEXT NULL,
    minimum_qualification_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'active',
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    FOREIGN KEY (minimum_qualification_id) REFERENCES qualifications(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS job_skills (
    job_id INT NOT NULL,
    skill_id INT NOT NULL,
    PRIMARY KEY (job_id, skill_id),
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS job_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    requirement_type_id INT NOT NULL,
    requirement_value VARCHAR(255) NULL,
    comparison_operator VARCHAR(20) DEFAULT '=',
    is_required TINYINT(1) DEFAULT 1,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (requirement_type_id) REFERENCES requirement_types(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS applicants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    phone VARCHAR(50) NULL,
    address VARCHAR(255) NULL,
    nic VARCHAR(50) NULL,
    dob DATE NULL,
    gender VARCHAR(20) NULL,
    qualification_id INT NULL,
    experience_years INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (qualification_id) REFERENCES qualifications(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS applicant_skills (
    user_id INT NOT NULL,
    skill_id INT NOT NULL,
    PRIMARY KEY (user_id, skill_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS licenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    license_name VARCHAR(255) NOT NULL,
    license_number VARCHAR(255) NULL,
    file_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    certificate_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    applicant_id INT NULL,
    job_id INT NOT NULL,
    job_title VARCHAR(255) NULL,
    company_id INT NULL,
    company_name VARCHAR(255) NULL,
    full_name VARCHAR(255) NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(255) NULL,
    address VARCHAR(255) NULL,
    nic VARCHAR(50) NULL,
    dob DATE NULL,
    gender VARCHAR(20) NULL,
    qualification_id INT NULL,
    experience_years INT DEFAULT 0,
    cover_letter TEXT NULL,
    cv_path VARCHAR(255) NULL,
    custom_answers TEXT NULL,
    skills_match INT DEFAULT 0,
    qualification_match INT DEFAULT 0,
    experience_match INT DEFAULT 0,
    matching_score INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'Pending',
    report TEXT NULL,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE SET NULL,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    FOREIGN KEY (qualification_id) REFERENCES qualifications(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS application_requirement_evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    requirement_type VARCHAR(100) NULL,
    requirement_name VARCHAR(255) NOT NULL,
    required_value VARCHAR(255) NULL,
    applicant_value VARCHAR(255) NULL,
    match_result VARCHAR(30) NOT NULL,
    score INT DEFAULT 0,
    notes TEXT NULL,
    is_required TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS application_evaluation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    requirement_name VARCHAR(255) NOT NULL,
    requirement_type VARCHAR(100) NULL,
    required_value VARCHAR(255) NULL,
    applicant_value VARCHAR(255) NULL,
    comparison_operator VARCHAR(20) DEFAULT '=',
    result VARCHAR(30) NOT NULL,
    score INT DEFAULT 0,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS job_additional_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    requirement_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS application_additional_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    job_additional_requirement_id INT NOT NULL,
    response_text TEXT NULL,
    file_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (job_additional_requirement_id) REFERENCES job_additional_requirements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

ensureColumn($conn, 'applications', 'applicant_id', 'INT NULL');
ensureColumn($conn, 'applications', 'company_id', 'INT NULL');
ensureColumn($conn, 'applications', 'company_name', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'full_name', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'email', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'phone', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'address', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'nic', 'VARCHAR(50) NULL');
ensureColumn($conn, 'applications', 'dob', 'DATE NULL');
ensureColumn($conn, 'applications', 'gender', 'VARCHAR(20) NULL');
ensureColumn($conn, 'applications', 'qualification_id', 'INT NULL');
ensureColumn($conn, 'applications', 'experience_years', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'cover_letter', 'TEXT NULL');
ensureColumn($conn, 'applications', 'cv_path', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'custom_answers', 'TEXT NULL');
ensureColumn($conn, 'applications', 'skills_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'qualification_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'experience_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'matching_score', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'status', 'VARCHAR(20) DEFAULT "Pending"');
ensureColumn($conn, 'applications', 'report', 'TEXT NULL');
ensureColumn($conn, 'applications', 'applied_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');

ensureColumn($conn, 'companies', 'is_approved', 'TINYINT(1) DEFAULT 0');

$conn->query("CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    company_name VARCHAR(255) NOT NULL,
    job_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS conversation_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_type ENUM('applicant','company') NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    plan_type VARCHAR(50) NOT NULL,
    amount INT NOT NULL,
    method ENUM('card', 'slip') NOT NULL,
    status ENUM('pending','verified','rejected','completed') DEFAULT 'pending',
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    expiry_date DATE,
    slip_path VARCHAR(255),
    transaction_id VARCHAR(100) NULL,
    rejection_reason TEXT NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

ensureColumn($conn, 'payments', 'transaction_id', 'VARCHAR(100) NULL');
ensureColumn($conn, 'payments', 'rejection_reason', 'TEXT NULL');
ensureColumn($conn, 'payments', 'verified_at', 'DATETIME NULL');

$conn->query("CREATE TABLE IF NOT EXISTS admin_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

ensureColumn($conn, 'requirement_types', 'key_name', 'VARCHAR(100) NULL DEFAULT ""');
$checkKeyName = $conn->query("SHOW COLUMNS FROM requirement_types LIKE 'key_name'");
if ($checkKeyName && $checkKeyName->num_rows > 0) {
    $conn->query("UPDATE requirement_types SET key_name = LOWER(REPLACE(REPLACE(TRIM(COALESCE(name, '')), ' ', '_'), '-', '_')) WHERE TRIM(COALESCE(key_name, '')) = ''");
    $conn->query("ALTER TABLE requirement_types MODIFY COLUMN key_name VARCHAR(100) NULL DEFAULT ''");
}
ensureColumn($conn, 'requirement_types', 'input_type', 'VARCHAR(50) NOT NULL DEFAULT "text"');
ensureColumn($conn, 'requirement_types', 'description', 'TEXT NULL');
ensureColumn($conn, 'requirement_types', 'is_file', 'TINYINT(1) NOT NULL DEFAULT 0');
ensureColumn($conn, 'job_requirements', 'requirement_value', 'VARCHAR(255) NULL');
ensureColumn($conn, 'job_requirements', 'comparison_operator', 'VARCHAR(20) DEFAULT "="');
ensureColumn($conn, 'job_requirements', 'is_required', 'TINYINT(1) DEFAULT 1');
ensureColumn($conn, 'qualifications', 'category', 'VARCHAR(255) NULL');

$seedSkills = [
    'PHP', 'MySQL', 'HTML', 'CSS', 'JavaScript', 'Python', 'Excel', 'Communication',
    'Leadership', 'Project Management', 'Teaching', 'Design', 'Public Speaking'
];
foreach ($seedSkills as $skill) {
    $safe = $conn->real_escape_string($skill);
    $conn->query("INSERT IGNORE INTO skills (name) VALUES ('$safe')");
}

$seedQualifications = [
    ['Diploma in IT', 'IT', 'Diploma', 'IT'],
    ['Degree in IT', 'IT', 'Degree', 'IT'],
    ['Master\'s in IT', 'IT', 'Master', 'IT'],
    ['Advanced Diploma in IT', 'IT', 'Diploma', 'IT'],
    ['Certificate in IT', 'IT', 'Certificate', 'IT'],
    ['Diploma in Marketing', 'Marketing', 'Diploma', 'Marketing'],
    ['Degree in Marketing', 'Marketing', 'Degree', 'Marketing'],
    ['MBA', 'Business', 'Master', 'Business'],
    ['Bachelor of Business Administration', 'Business', 'Degree', 'Business'],
    ['Diploma in Accounting', 'Accounting', 'Diploma', 'Business'],
    ['Degree in Accounting', 'Accounting', 'Degree', 'Business'],
    ['ACCA', 'Accounting', 'Professional', 'Business'],
    ['CIMA', 'Accounting', 'Professional', 'Business'],
    ['MBBS', 'Medicine', 'Degree', 'Healthcare'],
    ['Medical Degree', 'Medicine', 'Degree', 'Healthcare'],
    ['Nursing Diploma', 'Medicine', 'Diploma', 'Healthcare'],
    ['Teaching Certificate', 'Education', 'Certificate', 'Education'],
    ['Diploma in Education', 'Education', 'Diploma', 'Education'],
    ['Bachelor\'s Degree in Education', 'Education', 'Degree', 'Education'],
    ['O/L', 'General', 'Certificate', 'General'],
    ['A/L', 'General', 'Certificate', 'General'],
    ['Driving License', 'Driver', 'License', 'Driver'],
    ['Heavy Vehicle License', 'Driver', 'License', 'Driver'],
    ['Vocational Certificate', 'Construction', 'Certificate', 'Construction'],
    ['Trade Certificate', 'Construction', 'Certificate', 'Construction'],
    ['LLB', 'Law', 'Degree', 'Legal'],
    ['BSc in Engineering', 'Engineering', 'Degree', 'Engineering'],
    ['Diploma in Electrical Engineering', 'Engineering', 'Diploma', 'Engineering']
];
foreach ($seedQualifications as $qual) {
    $name = $conn->real_escape_string($qual[0]);
    $field = $conn->real_escape_string($qual[1]);
    $level = $conn->real_escape_string($qual[2]);
    $category = $conn->real_escape_string($qual[3] ?? '');
    $conn->query("INSERT IGNORE INTO qualifications (name, field_name, level_name, category) VALUES ('$name', '$field', '$level', '$category')");
}

$seedRequirements = [
    ['Skill', 'skill', 'text', 0],
    ['Qualification', 'qualification', 'text', 0],
    ['Experience', 'experience', 'number', 0],
    ['Professional License', 'license', 'text', 0],
    ['Certificate', 'certificate', 'file', 1],
    ['Language', 'language', 'text', 0],
    ['Portfolio', 'portfolio', 'file', 1],
    ['Physical Requirement', 'physical', 'text', 0],
    ['Age Requirement', 'age', 'number', 0],
    ['Other Custom Requirement', 'other', 'text', 0]
];
foreach ($seedRequirements as $req) {
    $name = $conn->real_escape_string($req[0]);
    $key = $conn->real_escape_string($req[1]);
    $input = $conn->real_escape_string($req[2]);
    $file = (int)$req[3];
    $check = $conn->query("SHOW COLUMNS FROM requirement_types LIKE 'key_name'");
    if ($check && $check->num_rows > 0) {
        $conn->query("INSERT IGNORE INTO requirement_types (name, key_name, input_type, is_file) VALUES ('$name', '$key', '$input', $file)");
    } else {
        $conn->query("INSERT IGNORE INTO requirement_types (name, input_type, is_file) VALUES ('$name', '$input', $file)");
    }
}

$seedLanguages = ['English', 'Sinhala', 'Tamil', 'Arabic', 'French', 'German'];
foreach ($seedLanguages as $language) {
    $lang = $conn->real_escape_string($language);
    $conn->query("INSERT IGNORE INTO languages (name) VALUES ('$lang')");
}

ensureColumn($conn, 'jobs', 'company_id', 'INT NULL');
ensureColumn($conn, 'jobs', 'minimum_experience', 'INT DEFAULT 0');
ensureColumn($conn, 'jobs', 'minimum_qualification_id', 'INT NULL');
ensureColumn($conn, 'jobs', 'status', 'VARCHAR(20) DEFAULT "active"');
ensureColumn($conn, 'jobs', 'preferred_qualification_grade', 'VARCHAR(100) NULL');
ensureColumn($conn, 'jobs', 'deadline_notification_sent', 'TINYINT(1) DEFAULT 0');
ensureColumn($conn, 'qualifications', 'category', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'qualification_id', 'INT NULL');
ensureColumn($conn, 'applications', 'qualification_grade', 'VARCHAR(100) NULL');
ensureColumn($conn, 'applications', 'experience_years', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'cv_path', 'VARCHAR(255) NULL');
ensureColumn($conn, 'applications', 'custom_answers', 'TEXT NULL');
ensureColumn($conn, 'applications', 'skills_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'qualification_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'experience_match', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'matching_score', 'INT DEFAULT 0');
ensureColumn($conn, 'applications', 'status', 'VARCHAR(20) DEFAULT "Pending"');
ensureColumn($conn, 'applications', 'report', 'TEXT NULL');

// --- Global Pseudo-Cron: Check for expired jobs across all companies ---
// Quick check first to avoid heavy processing on every page load
$quick_check = $conn->query("SELECT id FROM jobs WHERE deadline < CURDATE() AND deadline_notification_sent = 0 LIMIT 1");
if ($quick_check && $quick_check->num_rows > 0) {
    $expired_jobs_query = "
        SELECT j.id, j.job_title, c.email, j.company_id 
        FROM jobs j 
        JOIN companies c ON j.company_id = c.id 
        WHERE j.deadline < CURDATE() 
          AND j.deadline_notification_sent = 0
    ";
    $expired_jobs = $conn->query($expired_jobs_query);
    
    if ($expired_jobs && $expired_jobs->num_rows > 0) {
        $baseUrl = 'http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
        if (isset($_SERVER['REQUEST_URI'])) {
            $uriDir = dirname($_SERVER['REQUEST_URI']);
            if (basename(dirname($_SERVER['PHP_SELF'])) == 'includes') {
                $uriDir = dirname(dirname($_SERVER['REQUEST_URI']));
            }
            $baseUrl .= $uriDir;
        } else {
            $baseUrl .= '/job-portal';
        }

        $companies_jobs = [];
        
        while ($ej = $expired_jobs->fetch_assoc()) {
            $cid = $ej['company_id'];
            if (!isset($companies_jobs[$cid])) {
                $companies_jobs[$cid] = [
                    'email' => $ej['email'],
                    'jobs' => []
                ];
            }
            $companies_jobs[$cid]['jobs'][] = [
                'id' => $ej['id'],
                'title' => $ej['job_title']
            ];
        }
        
        foreach ($companies_jobs as $cid => $company_data) {
            $to = $company_data['email'];
            $jobs_list = $company_data['jobs'];
            $subject = "Action Required: Application Period Ended for " . count($jobs_list) . " Job Posting(s)";
            
            $jobs_html = '';
            $job_ids = [];
            foreach ($jobs_list as $job) {
                $job_ids[] = $job['id'];
                $viewAppsUrl = rtrim($baseUrl, '/') . '/view_job_applicants.php?job_id=' . $job['id'];
                $jobs_html .= '
                <div class="job-details" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #ff9800;">
                    <h3 style="margin-top: 0; margin-bottom: 10px;">' . htmlspecialchars($job['title']) . '</h3>
                    <a href="' . htmlspecialchars($viewAppsUrl) . '" class="btn" style="display: inline-block; background-color: #007bff; color: white !important; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px;">View Applications</a>
                </div>';
            }
            
            $email_html = '
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px; }
                    .header { background-color: #ff9800; color: white; padding: 15px; text-align: center; border-radius: 5px 5px 0 0; }
                    .content { padding: 20px; }
                    .footer { text-align: center; font-size: 12px; color: #777; margin-top: 20px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h2 style="margin: 0; color: white;">Job Deadline Reached</h2>
                    </div>
                    <div class="content">
                        <p>Hello,</p>
                        <p>The application deadline for the following job posting(s) has expired.</p>
                        <p>You can now review the submitted applications, shortlist your preferred candidates, and proceed with the recruitment process.</p>
                        
                        ' . $jobs_html . '
                        
                    </div>
                    <div class="footer">
                        <p>Thank you for using our Job Portal.</p>
                    </div>
                </div>
            </body>
            </html>';
            
            sendPortalMail($to, $subject, $email_html, '', true);
            
            $ids_str = implode(',', array_map('intval', $job_ids));
            $conn->query("UPDATE jobs SET deadline_notification_sent = 1 WHERE id IN ($ids_str)");
        }
    }
}
// -------------------------------------------------------------------------
?>