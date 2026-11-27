<?php
session_start();
include("../config/database.php");

$email = trim($_POST['email']);

if (empty($email)) {
    header("Location: ../views/forgot.php?error=Enter+email");
    exit();
}

// Generate token
$token  = bin2hex(random_bytes(16));

// Save token using MySQL's own clock to avoid timezone issues
$stmt = $conn->prepare("UPDATE users SET reset_token=?, token_expiry=DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE email=?");
$stmt->bind_param("ss", $token, $email);
$stmt->execute();

if ($stmt->affected_rows === 0) {
    // Email not found — silent fail (don't expose if email exists)
    header("Location: ../views/forgot.php?sent=1");
    exit();
}

// Build the reset link
$resetLink = "http://localhost/hsw/ass/views/reset.php?token=" . $token;

// ── HTML Email ──────────────────────────────────────────────────────────────
$subject = "FitTrack — Reset Your Password";

$htmlBody = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#0D0D0D;font-family:Arial,sans-serif;">

  <table width="100%" cellpadding="0" cellspacing="0" style="background:#0D0D0D;padding:40px 20px;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="background:#141414;border-radius:16px;border:1px solid #222;overflow:hidden;">

          <!-- Header -->
          <tr>
            <td style="background:#141414;padding:36px 40px 0;text-align:center;">
              <table cellpadding="0" cellspacing="0" align="center">
                <tr>
                  <td style="background:#C6F135;border-radius:10px;width:40px;height:40px;text-align:center;vertical-align:middle;font-size:20px;">
                    ⚡
                  </td>
                  <td style="padding-left:10px;font-family:Arial,sans-serif;font-size:22px;font-weight:bold;color:#F0F0F0;letter-spacing:2px;">
                    FITTRACK
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Hero banner -->
          <tr>
            <td style="padding:32px 40px 24px;text-align:center;">
              <div style="width:72px;height:72px;background:rgba(198,241,53,0.1);border:1px solid rgba(198,241,53,0.25);border-radius:50%;margin:0 auto 20px;line-height:72px;font-size:32px;">
                🔑
              </div>
              <h1 style="margin:0 0 8px;font-size:32px;font-weight:900;color:#F0F0F0;letter-spacing:1px;text-transform:uppercase;">
                Reset Your Password
              </h1>
              <p style="margin:0;color:#666;font-size:15px;line-height:1.6;">
                We received a request to reset your FitTrack password.<br>
                Click the button below — this link expires in <strong style="color:#C6F135;">30 minutes</strong>.
              </p>
            </td>
          </tr>

          <!-- CTA Button -->
          <tr>
            <td style="padding:8px 40px 32px;text-align:center;">
              <a href="' . $resetLink . '"
                 style="display:inline-block;background:#C6F135;color:#0D0D0D;text-decoration:none;
                        font-size:16px;font-weight:900;letter-spacing:2px;text-transform:uppercase;
                        padding:16px 40px;border-radius:10px;">
                RESET MY PASSWORD →
              </a>
            </td>
          </tr>

          <!-- Divider -->
          <tr>
            <td style="padding:0 40px;">
              <div style="height:1px;background:#222;"></div>
            </td>
          </tr>

          <!-- Warning -->
          <tr>
            <td style="padding:24px 40px;text-align:center;">
              <p style="margin:0 0 8px;color:#555;font-size:13px;line-height:1.6;">
                If the button above does not work, copy and paste this link into your browser:
              </p>
              <p style="margin:0;word-break:break-all;">
                <a href="' . $resetLink . '" style="color:#C6F135;font-size:12px;">' . $resetLink . '</a>
              </p>
            </td>
          </tr>

          <!-- Footer warning -->
          <tr>
            <td style="padding:0 40px 32px;text-align:center;">
              <p style="margin:16px 0 0;color:#444;font-size:12px;line-height:1.6;">
                If you did not request this, you can safely ignore this email.<br>
                Your password will not change.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background:#0D0D0D;padding:20px 40px;text-align:center;border-top:1px solid #1a1a1a;">
              <p style="margin:0;color:#333;font-size:12px;">
                © 2026 FitTrack. All rights reserved.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
';

// Plain text fallback
$plainText = "FitTrack — Reset Your Password\n\n"
           . "Click the link below to reset your password (expires in 30 minutes):\n\n"
           . $resetLink . "\n\n"
           . "If you did not request this, ignore this email.\n";

// Send email with HTML content
$boundary = md5(uniqid(time()));

$headers  = "From: FitTrack <no-reply@fittrack.com>\r\n";
$headers .= "Reply-To: no-reply@fittrack.com\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";

$message  = "--{$boundary}\r\n";
$message .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
$message .= $plainText . "\r\n";
$message .= "--{$boundary}\r\n";
$message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
$message .= $htmlBody . "\r\n";
$message .= "--{$boundary}--";

$mailSent = mail($email, $subject, $message, $headers);

// Always store in session as fallback (for localhost where mail() may not work)
$_SESSION['reset_link'] = $resetLink;
$_SESSION['mail_sent']  = $mailSent;

header("Location: ../views/forgot.php?sent=1");
exit();
?>
