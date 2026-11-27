<?php
/**
 * auth/login.php
 * FIX: Now sets $_SESSION['user_id'] (int) AND $_SESSION['user'] (username)
 *      so both auth pages and dashboard/workout pages work correctly.
 */
session_start();
include("../config/database.php");

$email    = trim($_POST['email']);
$password = trim($_POST['password']);
$remember = isset($_POST['remember']);

if (empty($email) || empty($password)) {
    header("Location: ../views/login.php?error=All+fields+required");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {

        // Set BOTH session keys so all pages work
        $_SESSION['user_id']  = (int) $user['id'];        
        $_SESSION['user']     = $user['username'];         
        $_SESSION['username'] = $user['username'];         
        $_SESSION['email']    = $user['email'];

        if ($remember) {
            setcookie("remember_email", $user['email'],    time() + (86400 * 7), "/");
            setcookie("remember_user",  $user['username'], time() + (86400 * 7), "/");
        } else {
            setcookie("remember_email", "", time() - 3600, "/");
            setcookie("remember_user",  "", time() - 3600, "/");
        }

        header("Location: ../index.php");
        exit();

    } else {
        header("Location: ../views/login.php?error=Wrong+password");
        exit();
    }
} else {
    header("Location: ../views/login.php?error=User+not+found");
    exit();
}
