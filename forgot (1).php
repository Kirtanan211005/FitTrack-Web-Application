<?php
session_start();

$resetLink = null;
$mailSent  = false;

if (isset($_SESSION['reset_link'])) {
    $resetLink = $_SESSION['reset_link'];
    $mailSent  = $_SESSION['mail_sent'] ?? false;
    unset($_SESSION['reset_link'], $_SESSION['mail_sent']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitTrack — Forgot Password</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@800&family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root { --neon:#4ade80; --dark:#0d0f14; --surface:#161920; --card:#1c2030; --border:#2a2f42; --muted:#7b82a0; --text:#e8eaf0; --danger:#f87171; }
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:'DM Sans',sans-serif; background:var(--dark); color:var(--text); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:40px 20px; }
  .container { width:100%; max-width:440px; animation:fadeUp 0.6s ease both; }
  @keyframes fadeUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
  .brand { display:flex; align-items:center; justify-content:center; margin-bottom:40px; }
  .brand-logo { font-family:'Syne',sans-serif; font-weight:800; font-size:26px; color:#4ade80; letter-spacing:-0.5px; }
  .brand-logo span { color:var(--text); }
  .card { background:var(--card); border:1px solid var(--border); border-radius:20px; padding:48px 40px; text-align:center; }
  .icon-wrap { width:72px; height:72px; background:rgba(74,222,128,0.1); border:1px solid rgba(74,222,128,0.2); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:30px; margin:0 auto 24px; }
  .form-title { font-family:'Bebas Neue',sans-serif; font-size:38px; letter-spacing:0.02em; margin-bottom:8px; }
  .form-sub { color:var(--muted); font-size:14px; margin-bottom:32px; line-height:1.6; }
  .field { text-align:left; margin-bottom:20px; }
  .field label { display:block; font-size:11px; letter-spacing:0.12em; text-transform:uppercase; color:var(--muted); margin-bottom:8px; }
  .field input { width:100%; background:var(--surface); border:1px solid var(--border); color:var(--text); padding:14px 16px; border-radius:10px; font-family:'DM Sans',sans-serif; font-size:15px; outline:none; transition:border-color 0.2s,box-shadow 0.2s; }
  .field input:focus { border-color:var(--neon); box-shadow:0 0 0 3px rgba(74,222,128,0.1); }
  .btn-submit { width:100%; padding:15px; background:var(--neon); color:#0D0D0D; border:none; border-radius:10px; font-family:'Bebas Neue',sans-serif; font-size:18px; letter-spacing:0.08em; cursor:pointer; transition:transform 0.15s,box-shadow 0.2s; box-shadow:0 4px 24px rgba(74,222,128,0.25); }
  .btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 32px rgba(74,222,128,0.35); }

  /* Email sent box */
  .sent-box { border-radius:14px; padding:24px; margin-top:24px; text-align:left; }
  .sent-box.real { background:rgba(74,222,128,0.07); border:1px solid rgba(74,222,128,0.25); }
  .sent-box.sim  { background:rgba(255,165,0,0.07); border:1px solid rgba(255,165,0,0.25); }
  .sent-box-icon { font-size:28px; margin-bottom:12px; }
  .sent-box-title { font-family:'Bebas Neue',sans-serif; font-size:20px; letter-spacing:0.04em; margin-bottom:6px; }
  .sent-box.real .sent-box-title { color:var(--neon); }
  .sent-box.sim  .sent-box-title { color:#FFA500; }
  .sent-box p { color:var(--muted); font-size:13px; line-height:1.6; margin-bottom:14px; }
  .sim-btn { display:block; width:100%; padding:13px; background:var(--neon); color:#0D0D0D; text-align:center; border-radius:10px; font-family:'Bebas Neue',sans-serif; font-size:16px; letter-spacing:0.06em; text-decoration:none; transition:opacity 0.2s; }
  .sim-btn:hover { opacity:0.85; }

  .back-link { display:block; text-align:center; margin-top:24px; font-size:14px; color:var(--muted); }
  .back-link a { color:var(--neon); text-decoration:none; }
</style>
</head>
<body>
<div class="container">
  <div class="brand">
    <div class="brand-logo">Fit<span>Track</span></div>
  </div>

  <div class="card">
    <div class="icon-wrap">🔑</div>
    <div class="form-title">RECOVER ACCESS</div>
    <div class="form-sub">Enter your registered email to receive a password reset link.</div>

    <?php if (!isset($_GET['sent'])): ?>
    <form action="../auth/forgot.php" method="POST">
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required>
      </div>
      <button type="submit" class="btn-submit">SEND RESET LINK →</button>
    </form>

    <?php elseif ($mailSent && $resetLink): ?>
    <!-- Real email was sent successfully -->
    <div class="sent-box real">
      <div class="sent-box-icon">📬</div>
      <div class="sent-box-title">Check Your Inbox!</div>
      <p>A password reset email has been sent. Check your inbox (and spam folder) and click the link inside.</p>
      <p style="font-size:12px;color:#444;">Link expires in 30 minutes.</p>
    </div>

    <?php elseif ($resetLink): ?>
    <!-- Localhost: mail() didn't send, show simulation button -->
    <div class="sent-box sim">
      <div class="sent-box-icon">🖥️</div>
      <div class="sent-box-title">LOCALHOST MODE</div>
      <p>Email sending is not available on localhost. Click below to simulate clicking the reset link from your email:</p>
      <a href="<?php echo htmlspecialchars($resetLink); ?>" class="sim-btn">
        RESET MY PASSWORD →
      </a>
    </div>

    <?php else: ?>
    <!-- Email not found — generic message -->
    <div class="sent-box real">
      <div class="sent-box-icon">📬</div>
      <div class="sent-box-title">Check Your Inbox</div>
      <p>If that email is registered with FitTrack, a reset link has been sent.</p>
    </div>
    <?php endif; ?>
  </div>

  <div class="back-link"><a href="login.php">← Back to Login</a></div>
</div>
</body>
</html>
