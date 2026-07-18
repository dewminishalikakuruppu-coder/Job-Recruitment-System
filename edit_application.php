<?php
session_start();
require_once 'db.php';

if(!isset($_SESSION['company_id'])){
    header('Location: company_login.php');
    exit();
}


require_once 'includes/company_access_check.php';
$company_id = (int)$_SESSION['company_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: manage_applications.php');
    exit();
}

$application_result = $conn->query("SELECT a.*, j.company_id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = $id");
if (!$application_result || $application_result->num_rows === 0) {
    die('Application not found.');
}
$app = $application_result->fetch_assoc();
if ((int)$app['company_id'] !== $company_id) {
    die('Permission denied.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $conn->real_escape_string(trim($_POST['full_name'] ?? ''));
    $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
    $phone = $conn->real_escape_string(trim($_POST['phone'] ?? ''));
    $address = $conn->real_escape_string(trim($_POST['address'] ?? ''));
    $status = $conn->real_escape_string(trim($_POST['status'] ?? 'Pending'));
    $experience_years = (int)($_POST['experience_years'] ?? 0);
    $qualification_id = isset($_POST['qualification_id']) ? (int)$_POST['qualification_id'] : 'NULL';

    $update_sql = "UPDATE applications SET full_name='$full_name', email='$email', phone='$phone', address='$address', status='$status', experience_years=$experience_years, qualification_id=" . ($qualification_id === 'NULL' ? 'NULL' : $qualification_id) . " WHERE id=$id";
    if ($conn->query($update_sql)) {
        $_SESSION['success'] = 'Application updated successfully.';
        header('Location: manage_applications.php');
        exit();
    }
}

$qualifications = [];
$qual_result = $conn->query("SELECT id, name FROM qualifications ORDER BY name");
while ($row = $qual_result->fetch_assoc()) {
    $qualifications[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Application</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
body{background:#f3f6ff;color:#102a43;}
.container{max-width:760px;margin:30px auto;padding:24px;background:#fff;border-radius:20px;box-shadow:0 18px 40px rgba(15,23,42,.08)}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.header h1{font-size:26px;color:#102a43}
.form-group{margin-bottom:18px}
label{display:block;margin-bottom:8px;font-weight:700;color:#102a43}
input[type=text],input[type=email],input[type=number],select,textarea{width:100%;padding:13px 15px;border:1px solid #d1d5db;border-radius:12px;background:#f8fafc;}
textarea{min-height:120px;resize:vertical}
button{padding:12px 20px;border:none;border-radius:12px;background:#2563eb;color:#fff;font-weight:700;cursor:pointer;transition:0.2s}
button:hover{background:#1d4ed8}
.back-link{display:inline-flex;align-items:center;gap:8px;color:#64748b;text-decoration:none;margin-top:10px}
.back-link:hover{color:#2563eb}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>Edit Application</h1>
            <p style="color:#64748b;margin-top:6px;">Update applicant details and status.</p>
        </div>
        <a href="manage_applications.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Applications</a>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($app['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($app['email']); ?>" required>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($app['phone']); ?>" required>
        </div>
        <div class="form-group">
            <label>Address</label>
            <textarea name="address"><?php echo htmlspecialchars($app['address']); ?></textarea>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="Pending"<?php echo $app['status'] === 'Pending' ? ' selected' : ''; ?>>Pending</option>
                <option value="Selected"<?php echo $app['status'] === 'Selected' ? ' selected' : ''; ?>>Selected</option>
                <option value="Rejected"<?php echo $app['status'] === 'Rejected' ? ' selected' : ''; ?>>Rejected</option>
            </select>
        </div>
        <div class="form-group">
            <label>Experience Years</label>
            <input type="number" name="experience_years" min="0" value="<?php echo htmlspecialchars($app['experience_years']); ?>">
        </div>
        <div class="form-group">
            <label>Qualification</label>
            <select name="qualification_id">
                <option value="">No Qualification</option>
                <?php foreach ($qualifications as $qual): ?>
                <option value="<?php echo $qual['id']; ?>"<?php echo $app['qualification_id'] == $qual['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($qual['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Save Changes</button>
    </form>
</div>
</body>
</html>

