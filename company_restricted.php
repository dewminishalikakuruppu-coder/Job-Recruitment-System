<?php
session_start();

if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Restricted - Job Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f5f7fb; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .restricted-card {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .icon {
            font-size: 60px;
            color: #f59e0b;
            margin-bottom: 20px;
        }
        h2 { margin-bottom: 15px; color: #1e293b; }
        p { color: #64748b; line-height: 1.6; margin-bottom: 30px; font-size: 16px; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.3s;
        }
        .btn:hover { background: #1d4ed8; }
        .logout {
            display: block;
            margin-top: 20px;
            color: #ef4444;
            text-decoration: none;
            font-weight: 500;
        }
        .logout:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="restricted-card">
    <i class="fas fa-lock icon"></i>
    <h2>Access Restricted</h2>
    <p>Your account is pending administrator approval. Please wait until your account is approved, or upgrade your membership to continue accessing the Company Dashboard features.</p>
    <a href="company_membership.php" class="btn">View Membership Plans</a>
    <a href="logout.php" class="logout">Logout</a>
</div>

</body>
</html>
