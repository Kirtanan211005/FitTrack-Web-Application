<?php
/**
 * achievements.php
 * Person 6 — Smart Features: Achievements + Workout Recommendations
 * Fitness Tracking App — IBM 4202 Final Project
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';
require_once 'config/achievement_functions.php';

$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];

// ── Auto-award any newly earned badges ───────────────────
checkAndAwardBadges($pdo, $user_id);

// ── Fetch data ────────────────────────────────────────────
$total_workouts  = getTotalWorkoutCount($pdo, $user_id);
$total_calories  = getTotalCaloriesBurned($pdo, $user_id);
$earned_badges   = getUserBadges($pdo, $user_id);
$next_badge      = getNextBadge($total_workouts);
$recommendations = getSmartRecommendations($pdo, $user_id);
$all_badges      = getAllBadges();

// Build a set of earned badge names for quick lookup
$earned_names = array_column($earned_badges, 'badge_name');
$earned_set   = array_flip($earned_names);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Achievements</title>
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

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            min-height: 100vh;
            display: flex;
        }

        /* ── Sidebar ── */
        .sidebar {
            width: 220px; min-height: 100vh;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
            padding: 28px 0; flex-shrink: 0;
        }
        .logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; color: var(--accent); padding: 0 24px 28px; letter-spacing: -0.5px; }
        .logo span { color: var(--text); }
        .nav-label { font-size: 10px; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); padding: 0 24px 10px; }
        .nav a { display: flex; align-items: center; gap: 10px; padding: 11px 24px; color: var(--muted); text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.15s; }
        .nav a:hover  { color: var(--text); background: var(--card); }
        .nav a.active { color: var(--accent); background: rgba(74,222,128,0.07); border-right: 2px solid var(--accent); }
        .nav a .icon  { font-size: 16px; width: 20px; text-align: center; }
        .sidebar-footer { margin-top: auto; padding: 20px 24px 0; border-top: 1px solid var(--border); }
        .user-chip { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .user-avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--accent), var(--accent2)); display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 13px; color: #000; flex-shrink: 0; }
        .user-name { font-size: 13px; font-weight: 500; color: var(--text); }
        .logout-btn { display: block; text-align: center; padding: 8px; border: 1px solid var(--border); border-radius: 8px; color: var(--muted); font-size: 13px; text-decoration: none; transition: all 0.15s; }
        .logout-btn:hover { border-color: var(--danger); color: var(--danger); }

        /* ── Main ── */
        .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
        .page-header { margin-bottom: 28px; }
        .page-header h1 { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 26px; letter-spacing: -0.5px; }
        .page-header p { color: var(--muted); font-size: 14px; margin-top: 4px; }

        /* ── Summary stats ── */
        .summary-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .sum-card { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 20px 24px; }
        .sum-label { font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); margin-bottom: 8px; }
        .sum-value { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 30px; letter-spacing: -1px; }
        .sum-card:nth-child(1) .sum-value { color: var(--accent2); }
        .sum-card:nth-child(2) .sum-value { color: var(--accent); }
        .sum-card:nth-child(3) .sum-value { color: var(--amber); }

        /* ── Next badge progress ── */
        .next-badge-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 16px; padding: 24px; margin-bottom: 24px;
        }
        .next-badge-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .next-badge-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 15px; }
        .next-badge-pct { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; color: var(--accent); }
        .progress-bar-wrap { height: 10px; background: var(--border); border-radius: 99px; overflow: hidden; margin-bottom: 8px; }
        .progress-bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--accent2), var(--accent)); transition: width 0.6s ease; }
        .next-badge-meta { display: flex; align-items: center; gap: 14px; font-size: 13px; color: var(--muted); }
        .next-badge-icon { font-size: 28px; }

        /* ── Badge grid ── */
        .section-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 16px; margin-bottom: 16px; }
        .badge-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 32px; }
        .badge-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 14px; padding: 20px;
            display: flex; flex-direction: column; align-items: center;
            text-align: center; gap: 10px;
            transition: transform 0.15s, border-color 0.15s;
        }
        .badge-card.earned { border-color: var(--accent); background: rgba(74,222,128,0.04); }
        .badge-card.earned:hover { transform: translateY(-2px); }
        .badge-card.locked { opacity: 0.4; filter: grayscale(1); }
        .badge-icon { font-size: 40px; line-height: 1; }
        .badge-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 14px; }
        .badge-desc { font-size: 12px; color: var(--muted); line-height: 1.4; }
        .badge-earned-date { font-size: 11px; color: var(--accent); font-weight: 500; }
        .badge-threshold { font-size: 11px; color: var(--muted); }
        .earned-stamp {
            display: inline-flex; align-items: center; gap: 4px;
            background: rgba(74,222,128,0.12); border: 1px solid rgba(74,222,128,0.3);
            color: var(--accent); font-size: 11px; font-weight: 600;
            padding: 3px 10px; border-radius: 99px;
        }
        .locked-stamp {
            display: inline-flex; align-items: center; gap: 4px;
            background: rgba(42,47,66,0.5); border: 1px solid var(--border);
            color: var(--muted); font-size: 11px; font-weight: 500;
            padding: 3px 10px; border-radius: 99px;
        }

        /* ── Recommendations ── */
        .rec-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        .rec-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px;
            display: flex; align-items: flex-start; gap: 14px;
        }
        .rec-icon { font-size: 28px; flex-shrink: 0; margin-top: 2px; }
        .rec-body {}
        .rec-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 14px; margin-bottom: 4px; }
        .rec-desc  { font-size: 13px; color: var(--muted); line-height: 1.5; }
        .rec-tag {
            display: inline-block; margin-top: 8px;
            padding: 2px 10px; border-radius: 99px;
            font-size: 11px; font-weight: 600;
        }

        /* ── Food Tracker ── */
        .food-section { margin-top: 40px; }
        .food-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; }
        .food-title { font-family:'Syne',sans-serif; font-weight:700; font-size:16px; }
        .food-summary {
            display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:20px;
        }
        .food-sum-card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:18px 20px; }
        .food-sum-label { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:0.8px; margin-bottom:6px; }
        .food-sum-val { font-family:'Syne',sans-serif; font-weight:800; font-size:28px; letter-spacing:-1px; }
        .food-sum-val.green { color:var(--accent); }
        .food-sum-val.blue  { color:var(--accent2); }
        .food-sum-val.pink  { color:var(--accent3); }

        .food-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px; }

        /* Quick add presets */
        .food-preset-wrap { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px; }
        .food-preset-title { font-size:13px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); margin-bottom:14px; }
        .food-presets { display:grid; grid-template-columns:1fr 1fr; gap:8px; max-height:360px; overflow-y:auto; }
        .food-preset-btn {
            display:flex; align-items:center; gap:10px;
            background:var(--surface); border:1px solid var(--border);
            border-radius:10px; padding:10px 12px; cursor:pointer;
            transition:all 0.15s; text-align:left; width:100%;
        }
        .food-preset-btn:hover { border-color:var(--accent); background:rgba(74,222,128,0.05); }
        .food-preset-icon { font-size:20px; flex-shrink:0; }
        .food-preset-name { font-size:13px; font-weight:500; color:var(--text); }
        .food-preset-cal  { font-size:11px; color:var(--accent); font-weight:600; margin-top:1px; }

        /* Manual entry form */
        .food-manual { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px; }
        .food-form-group { margin-bottom:14px; }
        .food-label { display:block; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); margin-bottom:6px; }
        .food-input {
            width:100%; background:var(--surface); border:1px solid var(--border);
            border-radius:10px; color:var(--text); font-size:14px;
            font-family:'DM Sans',sans-serif; padding:10px 13px; outline:none;
            transition:border-color 0.15s;
        }
        .food-input:focus { border-color:var(--accent); }
        .food-input::placeholder { color:var(--muted); }
        .food-btn-row { display:flex; gap:8px; }
        .food-add-btn { flex:1; padding:11px; background:var(--accent); color:#000; border:none; border-radius:10px; font-family:'Syne',sans-serif; font-weight:700; font-size:14px; cursor:pointer; transition:opacity 0.15s; }
        .food-add-btn:hover { opacity:0.85; }

        /* Today's log table */
        .food-log-wrap { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:20px; margin-top:4px; }
        .food-log-title { font-size:13px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); margin-bottom:14px; }
        .food-log-table { width:100%; border-collapse:collapse; font-size:13px; }
        .food-log-table th { text-align:left; color:var(--muted); font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; padding-bottom:10px; border-bottom:1px solid var(--border); }
        .food-log-table td { padding:9px 0; border-bottom:1px solid rgba(42,47,66,0.5); color:var(--text); vertical-align:middle; }
        .food-log-table tr:last-child td { border-bottom:none; }
        .food-del-btn { background:none; border:1px solid var(--border); border-radius:6px; padding:3px 8px; color:var(--muted); font-size:11px; cursor:pointer; transition:all 0.15s; }
        .food-del-btn:hover { border-color:var(--danger); color:var(--danger); }
        .food-empty { text-align:center; padding:30px; color:var(--muted); font-size:13px; }
        .food-total-row { display:flex; justify-content:space-between; align-items:center; padding:12px 0 0; border-top:1px solid var(--border); margin-top:8px; font-size:13px; font-weight:600; }
        .food-total-val { font-family:'Syne',sans-serif; font-weight:800; font-size:20px; color:var(--accent); }

        /* ── All-earned state ── */
        .all-earned {
            text-align: center; padding: 40px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: 16px; margin-bottom: 24px;
        }
        .all-earned .trophy { font-size: 60px; margin-bottom: 12px; }

        @media (max-width: 1100px) {
            .badge-grid { grid-template-columns: repeat(2, 1fr); }
            .rec-grid   { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { padding: 20px; }
            .summary-row { grid-template-columns: 1fr 1fr; }
            .badge-grid  { grid-template-columns: 1fr 1fr; }
        }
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
        <a href="achievements.php" class="active"><span class="icon">🏅</span> Achievements</a>
        <a href="food.php"><span class="icon">🍽️</span> Food Log</a>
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
        <h1>🏅 Achievements</h1>
        <p>Your badges, milestones, and personalised workout recommendations.</p>
    </div>

    <!-- Summary row -->
    <div class="summary-row">
        <div class="sum-card">
            <div class="sum-label">💪 Total Workouts</div>
            <div class="sum-value"><?= $total_workouts ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">🔥 Calories Burned</div>
            <div class="sum-value"><?= number_format($total_calories) ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">🏅 Badges Earned</div>
            <div class="sum-value"><?= count($earned_badges) ?> / <?= count($all_badges) ?></div>
        </div>
    </div>

    <!-- Next badge progress bar -->
    <?php if ($next_badge !== null): ?>
    <?php
        $prev_threshold = 0;
        foreach ($all_badges as $n => $d) {
            if ($n === $next_badge['name']) break;
            $prev_threshold = $d['threshold'];
        }
        $range    = $next_badge['threshold'] - $prev_threshold;
        $done     = $total_workouts - $prev_threshold;
        $pct      = $range > 0 ? (int) min(100, ($done / $range) * 100) : 0;
    ?>
    <div class="next-badge-card">
        <div class="next-badge-header">
            <div>
                <div class="next-badge-title">Next Badge: <?= $next_badge['name'] ?></div>
                <div style="font-size:13px;color:var(--muted);margin-top:3px;">
                    <?= $next_badge['remaining'] ?> more workout<?= $next_badge['remaining'] !== 1 ? 's' : '' ?> to go
                </div>
            </div>
            <div class="next-badge-pct"><?= $pct ?>%</div>
        </div>
        <div class="progress-bar-wrap">
            <div class="progress-bar-fill" style="width:<?= $pct ?>%"></div>
        </div>
        <div class="next-badge-meta">
            <span class="next-badge-icon"><?= $next_badge['icon'] ?></span>
            <span><?= $next_badge['desc'] ?> (<?= $total_workouts ?> / <?= $next_badge['threshold'] ?> workouts)</span>
        </div>
    </div>
    <?php else: ?>
    <div class="all-earned">
        <div class="trophy">🏆</div>
        <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:22px;margin-bottom:8px;">Legend Status Achieved!</div>
        <div style="color:var(--muted);font-size:14px;">You've earned every single badge. You are an absolute FitTrack Legend.</div>
    </div>
    <?php endif; ?>

    <!-- Badge grid -->
    <div class="section-title">All Badges</div>
    <div class="badge-grid">
        <?php foreach ($all_badges as $badge_name => $data): ?>
        <?php
            $is_earned = isset($earned_set[$badge_name]);
            $earned_row = null;
            if ($is_earned) {
                foreach ($earned_badges as $eb) {
                    if ($eb['badge_name'] === $badge_name) { $earned_row = $eb; break; }
                }
            }
        ?>
        <div class="badge-card <?= $is_earned ? 'earned' : 'locked' ?>">
            <div class="badge-icon"><?= $data['icon'] ?></div>
            <div>
                <div class="badge-name" style="color:<?= $is_earned ? $data['color'] : 'var(--muted)' ?>"><?= $badge_name ?></div>
                <div class="badge-desc"><?= $data['desc'] ?></div>
                <?php if ($is_earned && $earned_row): ?>
                    <div style="margin-top:8px"><span class="earned-stamp">✅ Earned <?= date('M j, Y', strtotime($earned_row['earned_at'])) ?></span></div>
                <?php else: ?>
                    <div style="margin-top:8px"><span class="locked-stamp">🔒 <?= $data['threshold'] ?> workouts needed</span></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Smart Recommendations -->
    <div class="section-title">🤖 Smart Workout Recommendations</div>
    <p style="font-size:13px;color:var(--muted);margin-bottom:16px;">
        Personalised suggestions based on your <?= $total_workouts ?> workout<?= $total_workouts !== 1 ? 's' : '' ?> logged
        <?php if ($total_workouts < 5): ?> — keep going to unlock more advanced plans!<?php endif; ?>
    </p>
    <div class="rec-grid">
        <?php foreach ($recommendations as $rec): ?>
        <div class="rec-card">
            <div class="rec-icon"><?= $rec['icon'] ?></div>
            <div class="rec-body">
                <div class="rec-title"><?= htmlspecialchars($rec['title']) ?></div>
                <div class="rec-desc"><?= htmlspecialchars($rec['desc']) ?></div>
                <span class="rec-tag" style="background:<?= $rec['color'] ?>22;color:<?= $rec['color'] ?>;border:1px solid <?= $rec['color'] ?>44;">
                    <?= htmlspecialchars($rec['tag']) ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

 </script>
</body>
</html>
