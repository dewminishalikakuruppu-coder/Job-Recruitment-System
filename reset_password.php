<?php
session_start();
require_once __DIR__ . '/db.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$accountType = isset($_GET['type']) && in_array($_GET['type'], ['user', 'company'], true)
    ? $_GET['type']
    : 'user';

$errorMessage = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$successMessage = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
unset($_SESSION['error_message'], $_SESSION['success_message']);

$resetRecord = null;
if ($token !== '') {
    $stmt = $conn->prepare("SELECT id, email, account_type, token, expires_at, used_at FROM password_resets WHERE token = ? AND account_type = ? LIMIT 1");
    $stmt->bind_param('ss', $token, $accountType);
    $stmt->execute();
    $result = $stmt->get_result();
    $resetRecord = $result->fetch_assoc();
    $stmt->close();
}

if (!$resetRecord || $resetRecord['used_at'] !== null || strtotime($resetRecord['expires_at']) < time()) {
    $errorMessage = 'This password reset link is invalid, expired, or has already been used.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Job Portal</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a, #1e293b, #0b1220);
            color: #0f172a;
        }
        .card {
            width: min(560px, 94vw);
            background: #fff;
            padding: 32px;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
        }
        h2 { margin: 0 0 10px; }
        p { color: #475569; line-height: 1.6; }
        .input-group { margin-bottom: 14px; }
        input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }
        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert.success { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
        .alert.error { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; }
        .link-row { display: flex; justify-content: space-between; margin-top: 16px; }
        .link-row a { color: #2563eb; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Reset Your Password</h2>
        <p>Create a new secure password for your account.</p>

        <?php if ($successMessage): ?>
            <div class="alert success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert error"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <?php if ($resetRecord && $resetRecord['used_at'] === null && strtotime($resetRecord['expires_at']) >= time()): ?>
            <form action="reset_password_process.php" method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES); ?>">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($accountType, ENT_QUOTES); ?>">

                <div class="input-group">
                    <input type="password" name="password" placeholder="New Password" required>
                </div>

                <div class="input-group">
                    <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
                </div>

                <button type="submit">Update Password</button>
            </form>
        <?php endif; ?>

        <div class="link-row">
            <a href="forgot_password.php?type=<?php echo htmlspecialchars($accountType, ENT_QUOTES); ?>">Request again</a>
            <a href="<?php echo $accountType === 'company' ? 'login.php' : 'Userlogin.php'; ?>">Back to Login</a>
        </div>
    </div>
<script src='assets/toggle_password.js'></script>
</body>
</html>

