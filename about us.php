<?php
session_start();
require_once __DIR__ . '/db.php';

$stats = [
    'active_jobs' => 0,
    'companies' => 0,
    'job_seekers' => 0,
    'applications' => 0,
];

$statQueries = [
    'active_jobs' => "SELECT COUNT(*) AS total FROM jobs WHERE status = 'active'",
    'companies' => "SELECT COUNT(*) AS total FROM companies",
    'job_seekers' => "SELECT COUNT(*) AS total FROM users",
    'applications' => "SELECT COUNT(*) AS total FROM applications"
];

foreach ($statQueries as $key => $query) {
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stats[$key] = (int)($row['total'] ?? 0);
    }
}

function formatStatNumber($value) {
    return number_format((int)$value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us - Job Portal</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

<?php
$companyLoggedIn = isset($_SESSION['company_id']);
$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : '';
$companyInitial = $companyName ? strtoupper(substr($companyName, 0, 1)) : 'C';
?>
<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    background:#f5f5ff;
}

/* NAVBAR */

header{
    width:100%;
    height:90px;
    background:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 70px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.logo{
    display:flex;
    align-items:center;
    gap:12px;
}

.logo-icon{
    font-size:38px;
    color:#5b3df5;
}

.logo h2{
    color:#222;
}

.logo p{
    font-size:13px;
    color:gray;
}

nav a{
    text-decoration:none;
    margin:0 18px;
    color:#222;
    font-size:17px;
    font-weight:500;
}

nav .active{
    color:#5b3df5;
    border-bottom:3px solid #5b3df5;
    padding-bottom:5px;
}

.buttons button{
    padding:12px 28px;
    border:none;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    margin-left:10px;
}

.company-chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    background:#111827;
    color:white;
    border:1px solid rgba(255,255,255,0.2);
    margin-left:10px;
    font-weight:600;
}

.company-initial{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:28px;
    height:28px;
    border-radius:50%;
    background:#facc15;
    color:#111827;
    font-weight:700;
}

.company-name-text{
    max-width:160px;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.login{
    background:white;
    border:2px solid #5b3df5;
    color:#5b3df5;
}

.register{
    background:#5b3df5;
    color:white;
}

/* HERO SECTION */

.hero{
    width:100%;
    height:430px;

    background:
    linear-gradient(rgba(10,15,40,0.75),
    rgba(10,15,40,0.75)),

    url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?q=80&w=1400&auto=format&fit=crop');

    background-size:cover;
    background-position:center;

    display:flex;
    align-items:center;
}

.hero-content{
    color:white;
    width:650px;
    margin-left:80px;
}

.hero-content h1{
    font-size:85px;
    margin-bottom:15px;
}

.line{
    width:70px;
    height:5px;
    background:#6d4aff;
    border-radius:10px;
    margin-bottom:25px;
}

.hero-content p{
    font-size:28px;
    line-height:45px;
}

/* ABOUT SECTION */

.about-section{
    width:100%;
    display:flex;
    justify-content:space-between;
    padding:80px;
    gap:50px;
}

.about-left{
    width:40%;
}

.about-left h4{
    color:#6d4aff;
    margin-bottom:15px;
}

.about-left h2{
    font-size:50px;
    color:#1a1a3a;
    line-height:65px;
}

.line2{
    width:70px;
    height:5px;
    background:#6d4aff;
    margin:20px 0;
}

.about-left p{
    font-size:18px;
    line-height:33px;
    color:#555;
    margin-bottom:20px;
}

.about-left .learn-more-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:15px 35px;
    background:#5b3df5;
    color:white;
    border-radius:10px;
    font-size:17px;
    font-weight:700;
    text-decoration:none;
    transition:0.2s ease;
}

.about-left .learn-more-btn:hover{
    background:#4633d9;
    transform:translateY(-1px);
}

/* CARDS */

.cards{
    width:55%;
    display:flex;
    gap:25px;
}

.card{
    background:white;
    padding:40px 25px;
    border-radius:18px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
    flex:1;
}

.card i{
    width:70px;
    height:70px;
    background:#efe9ff;
    color:#5b3df5;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    margin-bottom:25px;
}

.card h3{
    margin-bottom:18px;
    color:#222;
}

.card p{
    color:#666;
    line-height:28px;
}

.card ul li{
    margin-bottom:12px;
    color:#555;
}

/* STATS */

.stats{
    width:88%;
    margin:auto;
    background:#f1edff;
    border-radius:20px;
    display:flex;
    justify-content:space-around;
    padding:50px 20px;
    margin-bottom:80px;
}

.stat-box{
    text-align:center;
}

.stat-box i{
    width:70px;
    height:70px;
    background:white;
    color:#5b3df5;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:auto;
    font-size:28px;
    margin-bottom:18px;
}

.stat-box h2{
    color:#5b3df5;
    font-size:40px;
    margin-bottom:10px;
}

.stat-box p{
    color:#666;
    font-size:18px;
}

/* RESPONSIVE */

@media(max-width:1000px){

header{
    flex-direction:column;
    height:auto;
    padding:20px;
}

nav{
    margin:20px 0;
}

.hero-content{
    width:90%;
    margin-left:30px;
}

.hero-content h1{
    font-size:55px;
}

.hero-content p{
    font-size:22px;
    line-height:35px;
}

.about-section{
    flex-direction:column;
}

.about-left,
.cards{
    width:100%;
}

.cards{
    flex-direction:column;
}

.stats{
    flex-direction:column;
    gap:40px;
}

}
footer{
 margin-top:60px;
 background:#111827;
 padding:50px;
 color:white;
 }
 
 .footer-container{
 display:grid;
 grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
 gap:30px;
 }
 
 .footer-box h3{
 margin-bottom:15px;
 color:#facc15;
 }
 
 .footer-box p, .footer-box a{
 color:#cbd5e1;
 text-decoration:none;
 display:block;
 margin-bottom:10px;
 }
 
 .footer-box a:hover{
 color:white;
 }
 
 .footer-bottom{
 text-align:center;
 margin-top:30px;
 padding-top:20px;
 border-top:1px solid rgba(255,255,255,0.12);
 color:#94a3b8;
 }
</style>
</head>

<body>

<!-- NAVBAR -->

<header>

<div class="logo">
<i class="fa-solid fa-briefcase logo-icon"></i>

<div>
<h2>JobNest</h2>
<p>Find Jobs. Build Future.</p>
</div>

</div>

<nav>
<a href="home.php">Home</a>
<a href="#" class="active">About Us</a>
<a href="postjob.php">Post Jobs</a>
<a href="apply_job.php">Apply Jobs</a>

</nav>

<div class="buttons">
<?php if($companyLoggedIn){ ?>
<a href="logout.php"><button class="signup">Logout</button></a>
<span class="company-chip">
<span class="company-initial"><?php echo htmlspecialchars($companyInitial); ?></span>
<span class="company-name-text"><?php echo htmlspecialchars($companyName); ?></span>
</span>
<?php } else { ?>
<a href="login.php"><button class="login">Login</button></a>
<a href="company_signup.php"><button class="signup">Sign Up</button></a>
<?php } ?>
</div>

</header>

<!-- HERO -->

<section class="hero">

<div class="hero-content">

<h1>About Us</h1>

<div class="line"></div>

<p>
We are on a mission to connect talent with opportunities
and build better futures for everyone.
</p>

</div>

</section>

<!-- ABOUT SECTION -->

<section class="about-section">

<div class="about-left">

<h4>WHO WE ARE</h4>

<h2>
Connecting People to Meaningful Opportunities
</h2>

<div class="line2"></div>

<p>
JobPortal is a modern web-based platform designed to bridge
the gap between job seekers and employers.
</p>

<p>
Our smart hiring and CV screening system helps companies
find suitable candidates faster while helping job seekers
discover better career opportunities.
</p>

<a href="about_details.php" class="learn-more-btn" aria-label="Learn more about JobPortal">Learn More →</a>

</div>

<!-- CARDS -->

<div class="cards">

<div class="card">

<i class="fa-solid fa-users"></i>

<h3>Our Mission</h3>

<p>
To provide a smart and easy recruitment experience
for both companies and job seekers.
</p>

</div>

<div class="card">

<i class="fa-solid fa-eye"></i>

<h3>Our Vision</h3>

<p>
To become a trusted online job portal platform
for modern recruitment.
</p>

</div>

<div class="card">

<i class="fa-regular fa-gem"></i>

<h3>Our Values</h3>

<ul>
<li>Integrity</li>
<li>Innovation</li>
<li>User Focused</li>
<li>Excellence</li>
</ul>

</div>

</div>

</section>

<!-- STATS -->

<section class="stats">

<div class="stat-box">

<i class="fa-solid fa-briefcase"></i>

<h2><?php echo htmlspecialchars(formatStatNumber($stats['active_jobs']), ENT_QUOTES, 'UTF-8'); ?></h2>

<p>Active Jobs</p>

</div>

<div class="stat-box">

<i class="fa-solid fa-building"></i>

<h2><?php echo htmlspecialchars(formatStatNumber($stats['companies']), ENT_QUOTES, 'UTF-8'); ?></h2>

<p>Companies</p>

</div>

<div class="stat-box">

<i class="fa-solid fa-user"></i>

<h2><?php echo htmlspecialchars(formatStatNumber($stats['job_seekers']), ENT_QUOTES, 'UTF-8'); ?></h2>

<p>Job Seekers</p>

</div>

<div class="stat-box">

<i class="fa-solid fa-file"></i>

<h2><?php echo htmlspecialchars(formatStatNumber($stats['applications']), ENT_QUOTES, 'UTF-8'); ?></h2>

<p>Applications</p>

</div>

</section>
 <footer> <div class="footer-container"> <div class="footer-box"> <h3>JobPortal</h3> <p>Find your dream job and connect with top companies in Sri Lanka.</p> </div> <div class="footer-box"> <h3>Quick Links</h3> <a href="home.php">Home</a> <a href="about us.php">About Us</a> <a href="login.php">Login</a> <a href="signup.php">Sign Up</a> </div> <div class="footer-box"> <h3>Contact Us</h3> <p>📧 support@jobportal.com</p> <p>📞 +94 77 123 4567</p> <p>📍 Colombo, Sri Lanka</p> </div> <div class="footer-box"> <h3>Follow Us</h3> <a href="#">Facebook</a> <a href="#">LinkedIn</a> <a href="#">Instagram</a> <a href="#">Twitter</a> </div> </div> <div class="footer-bottom"> © <?php echo date("Y"); ?> JobPortal | All Rights Reserved </div> </footer>

</body>
</html>