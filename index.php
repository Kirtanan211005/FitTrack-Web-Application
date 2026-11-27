<?php
/**
 * index.php — Entry point
 * Just redirects to the dashboard. Login is handled by auth/login.php
 * which sets the session, then comes back here → forwarded to Fittrack.php.
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

header("Location: Fittrack.php");
exit();
