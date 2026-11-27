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

$success = '';
$error   = '';

// ── Handle DELETE ─────────────────────────────
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM workouts WHERE id = :id AND user_id = :user_id");
    $stmt->execute([':id' => $delete_id, ':user_id' => $user_id]);
    $success = 'Workout deleted successfully!';
}

// ── Handle EDIT submit ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id      = (int) $_POST['edit_id'];
    $workout_name = trim($_POST['workout_name'] ?? '');
    $duration     = (int) ($_POST['duration'] ?? 0);
    $calories     = (int) ($_POST['calories'] ?? 0);
    $date         = $_POST['date'] ?? '';

    if (empty($workout_name) || $duration <= 0 || $calories <= 0 || empty($date)) {
        $error = 'Please fill in all fields correctly.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE workouts
            SET workout_name = :workout_name,
                duration     = :duration,
                calories     = :calories,
                date         = :date
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            ':workout_name' => $workout_name,
            ':duration'     => $duration,
            ':calories'     => $calories,
            ':date'         => $date,
            ':id'           => $edit_id,
            ':user_id'      => $user_id
        ]);
        $success = 'Workout updated successfully!';
    }
}

// ── Fetch all workouts ────────────────────────
$stmt = $pdo->prepare("
    SELECT id, workout_name, duration, calories, date
    FROM workouts
    WHERE user_id = :user_id
    ORDER BY date DESC, id DESC
");
$stmt->execute([':user_id' => $user_id]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_workouts = count($workouts);
$total_calories = array_sum(array_column($workouts, 'calories'));
$total_duration = array_sum(array_column($workouts, 'duration'));

// Which workout are we editing?
$editing_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — My Workouts</title>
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
            background: var(--bg); color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 15px; min-height: 100vh; display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 220px; min-height: 100vh;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
            padding: 28px 0; flex-shrink: 0;
        }
        .logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; color: var(--accent); padding: 0 24px 28px; }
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

        /* Main */
        .main { flex: 1; padding: 36px 40px; overflow-y: auto; }
        .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px; }
        .page-header h1 { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 26px; letter-spacing: -0.5px; }
        .page-header p { color: var(--muted); font-size: 14px; margin-top: 4px; }

        .add-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 20px;
            background: var(--accent); color: #000;
            border-radius: 10px; font-size: 14px; font-weight: 700;
            text-decoration: none; font-family: 'Syne', sans-serif;
            transition: opacity 0.15s;
        }
        .add-btn:hover { opacity: 0.85; }

        /* Summary row */
        .summary-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px; }
        .sum-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 16px 20px; }
        .sum-label { font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); margin-bottom: 6px; }
        .sum-value { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 24px; letter-spacing: -0.5px; }
        .sum-card:nth-child(1) .sum-value { color: var(--accent2); }
        .sum-card:nth-child(2) .sum-value { color: var(--accent); }
        .sum-card:nth-child(3) .sum-value { color: var(--accent3); }

        /* Alert */
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 16px; }
        .alert-success { background: rgba(74,222,128,0.1); border: 1px solid rgba(74,222,128,0.3); color: var(--accent); }
        .alert-error   { background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3); color: var(--danger); }

        /* Table panel */
        .table-panel { background: var(--card); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        .table-header { padding: 18px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .table-header h2 { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 15px; }

        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 11px; font-weight: 500; letter-spacing: 0.8px; text-transform: uppercase; color: var(--muted); text-align: left; padding: 12px 20px; background: var(--surface); border-bottom: 1px solid var(--border); }
        tbody td { padding: 14px 20px; font-size: 13px; border-bottom: 1px solid var(--border); color: var(--text); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,0.02); }

        .workout-cell { display: flex; align-items: center; gap: 10px; }
        .w-icon { width: 32px; height: 32px; border-radius: 8px; background: rgba(74,222,128,0.1); display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .cal-pill { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 600; background: rgba(74,222,128,0.1); color: var(--accent); }
        .dur-pill { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 600; background: rgba(56,189,248,0.1); color: var(--accent2); }

        /* Action buttons */
        .action-btns { display: flex; gap: 6px; }
        .btn-edit { padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; background: rgba(56,189,248,0.1); color: var(--accent2); border: 1px solid rgba(56,189,248,0.2); text-decoration: none; transition: all 0.15s; cursor: pointer; }
        .btn-edit:hover { background: rgba(56,189,248,0.2); }
        .btn-delete { padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; background: rgba(248,113,113,0.1); color: var(--danger); border: 1px solid rgba(248,113,113,0.2); text-decoration: none; transition: all 0.15s; }
        .btn-delete:hover { background: rgba(248,113,113,0.2); }

        /* Edit row */
        .edit-row td { background: rgba(56,189,248,0.04); border-top: 1px solid rgba(56,189,248,0.2); border-bottom: 1px solid rgba(56,189,248,0.2); padding: 16px 20px; }
        .edit-form { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 10px; align-items: end; }
        .edit-input { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-size: 13px; padding: 8px 12px; outline: none; width: 100%; }
        .edit-input:focus { border-color: var(--accent2); }
        .btn-save { padding: 8px 16px; background: var(--accent); color: #000; border: none; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; white-space: nowrap; }
        .btn-cancel { padding: 8px 12px; background: transparent; color: var(--muted); border: 1px solid var(--border); border-radius: 8px; font-size: 13px; text-decoration: none; }

        .empty-state { text-align: center; padding: 60px 24px; color: var(--muted); font-size: 14px; }
        .empty-state .big { font-size: 40px; margin-bottom: 12px; }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; min-height: auto; }
            .summary-row { grid-template-columns: 1fr 1fr; }
            .edit-form { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">Fit<span>Track</span></div>
    <div class="nav-label">Menu</div>
    <nav class="nav">
        <a href="Fittrack.php"><span class="icon">📊</span> Dashboard</a>
        <a href="add_workout.php"><span class="icon">➕</span> Add Workout</a>
        <a href="workout_list.php" class="active"><span class="icon">📋</span> My Workouts</a>
        <a href="statistics.php"><span class="icon">📈</span> Statistics</a>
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

<main class="main">
    <div class="page-header">
        <div>
            <h1>📋 My Workouts</h1>
            <p>View, edit and delete your workout records</p>
        </div>
        <a href="add_workout.php" class="add-btn">➕ Add Workout</a>
    </div>

    <!-- Summary -->
    <div class="summary-row">
        <div class="sum-card">
            <div class="sum-label">💪 Total Sessions</div>
            <div class="sum-value"><?= $total_workouts ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">🔥 Total Calories</div>
            <div class="sum-value"><?= number_format($total_calories) ?></div>
        </div>
        <div class="sum-card">
            <div class="sum-label">⏱️ Total Minutes</div>
            <div class="sum-value"><?= number_format($total_duration) ?></div>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="table-panel">
        <div class="table-header">
            <h2>All Workouts</h2>
            <a href="export_csv.php" style="color:var(--amber);font-size:13px;text-decoration:none;">⬇️ Export CSV</a>
        </div>

        <?php if (!empty($workouts)): ?>
        <table>
            <thead>
                <tr>
                    <th>Workout</th>
                    <th>Duration</th>
                    <th>Calories</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workouts as $w): ?>

                <?php if ($editing_id === (int)$w['id']): ?>
                <!-- Edit row -->
                <tr class="edit-row">
                    <td colspan="5">
                        <form method="POST" action="workout_list.php">
                            <input type="hidden" name="edit_id" value="<?= $w['id'] ?>">
                            <div class="edit-form">
                                <div>
                                    <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Workout Name</div>
                                    <input type="text" name="workout_name" class="edit-input"
                                           value="<?= htmlspecialchars($w['workout_name']) ?>" required>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Duration (min)</div>
                                    <input type="number" name="duration" class="edit-input"
                                           value="<?= $w['duration'] ?>" min="1" required>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Calories (kcal)</div>
                                    <input type="number" name="calories" class="edit-input"
                                           value="<?= $w['calories'] ?>" min="1" required>
                                </div>
                                <div>
                                    <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Date</div>
                                    <input type="date" name="date" class="edit-input"
                                           value="<?= $w['date'] ?>" required>
                                </div>
                                <div style="display:flex;gap:6px;">
                                    <button type="submit" class="btn-save">Save</button>
                                    <a href="workout_list.php" class="btn-cancel">Cancel</a>
                                </div>
                            </div>
                        </form>
                    </td>
                </tr>

                <?php else: ?>
                <!-- Normal row -->
                <tr>
                    <td>
                        <div class="workout-cell">
                            <div class="w-icon"><?= getWorkoutEmoji($w['workout_name']) ?></div>
                            <?= htmlspecialchars($w['workout_name']) ?>
                        </div>
                    </td>
                    <td><span class="dur-pill"><?= $w['duration'] ?> min</span></td>
                    <td><span class="cal-pill"><?= number_format($w['calories']) ?> kcal</span></td>
                    <td style="color:var(--muted);font-size:12px;"><?= date('D, d M Y', strtotime($w['date'])) ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="workout_list.php?edit=<?= $w['id'] ?>" class="btn-edit">✏️ Edit</a>
                            <a href="workout_list.php?delete=<?= $w['id'] ?>"
                               class="btn-delete"
                               onclick="return confirm('Delete this workout?')">🗑️ Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>

                <?php endforeach; ?>
            </tbody>
        </table>

        <?php else: ?>
        <div class="empty-state">
            <div class="big">🏋️</div>
            No workouts logged yet.<br>
            <a href="add_workout.php" style="color:var(--accent);text-decoration:none;margin-top:10px;display:inline-block;">Add your first workout →</a>
        </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
