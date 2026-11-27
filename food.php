<?php
/**
 * food.php — Food Calories Tracker
 * Fitness Tracking App
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';

$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];

// ── Malaysian food presets ────────────────────────────────
$malaysia_foods = [
    ['name' => 'Nasi Lemak',            'cal' => 644, 'icon' => '🍚'],
    ['name' => 'Nasi Goreng',           'cal' => 626, 'icon' => '🍳'],
    ['name' => 'Chicken Rice',          'cal' => 607, 'icon' => '🍗'],
    ['name' => 'Mee Goreng',            'cal' => 550, 'icon' => '🍜'],
    ['name' => 'Char Kway Teow',        'cal' => 744, 'icon' => '🥘'],
    ['name' => 'Roti Canai',            'cal' => 301, 'icon' => '🫓'],
    ['name' => 'Pan Mee',               'cal' => 450, 'icon' => '🍜'],
    ['name' => 'Wonton Noodles',        'cal' => 380, 'icon' => '🍜'],
    ['name' => 'Laksa',                 'cal' => 589, 'icon' => '🍲'],
    ['name' => 'Curry Mee',             'cal' => 510, 'icon' => '🍲'],
    ['name' => 'Prawn Mee',             'cal' => 420, 'icon' => '🍜'],
    ['name' => 'Bak Kut Teh',           'cal' => 280, 'icon' => '🥘'],
    ['name' => 'Fried Chicken (1 pc)',  'cal' => 320, 'icon' => '🍗'],
    ['name' => 'Satay (10 sticks)',     'cal' => 360, 'icon' => '🍢'],
    ['name' => 'Nasi Kandar',           'cal' => 700, 'icon' => '🍛'],
    ['name' => 'Banana Leaf Rice',      'cal' => 680, 'icon' => '🍃'],
    ['name' => 'Economy Rice (2 lauk)', 'cal' => 580, 'icon' => '🍚'],
    ['name' => 'Teh Tarik',             'cal' => 130, 'icon' => '🧋'],
    ['name' => 'Milo Ais',              'cal' => 180, 'icon' => '🥤'],
    ['name' => 'Cendol',                'cal' => 290, 'icon' => '🍨'],
];

// ── Handle food log actions ───────────────────────────────
$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['food_action'])) {
    if ($_POST['food_action'] === 'add_food') {
        $fn = trim($_POST['food_name'] ?? '');
        $fc = (int) ($_POST['food_calories'] ?? 0);
        $fd = $_POST['food_date'] ?? date('Y-m-d');
        if (empty($fn)) {
            $error = 'Please enter a food name.';
        } elseif ($fc <= 0) {
            $error = 'Please enter a valid calorie amount.';
        } else {
            try {
                $pdo->prepare("INSERT INTO food_log (user_id, food_name, calories, date) VALUES (?,?,?,?)")
                    ->execute([$user_id, $fn, $fc, $fd]);
                $success = htmlspecialchars($fn) . ' added successfully!';
            } catch (Exception $e) {
                $error = 'Could not save entry. Make sure the food_log table exists.';
            }
        }
    }
    if ($_POST['food_action'] === 'delete_food') {
        $fid = (int) ($_POST['food_id'] ?? 0);
        if ($fid > 0) {
            try {
                $pdo->prepare("DELETE FROM food_log WHERE id = ? AND user_id = ?")->execute([$fid, $user_id]);
                $success = 'Entry removed.';
            } catch (Exception $e) {}
        }
    }
}

// ── Fetch today's food log ────────────────────────────────
$view_date = $_GET['date'] ?? date('Y-m-d');
$food_entries   = [];
$total_food_cal = 0;
$workout_cal_today = 0;
try {
    $fs = $pdo->prepare("SELECT * FROM food_log WHERE user_id = ? AND date = ? ORDER BY id DESC");
    $fs->execute([$user_id, $view_date]);
    $food_entries   = $fs->fetchAll();
    $total_food_cal = array_sum(array_column($food_entries, 'calories'));

    $ws = $pdo->prepare("SELECT COALESCE(SUM(calories),0) FROM workouts WHERE user_id = ? AND date = ?");
    $ws->execute([$user_id, $view_date]);
    $workout_cal_today = (int) $ws->fetchColumn();
} catch (Exception $e) {}

$net_cal = $total_food_cal - $workout_cal_today;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Food Log</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:      #0d0f14;
            --surface: #161920;
            --card:    #1c2030;
            --border:  #2a2f42;
            --accent:  #4ade80;
            --accent2: #38bdf8;
            --accent3: #f472b6;
            --amber:   #fbbf24;
            --text:    #e8eaf0;
            --muted:   #7b82a0;
            --danger:  #f87171;
        }

        body { background:var(--bg); color:var(--text); font-family:'DM Sans',sans-serif; font-size:15px; min-height:100vh; display:flex; }

        /* ── Sidebar ── */
        .sidebar { width:220px; min-height:100vh; background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; padding:28px 0; flex-shrink:0; }
        .logo { font-family:'Syne',sans-serif; font-weight:800; font-size:20px; color:var(--accent); padding:0 24px 28px; letter-spacing:-0.5px; }
        .logo span { color:var(--text); }
        .nav-label { font-size:10px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; color:var(--muted); padding:0 24px 10px; }
        .nav a { display:flex; align-items:center; gap:10px; padding:11px 24px; color:var(--muted); text-decoration:none; font-size:14px; font-weight:500; transition:all 0.15s; }
        .nav a:hover  { color:var(--text); background:var(--card); }
        .nav a.active { color:var(--accent); background:rgba(74,222,128,0.07); border-right:2px solid var(--accent); }
        .nav a .icon  { font-size:16px; width:20px; text-align:center; }
        .sidebar-footer { margin-top:auto; padding:20px 24px 0; border-top:1px solid var(--border); }
        .user-chip { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
        .user-avatar { width:34px; height:34px; border-radius:50%; background:linear-gradient(135deg,var(--accent),var(--accent2)); display:flex; align-items:center; justify-content:center; font-family:'Syne',sans-serif; font-weight:700; font-size:13px; color:#000; flex-shrink:0; }
        .user-name  { font-size:13px; font-weight:500; color:var(--text); }
        .logout-btn { display:block; text-align:center; padding:8px; border:1px solid var(--border); border-radius:8px; color:var(--muted); font-size:13px; text-decoration:none; transition:all 0.15s; }
        .logout-btn:hover { border-color:var(--danger); color:var(--danger); }

        /* ── Main ── */
        .main { flex:1; padding:36px 40px; overflow-y:auto; }
        .page-header { margin-bottom:28px; }
        .page-header h1 { font-family:'Syne',sans-serif; font-weight:700; font-size:26px; letter-spacing:-0.5px; }
        .page-header p { color:var(--muted); font-size:14px; margin-top:4px; }

        /* ── Alert ── */
        .alert { padding:12px 16px; border-radius:10px; font-size:13px; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
        .alert-success { background:rgba(74,222,128,0.1); border:1px solid rgba(74,222,128,0.3); color:var(--accent); }
        .alert-error   { background:rgba(248,113,113,0.1); border:1px solid rgba(248,113,113,0.3); color:var(--danger); }

        /* ── Summary cards ── */
        .summary-row { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:24px; }
        .sum-card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:20px 22px; }
        .sum-label { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:0.8px; margin-bottom:8px; }
        .sum-value { font-family:'Syne',sans-serif; font-weight:800; font-size:30px; letter-spacing:-1px; line-height:1; }
        .sum-value.green { color:var(--accent); }
        .sum-value.blue  { color:var(--accent2); }
        .sum-value.pink  { color:var(--accent3); }
        .sum-unit { font-size:11px; color:var(--muted); margin-top:4px; }

        /* ── Date picker row ── */
        .date-row { display:flex; align-items:center; gap:12px; margin-bottom:20px; }
        .date-row label { font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); }
        .date-input { background:var(--surface); border:1px solid var(--border); border-radius:8px; color:var(--text); font-size:13px; font-family:'DM Sans',sans-serif; padding:8px 12px; outline:none; cursor:pointer; }
        .date-input:focus { border-color:var(--accent); }
        .date-btn { padding:8px 14px; background:var(--accent); color:#000; border:none; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; font-family:'Syne',sans-serif; }

        /* ── Main content grid ── */
        .content-grid { display:grid; grid-template-columns:1fr 1.1fr; gap:20px; align-items:start; }

        /* ── Card ── */
        .card { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:24px; }
        .card-title { font-family:'Syne',sans-serif; font-weight:700; font-size:15px; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

        /* ── Malaysian presets ── */
        .preset-list { display:flex; flex-direction:column; gap:6px; max-height:500px; overflow-y:auto; padding-right:4px; }
        .preset-list::-webkit-scrollbar { width:4px; }
        .preset-list::-webkit-scrollbar-track { background:var(--surface); border-radius:2px; }
        .preset-list::-webkit-scrollbar-thumb { background:var(--border); border-radius:2px; }
        .preset-btn { display:flex; align-items:center; gap:12px; background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:11px 14px; cursor:pointer; transition:all 0.15s; width:100%; text-align:left; }
        .preset-btn:hover { border-color:var(--accent); background:rgba(74,222,128,0.05); }
        .preset-icon { font-size:22px; flex-shrink:0; }
        .preset-name { font-size:14px; font-weight:500; color:var(--text); flex:1; }
        .preset-cal  { font-size:12px; color:var(--accent); font-weight:600; white-space:nowrap; }

        /* ── Manual entry form ── */
        .form-group { margin-bottom:14px; }
        .form-label { display:block; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); margin-bottom:6px; }
        .form-control { width:100%; background:var(--surface); border:1px solid var(--border); border-radius:10px; color:var(--text); font-size:14px; font-family:'DM Sans',sans-serif; padding:11px 14px; outline:none; transition:border-color 0.15s; }
        .form-control:focus { border-color:var(--accent); }
        .form-control::placeholder { color:var(--muted); }
        .btn-submit { width:100%; padding:13px; background:var(--accent); color:#000; border:none; border-radius:10px; font-size:15px; font-weight:700; font-family:'Syne',sans-serif; cursor:pointer; transition:opacity 0.15s; margin-top:4px; }
        .btn-submit:hover { opacity:0.85; }

        /* ── Food log table ── */
        .log-table { width:100%; border-collapse:collapse; font-size:13px; }
        .log-table th { text-align:left; color:var(--muted); font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; padding-bottom:10px; border-bottom:1px solid var(--border); }
        .log-table td { padding:10px 0; border-bottom:1px solid rgba(42,47,66,0.5); color:var(--text); vertical-align:middle; }
        .log-table tr:last-child td { border-bottom:none; }
        .del-btn { background:none; border:1px solid var(--border); border-radius:6px; padding:3px 8px; color:var(--muted); font-size:11px; cursor:pointer; transition:all 0.15s; }
        .del-btn:hover { border-color:var(--danger); color:var(--danger); }
        .cal-badge { background:rgba(74,222,128,0.1); color:var(--accent); padding:2px 8px; border-radius:99px; font-size:12px; font-weight:600; }
        .total-row { display:flex; justify-content:space-between; align-items:center; padding:12px 0 0; border-top:1px solid var(--border); margin-top:4px; }
        .total-label { font-size:13px; font-weight:600; color:var(--muted); }
        .total-val { font-family:'Syne',sans-serif; font-weight:800; font-size:22px; color:var(--accent); letter-spacing:-0.5px; }
        .empty-state { text-align:center; padding:32px 20px; color:var(--muted); font-size:13px; }
        .empty-icon { font-size:36px; margin-bottom:10px; }

        @media (max-width:1000px) { .content-grid { grid-template-columns:1fr; } .summary-row { grid-template-columns:1fr 1fr; } }
        @media (max-width:768px)  { .sidebar { display:none; } .main { padding:20px; } }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar">
    <div class="logo">Fit<span>Track</span></div>
    <div class="nav-label">Menu</div>
    <nav class="nav">
        <a href="Fittrack.php"><span class="icon">📊</span> Dashboard</a>
        <a href="add_workout.php"><span class="icon">➕</span> Add Workout</a>
        <a href="workout_list.php"><span class="icon">📋</span> My Workouts</a>
        <a href="statistics.php"><span class="icon">📈</span> Statistics</a>
        <a href="progress.php"><span class="icon">🎯</span> Goals</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
        <a href="achievements.php"><span class="icon">🏅</span> Achievements</a>
        <a href="food.php" class="active"><span class="icon">🍽️</span> Food Log</a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="user-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($username) ?></div>
        </div>
        <a href="auth/logout.php" class="logout-btn">Sign Out</a>
    </div>
</aside>

<!-- ── Main Content ── -->
<main class="main">
    <div class="page-header">
        <h1>🍽️ Food Log</h1>
        <p>Track your daily calorie intake and stay on top of your nutrition.</p>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Summary stats -->
    <div class="summary-row">
        <div class="sum-card">
            <div class="sum-label">🔥 Food Calories</div>
            <div class="sum-value green"><?= number_format($total_food_cal) ?></div>
            <div class="sum-unit">kcal consumed</div>
        </div>
        <div class="sum-card">
            <div class="sum-label">💪 Workout Burned</div>
            <div class="sum-value blue"><?= number_format($workout_cal_today) ?></div>
            <div class="sum-unit">kcal burned today</div>
        </div>
        <div class="sum-card">
            <div class="sum-label">⚖️ Net Calories</div>
            <div class="sum-value pink"><?= ($net_cal >= 0 ? '+' : '') . number_format($net_cal) ?></div>
            <div class="sum-unit">food minus workout</div>
        </div>
    </div>

    <!-- Date picker -->
    <form method="GET" action="food.php">
        <div class="date-row">
            <label>Viewing date:</label>
            <input type="date" name="date" class="date-input"
                   value="<?= htmlspecialchars($view_date) ?>" max="<?= date('Y-m-d') ?>">
            <button type="submit" class="date-btn">View</button>
        </div>
    </form>

    <!-- Content grid -->
    <div class="content-grid">

        <!-- LEFT: Malaysian food presets -->
        <div class="card">
            <div class="card-title">🇲🇾 Quick Add — Malaysian Foods</div>
            <p style="font-size:12px;color:var(--muted);margin-bottom:14px;">Click any food to auto-fill the form on the right.</p>
            <div class="preset-list">
                <?php foreach ($malaysia_foods as $mf): ?>
                <button class="preset-btn" onclick="quickFill('<?= addslashes($mf['name']) ?>', <?= $mf['cal'] ?>)">
                    <span class="preset-icon"><?= $mf['icon'] ?></span>
                    <span class="preset-name"><?= htmlspecialchars($mf['name']) ?></span>
                    <span class="preset-cal"><?= $mf['cal'] ?> kcal</span>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- RIGHT: Manual form + today's log -->
        <div style="display:flex;flex-direction:column;gap:16px;">

            <!-- Manual entry form -->
            <div class="card">
                <div class="card-title">✏️ Add Food Entry</div>
                <form method="POST" action="food.php">
                    <input type="hidden" name="food_action" value="add_food">
                    <div class="form-group">
                        <label class="form-label">Food Name</label>
                        <input type="text" name="food_name" id="foodName" class="form-control"
                               placeholder="e.g. Nasi Lemak" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Calories (kcal)</label>
                        <input type="number" name="food_calories" id="foodCal" class="form-control"
                               placeholder="e.g. 644" min="1" max="9999" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="food_date" class="form-control"
                               value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <button type="submit" class="btn-submit">+ Add to Log</button>
                </form>
            </div>

            <!-- Today's food log table -->
            <div class="card">
                <div class="card-title">📋 Log for <?= date('M j, Y', strtotime($view_date)) ?></div>
                <?php if (empty($food_entries)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🍽️</div>
                    No food logged for this date.<br>
                    Use the presets or form above to add entries!
                </div>
                <?php else: ?>
                <table class="log-table">
                    <thead>
                        <tr><th>Food</th><th>Calories</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($food_entries as $fe): ?>
                    <tr>
                        <td><?= htmlspecialchars($fe['food_name']) ?></td>
                        <td><span class="cal-badge"><?= number_format($fe['calories']) ?> kcal</span></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="food_action" value="delete_food">
                                <input type="hidden" name="food_id" value="<?= $fe['id'] ?>">
                                <button type="submit" class="del-btn"
                                        onclick="return confirm('Remove this entry?')">✕</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="total-row">
                    <span class="total-label">Total Consumed</span>
                    <span class="total-val"><?= number_format($total_food_cal) ?> kcal</span>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</main>

<script>
function quickFill(name, cal) {
    document.getElementById('foodName').value = name;
    document.getElementById('foodCal').value  = cal;
    document.getElementById('foodName').closest('.card').scrollIntoView({ behavior:'smooth', block:'nearest' });
    document.getElementById('foodCal').focus();
}
</script>
</body>
</html>
