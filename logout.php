<?php
/**
 * auth/logout.php
 * Destroys session (keeps remember_email / remember_user cookies
 * so login form still pre-fills on next visit).
 */
session_start();
session_destroy();

header("Location: ../views/login.php");
exit();
