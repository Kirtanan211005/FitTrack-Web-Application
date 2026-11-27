<?php
// Read remembered email from cookie
$rememberedEmail = isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : '';
$isRemembered    = !empty($rememberedEmail);

if (isset($_GET['error'])) { $error = htmlspecialchars($_GET['error']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitTrack — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@800&family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --neon:    #4ade80;
    --dark:    #0d0f14;
    --surface: #161920;
    --card:    #1c2030;
    --border:  #2a2f42;
    --muted:   #7b82a0;
    --text:    #e8eaf0;
    --danger:  #f87171;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--dark);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    overflow: hidden;
  }

  .hero {
    flex: 1;
    position: relative;
    background: #0d0f14;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 60px;
    overflow: hidden;
  }

  .hero-bg {
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse 80% 60% at 30% 40%, rgba(74,222,128,0.12) 0%, transparent 70%),
      radial-gradient(ellipse 50% 80% at 80% 80%, rgba(74,222,128,0.06) 0%, transparent 60%);
  }

  .hero-rings {
    position: absolute;
    top: -120px; right: -120px;
    width: 500px; height: 500px;
    border-radius: 50%;
    border: 1px solid rgba(74,222,128,0.08);
    box-shadow:
      inset 0 0 0 60px rgba(74,222,128,0.03),
      inset 0 0 0 120px rgba(74,222,128,0.02),
      inset 0 0 0 200px rgba(74,222,128,0.01);
  }

  .stat-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 48px;
    position: relative;
  }

  .stat-card {
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    backdrop-filter: blur(8px);
    animation: floatUp 0.8s ease both;
  }

  .stat-card:nth-child(1) { animation-delay: 0.1s; }
  .stat-card:nth-child(2) { animation-delay: 0.2s; }
  .stat-card:nth-child(3) { animation-delay: 0.3s; }
  .stat-card:nth-child(4) { animation-delay: 0.4s; }

  @keyframes floatUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .stat-label { font-size: 11px; color: var(--muted); letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 8px; }
  .stat-value { font-family: 'Bebas Neue', sans-serif; font-size: 36px; color: var(--neon); line-height: 1; }
  .stat-unit  { font-size: 13px; color: var(--muted); margin-top: 2px; }

  .hero-tagline { position: relative; }
  .hero-tagline h1 { font-family: 'Bebas Neue', sans-serif; font-size: 64px; line-height: 0.95; letter-spacing: 0.01em; color: var(--text); }
  .hero-tagline h1 span { color: var(--neon); display: block; }
  .hero-tagline p { margin-top: 16px; color: var(--muted); font-size: 15px; font-weight: 300; max-width: 320px; line-height: 1.6; }

  .form-panel {
    width: 440px; min-width: 440px;
    background: var(--card);
    border-left: 1px solid var(--border);
    display: flex; flex-direction: column; justify-content: center;
    padding: 60px 48px;
    position: relative;
    animation: slideIn 0.6s ease both;
  }

  @keyframes slideIn {
    from { opacity: 0; transform: translateX(32px); }
    to   { opacity: 1; transform: translateX(0); }
  }

  .brand { display: flex; align-items: center; margin-bottom: 48px; }
  .brand-logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; color: #4ade80; letter-spacing: -0.5px; }
  .brand-logo span { color: var(--text); }

  .form-title { font-family: 'Bebas Neue', sans-serif; font-size: 40px; letter-spacing: 0.02em; margin-bottom: 6px; }
  .form-sub   { color: var(--muted); font-size: 14px; margin-bottom: 36px; }

  .error-msg {
    background: rgba(255,80,80,0.1); border: 1px solid rgba(255,80,80,0.3);
    color: #FF6B6B; padding: 12px 16px; border-radius: 10px;
    font-size: 13px; margin-bottom: 20px;
  }

  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 12px; letter-spacing: 0.1em; text-transform: uppercase; color: var(--muted); margin-bottom: 8px; }

  .field input[type="email"],
  .field input[type="password"] {
    width: 100%; background: var(--surface); border: 1px solid var(--border);
    color: var(--text); padding: 14px 16px; border-radius: 10px;
    font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .field input:focus { border-color: var(--neon); box-shadow: 0 0 0 3px rgba(74,222,128,0.1); }

  .row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; margin-top: 4px; }

  .remember { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); cursor: pointer; }
  .remember input[type="checkbox"] { accent-color: var(--neon); width: 15px; height: 15px; cursor: pointer; }

  .forgot-link { font-size: 13px; color: var(--neon); text-decoration: none; transition: opacity 0.2s; }
  .forgot-link:hover { opacity: 0.7; }

  .pw-wrap { position: relative; }
  .pw-wrap input { padding-right: 52px; width: 100%; }
  .pw-toggle {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    background: rgba(255,255,255,0.06);
    border: 1px solid var(--border);
    border-radius: 7px;
    width: 32px; height: 32px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    color: var(--muted);
    transition: background 0.2s, border-color 0.2s, color 0.2s;
    padding: 0;
  }
  .pw-toggle:hover {
    background: rgba(74,222,128,0.12);
    border-color: rgba(74,222,128,0.4);
    color: var(--neon);
  }
  .pw-toggle svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

  .btn-submit {
    width: 100%; padding: 15px; background: var(--neon); color: #0D0D0D;
    border: none; border-radius: 10px; font-family: 'Bebas Neue', sans-serif;
    font-size: 18px; letter-spacing: 0.08em; cursor: pointer;
    transition: transform 0.15s, opacity 0.15s, box-shadow 0.2s;
    box-shadow: 0 4px 24px rgba(74,222,128,0.25);
  }

  .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 32px rgba(74,222,128,0.35); }
  .btn-submit:active { transform: translateY(0); }

  .divider { display: flex; align-items: center; gap: 12px; margin: 28px 0; }
  .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }
  .divider span { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.1em; }

  .register-link { text-align: center; font-size: 14px; color: var(--muted); }
  .register-link a { color: var(--neon); text-decoration: none; font-weight: 600; transition: opacity 0.2s; }
  .register-link a:hover { opacity: 0.7; }

  .dark-toggle {
    position: absolute; top: 24px; right: 24px;
    background: var(--surface); border: 1px solid var(--border);
    color: var(--muted); padding: 8px 14px; border-radius: 8px;
    font-size: 13px; cursor: pointer; font-family: 'DM Sans', sans-serif;
    transition: border-color 0.2s, color 0.2s;
  }
  .dark-toggle:hover { border-color: var(--neon); color: var(--neon); }

  /* LIGHT MODE */
  body.light { --dark: #F5F5F0; --card: #FFFFFF; --border: #E0E0E0; --muted: #999; --text: #1A1A1A; }
  body.light .field input[type="email"],
  body.light .field input[type="password"] { background: #F9F9F9; }
  body.light .dark-toggle { background: #EEEEEE; }

  /* Hero stays dark — keep its text white in light mode */
  body.light .hero-tagline h1 { color: #F0F0F0; }
  body.light .hero-tagline p  { color: #888; }
  body.light .stat-label      { color: #888; }
  body.light .stat-unit       { color: #888; }
  body.light .stat-card       { border-color: rgba(255,255,255,0.12); }

  @media (max-width: 900px) {
    .hero { display: none; }
    .form-panel { width: 100%; min-width: unset; border-left: none; }
  }
</style>
</head>
<body>

<div class="hero">
  <div class="hero-bg"></div>
  <div class="hero-rings"></div>
  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">Calories Burned</div>
      <div class="stat-value">2,847</div>
      <div class="stat-unit">kcal this week</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Workouts</div>
      <div class="stat-value">14</div>
      <div class="stat-unit">sessions logged</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Streak</div>
      <div class="stat-value">21</div>
      <div class="stat-unit">days in a row</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Avg Heart Rate</div>
      <div class="stat-value">143</div>
      <div class="stat-unit">bpm peak</div>
    </div>
  </div>
  <div class="hero-tagline">
    <h1>TRACK <span>YOUR GRIND.</span> OWN YOUR PROGRESS.</h1>
    <p>Every rep, every mile, every drop of sweat — logged and measured so you can push harder tomorrow.</p>
  </div>
</div>

<div class="form-panel">
  <button class="dark-toggle" onclick="toggleTheme()">☀️ Light</button>

  <div class="brand">
    <div class="brand-logo">Fit<span>Track</span></div>
  </div>

  <div class="form-title">WELCOME BACK</div>
  <div class="form-sub">Log in to continue your journey.</div>

  <?php if (isset($error)): ?>
  <div class="error-msg">⚠️ <?php echo $error; ?></div>
  <?php endif; ?>

  <form action="../auth/login.php" method="POST">
    <div class="field">
      <label>Email Address</label>
      <!-- Pre-fill email from cookie if remembered -->
      <input type="email" name="email"
             placeholder="you@example.com"
             value="<?php echo $rememberedEmail; ?>"
             required>
    </div>

    <div class="field">
      <label>Password</label>
      <div class="pw-wrap">
        <input type="password" name="password" id="loginPw" placeholder="••••••••" required>
        <button type="button" class="pw-toggle" onclick="togglePw('loginPw', this)" title="Show/hide password" aria-label="Toggle password visibility">
          <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>

    <div class="row">
      <label class="remember">
        <!-- Auto-check the checkbox if they were remembered -->
        <input type="checkbox" name="remember" <?php echo $isRemembered ? 'checked' : ''; ?>>
        Remember me
      </label>
      <a href="forgot.php" class="forgot-link">Forgot password?</a>
    </div>

    <button type="submit" class="btn-submit">LET'S GO →</button>
  </form>

  <div class="divider"><span>or</span></div>

  <div class="register-link">
    New here? <a href="register.php">Create an account</a>
  </div>
</div>

<script>
const EYE_OPEN = `<svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
const EYE_OFF  = `<svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;
function togglePw(id, btn) {
  const input = document.getElementById(id);
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.innerHTML = show ? EYE_OFF : EYE_OPEN;
}

function toggleTheme() {
  const isLight = document.body.classList.toggle('light');
  localStorage.setItem('theme', isLight ? 'light' : 'dark');
  document.querySelector('.dark-toggle').textContent = isLight ? '🌙 Dark' : '☀️ Light';
}

window.onload = function () {
  if (localStorage.getItem('theme') === 'light') {
    document.body.classList.add('light');
    document.querySelector('.dark-toggle').textContent = '🌙 Dark';
  }
}
</script>

</body>
</html>
