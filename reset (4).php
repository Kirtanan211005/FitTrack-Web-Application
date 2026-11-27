<?php
// NEVER use htmlspecialchars() on the token — it corrupts hex chars for DB lookup
// Just trim whitespace only
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    header("Location: forgot.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitTrack — Reset Password</title>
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
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
  }

  .container { width: 100%; max-width: 440px; animation: fadeUp 0.6s ease both; }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .brand { display: flex; align-items: center; justify-content: center; margin-bottom: 40px; }
  .brand-logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; color: #4ade80; letter-spacing: -0.5px; }
  .brand-logo span { color: var(--text); }

  .card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 20px; padding: 48px 40px; text-align: center;
  }

  .icon-wrap {
    width: 72px; height: 72px;
    background: rgba(74,222,128,0.1);
    border: 1px solid rgba(74,222,128,0.2);
    border-radius: 50%; display: flex; align-items: center;
    justify-content: center; font-size: 30px; margin: 0 auto 24px;
  }

  .form-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 38px; letter-spacing: 0.02em; margin-bottom: 8px;
  }

  .form-sub {
    color: var(--muted); font-size: 14px;
    margin-bottom: 32px; line-height: 1.6;
  }

  .field { text-align: left; margin-bottom: 16px; }

  .field label {
    display: block; font-size: 11px; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--muted); margin-bottom: 8px;
  }

  .field input {
    width: 100%; background: var(--surface); border: 1px solid var(--border);
    color: var(--text); padding: 14px 16px; border-radius: 10px;
    font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  .field input:focus {
    border-color: var(--neon);
    box-shadow: 0 0 0 3px rgba(74,222,128,0.1);
  }

  .pw-rules {
    margin-top: 10px;
    padding: 12px 14px;
    background: rgba(255,255,255,0.03);
    border: 1px solid var(--border);
    border-radius: 10px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px 12px;
  }
  .pw-rule { display:flex; align-items:center; gap:6px; font-size:12px; color:var(--muted); transition:color 0.2s; }
  .pw-rule .dot { width:7px; height:7px; border-radius:50%; background:var(--muted); flex-shrink:0; transition:background 0.2s; }
  .pw-rule.ok { color:#C6F135; }
  .pw-rule.ok .dot { background:#C6F135; }

  .match-msg { font-size: 12px; margin-top: 6px; min-height: 16px; }
  .match-msg.ok { color: var(--neon); }
  .match-msg.no { color: #FF6B6B; }

  .pw-wrap { position: relative; }
  .pw-wrap input { padding-right: 52px; }
  .pw-toggle {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    background: rgba(255,255,255,0.06);
    border: 1px solid var(--border);
    border-radius: 7px;
    width: 32px; height: 32px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; color: var(--muted);
    transition: background 0.2s, border-color 0.2s, color 0.2s;
    padding: 0;
  }
  .pw-toggle:hover { background: rgba(74,222,128,0.12); border-color: rgba(74,222,128,0.4); color: var(--neon); }

  .btn-submit {
    width: 100%; padding: 15px; background: var(--neon);
    color: #0D0D0D; border: none; border-radius: 10px;
    font-family: 'Bebas Neue', sans-serif; font-size: 18px;
    letter-spacing: 0.08em; cursor: pointer; margin-top: 8px;
    transition: transform 0.15s, box-shadow 0.2s;
    box-shadow: 0 4px 24px rgba(74,222,128,0.25);
  }

  .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 32px rgba(74,222,128,0.35); }
  .btn-submit:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
</style>
</head>
<body>

<div class="container">
  <div class="brand">
    <div class="brand-logo">Fit<span>Track</span></div>
  </div>

  <div class="card">
    <div class="icon-wrap">🔒</div>
    <div class="form-title">NEW PASSWORD</div>
    <div class="form-sub">Choose a strong password to secure your account.</div>

    <form action="../auth/reset.php" method="POST">
      <?php
        // Output token raw into the hidden field value.
        // We use htmlspecialchars ONLY here for safe HTML attribute output,
        // but the token (bin2hex output) contains only 0-9 a-f so this is safe.
        // bin2hex() only produces hex chars — no special HTML chars ever.
      ?>
      <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

      <div class="field">
        <label>New Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="pw1"
                 placeholder="e.g. MyPass@99" required oninput="checkAll()">
          <button type="button" class="pw-toggle" onclick="togglePw('pw1', this)" title="Show/hide" aria-label="Toggle password visibility">
            <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <div class="pw-rules">
          <div class="pw-rule" id="r-len"><span class="dot"></span>Min. 6 characters</div>
          <div class="pw-rule" id="r-upper"><span class="dot"></span>One uppercase letter</div>
          <div class="pw-rule" id="r-num"><span class="dot"></span>One number (0–9)</div>
          <div class="pw-rule" id="r-sym"><span class="dot"></span>One symbol (@#$%^&*)</div>
        </div>
      </div>

      <div class="field">
        <label>Confirm Password</label>
        <div class="pw-wrap">
          <input type="password" name="confirm" id="pw2"
                 placeholder="Repeat password" required oninput="checkAll()">
          <button type="button" class="pw-toggle" onclick="togglePw('pw2', this)" title="Show/hide" aria-label="Toggle password visibility">
            <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <div class="match-msg" id="matchMsg"></div>
      </div>

      <button type="submit" class="btn-submit" id="submitBtn" disabled>
        SET NEW PASSWORD →
      </button>
    </form>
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

function checkAll() {
  const pw1 = document.getElementById('pw1').value;
  const pw2 = document.getElementById('pw2').value;
  const msg = document.getElementById('matchMsg');
  const btn = document.getElementById('submitBtn');

  // Check requirements
  const rules = {
    'r-len':   pw1.length >= 6,
    'r-upper': /[A-Z]/.test(pw1),
    'r-num':   /[0-9]/.test(pw1),
    'r-sym':   /[@#$%^&*]/.test(pw1),
  };
  let rulesOk = true;
  for (const [id, pass] of Object.entries(rules)) {
    const el = document.getElementById(id);
    el.classList.toggle('ok', pass);
    if (!pass) rulesOk = false;
  }

  // Check match
  if (pw2.length === 0) {
    msg.textContent = '';
    msg.className = 'match-msg';
    btn.disabled = true;
    return;
  }
  if (pw1 === pw2 && rulesOk) {
    msg.textContent = '✓ Passwords match';
    msg.className = 'match-msg ok';
    btn.disabled = false;
  } else if (pw1 !== pw2) {
    msg.textContent = '✗ Passwords do not match';
    msg.className = 'match-msg no';
    btn.disabled = true;
  } else {
    msg.textContent = 'Password does not meet all requirements above';
    msg.className = 'match-msg no';
    btn.disabled = true;
  }
}
</script>

</body>
</html>
