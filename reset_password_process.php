<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/validation.php';

$token = isset($_POST['token']) ? trim($_POST['token']) : '';
$accountType = isset($_POST['type']) && in_array($_POST['type'], ['user', 'company'], true)
    ? $_POST['type']
    : 'user';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

if ($token === '' || $password === '' || $confirmPassword === '') {
    $_SESSION['error_message'] = 'Please provide a valid reset token and a new password.';
    header('Location: forgot_password.php?type=' . urlencode($accountType));
    exit;
}

if ($password !== $confirmPassword) {
    $_SESSION['error_message'] = 'The new password and confirmation password do not match.';
    header('Location: reset_password.php?token=' . urlencode($token) . '&type=' . urlencode($accountType));
    exit;
}

$validationErrors = validate_password_requirements($password);
if (!empty($validationErrors)) {
    $_SESSION['error_message'] = implode(' ', $validationErrors);
    header('Location: reset_password.php?token=' . urlencode($token) . '&type=' . urlencode($accountType));
    exit;
}

$resetStmt = $conn->prepare("SELECT id, email, account_type, token, expires_at, used_at FROM password_resets WHERE token = ? AND account_type = ? LIMIT 1");
$resetStmt->bind_param('ss', $token, $accountType);
$resetStmt->execute();
$resetResult = $resetStmt->get_result();
$resetRecord = $resetResult->fetch_assoc();
$resetStmt->close();

if (!$resetRecord || $resetRecord['used_at'] !== null || strtotime($resetRecord['expires_at']) < time()) {
    $_SESSION['error_message'] = 'This password reset link is invalid or expired.';
    header('Location: forgot_password.php?type=' . urlencode($accountType));
    exit;
}

$table = $accountType === 'company' ? 'companies' : 'users';
$hashedPassword = password_hash_secure($password);
$updateStmt = $conn->prepare("UPDATE `$table` SET password = ? WHERE email = ? LIMIT 1");
$updateStmt->bind_param('ss', $hashedPassword, $resetRecord['email']);
$updateStmt->execute();
$updateStmt->close();

$markUsed = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ? LIMIT 1");
$markUsed->bind_param('i', $resetRecord['id']);
$markUsed->execute();
$markUsed->close();

$_SESSION['success_message'] = 'Your password has been reset successfully. Please log in with your new password.';

$loginPage = $accountType === 'company' ? 'login.php' : 'Userlogin.php';
header('Location: ' . $loginPage);
exit;
