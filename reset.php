<?php
include("../config/database.php");

$token = $_POST['token'];
$password = $_POST['password'];
$confirm = $_POST['confirm'];

if ($password !== $confirm) {
    die("Passwords do not match!");
}

if (strlen($password) < 6 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[@#$%^&*]/', $password)) {
    die("Password must be 6+ characters and include an uppercase letter, a number, and a symbol (@#\$%^&*).");
}

// check token
$stmt = $conn->prepare("SELECT * FROM users WHERE reset_token=? AND token_expiry > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, token_expiry=NULL WHERE reset_token=?");
    $stmt->bind_param("ss", $hashed, $token);
    $stmt->execute();

    echo "<script>
    alert('🎉 Password reset successful!');
    window.location='../views/login.php';
    </script>";
} else {
    echo "Invalid or expired token!";
}
?>