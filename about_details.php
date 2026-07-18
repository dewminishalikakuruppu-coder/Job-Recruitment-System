<?php
session_start();
require_once __DIR__ . '/db.php';

$about = [
    'page_title' => 'About JobPortal',
    'hero_title' => 'About JobPortal',
    'hero_description' => 'JobPortal is a professional online recruitment platform created to make hiring and job discovery faster, smarter, and more transparent. It connects skilled job seekers with employers who need capable talent.',
    'system_purpose' => 'JobPortal supports the complete recruitment cycle by helping employers post vacancies, review applicants, and shortlist candidates while enabling job seekers to browse roles, apply, and manage their profiles.',
    'objectives' => "Reduce the time between job posting and candidate discovery\nImprove hiring quality through structured job matching\nMake recruitment accessible and user-friendly for both sides\nProvide a secure, scalable, and transparent hiring workflow",
    'seeker_features' => "Create and manage a profile\nSearch jobs by title, category, or keyword\nSubmit applications and track status\nReceive a more focused job discovery experience",
    'employer_features' => "Post and manage job vacancies\nReview applicants in a central dashboard\nEvaluate matches using the smart hiring engine\nStreamline recruitment decisions and communication",
    'technology_foundation' => "PHP and MySQL for the core application\nResponsive web UI for desktop and mobile\nJavaScript-based interactions for improved usability\nSecure password handling and account management",
    'benefits' => "Faster Hiring turnaround\nSmarter Candidate matching\nClearer Recruitment workflow\nBetter Opportunity discovery"
];

$aboutStmt = $conn->prepare("SELECT page_title, hero_title, hero_description, system_purpose, objectives, seeker_features, employer_features, technology_foundation, benefits FROM site_about_content WHERE id = 1 LIMIT 1");
$aboutStmt->execute();
$aboutResult = $aboutStmt->get_result();
if ($aboutRow = $aboutResult->fetch_assoc()) {
    foreach ($about as $key => $value) {
        if (!empty($aboutRow[$key])) {
            $about[$key] = $aboutRow[$key];
        }
    }
}

function splitLines($text) {
    $items = preg_split('/\r\n|\n|\r/', trim($text));
    $cleanItems = [];
    if (is_array($items)) {
        foreach ($items as $item) {
            $item = trim($item);
            if ($item !== '') {
                $cleanItems[] = $item;
            }
        }
    }
    return $cleanItems;
}

function renderList($text) {
    foreach (splitLines($text) as $item) {
        echo '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
    }
}

function renderBenefits($text) {
    $items = splitLines($text);
    foreach ($items as $item) {
        $parts = explode(' ', $item, 2);
        $label = isset($parts[0]) ? htmlspecialchars($parts[0], ENT_QUOTES, 'UTF-8') : '';
        $value = isset($parts[1]) ? htmlspecialchars($parts[1], ENT_QUOTES, 'UTF-8') : '';
        echo '<div class="stat"><strong>' . $label . '</strong>' . $value . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($about['page_title'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>
        *{box-sizing:border-box;font-family:Arial,sans-serif;margin:0;padding:0}
        body{background:#f7f8fc;color:#0f172a}
        .container{max-width:1180px;margin:0 auto;padding:40px 20px 70px}
        .hero{background:linear-gradient(135deg,#111827,#312e81,#4f46e5);color:#fff;border-radius:24px;padding:48px 40px;box-shadow:0 18px 45px rgba(15,23,42,.18)}
        .hero h1{font-size:46px;margin-bottom:12px}
        .hero p{font-size:18px;line-height:1.8;max-width:820px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;margin-top:28px}
        .card{background:#fff;border-radius:18px;padding:24px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
        .card h3{margin-bottom:12px;color:#312e81;font-size:24px}
        .card p, .card li{color:#475569;line-height:1.8}
        .card ul{padding-left:20px}
        .badge{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;background:#ede9fe;color:#5b3df5;border-radius:999px;font-weight:700;margin-top:14px}
        .actions{margin-top:28px;display:flex;gap:12px;flex-wrap:wrap}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:700}
        .btn-primary{background:#5b3df5;color:#fff}
        .btn-secondary{background:#e2e8f0;color:#0f172a}
        .section-title{margin:34px 0 16px;font-size:30px;color:#111827}
        .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-top:24px}
        .stat{background:#eef2ff;border-radius:16px;padding:20px;text-align:center}
        .stat strong{display:block;font-size:30px;color:#5b3df5;margin-bottom:8px}
    </style>
</head>
<body>
    <div class="container">
        <section class="hero">
            <h1><?php echo htmlspecialchars($about['hero_title'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo nl2br(htmlspecialchars($about['hero_description'], ENT_QUOTES, 'UTF-8')); ?></p>
            <div class="badge"><i class="fa-solid fa-circle-check"></i> Purpose-built for modern hiring</div>
        </section>

        <h2 class="section-title">System Purpose</h2>
        <div class="grid">
            <div class="card">
                <h3>What the system does</h3>
                <p><?php echo nl2br(htmlspecialchars($about['system_purpose'], ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
            <div class="card">
                <h3>Core Objectives</h3>
                <ul>
                    <?php renderList($about['objectives']); ?>
                </ul>
            </div>
        </div>

        <h2 class="section-title">Key Features</h2>
        <div class="grid">
            <div class="card">
                <h3>For Job Seekers</h3>
                <ul>
                    <?php renderList($about['seeker_features']); ?>
                </ul>
            </div>
            <div class="card">
                <h3>For Employers</h3>
                <ul>
                    <?php renderList($about['employer_features']); ?>
                </ul>
            </div>
            <div class="card">
                <h3>Technology Foundation</h3>
                <ul>
                    <?php renderList($about['technology_foundation']); ?>
                </ul>
            </div>
        </div>

        <h2 class="section-title">Benefits</h2>
        <div class="stats">
            <?php renderBenefits($about['benefits']); ?>
        </div>

        <div class="actions">
            <a href="home.php" class="btn btn-primary">Back to Home</a>
            <a href="about us.php" class="btn btn-secondary">Return to About Us</a>
        </div>
    </div>
</body>
</html>
