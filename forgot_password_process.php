<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/validation.php';

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$accountType = isset($_POST['type']) && in_array($_POST['type'], ['user', 'company'], true)
    ? $_POST['type']
    : 'user';

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_message'] = 'Please enter a valid email address.';
    header('Location: forgot_password.php?type=' . urlencode($accountType));
    exit;
}

$table = $accountType === 'company' ? 'companies' : 'users';
$column = $accountType === 'company' ? 'email' : 'email';

$stmt = $conn->prepare("SELECT id, email FROM `$table` WHERE `email` = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['success_message'] = 'If that email exists in our system, a secure reset link has been prepared for it.';
    header('Location: forgot_password.php?type=' . urlencode($accountType));
    exit;
}

$cleanupStmt = $conn->prepare("DELETE FROM password_resets WHERE email = ? AND account_type = ?");
$cleanupStmt->bind_param('ss', $email, $accountType);
$cleanupStmt->execute();
$cleanupStmt->close();

$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));
$insert = $conn->prepare("INSERT INTO password_resets (email, account_type, token, expires_at) VALUES (?, ?, ?, ?)");
$insert->bind_param('ssss', $email, $accountType, $token, $expiresAt);
$insert->execute();
$insert->close();

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST']
    . dirname($_SERVER['PHP_SELF']);

$resetLink = rtrim($baseUrl, '/') . '/reset_password.php?token=' . urlencode($token) . '&type=' . urlencode($accountType);

$subject = 'Password Reset Link - Job Portal';
$body = "Use the secure link below to reset your password:\r\n\r\n$resetLink\r\n\r\nThis link will expire in 30 minutes.";
$headers = "From: noreply@jobportal.local\r\nReply-To: noreply@jobportal.local\r\nX-Mailer: PHP/" . phpversion();

$sent = sendPortalMail($email, $subject, $body, $headers);

$_SESSION['success_message'] = 'A secure password reset link has been created. Please use it to continue the password recovery process.';
$_SESSION['reset_link'] = $resetLink;

if (!$sent) {
    $_SESSION['success_message'] .= ' The email server is not configured in this environment, so the reset URL is shown below for testing.';
}

header('Location: forgot_password.php?type=' . urlencode($accountType));
exit;
