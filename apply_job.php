
<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])){
    $redirect = isset($_GET['id']) ? 'apply_job.php?id=' . urlencode($_GET['id']) : 'apply_job.php';
    header("Location: Userlogin.php?redirect=" . urlencode($redirect));
    exit();
}

if(!isset($_GET['id'])){
    die("Job ID Missing");
}

$id = (int)$_GET['id'];

// Check whether the job exists and is not expired
$result = $conn->query(" 
    SELECT j.*, c.company_name,
           q.name AS minimum_qualification_name,
           q.field_name AS minimum_qualification_field,
           q.level_name AS minimum_qualification_level
    FROM jobs j
    LEFT JOIN companies c ON c.id = j.company_id
    LEFT JOIN qualifications q ON q.id = j.minimum_qualification_id
    WHERE j.id=$id
    AND (j.deadline >= CURDATE() OR j.deadline IS NULL)
");

if($result->num_rows > 0){
    $job = $result->fetch_assoc();
    $minimum_qualification_display = 'No Minimum Qualification Required';
    if (!empty($job['minimum_qualification_name'])) {
        $minimum_qualification_display = htmlspecialchars($job['minimum_qualification_name']);
        if (!empty($job['minimum_qualification_field']) || !empty($job['minimum_qualification_level'])) {
            $minimum_qualification_display .= ' (' . htmlspecialchars(trim(($job['minimum_qualification_field'] ?? '') . ' ' . ($job['minimum_qualification_level'] ?? '')), ENT_QUOTES) . ')';
        }
    }
    $no_qualification_result = $conn->query("SELECT id FROM qualifications WHERE LOWER(TRIM(name)) = 'no qualifications' LIMIT 1");
    if ($no_qualification_result && $no_qualification_result->num_rows === 0) {
        $conn->query("INSERT INTO qualifications (name, field_name, level_name, category) VALUES ('No Qualifications', '', '', '')");
        $no_qualification_id = (int)$conn->insert_id;
    } else {
        $no_qualification_id = $no_qualification_result && $no_qualification_result->num_rows > 0 ? (int)$no_qualification_result->fetch_assoc()['id'] : null;
    }

    $job_category_value = trim((string)($job['job_category'] ?? ''));
    $category_condition = "WHERE category = '' OR category IS NULL";
    if ($job_category_value !== '') {
        $category_condition = "WHERE LOWER(category) = LOWER('" . $conn->real_escape_string($job_category_value) . "') OR category = '' OR category IS NULL";
    }

    $qualifications_result = $conn->query("SELECT id, name, field_name, level_name FROM qualifications " . $category_condition . " ORDER BY name");
    $qualifications = [];
    while ($row = $qualifications_result->fetch_assoc()) {
        $qualifications[] = $row;
    }

    if ($no_qualification_id !== null) {
        array_unshift($qualifications, [
            'id' => $no_qualification_id,
            'name' => 'No Qualifications',
            'field_name' => '',
            'level_name' => ''
        ]);
    }
    $skills_result = $conn->query("SELECT s.id, s.name FROM skills s JOIN job_skills js ON js.skill_id = s.id WHERE js.job_id = $id ORDER BY s.name");
    $skills = [];
    while ($row = $skills_result->fetch_assoc()) {
        $skills[] = $row;
    }
    $job_category_value = trim((string)($job['job_category'] ?? ''));
    $category_condition = "WHERE category = '' OR category IS NULL";
    if ($job_category_value !== '') {
        $escapedCategory = $conn->real_escape_string($job_category_value);
        $category_condition = "WHERE category = '' OR category IS NULL OR LOWER('" . $escapedCategory . "') LIKE CONCAT('%', LOWER(category), '%') OR LOWER(category) LIKE CONCAT('%', LOWER('" . $escapedCategory . "'), '%')";
    }
    $qualifications_result = $conn->query("SELECT MIN(id) AS id, name, field_name, level_name FROM qualifications " . $category_condition . " GROUP BY name, field_name, level_name ORDER BY name");
    $qualifications = [];
    while ($row = $qualifications_result->fetch_assoc()) {
        $qualifications[] = $row;
    }
    $job_requirements_result = $conn->query("SELECT jr.id, jr.requirement_type_id, jr.requirement_value, jr.comparison_operator, jr.is_required, rt.name, rt.key_name, rt.input_type, rt.is_file FROM job_requirements jr JOIN requirement_types rt ON rt.id = jr.requirement_type_id WHERE jr.job_id = $id ORDER BY jr.id");
    $job_requirements = [];
    while ($row = $job_requirements_result->fetch_assoc()) {
        $job_requirements[] = $row;
    }
    // Load additional requirements saved with the job
    $job_additional_requirements = [];
    $jar = $conn->query("SELECT id, requirement_name FROM job_additional_requirements WHERE job_id = $id ORDER BY id");
    while ($r = $jar->fetch_assoc()) {
        $job_additional_requirements[] = $r;
    }
    $languages_result = $conn->query("SELECT id, name FROM languages ORDER BY name");
    $languages = [];
    while ($row = $languages_result->fetch_assoc()) {
        $languages[] = $row;
    }
}else{
    die("
    <h2 style='font-family:Arial;color:red;text-align:center;margin-top:50px;'>
        This job has expired or is no longer available.
    </h2>

    <div style='text-align:center;margin-top:20px;'>
        <a href='home.php'
           style='padding:12px 25px;
                  background:#007bff;
                  color:white;
                  text-decoration:none;
                  border-radius:8px;'>
            Back to Home
        </a>
    </div>
    ");
}
?>



<!DOCTYPE html>
<html>
<head>

<title>Apply for Job</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial, sans-serif;
}

body{
background:#f4f6f9;
padding:40px 20px;
}

.top-links{
display:flex;
justify-content:space-between;
align-items:center;
max-width:800px;
margin:0 auto 20px;
}

.nav-link{
text-decoration:none;
background:#fff;
color:#007bff;
padding:10px 14px;
border-radius:8px;
box-shadow:0 2px 8px rgba(0,0,0,0.08);
font-weight:bold;
}

.nav-link:hover{
background:#007bff;
color:#fff;
}

.container{
max-width:800px;
margin:auto;
}

form{
background:#fff;
padding:35px;
border-radius:12px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

h2{
text-align:center;
margin-bottom:25px;
color:#333;
}

.section-title{
margin-top:25px;
margin-bottom:10px;
padding-bottom:5px;
border-bottom:2px solid #28a745;
color:#28a745;
font-size:18px;
}

input,
textarea,
select{
width:100%;
padding:12px;
margin-top:8px;
margin-bottom:15px;
border:1px solid #ccc;
border-radius:6px;
font-size:15px;
}

textarea{
resize:vertical;
min-height:100px;
}

label{
font-weight:bold;
color:#444;
}

button{
width:100%;
padding:14px;
background:#28a745;
color:white;
border:none;
border-radius:6px;
font-size:16px;
cursor:pointer;
margin-top:15px;
}

button:hover{
background:#218838;
}

.job-name{
color:#007bff;
}
.job-info{
background:#f8f9fa;
padding:20px;
border-left:5px solid #28a745;
border-radius:8px;
margin-bottom:25px;
}

.job-info h3{
color:#007bff;
margin-bottom:10px;
}

.job-info p{
margin-bottom:8px;
line-height:1.6;
color:#555;
}
    .checkbox-grid{
        display:grid;
        gap:12px;
        grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
        margin-top:12px;
    }
    .requirement-card{
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-radius:16px;
        padding:16px;
        box-shadow:0 2px 8px rgba(15,23,42,0.05);
    }
    .requirement-card strong{
        display:block;
        margin-bottom:10px;
        color:#0f172a;
        font-size:0.97rem;
    }
    .checkbox-options{
        display:flex;
        flex-wrap:wrap;
        gap:10px;
    }
    .checkbox-chip{
        display:flex;
        align-items:center;
        gap:10px;
        padding:12px 14px;
        border:1px solid #cbd5e1;
        border-radius:14px;
        background:linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        box-shadow:0 2px 8px rgba(15,23,42,0.05);
        cursor:pointer;
        font-size:0.92rem;
        min-height:54px;
        transition:all 0.18s ease;
    }
    .checkbox-chip:hover{
        transform:translateY(-1px);
        border-color:#28a745;
        box-shadow:0 6px 18px rgba(15,23,42,0.09);
    }
    .checkbox-chip input{
        width:auto;
        margin:0;
        accent-color:#28a745;
    }
    .checkbox-chip span{
        font-weight:600;
        color:#1f2937;
        line-height:1.35;
    }
    .requirement-card input[type="text"],
    .requirement-card select,
    .requirement-card input[type="file"]{
        width:100%;
        margin-top:8px;
    }
</style>

</head>

<body>

<div class="top-links">
<a href="home.php" class="nav-link">← Back to Home</a>
<a href="applicant.php" class="nav-link">Go to Applicant Dashboard</a>
</div>

<div class="container">

<form
action="dynamic_apply_processor.php"
method="POST"
enctype="multipart/form-data">

<h2>

Apply for
<span class="job-name">
<?php echo $job['job_title']; ?>
</span>

</h2>

<input
type="hidden"
name="job_id"
value="<?php echo $job['id']; ?>">

<input
type="hidden"
name="job_title"
value="<?php echo $job['job_title']; ?>">
<div class="job-info">

<h3><?php echo htmlspecialchars($job['job_title']); ?></h3>

<p>
<strong>Category:</strong>
<?php echo isset($job['job_category']) ? htmlspecialchars($job['job_category']) : 'N/A'; ?>
</p>

<p>
<strong>Location:</strong>
<?php echo isset($job['location']) ? htmlspecialchars($job['location']) : 'N/A'; ?>
</p>

<p>
<strong>Closing Date:</strong>
<?php echo isset($job['deadline']) ? htmlspecialchars($job['deadline']) : 'N/A'; ?>
</p>


</div>
<div class="section-title">
Personal Information
</div>

<label>Full Name</label>
<input
type="text"
name="full_name"
required>

<label>Email Address</label>
<input
type="email"
name="email"
required>

<label>Phone Number</label>
<input
type="text"
name="phone"
required>

<label>Address</label>
<input
type="text"
name="address"
required>

<label>NIC Number</label>
<input
type="text"
name="nic"
required>

<label>Date of Birth</label>
<input
type="date"
name="dob"
required>

<label>Gender</label>
<select name="gender">
<option>Male</option>
<option>Female</option>
<option>Other</option>
</select>

<div class="section-title">
Professional Details
</div>

<label>Qualification</label>
<select name="qualification_id" required>
<?php foreach($qualifications as $qualification){ ?>
<?php
$qualification_label = trim((string)($qualification['name'] ?? ''));
if (!empty($qualification['field_name']) || !empty($qualification['level_name'])) {
    $qualification_label .= ' (' . trim((string)($qualification['field_name'] ?? '') . ' - ' . (string)($qualification['level_name'] ?? '')) . ')';
}
?>
<option value="<?php echo (int)$qualification['id']; ?>" data-level="<?php echo htmlspecialchars($qualification['level_name'] ?? ''); ?>"><?php echo htmlspecialchars($qualification_label); ?></option>
<?php } ?>
</select>

<div id="qualification-grade-wrapper" style="margin-top:10px; display:none;">
    <label>Class / Grade (optional)</label>
    <select name="qualification_grade" id="qualification-grade-select">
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

<script>
document.addEventListener('DOMContentLoaded', function(){
    var qualSelect = document.querySelector('select[name="qualification_id"]');
    var wrapper = document.getElementById('qualification-grade-wrapper');
    var gradeSelect = document.getElementById('qualification-grade-select');
    function updateGradeVisibility(){
        var sel = qualSelect.options[qualSelect.selectedIndex];
        var level = sel ? (sel.getAttribute('data-level') || '').toLowerCase() : '';
        if (level === 'degree' || level === 'master' || level === 'phd') {
            wrapper.style.display = '';
        } else {
            wrapper.style.display = 'none';
            gradeSelect.value = '';
        }
    }
    qualSelect.addEventListener('change', updateGradeVisibility);
    updateGradeVisibility();
});
</script>

<label>Years of Experience</label>
<input type="number" name="experience_years" min="0" required>

<label>Skills</label>
<div style="display:flex;flex-wrap:wrap;gap:10px;">
<?php if(!empty($skills)){ ?>
    <?php foreach($skills as $skill){ ?>
    <label style="background:#f8fafc;padding:8px 12px;border-radius:999px;border:1px solid #cbd5e1;cursor:pointer;">
        <input type="checkbox" name="skills[]" value="<?php echo (int)$skill['id']; ?>"> <?php echo htmlspecialchars($skill['name']); ?>
    </label>
    <?php } ?>
<?php } else { ?>
    <p style="color:#64748b;font-style:italic;font-size:0.9rem;">No specific skills required for this job.</p>
<?php } ?>
</div>

<?php if(!empty($job_requirements)){ ?>
<div class="section-title">
Dynamic Job Requirements
</div>
<?php foreach($job_requirements as $requirement){ ?>
<div style="margin-bottom:12px;">
    <?php if ($requirement['key_name'] === 'language') { ?>
        <label><?php echo htmlspecialchars($requirement['name']); ?></label>
        <select name="dynamic_requirement[<?php echo (int)$requirement['id']; ?>]" class="form-select">
            <option value="">Select</option>
            <?php foreach ($languages as $language) { ?>
            <option value="<?php echo htmlspecialchars($language['name']); ?>"><?php echo htmlspecialchars($language['name']); ?></option>
            <?php } ?>
        </select>
    <?php } elseif ($requirement['input_type'] === 'number') { ?>
        <label><?php echo htmlspecialchars($requirement['name']); ?> (<?php echo htmlspecialchars($requirement['requirement_value']); ?>)</label>
        <input type="number" name="dynamic_requirement[<?php echo (int)$requirement['id']; ?>]" required>
    <?php } elseif ($requirement['is_file']) { ?>
        <label><?php echo htmlspecialchars($requirement['name']); ?></label>
        <input type="file" name="dynamic_file[<?php echo (int)$requirement['id']; ?>]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
    <?php } else { ?>
        <label><?php echo htmlspecialchars($requirement['name']); ?></label>
        <input type="text" name="dynamic_requirement[<?php echo (int)$requirement['id']; ?>]" placeholder="<?php echo htmlspecialchars($requirement['requirement_value']); ?>">
    <?php } ?>
</div>
<?php } ?>
<?php } ?>

<?php if(!empty($job_additional_requirements)){ ?>
<div class="section-title">
Additional Requirements
</div>
<div class="checkbox-grid">
    <?php foreach($job_additional_requirements as $ar){ ?>
    <label class="checkbox-chip">
        <input type="checkbox" name="additional_req[]" value="<?php echo htmlspecialchars($ar['requirement_name']); ?>">
        <span><?php echo htmlspecialchars($ar['requirement_name']); ?></span>
    </label>
    <?php } ?>
</div>
<?php } ?>

<div class="section-title">
Additional Information
</div>

<label>Cover Letter</label>
<textarea name="cover_letter" placeholder="Tell us why you are suitable for this position"></textarea>

<div class="section-title">
Upload Documents
</div>

<label>Upload CV / Resume</label>
<input type="file" name="cv" required>

<button type="submit">Submit Application</button>

</form>

</div>

</body>
<script src="assets/validation.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var form = document.querySelector('form[action="dynamic_apply_processor.php"]');
    if (!form || !window.JSValidation) return;
    form.addEventListener('submit', function(e){
        // Clear previous errors
        var phoneField = form.querySelector('input[name="phone"]');
        var nicField = form.querySelector('input[name="nic"]');
        if (phoneField) JSValidation.clearFieldError(phoneField);
        if (nicField) JSValidation.clearFieldError(nicField);

        if (phoneField && phoneField.value.trim() !== '' && !JSValidation.validateSLPhone(phoneField.value)) {
            e.preventDefault();
            JSValidation.showFieldError(phoneField, 'Phone must be Sri Lankan format e.g. 0712345678');
            return false;
        }
        if (nicField && nicField.value.trim() !== '' && !JSValidation.validateNIC(nicField.value)) {
            e.preventDefault();
            JSValidation.showFieldError(nicField, 'NIC must be 9 digits + V/X or 12 digits');
            return false;
        }
    });
});
</script>
</html>