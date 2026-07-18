<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Company Sign Up</title>
<style>
    *{box-sizing:border-box;font-family:Arial,sans-serif}
    body{margin:0;background:#f4f7fb;display:flex;justify-content:center;align-items:center;min-height:100vh}
    .card{background:white;padding:30px 28px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.08);width:100%;max-width:420px}
    h2{margin-top:0;margin-bottom:8px;text-align:center}
    p{margin-top:0;margin-bottom:20px;text-align:center;color:#64748b}
    input{width:100%;padding:12px 14px;margin-bottom:12px;border:1px solid #cbd5e1;border-radius:10px}
    button{width:100%;padding:12px;border:none;border-radius:10px;background:#2563eb;color:white;cursor:pointer;font-weight:600}
    .link{display:block;text-align:center;margin-top:12px;color:#2563eb;text-decoration:none}
    .error{background:#fee2e2;color:#b91c1c;padding:10px;border-radius:8px;margin-bottom:12px}
</style>
</head>
<body>
<div class="card">
    <h2>Create Company Account</h2>
    <p>Register your company to post jobs and manage applications.</p>
    <?php if(isset($_GET['error'])){ echo '<div class="error">'.htmlspecialchars($_GET['error']).'</div>'; } ?>
    <form action="company_signup_process.php" method="POST">
        <input type="text" name="company_name" placeholder="Company Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Sign Up</button>
    </form>
    <script src="assets/validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        window.JSValidation && window.JSValidation.attachPasswordValidation('form[action="company_signup_process.php"]', 'input[name="password"]');
    });
    </script>
    <a class="link" href="login.php">Already have an account? Login</a>
</div>
<script src='assets/toggle_password.js'></script>
</body>
</html>
