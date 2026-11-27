<?php
/**
 * database.php  — MySQLi connection for auth scripts (forgot/login/register/reset/verify)
 * Database: project_db  (matches your phpMyAdmin screenshot)
 */
$host = "localhost";
$user = "root";
$pass = "";
$db   = "project_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
