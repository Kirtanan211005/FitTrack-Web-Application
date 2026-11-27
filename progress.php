<?php
/**
 * progress.php
 * Person 4 — Progress & Goal Tracking Page
 * Fitness Tracking App — IBM 4202 Final Project
 */
session_start();
 
if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}
 
require_once 'config/config.php';
require_once 'config/progress_functions.php';
 
$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];
 
$success = '';
$error   = '';
 
// ── Handle form submissions ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 
    // Log a new weight entry
    if (isset($_POST['action']) && $_POST['action'] === 'log_weight') {
        $weight = (float) ($_POST['weight'] ?? 0);
        $date   = trim($_POST['date'] ?? '');
 
        if ($weight <= 0 || $weight > 500) {
            $error = 'Please enter a valid weight (0 – 500 kg).';
        } elseif (empty($date)) {
            $error = 'Please select a date.';
        } else {
            saveWeightEntry($pdo, $user_id, $weight, $date);
            $success = 'Weight entry saved!';
        }
    }
 
    // Save / update goal
    if (isset($_POST['action']) && $_POST['action'] === 'save_goal') {
        $target = (float) ($_POST['target_weight'] ?? 0);
        if ($target <= 0 || $target > 500) {
            $error = 'Please enter a valid target weight.';
        } else {
            saveGoal($pdo, $user_id, $target);
            $success = 'Goal updated!';
        }
    }
 
    // Delete a weight entry
    if (isset($_POST['action']) && $_POST['action'] === 'delete_entry') {
        $entry_id = (int) ($_POST['entry_id'] ?? 0);
        if ($entry_id > 0) {
            deleteWeightEntry($pdo, $user_id, $entry_id);
            $success = 'Entry deleted.';
        }
    }
}
 
// ── Fetch data ────────────────────────────────────────────
$history       = getWeightHistory($pdo, $user_id);
$latest_weight = getLatestWeight($pdo, $user_id);
$start_weight  = getStartWeight($pdo, $user_id);
$goal          = getGoal($pdo, $user_id);
$progress_pct  = getProgressPercent($pdo, $user_id);
$weight_change = getWeightChange($pdo, $user_id);
 
// Build chart data (last 10 entries, chronological order)
$chart_data = array_reverse(array_slice($history, 0, 10));
$chart_labels  = array_map(fn($r) => date('M j', strtotime($r['date'])), $chart_data);
$chart_weights = array_map(fn($r) => (float) $r['weight'], $chart_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Progress & Goals</title>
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
            --success: #4ade80;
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
        .logo {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 20px;
            color: var(--accent); padding: 0 24px 28px;
            letter-spacing: -0.5px;
        }
        .logo span { color: var(--text); }
        .nav-label {
            font-size: 10px; font-weight: 600;
            letter-spacing: 1.5px; text-transform: uppercase;
            color: var(--muted); padding: 0 24px 10px;
        }
        .nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 11px 24px; color: var(--muted);
            text-decoration: none; font-size: 14px; font-weight: 500;
            transition: all 0.15s;
        }
        .nav a:hover  { color: var(--text); background: var(--card); }
        .nav a.active { color: var(--accent); background: rgba(74,222,128,0.07); border-right: 2px solid var(--accent); }
        .nav a .icon  { font-size: 16px; width: 20px; text-align: center; }
        .sidebar-footer {
            margin-top: auto; padding: 20px 24px 0;
            border-top: 1px solid var(--border);
        }
        .user-chip { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .user-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 13px; color: #000; flex-shrink: 0;
        }
        .user-name  { font-size: 13px; font-weight: 500; color: var(--text); }
        .logout-btn {
            display: block; text-align: center; padding: 8px;
            border: 1px solid var(--border); border-radius: 8px;
            color: var(--muted); font-size: 13px; text-decoration: none;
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
 
        /* ── Alert ── */
        .alert {
            padding: 12px 16px; border-radius: 10px;
            font-size: 13px; font-weight: 500;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }
        .alert-success { background: rgba(74,222,128,0.1); border: 1px solid rgba(74,222,128,0.3); color: var(--success); }
        .alert-error   { background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3); color: var(--danger); }
 
        /* ── Stat row ── */
        .stat-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
        }
        .stat-label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 8px; }
        .stat-value {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 30px; letter-spacing: -1px;
            color: var(--accent); line-height: 1;
        }
        .stat-value.amber  { color: var(--amber); }
        .stat-value.blue   { color: var(--accent2); }
        .stat-value.pink   { color: var(--accent3); }
        .stat-value.danger { color: var(--danger); }
        .stat-unit { font-size: 12px; color: var(--muted); margin-top: 4px; }
 
        /* ── Progress bar ── */
        .progress-wrap { margin-bottom: 24px; }
        .progress-header {
            display: flex; justify-content: space-between; align-items: baseline;
            margin-bottom: 8px;
        }
        .progress-title {
            font-family: 'Syne', sans-serif; font-weight: 700; font-size: 14px;
        }
        .progress-pct {
            font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px;
            color: var(--accent);
        }
        .progress-bar-bg {
            height: 12px; background: var(--surface);
            border-radius: 99px; overflow: hidden;
            border: 1px solid var(--border);
        }
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent2), var(--accent));
            border-radius: 99px;
            transition: width 0.6s ease;
        }
        .progress-labels {
            display: flex; justify-content: space-between;
            font-size: 11px; color: var(--muted); margin-top: 6px;
        }
 
        /* ── 2-col layout ── */
        .content-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
        }
 
        /* ── Card ── */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
        }
        .card-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 15px;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }
 
        /* ── Form ── */
        .form-group { margin-bottom: 16px; }
        .form-label {
            display: block; font-size: 12px; font-weight: 500;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--muted); margin-bottom: 8px;
        }
        .form-control {
            width: 100%; background: var(--surface);
            border: 1px solid var(--border); border-radius: 10px;
            color: var(--text); font-size: 14px;
            font-family: 'DM Sans', sans-serif; padding: 11px 14px;
            outline: none; transition: border-color 0.15s;
        }
        .form-control:focus { border-color: var(--accent); }
        .form-control::placeholder { color: var(--muted); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
 
        .btn-submit {
            width: 100%; padding: 13px;
            background: var(--accent); color: #000;
            border: none; border-radius: 10px;
            font-size: 15px; font-weight: 700;
            font-family: 'Syne', sans-serif;
            cursor: pointer; transition: opacity 0.15s; margin-top: 4px;
        }
        .btn-submit:hover { opacity: 0.85; }
        .btn-submit.blue-btn { background: var(--accent2); }
 
        /* ── History table ── */
        .history-table {
            width: 100%; border-collapse: collapse; font-size: 13px;
        }
        .history-table th {
            text-align: left; padding: 8px 12px;
            font-size: 10px; text-transform: uppercase;
            letter-spacing: 0.8px; color: var(--muted);
            border-bottom: 1px solid var(--border);
        }
        .history-table td {
            padding: 10px 12px; border-bottom: 1px solid rgba(42,47,66,0.5);
            color: var(--text);
        }
        .history-table tr:last-child td { border-bottom: none; }
        .history-table tr:hover td { background: rgba(255,255,255,0.02); }
        .delete-btn {
            background: none; border: 1px solid var(--border);
            border-radius: 6px; padding: 4px 8px;
            color: var(--muted); font-size: 11px; cursor: pointer;
            transition: all 0.15s;
        }
        .delete-btn:hover { border-color: var(--danger); color: var(--danger); }
        .badge-change {
            display: inline-block; padding: 2px 8px; border-radius: 99px;
            font-size: 11px; font-weight: 600;
        }
        .badge-down { background: rgba(74,222,128,0.1); color: var(--success); }
        .badge-up   { background: rgba(248,113,113,0.1); color: var(--danger); }
        .badge-same { background: rgba(123,130,160,0.1); color: var(--muted); }
 
        .empty-state {
            text-align: center; padding: 40px 20px;
            color: var(--muted); font-size: 14px;
        }
        .empty-state .empty-icon { font-size: 40px; margin-bottom: 12px; }
 
        @media (max-width: 1100px) { .stat-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; min-height: auto; }
            .content-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .stat-row { grid-template-columns: repeat(2, 1fr); }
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
        <a href="statistics.php"><span class="icon">📈</span> Statistics</a>
        <a href="progress.php" class="active"><span class="icon">🎯</span> Goals</a>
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
        <h1>🎯 Progress & Goals</h1>
        <p>Track your weight, set a target, and watch your progress grow.</p>
    </div>
 
    <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
 
    <!-- Summary stats -->
    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-label">Current Weight</div>
            <div class="stat-value"><?= $latest_weight !== null ? $latest_weight : '—' ?></div>
            <div class="stat-unit">kg</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Target Weight</div>
            <div class="stat-value blue"><?= $goal !== null ? $goal : '—' ?></div>
            <div class="stat-unit">kg</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Change</div>
            <?php if ($weight_change !== null): ?>
                <div class="stat-value <?= $weight_change <= 0 ? 'accent' : 'danger' ?>">
                    <?= ($weight_change > 0 ? '+' : '') . $weight_change ?>
                </div>
                <div class="stat-unit">kg since start</div>
            <?php else: ?>
                <div class="stat-value">—</div>
                <div class="stat-unit">no data yet</div>
            <?php endif; ?>
        </div>
        <div class="stat-card">
            <div class="stat-label">Entries Logged</div>
            <div class="stat-value amber"><?= count($history) ?></div>
            <div class="stat-unit">weigh-ins</div>
        </div>
    </div>
 
    <!-- Progress bar -->
    <?php if ($progress_pct !== null && $goal !== null): ?>
    <div class="card progress-wrap" style="margin-bottom:24px;">
        <div class="progress-header">
            <div class="progress-title">Progress toward goal</div>
            <div class="progress-pct"><?= $progress_pct ?>%</div>
        </div>
        <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width:<?= $progress_pct ?>%"></div>
        </div>
        <div class="progress-labels">
            <span>Start: <?= $start_weight ?> kg</span>
            <span>Goal: <?= $goal ?> kg</span>
        </div>

        <!-- Daily Motivation -->
        <?php
        $motivations = [
            "Every kilogram lost is a battle won. Keep pushing!",
            "Progress is progress, no matter how small. You're doing great!",
            "Your body can do it. It's your mind you need to convince.",
            "The scale doesn't define you — your effort does.",
            "One day at a time. One workout at a time. One goal at a time.",
            "Champions aren't born, they're built — rep by rep, day by day.",
            "Don't wish for a good body. Work for it.",
            "You didn't come this far to only come this far.",
            "Sweat today, shine tomorrow.",
            "The pain you feel today will be the strength you feel tomorrow.",
            "Small steps every day lead to big results over time.",
            "Your only competition is who you were yesterday.",
            "Believe in yourself and your progress will follow.",
            "Every workout is one step closer to your goal weight.",
            "Consistency beats perfection every single time.",
        ];
        $quote = $motivations[array_rand($motivations)];
        ?>
        <div style="margin-top:16px; padding:14px 18px; background:rgba(74,222,128,0.07); border:1px solid rgba(74,222,128,0.2); border-radius:12px; display:flex; align-items:flex-start; gap:10px;">
            <span style="font-size:20px; flex-shrink:0;">💬</span>
            <div>
                <div style="font-size:11px; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:var(--accent); margin-bottom:4px;">Daily Motivation</div>
                <div style="font-size:13px; color:var(--text); line-height:1.6; font-style:italic;">"<?= htmlspecialchars($quote) ?>"</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Chart (full width) -->
    <?php if (count($chart_data) >= 2): ?>
    <div class="card" style="margin-bottom:24px;">
        <div class="card-title">⚖️ Weight Over Time</div>
        <canvas id="weightChart" height="80"></canvas>
    </div>
    <?php endif; ?>
 
    <!-- 2-col: forms + history -->
    <div class="content-grid">
 
        <!-- Left col: log weight + set goal -->
        <div style="display:flex;flex-direction:column;gap:20px;">
 
            <!-- Log weight -->
            <div class="card">
                <div class="card-title">➕ Log Today's Weight</div>
                <form method="POST">
                    <input type="hidden" name="action" value="log_weight">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Weight (kg)</label>
                            <input type="number" name="weight" step="0.1" min="1" max="500"
                                   class="form-control" placeholder="e.g. 72.5" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-control"
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">SAVE ENTRY →</button>
                </form>
            </div>
 
            <!-- Set goal -->
            <div class="card">
                <div class="card-title">🏁 Set Target Weight</div>
                <form method="POST">
                    <input type="hidden" name="action" value="save_goal">
                    <div class="form-group">
                        <label class="form-label">Target Weight (kg)</label>
                        <input type="number" name="target_weight" step="0.1" min="1" max="500"
                               class="form-control"
                               placeholder="e.g. 68.0"
                               value="<?= $goal !== null ? $goal : '' ?>"
                               required>
                    </div>
                    <button type="submit" class="btn-submit blue-btn">UPDATE GOAL →</button>
                </form>
            </div>
 
        </div>
 
        <!-- Right col: weight history -->
        <div class="card">
            <div class="card-title">📋 Weight History</div>
            <?php if (empty($history)): ?>
            <div class="empty-state">
                <div class="empty-icon">⚖️</div>
                <div>No entries yet. Log your first weight above!</div>
            </div>
            <?php else: ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Weight</th>
                        <th>Change</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Calculate per-row change vs previous entry
                $prev = null;
                $rows_for_table = array_slice($history, 0, 15); // show last 15
                foreach ($rows_for_table as $i => $row):
                    // Next entry in history array (which is sorted DESC) is the "previous" date
                    $next = $rows_for_table[$i + 1] ?? null;
                    $diff = ($next !== null) ? round($row['weight'] - $next['weight'], 1) : null;
                    if ($diff === null) { $badge = 'badge-same'; $label = '—'; }
                    elseif ($diff < 0)  { $badge = 'badge-down'; $label = $diff . ' kg'; }
                    elseif ($diff > 0)  { $badge = 'badge-up';   $label = '+' . $diff . ' kg'; }
                    else                { $badge = 'badge-same'; $label = '±0'; }
                ?>
                <tr>
                    <td><?= date('M j, Y', strtotime($row['date'])) ?></td>
                    <td><?= $row['weight'] ?> kg</td>
                    <td><span class="badge-change <?= $badge ?>"><?= $label ?></span></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this entry?')">
                            <input type="hidden" name="action" value="delete_entry">
                            <input type="hidden" name="entry_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="delete-btn">✕</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
 
    </div>
</main>
 
<?php if (count($chart_data) >= 2): ?>
<script>
const ctx = document.getElementById('weightChart').getContext('2d');
const labels  = <?= json_encode($chart_labels) ?>;
const weights = <?= json_encode($chart_weights) ?>;
 
new Chart(ctx, {
    type: 'line',
    data: {
        labels,
        datasets: [{
            label: 'Weight (kg)',
            data: weights,
            borderColor: '#38bdf8',
            backgroundColor: 'rgba(56,189,248,0.08)',
            pointBackgroundColor: '#38bdf8',
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 2,
            tension: 0.3,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.parsed.y + ' kg'
                }
            }
        },
        scales: {
            x: {
                ticks: { color: '#7b82a0', font: { size: 11 } },
                grid:  { color: 'rgba(42,47,66,0.6)' }
            },
            y: {
                ticks: { color: '#7b82a0', font: { size: 11 }, callback: v => v + ' kg' },
                grid:  { color: 'rgba(42,47,66,0.6)' }
            }
        }
    }
});
</script>
<?php endif; ?>
</body>
</html>