<?php

session_start();

include 'db.php';

$companyLoggedIn = isset($_SESSION['company_id']);
$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : '';
$companyInitial = $companyName ? strtoupper(substr($companyName, 0, 1)) : 'C';

$existing_categories = [];
$cat_result = mysqli_query($conn, "SELECT DISTINCT job_category FROM jobs WHERE job_category IS NOT NULL AND TRIM(job_category) <> '' ORDER BY job_category");
while($cat_row = mysqli_fetch_assoc($cat_result)){
    $existing_categories[] = $cat_row['job_category'];
}

$skills_result = $conn->query("SELECT id, name FROM skills ORDER BY name");
$skills = [];
while ($skill_row = $skills_result->fetch_assoc()) {
    $skills[] = $skill_row;
}

$qualifications_result = $conn->query("SELECT MIN(id) AS id, name, field_name, level_name, category FROM qualifications GROUP BY name, field_name, level_name, category ORDER BY category, name");
$qualifications = [];
while ($qual_row = $qualifications_result->fetch_assoc()) {
    $qualifications[] = $qual_row;
}

$qualification_json = json_encode($qualifications);
$initial_category = isset($_GET['category']) ? trim($_GET['category']) : '';

$requirements_result = $conn->query("SELECT id, name, key_name, input_type, is_file FROM requirement_types ORDER BY name");
$requirement_types = [];
while ($req_row = $requirements_result->fetch_assoc()) {
    $requirement_types[] = $req_row;
}


if(!isset($_SESSION['company_id'])){

header("Location: company_login.php?redirect=postjob.php");

exit();

}


require_once 'includes/company_access_check.php';
// Check for active membership
$company_id = $_SESSION['company_id'];
$membership_check = $conn->query("
SELECT * FROM payments 
WHERE company_id='$company_id' 
AND status IN ('verified','completed') 
AND expiry_date >= CURDATE()
ORDER BY expiry_date DESC 
LIMIT 1
");

if($membership_check->num_rows == 0){
    // No active membership, redirect to membership page
    header("Location: company_membership.php");
    exit();
}



?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Post a Job</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

/* BODY */

body{

    min-height:100vh;

    background:
    linear-gradient(
    135deg,
    #eef2ff,
    #dbeafe,
    #f8fafc);

    overflow-x:hidden;
}

/* BACKGROUND SHAPES */

.shape1,
.shape2,
.shape3{

    position:absolute;

    border-radius:50%;

    filter:blur(90px);

    z-index:-1;
}

.shape1{

    width:300px;
    height:300px;

    background:#60a5fa;

    top:-100px;
    left:-80px;
}

.shape2{

    width:250px;
    height:250px;

    background:#818cf8;

    right:-80px;
    top:150px;
}

.shape3{

    width:280px;
    height:280px;

    background:#93c5fd;

    bottom:-100px;
    left:35%;
}

/* NAVBAR */

.navbar{

    width:100%;

    padding:18px 60px;

    display:flex;
    justify-content:space-between;
    align-items:center;

    background:rgba(255,255,255,0.35);

    backdrop-filter:blur(14px);

    border-bottom:1px solid rgba(255,255,255,0.3);

    position:sticky;
    top:0;
    z-index:100;
}

/* LOGO */

.logo{

    font-size:30px;
    font-weight:bold;
    color:#111827;
    display:flex;
    align-items:center;
    gap:10px;
}

.logo-icon{
    color:#f97316;
}

/* NAV LINKS */

.nav-links{

    display:flex;
    align-items:center;
    gap:20px;
}

.nav-links a{

    text-decoration:none;

    color:#111827;

    font-size:16px;

    padding:10px 18px;

    border-radius:12px;

    transition:0.3s;
}

.nav-links a:hover{

    background:rgba(255,255,255,0.6);
}

.active{

    background:white;

    box-shadow:0 2px 8px rgba(0,0,0,0.08);
}

/* AUTH BUTTONS */

.auth-buttons{

    display:flex;
    gap:12px;
}

.login-btn,
.signup-btn{

    padding:10px 22px;

    border-radius:12px;

    font-size:15px;

    cursor:pointer;

    transition:0.3s;

    border:none;
}

/* LOGIN */

.login-btn{

    background:white;

    color:#111827;

    box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.login-btn:hover{

    transform:translateY(-2px);
}

/* SIGNUP */

.signup-btn{

    background:#2563eb;

    color:white;
}

.signup-btn:hover{

    background:#1d4ed8;

    transform:translateY(-2px);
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
    margin-right:8px;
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

/* MAIN */

.main{

    width:100%;

    padding:50px 70px;
}

/* TOP */

.top{

    margin-bottom:30px;
}

.top h1{

    font-size:48px;

    color:#111827;

    margin-bottom:12px;
}

.top p{

    color:#4b5563;

    font-size:18px;

    max-width:700px;

    line-height:1.7;
}

/* FORM BOX */

.form-box{

    background:rgba(255,255,255,0.45);

    backdrop-filter:blur(16px);

    border:1px solid rgba(255,255,255,0.4);

    border-radius:28px;

    padding:40px;

    box-shadow:0 8px 25px rgba(0,0,0,0.08);
}

/* GRID */

.form-grid{

    display:grid;

    grid-template-columns:1fr 1fr;

    gap:22px;
}

/* INPUT GROUP */

.input-group{

    margin-bottom:18px;
}

.input-group label{

    display:block;

    margin-bottom:8px;

    font-weight:600;

    color:#111827;
}

/* INPUTS */

.input-group input,
.input-group select,
.input-group textarea{

    width:100%;

    padding:15px;

    border-radius:14px;

    border:1px solid #d1d5db;

    background:rgba(255,255,255,0.7);

    font-size:15px;

    outline:none;

    transition:0.3s;
}

.input-group input:focus,
.input-group select:focus,
.input-group textarea:focus{

    border-color:#2563eb;

    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

.checkbox-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:12px;
    padding:16px;
    border-radius:18px;
    border:1px solid #d1d5db;
    background:#f8fbff;
    max-height:320px;
    overflow:auto;
}

.checkbox-card {
    display:flex;
    align-items:center;
    gap:12px;
    padding:14px 12px;
    border-radius:16px;
    background:#ffffff;
    border:1px solid #e2e8f0;
    transition:all .2s ease;
    cursor:pointer;
}

.checkbox-card:hover {
    border-color:#2563eb;
    box-shadow:0 10px 22px rgba(37,99,235,0.14);
}

.checkbox-card input[type="checkbox"] {
    width:18px;
    height:18px;
    accent-color:#2563eb;
}

.checkbox-card span {
    font-size:14px;
    color:#1f2937;
    font-weight:600;
}

#additional-other-wrapper {
    margin-top:12px;
}

#additional-other-wrapper input{
    width:100%;
}

/* FULL */

.full{

    grid-column:1/3;
}

/* BUTTONS */

.buttons{

    margin-top:25px;

    display:flex;

    gap:15px;
}

/* BUTTON */

.btn{

    padding:14px 30px;

    border:none;

    border-radius:14px;

    cursor:pointer;

    font-size:16px;

    transition:0.3s;
}

/* POST BUTTON */

.post-btn{

    background:#2563eb;

    color:white;

    font-weight:bold;
}

.post-btn:hover{

    background:#1d4ed8;

    transform:translateY(-2px);
}

/* RESET BUTTON */

.reset-btn{

    background:white;

    color:#111827;

    border:1px solid #d1d5db;
}

.reset-btn:hover{

    background:#f3f4f6;
}

/* RESPONSIVE */

@media(max-width:950px){

    .form-grid{

        grid-template-columns:1fr;
    }

    .full{

        grid-column:auto;
    }

    .navbar{

        flex-direction:column;

        gap:20px;

        padding:20px;
    }

    .nav-links{

        flex-wrap:wrap;

        justify-content:center;
    }

    .main{

        padding:30px;
    }

}

@media(max-width:650px){

    .top h1{

        font-size:35px;
    }

    .top p{

        font-size:16px;
    }

    .auth-buttons{

        width:100%;

        justify-content:center;
    }

}

</style>
</head>

<body>

<!-- BACKGROUND SHAPES -->

<div class="shape1"></div>
<div class="shape2"></div>
<div class="shape3"></div>

<!-- NAVBAR -->

<div class="navbar">

    <!-- LOGO -->

    <div class="logo">
        <i class="fa-solid fa-briefcase logo-icon"></i>
        <span>JobNest</span>
    </div>

    <!-- NAVIGATION -->

    <div class="nav-links">

        <a href="home.php">
            Home
        </a>

        <a href="about us.php">
            About Us
        </a>

        <a href="#" class="active">
            Post Jobs
        </a>

        <a href="companys.php">
            Dashboard
        </a>

    </div>

    <!-- BUTTONS -->

    <div class="auth-buttons">

        <?php if($companyLoggedIn){ ?>
        <span class="company-chip">
            <span class="company-initial"><?php echo htmlspecialchars($companyInitial); ?></span>
            <span class="company-name-text"><?php echo htmlspecialchars($companyName); ?></span>
        </span>
        <a href="logout.php"><button class="signup-btn">Logout</button></a>
        <?php } else { ?>
        <a href="company_login.php"><button class="login-btn">Login</button></a>
        <a href="company_signup.php"><button class="signup-btn">Sign Up</button></a>
        <?php } ?>

    </div>

</div>

<!-- MAIN -->

<div class="main">

    <!-- TOP -->

    <div class="top">

        <h1>Post a New Job</h1>

        <p>
            Create professional job vacancies and connect with
            talented candidates through your recruitment platform.
        </p>

    </div>

    <!-- FORM -->

    <div class="form-box">

<form
action="dynamic_job_processor.php"
method="POST">
            <?php if(isset($_SESSION['error_message'])): ?>
            <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:14px 18px;border-radius:12px;margin-bottom:18px;font-weight:600;">
                âŒ <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            </div>
            <?php endif; ?>
            <div class="form-grid">
                <div class="input-group">

                    <label>Company Name</label>

                    <input type="text" name="company_name" value="<?php echo htmlspecialchars($companyName); ?>" placeholder="Enter Company Name" readonly>

                </div>

                <!-- JOB TITLE -->

                <div class="input-group">

                    <label>Job Title</label>

                    <input type="text" name="job_title" id="job-title-input" list="job_titles" placeholder="Type or select a Job Title" required>
                    <datalist id="job_titles">
                        <option value="Software Engineer">
                        <option value="Web Developer">
                        <option value="Data Analyst">
                        <option value="Graphic Designer">
                        <option value="UI/UX Designer">
                        <option value="Marketing Executive">
                        <option value="Sales Manager">
                        <option value="Project Manager">
                        <option value="Teacher">
                    </datalist>

                </div>

                <!-- CATEGORY -->

                <div class="input-group">

                    <label>Job Category</label>

                    <input type="text" name="job_category" list="job_categories" placeholder="Type or select a category" required>

                    <datalist id="job_categories">
                        <?php foreach($existing_categories as $category){ ?>
                        <option value="<?php echo htmlspecialchars($category); ?>">
                        <?php } ?>
                    </datalist>

                </div>

                <!-- LOCATION -->

                <div class="input-group">

                    <label>Location</label>

                    <input type="text" name="location" placeholder="Enter Location">

                </div>

                <!-- JOB TYPE -->

                <div class="input-group">

                    <label>Job Type</label>

                    <select name="job_type">

                        <option>Full Time</option>

                        <option>Part Time</option>

                        <option>Remote</option>

                        <option>Internship</option>

                    </select>

                </div>

                <!-- SALARY -->

                <div class="input-group">

                    <label>Salary Range</label>

                    <input type="text" name="salary">

                </div>

                <!-- DEADLINE -->

                <div class="input-group">

                    <label>Application Deadline</label>

                    <input type="date" name="deadline">
                </div>

                <!-- EXPERIENCE -->

                <div class="input-group">

                    <label>Experience Level</label>

                   <select name="experience">

                        <option>Entry Level</option>

                        <option>Mid Level</option>

                        <option>Senior Level</option>

                    </select>

                </div>

                <div class="input-group">

                    <label>Minimum Experience (Years)</label>

                    <input type="number" name="minimum_experience" min="0" value="0">

                </div>

                <div class="input-group">

                    <label>Minimum Qualification</label>

                    <select name="minimum_qualification_id" id="qualification-select">
                        <option value="">Select Qualification</option>
                    </select>

                    <div id="preferred-grade-wrapper" style="margin-top:10px; display:none;">
                        <label>Class / Grade (optional)</label>
                        <select name="preferred_qualification_grade" id="preferred-grade-select">
                            <option value="">Not Specified</option>
                            <option>First Class</option>
                            <option>Second Class Upper</option>
                            <option>Second Class Lower</option>
                            <option>Pass</option>
                            <option>Merit</option>
                            <option>Distinction</option>
                            <option>Credit</option>
                            <option>Not Specified</option>
                        </select>
                    </div>

                </div>

                <!-- VACANCIES -->

                <div class="input-group">

                    <label>Number of Vacancies</label>

                    <input type="number" name="vacancies">

                </div>

                <!-- DESCRIPTION -->

                <div class="input-group full">

                    <label>Job Description</label>

                    <textarea name="description"></textarea>

                </div>

                <div class="input-group full">
                    <label style="font-weight: bold; margin-bottom: 8px; width: 100%;">Required Skills</label>
                    <div style="display:flex; gap:10px; margin-bottom:10px; width:100%;">
                        <input type="text" id="skill-input" placeholder="Type a skill and press Add or Enter" style="flex:1;">
                        <button type="button" id="add-skill-btn" style="width:auto; padding:10px 20px; background:#2563eb; color:white; border:none; border-radius:8px; font-weight:600; cursor:pointer; transition:0.2s; margin-top:0;">Add</button>
                    </div>
                    <div id="skills-tags-container" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:4px;"></div>
                    <input type="hidden" name="skills_list" id="skills-list-input" value="[]">
                </div>

                <div class="input-group full">
                    <label>Additional Requirements</label>
                    <div id="additional-requirements" class="checkbox-grid">
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Degree">
                            <span>Degree</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Diploma">
                            <span>Diploma</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="HND">
                            <span>HND</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Certificate">
                            <span>Certificate</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Vocational Qualification">
                            <span>Vocational Qualification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="O/L">
                            <span>O/L</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="A/L">
                            <span>A/L</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Bachelor's Degree">
                            <span>Bachelor's Degree</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Master's Degree">
                            <span>Master's Degree</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="PhD">
                            <span>PhD</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Professional Certification">
                            <span>Professional Certification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Teaching Certification">
                            <span>Teaching Certification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Medical Registration">
                            <span>Medical Registration</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Engineering Certification">
                            <span>Engineering Certification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Driving License">
                            <span>Driving License</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Heavy Vehicle License">
                            <span>Heavy Vehicle License</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Language Proficiency">
                            <span>Language Proficiency</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Work Experience">
                            <span>Work Experience</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Portfolio Required">
                            <span>Portfolio Required</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Technical Skills">
                            <span>Technical Skills</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Trade Certification">
                            <span>Trade Certification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Safety Certification">
                            <span>Safety Certification</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Computer Literacy">
                            <span>Computer Literacy</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Communication Skills">
                            <span>Communication Skills</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Leadership Skills">
                            <span>Leadership Skills</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Teamwork Skills">
                            <span>Teamwork Skills</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Customer Service Skills">
                            <span>Customer Service Skills</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" name="additional_requirements[]" value="Any Other Requirement" id="additional-other-checkbox">
                            <span>Any Other Requirement</span>
                        </label>
                    </div>
                    <div id="additional-other-wrapper" style="display:none;">
                        <label>Please specify other requirement</label>
                        <input type="text" name="additional_other_text" id="additional_other_text" placeholder="Enter custom requirement">
                    </div>
                </div>

                <!-- REQUIREMENTS -->

                <div class="input-group full">

                    <label>Additional Notes</label>

                    <textarea name="requirements"></textarea>
                </div>

            </div>

            <!-- BUTTONS -->

            <div class="buttons">

                <button type="submit"
                class="btn post-btn">

                    <i class="fa-solid fa-paper-plane"></i>

                    Post Job

                </button>

                <button type="reset"
                class="btn reset-btn">

                    <i class="fa-solid fa-rotate"></i>

                    Reset

                </button>

            </div>

        </form>

    </div>

</div>



</body>
<script>
(function(){
    var qualifications = <?php echo $qualification_json ?: '[]'; ?>;
    var categoryInput = document.querySelector('input[name="job_category"]');
    var qualSelect = document.getElementById('qualification-select');

    function normalize(value) {
        return String(value || '').trim().toLowerCase();
    }

    function labelFor(option) {
        var label = option.name || '';
        var parts = [];
        if (option.field_name) parts.push(option.field_name);
        if (option.level_name) parts.push(option.level_name);
        if (parts.length) {
            label += ' (' + parts.join(' - ') + ')';
        }
        return label;
    }

    function matchesCategory(optionCategory, selectedCategory) {
        var optionNorm = normalize(optionCategory);
        var selectedNorm = normalize(selectedCategory);
        if (!optionNorm) {
            return true;
        }
        if (optionNorm === 'general') {
            return true;
        }
        if (!selectedNorm) {
            return true;
        }
        return selectedNorm.indexOf(optionNorm) !== -1 || optionNorm.indexOf(selectedNorm) !== -1;
    }

    function refreshQualifications() {
        var selectedCategory = categoryInput ? categoryInput.value : '';
        qualSelect.innerHTML = '<option value="">Select Qualification</option>';
        qualifications.forEach(function(q) {
            if (matchesCategory(q.category, selectedCategory)) {
                var opt = document.createElement('option');
                opt.value = q.id;
                opt.textContent = labelFor(q);
                if (q.level_name) opt.setAttribute('data-level', q.level_name);
                qualSelect.appendChild(opt);
            }
        });
        // Trigger change to update grade visibility
        var evt = new Event('change');
        qualSelect.dispatchEvent(evt);
    }

    if (categoryInput && qualSelect) {
        categoryInput.addEventListener('input', refreshQualifications);
        qualSelect.addEventListener('change', function() {
            var sel = qualSelect.options[qualSelect.selectedIndex];
            var level = sel ? (sel.getAttribute('data-level') || '').toLowerCase() : '';
            var wrapper = document.getElementById('preferred-grade-wrapper');
            if (level === 'degree' || level === 'master' || level === 'phd') {
                wrapper.style.display = '';
            } else {
                wrapper.style.display = 'none';
                document.getElementById('preferred-grade-select').value = '';
            }
        });
        // Additional requirements 'Any Other' toggle
        var addReq = document.getElementById('additional-requirements');
        var otherWrapper = document.getElementById('additional-other-wrapper');
        var otherText = document.getElementById('additional_other_text');
        function updateOtherRequirementVisibility() {
            var showOther = false;
            if (addReq) {
                addReq.querySelectorAll('input[type="checkbox"]').forEach(function(chk) {
                    if (chk.value === 'Any Other Requirement' && chk.checked) {
                        showOther = true;
                    }
                });
            }
            if (otherWrapper) {
                otherWrapper.style.display = showOther ? '' : 'none';
            }
            if (!showOther && otherText) {
                otherText.value = '';
            }
        }
        if (addReq) {
            addReq.addEventListener('change', updateOtherRequirementVisibility);
            updateOtherRequirementVisibility();
        }

        // Job Title skill recommendation and tag input logic
        var jobTitleInput = document.getElementById('job-title-input');
        var skillsArray = [];
        var skillInput = document.getElementById('skill-input');
        var addSkillBtn = document.getElementById('add-skill-btn');
        var skillsContainer = document.getElementById('skills-tags-container');
        var skillsHiddenInput = document.getElementById('skills-list-input');

        function updateSkillsJSON() {
            if (skillsHiddenInput) {
                skillsHiddenInput.value = JSON.stringify(skillsArray);
            }
        }

        function addSkill(skillName) {
            skillName = skillName.trim();
            if (skillName === '') return;
            
            // Case-insensitive duplicate check
            var lowerSkills = skillsArray.map(function(s) { return s.toLowerCase(); });
            if (lowerSkills.indexOf(skillName.toLowerCase()) !== -1) {
                if (skillInput) skillInput.value = '';
                return;
            }
            
            skillsArray.push(skillName);
            updateSkillsJSON();

            // Render tag
            var tag = document.createElement('span');
            tag.className = 'skill-tag';
            tag.style.background = '#eff6ff';
            tag.style.border = '1px solid #3b82f6';
            tag.style.color = '#1d4ed8';
            tag.style.padding = '6px 14px';
            tag.style.borderRadius = '999px';
            tag.style.fontSize = '0.9rem';
            tag.style.fontWeight = '500';
            tag.style.display = 'inline-flex';
            tag.style.alignItems = 'center';
            tag.style.gap = '6px';
            tag.style.marginTop = '4px';
            tag.style.marginBottom = '4px';
            tag.style.marginRight = '8px';

            tag.innerHTML = htmlEntities(skillName) + ' <i class="fas fa-times remove-tag" style="cursor:pointer;color:#ef4444;font-size:0.85rem;" data-name="' + htmlEntities(skillName) + '"></i>';
            if (skillsContainer) skillsContainer.appendChild(tag);
            
            if (skillInput) skillInput.value = '';
        }

        function htmlEntities(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        if (skillsContainer) {
            skillsContainer.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-tag')) {
                    var nameToRemove = e.target.getAttribute('data-name');
                    skillsArray = skillsArray.filter(function(s) {
                        return s.toLowerCase() !== nameToRemove.toLowerCase();
                    });
                    updateSkillsJSON();
                    e.target.closest('.skill-tag').remove();
                }
            });
        }

        if (addSkillBtn && skillInput) {
            addSkillBtn.addEventListener('click', function() {
                addSkill(skillInput.value);
            });
        }

        if (skillInput) {
            skillInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addSkill(this.value);
                }
            });
        }

        if (jobTitleInput) {
            var jobSkillsMap = {
                "software engineer": ["PHP", "MySQL", "HTML", "CSS", "JavaScript", "Python", "Project Management"],
                "web developer": ["PHP", "MySQL", "HTML", "CSS", "JavaScript", "Design"],
                "data analyst": ["Python", "MySQL", "Excel", "Project Management"],
                "graphic designer": ["Design", "Communication"],
                "ui/ux designer": ["Design", "HTML", "CSS", "JavaScript", "Communication"],
                "marketing executive": ["Communication", "Public Speaking", "Leadership", "Excel"],
                "sales manager": ["Communication", "Leadership", "Public Speaking", "Excel"],
                "project manager": ["Project Management", "Leadership", "Communication", "Excel"],
                "teacher": ["Teaching", "Communication", "Public Speaking", "Leadership"]
            };

            jobTitleInput.addEventListener('input', function() {
                var selectedTitle = this.value.trim().toLowerCase();
                
                // Clear tags
                skillsArray = [];
                if (skillsContainer) skillsContainer.innerHTML = '';
                updateSkillsJSON();
                
                // Auto add recommended
                if (jobSkillsMap[selectedTitle]) {
                    var recommendedSkills = jobSkillsMap[selectedTitle];
                    recommendedSkills.forEach(function(skill) {
                        addSkill(skill);
                    });
                }
            });
        }

        refreshQualifications();
    }
})();
</script>
</body>
</html>
