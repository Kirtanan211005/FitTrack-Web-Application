<?php
include("../config/database.php");

$username = trim($_POST['username']);
$email = trim($_POST['email']);
$password = trim($_POST['password']);

if (empty($username) || empty($email) || empty($password)) {
    header("Location: ../views/register.php?error=All fields required");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../views/register.php?error=Invalid email");
    exit();
}

if (strlen($password) < 6 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[@#$%^&*]/', $password)) {
    header("Location: ../views/register.php?error=Password must be 6+ characters with an uppercase letter, a number, and a symbol (@#$%^&*)");
    exit();
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    header("Location: ../views/register.php?error=Email already exists");
    exit();
}

$stmt = $conn->prepare("INSERT INTO users (username,email,password) VALUES (?,?,?)");
$stmt->bind_param("sss", $username, $email, $hashed);

if ($stmt->execute()) {
    header("Location: ../views/register.php?success=Registered successfully");
} else {
    header("Location: ../views/register.php?error=Error occurred");
}
?>