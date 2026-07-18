<?php
session_start();
require_once __DIR__ . '/db.php';

$accountType = isset($_GET['type']) && in_array($_GET['type'], ['user', 'company'], true)
    ? $_GET['type']
    : 'user';

$successMessage = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$errorMessage = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$resetLink = isset($_SESSION['reset_link']) ? $_SESSION['reset_link'] : '';

unset($_SESSION['success_message'], $_SESSION['error_message'], $_SESSION['reset_link']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Job Portal</title>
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
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
            padding: 32px;
        }
        h2 { margin: 0 0 10px; font-size: 28px; }
        p { margin: 0 0 18px; color: #475569; line-height: 1.6; }
        .input-group { margin-bottom: 14px; }
        input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            outline: none;
        }
        input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.16); }
        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: #2563eb;
            color: #ffffff;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
        }
        button:hover { background: #1d4ed8; }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert.success {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
        }
        .alert.error {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }
        .reset-link {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px;
            word-break: break-all;
            margin-top: 10px;
        }
        .text-muted { font-size: 13px; color: #64748b; }
        .actions {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 16px;
        }
        .actions a {
            text-decoration: none;
            color: #2563eb;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Forgot Password</h2>
        <p>Enter your email address below. We will generate a secure password reset link for your account.</p>

        <?php if ($successMessage): ?>
            <div class="alert success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert error"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <form action="forgot_password_process.php" method="POST">
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($accountType, ENT_QUOTES); ?>">
            <div class="input-group">
                <input type="email" name="email" placeholder="Email Address" required>
            </div>
            <button type="submit">Send Reset Link</button>
        </form>

        <?php if ($resetLink): ?>
            <div class="reset-link">
                <strong>Secure reset link:</strong><br>
                <a href="<?php echo htmlspecialchars($resetLink, ENT_QUOTES); ?>"><?php echo htmlspecialchars($resetLink); ?></a>
            </div>
            <p class="text-muted">Use the link above to continue the password reset process.</p>
        <?php endif; ?>

        <div class="actions">
            <a href="<?php echo $accountType === 'company' ? 'login.php' : 'Userlogin.php'; ?>">Back to Login</a>
            <a href="home.php">Home</a>
        </div>
    </div>
</body>
</html>
