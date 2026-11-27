<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';
require_once 'config/dashboard_functions.php';

$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ── Filter logic ──────────────────────────────────────────
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

switch ($filter) {
    case 'week':
        $where_date = "AND date >= DATE(NOW() - INTERVAL WEEKDAY(NOW()) DAY)";
        $filter_label = 'This Week';
        break;
    case 'month':
        $where_date = "AND MONTH(date) = MONTH(NOW()) AND YEAR(date) = YEAR(NOW())";
        $filter_label = 'This Month';
        break;
    default:
        $where_date = '';
        $filter_label = 'All Time';
        break;
}

// ── Fetch all workouts with filter ────────────────────────
$stmt = $pdo->prepare("
    SELECT id, workout_name, duration, calories, date
    FROM workouts
    WHERE user_id = :user_id $where_date
    ORDER BY date DESC, id DESC
");
$stmt->execute([':user_id' => $user_id]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Summary stats for filtered result ─────────────────────
$total_workouts  = count($workouts);
$total_calories  = array_sum(array_column($workouts, 'calories'));
$total_duration  = array_sum(array_column($workouts, 'duration'));
$avg_calories    = $total_workouts > 0 ? round($total_calories / $total_workouts) : 0;
$avg_duration    = $total_workouts > 0 ? round($total_duration / $total_workouts) : 0;

// ── Most common workout ───────────────────────────────────
$workout_names = array_column($workouts, 'workout_name');
$most_common   = !empty($workout_names)
    ? array_search(max(array_count_values($workout_names)), array_count_values($workout_names))
    : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — All Statistics</title>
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

        /* ── Sidebar (same as dashboard) ── */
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
        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }
        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 13px; color: #000;
            flex-shrink: 0;
        }
        .user-name  { font-size: 13px; font-weight: 500; }
        .logout-btn {
            display: block; text-align: center;
            padding: 8px;
            background: transparent;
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

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .page-header h1 {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 26px;
            letter-spacing: -0.5px;
        }
        .page-header p { color: var(--muted); font-size: 14px; margin-top: 4px; }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--muted);
            text-decoration: none;
            font-size: 13px;
            transition: all 0.15s;
        }
        .back-btn:hover { color: var(--text); border-color: var(--accent); }

        /* ── Filter tabs ── */
        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
        }
        .filter-tabs a {
            padding: 8px 18px;
            border-radius: 99px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            border: 1px solid var(--border);
            color: var(--muted);
            transition: all 0.15s;
        }
        .filter-tabs a:hover  { color: var(--text); border-color: var(--muted); }
        .filter-tabs a.active { background: var(--accent); color: #000; border-color: var(--accent); }

        /* ── Summary stat cards ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
        }
        .stat-label {
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--muted);
            margin-bottom: 8px;
        }
        .stat-value {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 26px;
            letter-spacing: -1px;
            color: var(--accent);
        }
        .stat-sub { font-size: 11px; color: var(--muted); margin-top: 4px; }

        /* ── Table ── */
        .table-panel {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
        }
        .table-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .table-header h2 {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 15px;
        }
        .count-badge {
            background: rgba(74,222,128,0.12);
            color: var(--accent);
            font-size: 12px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 99px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead th {
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: var(--muted);
            text-align: left;
            padding: 12px 24px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        tbody td {
            padding: 14px 24px;
            font-size: 13px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            vertical-align: middle;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,0.02); }

        .workout-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .workout-icon {
            width: 34px; height: 34px;
            border-radius: 8px;
            background: rgba(74,222,128,0.1);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
        }
        .workout-name { font-weight: 500; font-size: 13px; }

        .cal-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
            background: rgba(74,222,128,0.1);
            color: var(--accent);
        }
        .dur-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
            background: rgba(56,189,248,0.1);
            color: var(--accent2);
        }
        .date-text { color: var(--muted); font-size: 12px; }

        .empty-state {
            text-align: center;
            padding: 60px 24px;
            color: var(--muted);
            font-size: 14px;
        }
        .empty-state .big { font-size: 40px; margin-bottom: 12px; }

        /* ── Totals row ── */
        .totals-row td {
            background: var(--surface);
            font-weight: 600;
            color: var(--accent);
            border-top: 2px solid var(--border);
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
    <div class="logo">Fit<span>Track</span></div>
    <div class="nav-label">Menu</div>
    <nav class="nav">
        <a href="Fittrack.php"><span class="icon">📊</span> Dashboard</a>
        <a href="add_workout.php"><span class="icon">➕</span> Add Workout</a>
        <a href="workout_list.php"><span class="icon">📋</span> My Workouts</a>
        <a href="statistics.php" class="active"><span class="icon">📈</span> Statistics</a>
        <a href="progress.php"><span class="icon">🎯</span> Goals</a>
        <a href="profile.php"><span class="icon">👤</span> Profile</a>
        <a href="achievements.php"><span class="icon">🏅</span> Achievements</a>
        <a href="food.php"><span class="icon">🍽️</span> Food Log</a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="user-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div class="user-name"><?= htmlspecialchars($username) ?></div>
        </div>
        <a href="auth/logout.php" class="logout-btn">Log out</a>
    </div>
</aside>

<!-- Main -->
<main class="main">

    <div class="page-header">
        <div>
            <h1>📈 Statistics</h1>
            <p>Viewing: <strong style="color:var(--accent)"><?= $filter_label ?></strong> — <?= $total_workouts ?> workout(s) found</p>
        </div>
        <a href="Fittrack.php" class="back-btn">← Back to Dashboard</a>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
        <a href="statistics.php?filter=all"   class="<?= $filter === 'all'   ? 'active' : '' ?>">All Time</a>
        <a href="statistics.php?filter=week"  class="<?= $filter === 'week'  ? 'active' : '' ?>">This Week</a>
        <a href="statistics.php?filter=month" class="<?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
    </div>

    <!-- Summary cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">💪 Workouts</div>
            <div class="stat-value"><?= $total_workouts ?></div>
            <div class="stat-sub">sessions</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">🔥 Calories</div>
            <div class="stat-value"><?= number_format($total_calories) ?></div>
            <div class="stat-sub">kcal burned</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">⏱️ Duration</div>
            <div class="stat-value"><?= $total_duration ?></div>
            <div class="stat-sub">total minutes</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">📊 Avg/Session</div>
            <div class="stat-value"><?= $avg_calories ?></div>
            <div class="stat-sub">avg kcal · <?= $avg_duration ?> min avg</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">⭐ Top Workout</div>
            <div class="stat-value" style="font-size:16px;margin-top:4px"><?= htmlspecialchars($most_common) ?></div>
            <div class="stat-sub">most frequent</div>
        </div>
    </div>

    <!-- Workouts table -->
    <div class="table-panel">
        <div class="table-header">
            <h2>All Workouts</h2>
            <span class="count-badge"><?= $total_workouts ?> records</span>
        </div>

        <?php if (!empty($workouts)): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Workout</th>
                    <th>Duration</th>
                    <th>Calories</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workouts as $i => $w): ?>
                <tr>
                    <td style="color:var(--muted);font-size:12px"><?= $i + 1 ?></td>
                    <td>
                        <div class="workout-cell">
                            <div class="workout-icon"><?= getWorkoutEmoji($w['workout_name']) ?></div>
                            <div class="workout-name"><?= htmlspecialchars($w['workout_name']) ?></div>
                        </div>
                    </td>
                    <td><span class="dur-pill"><?= $w['duration'] ?> min</span></td>
                    <td><span class="cal-pill"><?= number_format($w['calories']) ?> kcal</span></td>
                    <td><span class="date-text"><?= date('D, d M Y', strtotime($w['date'])) ?></span></td>
                </tr>
                <?php endforeach; ?>

                <!-- Totals row -->
                <tr class="totals-row">
                    <td colspan="2" style="text-align:right;color:var(--muted);font-size:12px">TOTAL</td>
                    <td><span class="dur-pill"><?= $total_duration ?> min</span></td>
                    <td><span class="cal-pill"><?= number_format($total_calories) ?> kcal</span></td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <?php else: ?>
        <div class="empty-state">
            <div class="big">🏋️</div>
            No workouts found for <strong><?= $filter_label ?></strong>.<br>
            <a href="add_workout.php" style="color:var(--accent);text-decoration:none;margin-top:8px;display:inline-block">Add your first workout →</a>
        </div>
        <?php endif; ?>
    </div>

</main>
</body>
</html>
