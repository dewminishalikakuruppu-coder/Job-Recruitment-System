
 <?php
 session_start();
 
 $conn = new mysqli("localhost","root","","job_portal");
 
 if($conn->connect_error){
 die("DB Connection Failed");
 }
 
 $search = isset($_GET['search']) ? trim($_GET['search']) : "";
 $category = isset($_GET['category']) ? trim($_GET['category']) : "";
 
 $sql = "SELECT * FROM jobs WHERE 1=1";
 $sql .= " AND deadline IS NOT NULL AND TRIM(deadline) <> '' AND deadline >= CURDATE()";
 
 if($search !== ""){
     $searchTerms = preg_split('/\s+/', $search);
     $searchClauses = [];

     foreach($searchTerms as $term){
         $term = trim($term);
         if($term === ""){
             continue;
         }

         $escapedTerm = $conn->real_escape_string($term);
         $searchClauses[] = "(
             LOWER(job_title) LIKE LOWER('%$escapedTerm%')
             OR LOWER(job_category) LIKE LOWER('%$escapedTerm%')
             OR LOWER(job_type) LIKE LOWER('%$escapedTerm%')
             OR LOWER(location) LIKE LOWER('%$escapedTerm%')
             OR LOWER(compay_name) LIKE LOWER('%$escapedTerm%')
         )";
     }

     if(!empty($searchClauses)){
         $sql .= " AND (" . implode(" OR ", $searchClauses) . ")";
     }
 }
 
 if($category !== ""){
     $escapedCategory = $conn->real_escape_string($category);
     $sql .= " AND job_category='$escapedCategory'";
 }
 
 $sql .= " ORDER BY id DESC";

// Note: fetch all matching jobs so client-side can control initial display and "See More" reveal

 $result = $conn->query($sql);
 
 $cat_result = $conn->query("SELECT DISTINCT job_category FROM jobs");
 $categories = [];
 while($cat = $cat_result->fetch_assoc()){
     $categories[] = $cat['job_category'];
 }
 
$isCompanyLoggedIn = isset($_SESSION['company_id']);
$isUserLoggedIn = isset($_SESSION['user_id']);
$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : '';
$companyInitial = $companyName ? strtoupper(substr($companyName, 0, 1)) : 'C';
$postJobsLink = 'company_membership.php';

if($isCompanyLoggedIn){
     $company_id = $_SESSION['company_id'];
     $membership_query = $conn->query("SELECT * FROM payments WHERE company_id='$company_id' AND status IN ('verified','completed') AND expiry_date >= CURDATE() ORDER BY expiry_date DESC LIMIT 1");
     if($membership_query && $membership_query->num_rows > 0){
         $postJobsLink = 'postjob.php';
     }
 }

 $successMessage = '';
 $errorMessage = '';
 if(isset($_SESSION['success_message'])){
     $successMessage = $_SESSION['success_message'];
     unset($_SESSION['success_message']);
 }
 if(isset($_SESSION['error_message'])){
     $errorMessage = $_SESSION['error_message'];
     unset($_SESSION['error_message']);
 }
 ?>

 <!DOCTYPE html>
 <html lang="en">
 <head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>JobPortal</title>
 
 <style>
 *{
 margin:0;
 padding:0;
 box-sizing:border-box;
 font-family:Arial,sans-serif;
 }
 
/* ✅ LIGHT BACKGROUND IMAGE */
 body{
background:
linear-gradient(135deg, rgba(248,250,252,0.95), rgba(255,255,255,0.95)),
url('images/light-bg.svg') center/cover no-repeat;
 min-height:100vh;
                                                                                                                                         color:#0f172a;
 background:linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
 }
 
 header{
 display:flex;
 justify-content:space-between;
 align-items:center;
 padding:18px 50px;
 background:linear-gradient(90deg, #111827 0%, #1f2937 100%);
 box-shadow:0 8px 24px rgba(15, 23, 42, 0.18);
 }
 
 .logo{
 display:flex;
 align-items:center;
 gap:10px;
 font-size:28px;
 font-weight:bold;
 color:#facc15;
 }
 
 .logo-icon{
 display:inline-flex;
 align-items:center;
 justify-content:center;
 width:42px;
 height:42px;
 border-radius:50%;
 background:linear-gradient(135deg, #facc15, #fb923c);
 color:#111827;
 font-size:20px;
 box-shadow:0 6px 16px rgba(250, 204, 21, 0.25);
 }
 
 nav a{
 text-decoration:none;
 color:#e5e7eb;
 margin:0 14px;
 font-weight:500;
 transition:color 0.3s ease;
 }
 
 nav a:hover{
 color:#facc15;
 }
 
 .auth{
 display:flex;
 align-items:center;
 gap:10px;
 }
 
 .auth button{
 padding:10px 18px;
 border:none;
 border-radius:999px;
 cursor:pointer;
 font-weight:600;
 transition:transform 0.2s ease, box-shadow 0.2s ease;
 }
 
 .auth button:hover{
 transform:translateY(-2px);
 }
 
 .company-chip{
 display:inline-flex;
 align-items:center;
 gap:8px;
 padding:8px 12px;
 border-radius:999px;
 background:rgba(255,255,255,0.12);
 color:#ffffff;
 border:1px solid rgba(255,255,255,0.2);
 margin-right:10px;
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
 
 .login{background:#e2e8f0;color:#0f172a;}
 .signup{background:linear-gradient(135deg, #f97316, #fb923c);color:white;box-shadow:0 8px 20px rgba(249, 115, 22, 0.25);}
 
 .hero{
 padding:50px;
 margin:25px;
 border-radius:24px;
 min-height:420px;
 display:flex;
 justify-content:center;
 align-items:center;
 background:linear-gradient(135deg, rgba(15,23,42,0.72), rgba(167, 164, 236, 0.72)),
 url('https://images.unsplash.com/photo-1497366811353-6870744d04b2?q=80&w=1600&auto=format&fit=crop');
 background-size:cover;
 background-position:center;
 box-shadow:0 15px 35px rgba(15, 23, 42, 0.16);
 }
 
 .hero-content-box{
 background:rgba(255, 255, 255, 0.71);
 backdrop-filter:blur(2px);
 padding:35px 40px;
 border-radius:20px;
 text-align:center;
 width:min(900px, 100%);
 max-width:900px;
 box-shadow:0 12px 30px rgba(15, 23, 42, 0.12);
 border:1px solid rgba(255,255,255,0.55);
 }
 
 .hero h1{font-size:42px; color:#111827; margin-bottom:10px;}
 .hero span{color:#f97316;}
 .hero p{color:#475569;margin-bottom:20px; font-size:18px;}
 
 .search-box form{
 display:flex;
 justify-content:center;
 gap:10px;
 flex-wrap:wrap;
 }
 
 .search-box input{
 padding:14px 16px;
 width:320px;
 border:1px solid #cbd5e1;
 border-radius:999px;
 outline:none;
 }
 
 .search-box button{
 padding:14px 22px;
 background:linear-gradient(135deg, #2563eb, #3b82f6);
 color:white;
 border:none;
 border-radius:999px;
 cursor:pointer;
 font-weight:600;
 }
 
 .categories{
 padding:20px 40px 10px;
 }
 
 .cat-slider{
 display:flex;
 align-items:center;
 justify-content:center;
 gap:12px;
 }
 
 .cat-grid{
 display:flex;
 flex-wrap:wrap;
 gap:10px;
 justify-content:center;
 align-items:center;
 max-width:900px;
 }
 
 .cat-nav{
 border:none;
 width:42px;
 height:42px;
 border-radius:50%;
 background:linear-gradient(135deg, #2563eb, #3b82f6);
 color:white;
 cursor:pointer;
 font-size:18px;
 box-shadow:0 8px 18px rgba(37, 99, 235, 0.2);
 }
 
 .cat-nav:disabled{
 opacity:0.45;
 cursor:not-allowed;
 box-shadow:none;
 }
 
 .cat{
 background:linear-gradient(135deg, #6366f1, #8b5cf6);
 padding:10px 16px;
 border-radius:999px;
 color:white;
 text-decoration:none;
 font-weight:600;
 box-shadow:0 6px 16px rgba(99, 102, 241, 0.2);
 }
 
 .jobs{
 padding:50px 50px 30px;
 }
 
 .jobs h2{
 font-size:32px;
 margin-bottom:25px;
 color:#111827;
 }
 
.job-list{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:16px;
    align-items:stretch;
}

.job-card{
    background:#ffffff;
    border:1px solid rgba(148,163,184,0.18);
    padding:20px;
    border-radius:20px;
    transition:transform 0.28s cubic-bezier(.2,.8,.2,1), box-shadow 0.28s, border-color 0.28s;
    box-shadow:0 14px 34px rgba(15, 23, 42, 0.09);
    display:flex;
    flex-direction:column;
    gap:14px;
    min-height:260px;
    height:100%;
}

/* Featured scrollable container */
.featured-wrapper{
    max-width:1220px;
    margin:0 auto;
}
.featured-scroll{
    max-height:520px; /* fixed height - adjust as needed */
    overflow-y:auto;
    padding-right:10px; /* for scrollbar breathing room */
}

/* Modern vertical scrollbar */
.featured-scroll::-webkit-scrollbar{ width:12px; }
.featured-scroll::-webkit-scrollbar-track{ background:rgba(15,23,42,0.04); border-radius:8px; }
.featured-scroll::-webkit-scrollbar-thumb{ background:linear-gradient(180deg,#2563eb,#7c3aed); border-radius:8px; border:3px solid rgba(255,255,255,0.12); background-clip:padding-box; }
.featured-scroll::-webkit-scrollbar-thumb:hover{ filter:brightness(0.95); }
/* Firefox */
.featured-scroll{ scrollbar-width: thin; scrollbar-color: #7c3aed rgba(15,23,42,0.04); }

.job-card{
    background:#ffffff;
    border:1px solid rgba(148,163,184,0.18);
    padding:20px;
    border-radius:20px;
    transition:transform 0.28s cubic-bezier(.2,.8,.2,1), box-shadow 0.28s, border-color 0.28s;
    box-shadow:0 14px 34px rgba(15, 23, 42, 0.09);
    display:flex;
    flex-direction:column;
    gap:14px;
    min-height:260px;
}

..job-card:hover{
    transform:translateY(-8px);
    box-shadow:0 22px 42px rgba(15, 23, 42, 0.14);
    border-color:rgba(59,130,246,0.2);
}

.job-card .company-logo{ width:52px; height:52px; border-radius:50%; font-size:20px; background:linear-gradient(135deg, #2563eb, #6366f1); display:flex; align-items:center; justify-content:center; color:#ffffff; font-weight:800; }
.job-card h3{ font-size:18px; line-height:1.25; margin:0; color:#111827; }
.job-card .company-name{ font-size:14px; margin:6px 0 0; color:#64748b; }
.job-card .job-meta{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; color:#475569; font-size:13px; }
.job-card .job-meta span{ display:flex; align-items:center; gap:8px; }
.job-card .job-meta span:last-child{ grid-column:1/-1; }
.job-card .job-tags{ display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:6px; }
.job-card .tag{ padding:8px 12px; background:#eff6ff; color:#2563eb; font-weight:700; border-radius:999px; font-size:12px; }
.job-card .salary-tag{ padding:8px 12px; background:#f0f9ff; color:#0c4a6e; font-weight:700; border-radius:999px; font-size:12px; }
.job-card .job-footer{ display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:auto; flex-wrap:wrap; }
.job-card .btn-group{ display:flex; flex-wrap:wrap; gap:10px; }
.job-card .details-btn,
.job-card .apply-btn{ padding:10px 14px; border-radius:14px; font-size:13px; }
.job-card .details-btn{ background:#f8fafc; color:#0f172a; border:1px solid rgba(148,163,184,0.3); box-shadow:0 10px 22px rgba(15,23,42,0.06); }
.job-card .apply-btn{ background:linear-gradient(135deg, #2563eb, #6366f1); color:#fff; box-shadow:0 12px 26px rgba(37,99,235,0.22); }
.job-card .details-btn:hover,
.job-card .apply-btn:hover{ transform:translateY(-1px); }

/* Hidden cards (initially collapsed) */
.job-card.hidden-card{ opacity:0; transform:translateY(16px); max-height:0; padding:0; margin:0; border:none; overflow:hidden; transition:all .4s ease; }
.job-card.revealed{ opacity:1; transform:none; max-height:1200px; padding:20px; margin:0; border:1px solid rgba(148,163,184,0.18); }

.see-more{
    text-align:center;
    margin-top:22px;
}

.see-more-btn{
    padding:12px 32px;
    border:none;
    border-radius:999px;
    background:linear-gradient(135deg,#2563eb,#6366f1);
    color:#fff;
    cursor:pointer;
    font-weight:700;
    box-shadow:0 12px 28px rgba(37,99,235,0.18);
    transition:transform .24s ease, filter .24s ease;
}

.see-more-btn:hover{ transform:translateY(-2px); filter:brightness(1.05); }

.job-card-top{
    display:flex;
    align-items:flex-start;
    gap:14px;
}

.job-card-title{
    min-width:0;
}

.job-meta{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:10px;
    color:#475569;
    font-size:13px;
}

.job-meta span{
    display:flex;
    align-items:center;
    gap:8px;
}

.tag{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 14px;
    background:#eff6ff;
    color:#2563eb;
    font-weight:bold;
    border-radius:999px;
    width:max-content;
}

.btn-group{
    margin-top:auto;
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.details-btn,
.apply-btn{
    display:inline-flex;
    padding:11px 16px;
    border:none;
    border-radius:14px;
    cursor:pointer;
    font-weight:bold;
    text-decoration:none;
    text-align:center;
    transition:transform 0.2s ease, box-shadow 0.2s ease;
}

.details-btn{
    background:#f8fafc;
    color:#0f172a;
}

.details-btn:hover,
.apply-btn:hover{
    transform:translateY(-2px);
}

.apply-btn{
    background:linear-gradient(135deg, #2563eb, #6366f1);
    color:white;
    box-shadow:0 12px 24px rgba(37,99,235,0.2);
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
 .see-more{
    text-align:center;
    margin-top:40px;
}

.see-more a{
    display:inline-block;
    padding:14px 35px;
    background:linear-gradient(135deg,#2563eb,#3b82f6);
    color:#fff;
    text-decoration:none;
    font-weight:bold;
    border-radius:40px;
    transition:.3s;
    box-shadow:0 8px 20px rgba(37,99,235,.25);
}

.see-more a:hover{
    transform:translateY(-3px);
    background:linear-gradient(135deg,#1d4ed8,#2563eb);
}
 </style>
 </head>
 
 <body>
 
 <header>
 <div class="logo">
 <span class="logo-icon">💼</span>
 <span>JobNest</span>
 </div>
 
 <nav>
 <a href="home.php">Home</a>
 <a href="about us.php">About Us</a>
 <a href="<?php echo $isCompanyLoggedIn ? $postJobsLink : 'login.php?redirect=postjob.php'; ?>">Post a Job</a>
 
 <?php if($isCompanyLoggedIn){ ?>
 <a href="companys.php">Dashboard</a>
 <?php } ?>
 </nav>
 
 <div class="auth">
 <?php if($isCompanyLoggedIn){ ?>
 <span class="company-chip">
 <span class="company-initial"><?php echo htmlspecialchars($companyInitial); ?></span>
 <span class="company-name-text"><?php echo htmlspecialchars($companyName); ?></span>
 </span>
 <a href="logout.php"><button class="signup">Logout</button></a>
 <?php } else { ?>
 <a href="login.php"><button class="login">Login</button></a>
 <a href="company_signup.php"><button class="signup">Sign Up</button></a>
 <?php } ?>
 </div>
 </header>
 
 <section class="hero">
 <div class="hero-content-box">
 <h1>Find Your <span>Dream Job</span></h1>
 <p>Search jobs by title, category or type</p>
 
 <div class="search-box">
 <form method="GET" action="home.php#jobs">
 <input type="text" id="home-search-input" name="search" placeholder="Search jobs..." value="">
 
 <?php if($category != ""){ ?>
 <input type="hidden" name="category" value="<?php echo htmlspecialchars($category, ENT_QUOTES); ?>">
 <?php } ?>
 
 <button type="submit" id="search-jobs-btn">Search</button>
 </form>
 </div>
 </div>
 </section>
 
 <section class="categories">
 <div class="cat-slider">
 <button type="button" class="cat-nav" id="cat-prev" aria-label="Previous categories">←</button>
 <div class="cat-grid" id="cat-grid">

 <button class="cat cat-all" data-category="all">All Jobs</button>

 <?php foreach($categories as $categoryOption){ ?>
 <button class="cat cat-item" data-category="<?php echo htmlspecialchars($categoryOption); ?>"><?php echo htmlspecialchars($categoryOption); ?></button>
 <?php } ?>

 </div>
 <button type="button" class="cat-nav" id="cat-next" aria-label="Next categories">→</button>
 </div>
 </section>
 
 <section id="jobs" class="jobs">

 <?php if($successMessage): ?>
 <div style="background:#d1fae5;border:2px solid #6ee7b7;color:#065f46;padding:16px 24px;border-radius:14px;margin-bottom:20px;display:flex;align-items:center;gap:12px;font-weight:600;font-size:15px;">
     <span style="font-size:22px;">✅</span> <?php echo htmlspecialchars($successMessage); ?>
     <a href="manage_applications.php" style="margin-left:auto;background:#059669;color:white;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:13px;">View Applications</a>
 </div>
 <?php endif; ?>
 <?php if($errorMessage): ?>
 <div style="background:#fee2e2;border:2px solid #fca5a5;color:#991b1b;padding:16px 24px;border-radius:14px;margin-bottom:20px;display:flex;align-items:center;gap:12px;font-weight:600;font-size:15px;">
     <span style="font-size:22px;">❌</span> <?php echo htmlspecialchars($errorMessage); ?>
     <a href="postjob.php" style="margin-left:auto;background:#dc2626;color:white;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:13px;">Try Again</a>
 </div>
 <?php endif; ?>

 <h2>Featured Jobs</h2>
 
<div class="featured-wrapper">
    <div class="featured-scroll">
        <div class="job-list" id="featured-list">

<?php
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
?>

<div class="job-card" data-category="<?php echo htmlspecialchars($row['job_category'] ?? 'General'); ?>">
    <div class="job-card-top">
        <div class="company-logo">
            <?php echo strtoupper(substr($row['compay_name'] ?? 'C', 0, 1)); ?>
        </div>
        <div>
            <h3><?php echo htmlspecialchars($row['job_title']); ?></h3>
            <p class="company-name"><?php echo htmlspecialchars($row['compay_name'] ?? 'Company'); ?></p>
        </div>
    </div>

    <div class="job-meta">
        <span>📍 <?php echo htmlspecialchars($row['location'] ?? 'Remote'); ?></span>
        <span>🗂️ <?php echo htmlspecialchars($row['job_type'] ?? 'Full Time'); ?></span>
        <span>💼 <?php echo htmlspecialchars($row['job_category'] ?? 'General'); ?></span>
        <span>💰 <?php echo htmlspecialchars(!empty($row['salary']) ? $row['salary'] : 'Negotiable'); ?></span>
        <span>📅 Closes: <?php echo htmlspecialchars($row['deadline'] ?? 'N/A'); ?></span>
    </div>

    <div class="job-tags">
        <span class="tag"><?php echo htmlspecialchars($row['job_category'] ?? 'General'); ?></span>
        <span class="salary-tag"><?php echo htmlspecialchars(!empty($row['salary']) ? 'Rs ' . $row['salary'] : 'Negotiable'); ?></span>
    </div>

    <div class="job-footer">
        <div class="btn-group">
            <a href="job_details.php?id=<?php echo $row['id']; ?>" class="details-btn">View Details</a>
            <?php if($isUserLoggedIn) { ?>
                <a href="apply_job.php?id=<?php echo $row['id']; ?>" class="apply-btn">Apply Now</a>
            <?php } else { ?>
                <a href="Userlogin.php?redirect=<?php echo urlencode('apply_job.php?id='.$row['id']); ?>" class="apply-btn">Apply Now</a>
            <?php } ?>
        </div>
    </div>
</div>

<?php
    }
} else {
    echo "<div>No jobs found</div>";
}
?>
        </div>
    </div>

    <div class="see-more" id="see-more-wrap" style="display:none;">
        <button id="see-more-btn" class="see-more-btn">See More Jobs</button>
    </div>
</div>

<?php
$conn->close();
?>

</section>
 
 <footer> <div class="footer-container"> <div class="footer-box"> <h3>JobPortal</h3> <p>Find your dream job and connect with top companies in Sri Lanka.</p> </div> <div class="footer-box"> <h3>Quick Links</h3> <a href="home.php">Home</a> <a href="about us.php">About Us</a> <a href="login.php">Login</a> <a href="signup.php">Sign Up</a> </div> <div class="footer-box"> <h3>Contact Us</h3> <p>📧 support@jobportal.com</p> <p>📞 +94 77 123 4567</p> <p>📍 Colombo, Sri Lanka</p> </div> <div class="footer-box"> <h3>Follow Us</h3> <a href="#">Facebook</a> <a href="#">LinkedIn</a> <a href="#">Instagram</a> <a href="#">Twitter</a> </div> </div> <div class="footer-bottom"> © <?php echo date("Y"); ?> JobPortal | All Rights Reserved </div> </footer>
 
 <script>
 document.addEventListener('DOMContentLoaded', function () {
    // Category slider logic
    const catItems = Array.from(document.querySelectorAll('.cat-item'));
    const prevBtn = document.getElementById('cat-prev');
    const nextBtn = document.getElementById('cat-next');
    const pageSize = 5;
    const sliderStorageKey = 'jobPortalCategoryStartIndex';
    let startIndex = 0;

    function getStoredStartIndex() {
        try {
            const storedValue = Number(window.localStorage.getItem(sliderStorageKey));
            if (Number.isInteger(storedValue) && storedValue >= 0 && storedValue < catItems.length) {
                return storedValue;
            }
        } catch (error) {
            // Ignore storage issues and fall back to the default position.
        }

        return 0;
    }

    function saveStartIndex() {
        try {
            window.localStorage.setItem(sliderStorageKey, String(startIndex));
        } catch (error) {
            // Ignore storage issues and keep the UI working.
        }
    }

    function renderCategories() {
        catItems.forEach((item, index) => {
            item.style.display = (index >= startIndex && index < startIndex + pageSize) ? '' : 'none';
        });

        if (prevBtn) prevBtn.disabled = startIndex === 0;
        if (nextBtn) nextBtn.disabled = startIndex + pageSize >= catItems.length;
        saveStartIndex();
    }

    startIndex = getStoredStartIndex();

    if (prevBtn) prevBtn.addEventListener('click', function () { startIndex = Math.max(0, startIndex - pageSize); renderCategories(); });
    if (nextBtn) nextBtn.addEventListener('click', function () { startIndex = Math.min(catItems.length, startIndex + pageSize); renderCategories(); });
    renderCategories();

    // Featured jobs: client-side display management and category highlight
    const jobCards = Array.from(document.querySelectorAll('.job-card'));
    const seeMoreWrap = document.getElementById('see-more-wrap');
    const seeMoreBtn = document.getElementById('see-more-btn');
    const featuredList = document.getElementById('featured-list');
    const searchInput = document.getElementById('home-search-input');
    const catButtons = Array.from(document.querySelectorAll('.cat'));
    const selectedCategory = '<?php echo addslashes($category); ?>';

    if (searchInput) {
        searchInput.value = '';
    }

    function setActiveCategory(category) {
        catButtons.forEach(btn => {
            const buttonCategory = (btn.dataset.category || btn.textContent || 'all').toLowerCase();
            const normalizedCategory = (category || 'all').toLowerCase();
            btn.classList.toggle('active', buttonCategory === normalizedCategory);
        });
    }

    function initCards() {
        jobCards.forEach((card, idx) => {
            card.dataset.index = idx;
            const cat = card.getAttribute('data-category') || card.querySelector('.company-name')?.dataset?.category || '';
            if (!card.dataset.category) {
                card.dataset.category = cat.trim();
            }
            card.classList.remove('hidden-card');
            card.classList.add('revealed');
            card.style.display = '';
        });

        if (seeMoreWrap) {
            seeMoreWrap.style.display = 'none';
        }
    }

    function revealAllCards() {
        jobCards.forEach((card) => {
            card.classList.remove('hidden-card');
            card.classList.add('revealed');
            card.style.display = '';
        });
        if (seeMoreWrap) {
            seeMoreWrap.style.display = 'none';
        }
        featuredList.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (seeMoreBtn) {
        seeMoreBtn.addEventListener('click', function () { revealAllCards(); });
    }

    catButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const cat = btn.dataset.category || btn.textContent || 'all';
            const targetUrl = cat === 'all' ? 'home.php#jobs' : 'home.php?category=' + encodeURIComponent(cat) + '#jobs';

            window.location.href = targetUrl;
        });
    });

    setActiveCategory(selectedCategory || 'all');
    initCards();
 });
 </script>
 
 </body>
 </html>