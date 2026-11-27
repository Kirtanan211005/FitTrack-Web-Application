<?php
/**
 * Fittrack.php  — Dashboard
 * FIX: Removed fake session fallback. Now redirects to login if not logged in.
 *      Uses $_SESSION['user_id'] set by auth/login.php.
 */
session_start();

// ── Auth guard — redirect to login if not logged in ──────
if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';
require_once 'config/dashboard_functions.php';

$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];

// ── Handle calorie goal form submission ───────
$goal_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['calorie_goal'])) {
    $new_goal = (int) $_POST['calorie_goal'];
    if ($new_goal > 0 && $new_goal <= 9999) {
        saveCalorieGoal($pdo, $user_id, $new_goal);
        $goal_message = 'Goal saved!';
    } else {
        $goal_message = 'Please enter a valid goal (1–9999 kcal).';
    }
}

// ── Fetch all dashboard data ──────────────────
$total_calories  = getTotalCalories($pdo, $user_id);
$total_workouts  = getTotalWorkouts($pdo, $user_id);
$weekly_summary  = getWeeklySummary($pdo, $user_id);
$weekly_chart    = getWeeklyChartData($pdo, $user_id);
$recent_workouts = getRecentWorkouts($pdo, $user_id);
$streak          = getWorkoutStreak($pdo, $user_id);
$best_week       = getBestWeek($pdo, $user_id);
$calorie_goal    = getCalorieGoal($pdo, $user_id);
$today_calories  = getTodayCalories($pdo, $user_id);

$goal_progress = $calorie_goal > 0
    ? min(100, round(($today_calories / $calorie_goal) * 100))
    : 0;

// ── Today's food intake ───────────────────────────────────
$today_food_cal = 0;
try {
    $fs = $pdo->prepare("SELECT COALESCE(SUM(calories),0) FROM food_log WHERE user_id = ? AND date = ?");
    $fs->execute([$user_id, date('Y-m-d')]);
    $today_food_cal = (int) $fs->fetchColumn();
} catch (Exception $e) {}
$net_today = $today_food_cal - $today_calories;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            width: 220px;
            min-height: 100vh;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 28px 0;
            flex-shrink: 0;
        }
        .logo {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 20px;
            color: var(--accent);
            padding: 0 24px 28px;
            letter-spacing: -0.5px;
        }
        .logo span { color: var(--text); }
        .nav-label {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--muted);
            padding: 0 24px 10px;
        }
        .nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 24px;
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.15s;
        }
        .nav a:hover  { color: var(--text); background: var(--card); }
        .nav a.active { color: var(--accent); background: rgba(74,222,128,0.07); border-right: 2px solid var(--accent); }
        .nav a .icon  { font-size: 16px; width: 20px; text-align: center; }
        .sidebar-footer {
            margin-top: auto;
            padding: 20px 24px 0;
            border-top: 1px solid var(--border);
        }
        .user-chip { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 13px; color: #000;
            flex-shrink: 0;
        }
        .user-name { font-size: 13px; font-weight: 500; color: var(--text); }
        .logout-btn {
            display: block; text-align: center;
            padding: 8px;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--muted);
            font-size: 13px;
            text-decoration: none;
            transition: all 0.15s;
        }
        .logout-btn:hover { border-color: var(--danger); color: var(--danger); }

        /* ── Main ── */
        .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
        .page-header { margin-bottom: 28px; }
        .page-header h1 {
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 26px; letter-spacing: -0.5px;
        }
        .page-header p { color: var(--muted); font-size: 14px; margin-top: 4px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -30px; right: -30px;
            width: 100px; height: 100px;
            border-radius: 50%;
            opacity: 0.07;
        }
        .stat-card.green::before { background: var(--accent); }
        .stat-card.blue::before  { background: var(--accent2); }
        .stat-card.pink::before  { background: var(--accent3); }
        .stat-label {
            font-size: 12px; font-weight: 500;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 12px;
        }
        .stat-value {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 36px;
            letter-spacing: -1px; line-height: 1;
        }
        .stat-card.green .stat-value { color: var(--accent); }
        .stat-card.blue  .stat-value { color: var(--accent2); }
        .stat-card.pink  .stat-value { color: var(--accent3); }
        .stat-sub { font-size: 12px; color: var(--muted); margin-top: 6px; }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }

        /* Food widget card */
        .food-widget {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }
        .food-widget-title {
            font-size: 12px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 12px;
        }
        .food-widget-row {
            display: flex; justify-content: space-between; align-items: baseline;
            margin-bottom: 10px;
        }
        .food-widget-val {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 28px;
            color: var(--accent3); letter-spacing: -1px;
        }
        .food-widget-net {
            font-size: 13px; font-weight: 600;
            padding: 3px 10px; border-radius: 99px;
        }
        .food-widget-net.surplus { background:rgba(248,113,113,0.12); color:var(--danger); }
        .food-widget-net.deficit { background:rgba(74,222,128,0.12); color:var(--accent); }
        .food-widget-bar { height:6px; background:var(--border); border-radius:99px; overflow:hidden; margin-bottom:8px; }
        .food-widget-bar-fill { height:100%; border-radius:99px; background:linear-gradient(90deg,var(--accent3),var(--amber)); transition:width 0.6s ease; }
        .food-widget-link { display:block; text-align:center; margin-top:10px; font-size:12px; color:var(--accent2); text-decoration:none; font-weight:600; }
        .food-widget-link:hover { opacity:0.8; }

        /* Goal card */
        .goal-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }
        .goal-card-title {
            font-size: 12px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 12px;
        }
        .goal-numbers { display: flex; align-items: baseline; gap: 6px; margin-bottom: 12px; }
        .goal-today {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 28px;
            color: var(--accent); letter-spacing: -1px;
        }
        .goal-sep { color: var(--muted); font-size: 14px; }
        .goal-target { font-size: 15px; color: var(--muted); }
        .progress-bar-wrap {
            height: 8px; background: var(--border);
            border-radius: 99px; overflow: hidden; margin-bottom: 6px;
        }
        .progress-bar-fill {
            height: 100%; border-radius: 99px;
            background: linear-gradient(90deg, var(--accent2), var(--accent));
            transition: width 0.6s ease;
        }
        .progress-bar-fill.done { background: var(--accent); }
        .progress-label {
            display: flex; justify-content: space-between;
            font-size: 11px; color: var(--muted); margin-bottom: 14px;
        }
        .pct { font-weight: 600; }
        .pct.done { color: var(--accent); }
        .goal-form { display: flex; gap: 8px; margin-top: 10px; }
        .goal-form input {
            flex: 1; background: var(--surface);
            border: 1px solid var(--border); color: var(--text);
            padding: 8px 12px; border-radius: 8px;
            font-size: 13px; outline: none;
        }
        .goal-form input:focus { border-color: var(--accent); }
        .goal-form button {
            padding: 8px 14px; background: var(--accent);
            color: #000; border: none; border-radius: 8px;
            font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .goal-msg { font-size: 12px; color: var(--accent); margin-top: 8px; }

        /* Streak card */
        .streak-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }
        .streak-title {
            font-size: 12px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 10px;
        }
        .streak-big {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 52px;
            color: var(--amber); letter-spacing: -2px; line-height: 1;
        }
        .streak-unit { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
        .streak-fire { font-size: 14px; color: var(--text); margin-bottom: 8px; }
        .streak-tip  { font-size: 12px; color: var(--muted); }

        /* Best week card */
        .bestweek-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }
        .bestweek-title {
            font-size: 12px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 6px;
        }
        .bestweek-date { font-size: 13px; color: var(--accent2); margin-bottom: 14px; font-weight: 500; }
        .bw-row {
            display: flex; justify-content: space-between;
            padding: 7px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }
        .bw-row:last-child { border-bottom: none; }
        .bw-label { color: var(--muted); }
        .bw-val   { font-weight: 600; color: var(--text); }
        .bw-val.green { color: var(--accent); }

        /* Bottom grid */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }
        .panel {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }
        .panel-title {
            font-size: 13px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            color: var(--muted); margin-bottom: 16px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .panel-title span { font-size: 11px; text-transform: none; letter-spacing: 0; }
        .chart-wrap { height: 220px; }

        /* Week table */
        .week-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .week-table th {
            text-align: left; color: var(--muted);
            font-size: 11px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px;
            padding-bottom: 10px; border-bottom: 1px solid var(--border);
        }
        .week-table td { padding: 9px 0; border-bottom: 1px solid var(--border); }
        .week-table tr:last-child td { border-bottom: none; }
        .cal-badge {
            background: rgba(74,222,128,0.1);
            color: var(--accent);
            padding: 2px 8px; border-radius: 99px;
            font-size: 12px; font-weight: 500;
        }

        /* Recent workouts */
        .recent-list { display: flex; flex-direction: column; gap: 10px; }
        .recent-item {
            display: flex; align-items: center; gap: 14px;
            padding: 12px; background: var(--surface);
            border-radius: 12px;
        }
        .recent-icon {
            width: 36px; height: 36px; border-radius: 10px;
            background: var(--card);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .recent-name { font-size: 14px; font-weight: 500; }
        .recent-meta { font-size: 12px; color: var(--muted); margin-top: 2px; }
        .recent-cal  { margin-left: auto; font-size: 13px; font-weight: 600; color: var(--accent); }

        /* Export btn */
        .export-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px;
            background: rgba(74,222,128,0.1);
            border: 1px solid rgba(74,222,128,0.25);
            color: var(--accent);
            border-radius: 8px; font-size: 12px; font-weight: 600;
            text-decoration: none; transition: background 0.15s;
        }
        .export-btn:hover { background: rgba(74,222,128,0.18); }

        .empty-state { color: var(--muted); font-size: 13px; text-align: center; padding: 24px 0; }

        @media (max-width: 1100px) {
            .stats-grid, .feature-grid { grid-template-columns: repeat(2, 1fr); }
            .bottom-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { padding: 20px; }
            .stats-grid, .feature-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar">
    <div class="logo">Fit<span>Track</span></div>

    <div class="nav-label">Menu</div>
    <nav class="nav">
        <a href="Fittrack.php" class="active">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="add_workout.php">
            <span class="icon">➕</span> Add Workout
        </a>
        <a href="workout_list.php">
            <span class="icon">📋</span> My Workouts
        </a>
        <a href="statistics.php">
            <span class="icon">📈</span> Statistics
        </a>
        <a href="progress.php">
            <span class="icon">🎯</span> Goals
        </a>
        <a href="profile.php">
            <span class="icon">👤</span> Profile
        </a>
        <a href="achievements.php">
            <span class="icon">🏅</span> Achievements
        </a>
        <a href="food.php">
            <span class="icon">🍽️</span> Food Log
        </a>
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
        <h1>Good <?= getGreeting() ?>, <?= htmlspecialchars($username) ?> 👋</h1>
        <p><?= date('l, F j, Y') ?></p>
    </div>

    <!-- Top stat cards -->
    <div class="stats-grid">
        <div class="stat-card green">
            <div class="stat-label">Total Calories Burned</div>
            <div class="stat-value"><?= number_format($total_calories) ?></div>
            <div class="stat-sub">kcal all time</div>
        </div>
        <div class="stat-card blue">
            <div class="stat-label">Total Workouts</div>
            <div class="stat-value"><?= $total_workouts ?></div>
            <div class="stat-sub">sessions logged</div>
        </div>
        <div class="stat-card pink">
            <div class="stat-label">This Week</div>
            <div class="stat-value"><?= $weekly_summary['count'] ?></div>
            <div class="stat-sub"><?= number_format($weekly_summary['calories']) ?> kcal burned</div>
        </div>
    </div>

    <!-- Feature cards -->
    <div class="feature-grid">

        <!-- 1. Calorie Goal -->
        <div class="goal-card">
            <div class="goal-card-title">🎯 Today's Calorie Goal</div>
            <div class="goal-numbers">
                <div class="goal-today"><?= number_format($today_calories) ?></div>
                <div class="goal-sep">/</div>
                <div class="goal-target"><?= number_format($calorie_goal) ?> kcal</div>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar-fill <?= $goal_progress >= 100 ? 'done' : '' ?>"
                     style="width: <?= $goal_progress ?>%"></div>
            </div>
            <div class="progress-label">
                <span><?= $goal_progress >= 100 ? '✅ Goal reached!' : 'Keep going!' ?></span>
                <span class="pct <?= $goal_progress >= 100 ? 'done' : '' ?>"><?= $goal_progress ?>%</span>
            </div>
            <form method="POST" action="Fittrack.php">
                <div class="goal-form">
                    <input type="number" name="calorie_goal"
                           placeholder="Set goal (kcal)"
                           min="1" max="9999"
                           value="<?= $calorie_goal ?>">
                    <button type="submit">Save</button>
                </div>
            </form>
            <?php if ($goal_message): ?>
            <div class="goal-msg"><?= htmlspecialchars($goal_message) ?></div>
            <?php endif; ?>
        </div>

        <!-- 2. Workout Streak -->
        <div class="streak-card">
            <div class="streak-title">🔥 Workout Streak</div>
            <div class="streak-big"><?= $streak ?></div>
            <div class="streak-unit">day<?= $streak !== 1 ? 's' : '' ?> in a row</div>
            <div class="streak-fire">
                <?php
                if ($streak === 0)      echo '😴 Start your streak today!';
                elseif ($streak < 3)    echo '🌱 Good start, keep going!';
                elseif ($streak < 7)    echo '🔥 You\'re on fire!';
                elseif ($streak < 14)   echo '⚡ Unstoppable!';
                else                    echo '🏆 Legend status!';
                ?>
            </div>
            <div class="streak-tip">
                <?= $streak > 0
                    ? 'Don\'t break the chain — log a workout today!'
                    : 'Log a workout today to start your streak.' ?>
            </div>
        </div>

        <!-- 3. Best Week -->
        <div class="bestweek-card">
            <div class="bestweek-title">⭐ Best Week Ever</div>
            <?php if ($best_week['count'] > 0): ?>
            <div class="bestweek-date"><?= $best_week['label'] ?></div>
            <div class="bestweek-stats">
                <div class="bw-row">
                    <span class="bw-label">Workouts</span>
                    <span class="bw-val green"><?= $best_week['count'] ?> sessions</span>
                </div>
                <div class="bw-row">
                    <span class="bw-label">Calories burned</span>
                    <span class="bw-val"><?= number_format($best_week['calories']) ?> kcal</span>
                </div>
                <div class="bw-row">
                    <span class="bw-label">Total duration</span>
                    <span class="bw-val"><?= $best_week['duration'] ?> min</span>
                </div>
                <div class="bw-row">
                    <span class="bw-label">Avg per session</span>
                    <span class="bw-val">
                        <?= $best_week['count'] > 0
                            ? round($best_week['calories'] / $best_week['count'])
                            : 0 ?> kcal
                    </span>
                </div>
            </div>
            <?php else: ?>
            <div class="empty-state" style="padding:20px 0">No workout data yet.</div>
            <?php endif; ?>
        </div>

        <!-- 4. Food Intake Today -->
        <div class="food-widget">
            <div class="food-widget-title">🍽️ Today's Food Intake</div>
            <div class="food-widget-row">
                <div class="food-widget-val"><?= number_format($today_food_cal) ?></div>
                <div class="food-widget-net <?= $net_today >= 0 ? 'surplus' : 'deficit' ?>">
                    <?= ($net_today >= 0 ? '+' : '') . number_format($net_today) ?> net
                </div>
            </div>
            <div style="font-size:11px;color:var(--muted);margin-bottom:10px;">
                kcal consumed &nbsp;·&nbsp; <?= number_format($today_calories) ?> kcal burned
            </div>
            <?php
            $food_bar = $calorie_goal > 0 ? min(100, round(($today_food_cal / $calorie_goal) * 100)) : 0;
            ?>
            <div class="food-widget-bar">
                <div class="food-widget-bar-fill" style="width:<?= $food_bar ?>%"></div>
            </div>
            <div style="font-size:11px;color:var(--muted);">
                <?= $food_bar ?>% of <?= number_format($calorie_goal) ?> kcal daily goal
            </div>
            <a href="food.php" class="food-widget-link">View full food log →</a>
        </div>

    </div>

    <!-- Chart + Weekly table -->
    <div class="bottom-grid">
        <div class="panel">
            <div class="panel-title">
                Weekly Activity
                <span>workouts per day</span>
            </div>
            <div class="chart-wrap">
                <canvas id="weeklyChart"></canvas>
            </div>
        </div>
        <div class="panel">
            <div class="panel-title">This Week's Summary</div>
            <?php if (!empty($weekly_summary['days'])): ?>
            <table class="week-table">
                <thead>
                    <tr><th>Day</th><th>Workouts</th><th>Calories</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($weekly_summary['days'] as $day): ?>
                    <tr>
                        <td><?= htmlspecialchars($day['day_name']) ?></td>
                        <td><?= $day['count'] ?></td>
                        <td><span class="cal-badge"><?= number_format($day['calories']) ?> kcal</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">No workouts logged this week yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Workouts + Export -->
    <div class="panel" style="margin-top:16px;">
        <div class="panel-title">
            Recent Workouts
            <div style="display:flex;gap:10px;align-items:center">
                <a href="export_csv.php" class="export-btn">⬇️ Export CSV</a>
                <a href="statistics.php" style="color:var(--accent2);text-decoration:none;font-size:12px;">View all →</a>
            </div>
        </div>
        <?php if (!empty($recent_workouts)): ?>
        <div class="recent-list">
            <?php foreach ($recent_workouts as $w): ?>
            <div class="recent-item">
                <div class="recent-icon"><?= getWorkoutEmoji($w['workout_name']) ?></div>
                <div>
                    <div class="recent-name"><?= htmlspecialchars($w['workout_name']) ?></div>
                    <div class="recent-meta"><?= $w['duration'] ?> min &nbsp;·&nbsp; <?= date('M j', strtotime($w['date'])) ?></div>
                </div>
                <div class="recent-cal"><?= number_format($w['calories']) ?> kcal</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            No workouts logged yet.
            <a href="add_workout.php" style="color:var(--accent);">Add one now →</a>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
const labels        = <?= json_encode(array_column($weekly_chart, 'day')) ?>;
const workoutCounts = <?= json_encode(array_column($weekly_chart, 'count')) ?>;
const caloriesData  = <?= json_encode(array_column($weekly_chart, 'calories')) ?>;

const ctx = document.getElementById('weeklyChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels,
        datasets: [
            {
                label: 'Workouts',
                data: workoutCounts,
                backgroundColor: 'rgba(74,222,128,0.25)',
                borderColor: '#4ade80',
                borderWidth: 2,
                borderRadius: 6,
                yAxisID: 'y'
            },
            {
                label: 'Calories',
                data: caloriesData,
                type: 'line',
                borderColor: '#38bdf8',
                backgroundColor: 'rgba(56,189,248,0.08)',
                borderWidth: 2,
                pointBackgroundColor: '#38bdf8',
                pointRadius: 4,
                tension: 0.4,
                fill: true,
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { color: '#7b82a0', font: { size: 11 } } },
            tooltip: {
                backgroundColor: '#1c2030',
                borderColor: '#2a2f42',
                borderWidth: 1,
                titleColor: '#e8eaf0',
                bodyColor: '#7b82a0'
            }
        },
        scales: {
            x: {
                grid: { color: '#2a2f42' },
                ticks: { color: '#7b82a0', font: { size: 11 } }
            },
            y: {
                position: 'left',
                grid: { color: '#2a2f42' },
                ticks: { color: '#4ade80', stepSize: 1, font: { size: 11 } },
                title: { display: true, text: 'Workouts', color: '#4ade80', font: { size: 11 } }
            },
            y1: {
                position: 'right',
                grid: { drawOnChartArea: false },
                ticks: { color: '#38bdf8', font: { size: 11 } },
                title: { display: true, text: 'Calories', color: '#38bdf8', font: { size: 11 } }
            }
        }
    }
});
</script>
</body>
</html>
