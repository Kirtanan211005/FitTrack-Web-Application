<?php
include("../config/database.php");

$token = $_GET['token'];

$stmt = $conn->prepare("SELECT * FROM users WHERE reset_token=? AND token_expiry > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    echo "<script>
    alert('✅ Verification successful!');
    window.location='reset.php?token=$token';
    </script>";
} else {
    echo "Invalid or expired token!";
}
?>