<?php
session_start();
include 'db.php';
include 'includes/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: company_signup.php');
    exit();
}

// Validate inputs
$company_name = sanitize_input($_POST['company_name'] ?? '');
$email_raw = trim($_POST['email'] ?? '');
$email = filter_var($email_raw, FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
if ($company_name === '' || !$email || $password === '') {
    header('Location: company_signup.php?error=' . urlencode('Please fill all required fields.'));
    exit();
}
$pwErr = validate_password_requirements($password);
if (!empty($pwErr)) {
    header('Location: company_signup.php?error=' . urlencode(implode(' ', $pwErr)));
    exit();
}

$company_name_safe = $conn->real_escape_string($company_name);
$email_safe = $conn->real_escape_string($email);
$checkSql = "SELECT id FROM companies WHERE email = '$email_safe'";
$checkResult = $conn->query($checkSql);
if ($checkResult && $checkResult->num_rows > 0) {
    header('Location: company_signup.php?error=' . urlencode('Email already exists.'));
    exit();
}

$hashedPassword = password_hash_secure($password);
$stmt = $conn->prepare("INSERT INTO companies (company_name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $company_name, $email, $hashedPassword);
if ($stmt->execute()) {
    header('Location: login.php?success=' . urlencode('Company account created successfully. Please login.'));
    exit();
}

header('Location: company_signup.php?error=' . urlencode('Registration failed. Please try again.'));
exit();