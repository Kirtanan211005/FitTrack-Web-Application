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

// ── Handle Add Workout Form ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $workout_name = trim($_POST['workout_name'] ?? '');
    $duration     = (int) ($_POST['duration'] ?? 0);
    $calories     = (int) ($_POST['calories'] ?? 0);
    $date         = $_POST['date'] ?? date('Y-m-d');

    // Validation
    if (empty($workout_name)) {
        $error = 'Please enter a workout name.';
    } elseif ($duration <= 0) {
        $error = 'Please enter a valid duration.';
    } elseif ($calories <= 0) {
        $error = 'Please enter a valid calorie count.';
    } elseif (empty($date)) {
        $error = 'Please select a date.';
    } else {
        // Insert into database
        $stmt = $pdo->prepare("
            INSERT INTO workouts (user_id, workout_name, duration, calories, date)
            VALUES (:user_id, :workout_name, :duration, :calories, :date)
        ");
        $stmt->execute([
            ':user_id'      => $user_id,
            ':workout_name' => $workout_name,
            ':duration'     => $duration,
            ':calories'     => $calories,
            ':date'         => $date
        ]);
        $success = 'Workout added successfully!';
    }
}

// ── Preset workout types with auto calories ───
$presets = [
    'Morning Run'   => ['duration' => 30, 'calories' => 280],
    'Gym Workout'   => ['duration' => 60, 'calories' => 450],
    'Cycling'       => ['duration' => 45, 'calories' => 380],
    'Yoga'          => ['duration' => 40, 'calories' => 150],
    'Swimming'      => ['duration' => 50, 'calories' => 420],
    'Jogging'       => ['duration' => 25, 'calories' => 220],
    'Walking'       => ['duration' => 30, 'calories' => 120],
    'Boxing'        => ['duration' => 45, 'calories' => 500],
    'Hiking'        => ['duration' => 90, 'calories' => 600],
    'Weight Training' => ['duration' => 60, 'calories' => 350],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Add Workout</title>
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
            font-weight: 800; font-size: 20px;
            color: var(--accent);
            padding: 0 24px 28px;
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
            padding: 11px 24px;
            color: var(--muted); text-decoration: none;
            font-size: 14px; font-weight: 500;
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
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 13px; color: #000; flex-shrink: 0;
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

        /* ── Layout grid ── */
        .content-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 20px;
            align-items: start;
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
        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block;
            font-size: 12px; font-weight: 500;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--muted); margin-bottom: 8px;
        }
        .form-control {
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            padding: 11px 14px;
            outline: none;
            transition: border-color 0.15s;
        }
        .form-control:focus { border-color: var(--accent); }
        .form-control::placeholder { color: var(--muted); }

        select.form-control { cursor: pointer; }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* ── Submit button ── */
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: #000;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'Syne', sans-serif;
            cursor: pointer;
            transition: opacity 0.15s;
            margin-top: 4px;
        }
        .btn-submit:hover { opacity: 0.85; }

        /* ── Alert messages ── */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex; align-items: center; gap: 8px;
        }
        .alert-success {
            background: rgba(74,222,128,0.1);
            border: 1px solid rgba(74,222,128,0.3);
            color: var(--success);
        }
        .alert-error {
            background: rgba(248,113,113,0.1);
            border: 1px solid rgba(248,113,113,0.3);
            color: var(--danger);
        }

        /* ── Preset buttons ── */
        .preset-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .preset-btn {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 12px;
            cursor: pointer;
            transition: all 0.15s;
            text-align: left;
        }
        .preset-btn:hover {
            border-color: var(--accent);
            background: rgba(74,222,128,0.05);
        }
        .preset-name {
            font-size: 13px; font-weight: 500;
            color: var(--text); margin-bottom: 3px;
        }
        .preset-meta { font-size: 11px; color: var(--muted); }
        .preset-emoji { font-size: 18px; margin-bottom: 4px; }

        /* ── Tips card ── */
        .tip-list { display: flex; flex-direction: column; gap: 10px; }
        .tip-item {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 13px; color: var(--muted); line-height: 1.5;
        }
        .tip-icon { font-size: 16px; flex-shrink: 0; margin-top: 1px; }

        /* ── Calorie estimator ── */
        .estimator {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px;
            margin-top: 14px;
        }
        .estimator-title {
            font-size: 11px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--muted); margin-bottom: 8px;
        }
        .estimator-result {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 28px;
            color: var(--amber); letter-spacing: -1px;
        }
        .estimator-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; min-height: auto; }
            .content-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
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
        <a href="add_workout.php" class="active"><span class="icon">➕</span> Add Workout</a>
        <a href="workout_list.php"><span class="icon">📋</span> My Workouts</a>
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

<!-- Main -->
<main class="main">
    <div class="page-header">
        <h1>➕ Add Workout</h1>
        <p>Log a new workout session to track your progress</p>
    </div>

    <div class="content-grid">

        <!-- Left: Form -->
        <div>
            <div class="card">
                <div class="card-title">💪 Workout Details</div>

                <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?> <a href="workout_list.php" style="color:var(--accent);margin-left:8px;">View all →</a></div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="add_workout.php">

                    <div class="form-group">
                        <label class="form-label">Workout Name</label>
                        <input type="text" name="workout_name" id="workout_name"
                               class="form-control"
                               placeholder="e.g. Morning Run, Gym Workout..."
                               value="<?= htmlspecialchars($_POST['workout_name'] ?? '') ?>"
                               oninput="estimateCalories()"
                               list="workout-suggestions"
                               required>
                        <!-- Dropdown suggestions -->
                        <datalist id="workout-suggestions">
                            <option value="Morning Run">
                            <option value="Jogging">
                            <option value="Gym Workout">
                            <option value="Cycling">
                            <option value="Yoga">
                            <option value="Swimming">
                            <option value="Walking">
                            <option value="Boxing">
                            <option value="Hiking">
                            <option value="Weight Training">
                            <option value="Jump Rope">
                            <option value="HIIT">
                            <option value="Pilates">
                            <option value="Dancing">
                            <option value="Basketball">
                            <option value="Football">
                            <option value="Badminton">
                        </datalist>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Duration (minutes)</label>
                            <input type="number" name="duration" id="duration"
                                   class="form-control"
                                   placeholder="e.g. 30"
                                   min="1" max="999"
                                   value="<?= htmlspecialchars($_POST['duration'] ?? '') ?>"
                                   oninput="estimateCalories()"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Calories Burned (kcal)</label>
                            <input type="number" name="calories" id="calories"
                                   class="form-control"
                                   placeholder="e.g. 300"
                                   min="1" max="9999"
                                   value="<?= htmlspecialchars($_POST['calories'] ?? '') ?>"
                                   required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" id="date"
                               class="form-control"
                               value="<?= htmlspecialchars($_POST['date'] ?? date('Y-m-d')) ?>"
                               max="<?= date('Y-m-d') ?>"
                               required>
                    </div>

                    <!-- Live calorie estimator -->
                    <div class="estimator">
                        <div class="estimator-title">⚡ Auto Calorie Calculator</div>
                        <div style="display:flex;align-items:flex-end;gap:16px;flex-wrap:wrap;">
                            <div>
                                <div class="estimator-result" id="est-result">—</div>
                                <div class="estimator-sub" id="est-sub">Enter workout name + duration above</div>
                            </div>
                            <button type="button" onclick="applyEstimate()"
                                style="padding:7px 14px;background:rgba(251,191,36,0.15);border:1px solid rgba(251,191,36,0.3);border-radius:8px;color:#fbbf24;font-size:13px;font-weight:600;cursor:pointer;margin-bottom:2px;">
                                Apply →
                            </button>
                        </div>
                    </div>

                    <br>
                    <button type="submit" class="btn-submit">Save Workout</button>
                </form>
            </div>
        </div>

        <!-- Right: Presets + Tips -->
        <div style="display:flex;flex-direction:column;gap:16px;">

            <!-- Quick presets -->
            <div class="card">
                <div class="card-title">⚡ Quick Add — Common Workouts</div>
                <p style="font-size:12px;color:var(--muted);margin-bottom:14px;">Click to auto-fill the form</p>
                <div class="preset-grid">
                    <?php foreach ($presets as $name => $data): ?>
                    <button class="preset-btn"
                            onclick="fillPreset('<?= $name ?>', <?= $data['duration'] ?>, <?= $data['calories'] ?>)">
                        <div class="preset-emoji"><?= getWorkoutEmoji($name) ?></div>
                        <div class="preset-name"><?= $name ?></div>
                        <div class="preset-meta"><?= $data['duration'] ?> min · <?= $data['calories'] ?> kcal</div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tips -->
            <div class="card">
                <div class="card-title">💡 Tips</div>
                <div class="tip-list">
                    <div class="tip-item">
                        <span class="tip-icon">🔥</span>
                        On average, a 70kg person burns around 7–10 kcal per minute of moderate exercise.
                    </div>
                    <div class="tip-item">
                        <span class="tip-icon">📅</span>
                        Log workouts on the same day you do them for the best streak tracking.
                    </div>
                    <div class="tip-item">
                        <span class="tip-icon">⚡</span>
                        Use the Quick Add buttons to fill the form automatically for common workouts.
                    </div>
                    <div class="tip-item">
                        <span class="tip-icon">📊</span>
                        After adding, check your Dashboard to see your updated stats and chart.
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
// ── Calorie burn rates per minute (kcal/min) ──
// Based on average 70kg person
const burnRates = {
    // Running / Cardio
    'run':       10,
    'jog':       9,
    'sprint':    13,
    'hiit':      12,
    'jump rope': 12,

    // Gym
    'gym':       7,
    'weight':    7,
    'strength':  6,
    'crossfit':  11,

    // Low impact
    'yoga':      4,
    'pilates':   5,
    'stretch':   3,
    'walk':      4,

    // Sports
    'swim':      9,
    'cycl':      8,
    'bike':      8,
    'box':       11,
    'hik':       7,
    'danc':      6,
    'basketball':9,
    'football':  9,
    'badminton': 7,
    'tennis':    8,
    'soccer':    9,
    'rugby':     10,
};

// Default rate if no match found
const DEFAULT_RATE = 7;

// ── Get burn rate based on workout name ───────
function getBurnRate(name) {
    name = name.toLowerCase();
    for (const [keyword, rate] of Object.entries(burnRates)) {
        if (name.includes(keyword)) return rate;
    }
    return DEFAULT_RATE;
}

// ── Auto estimate calories ─────────────────────
function estimateCalories() {
    const name     = document.getElementById('workout_name').value.trim();
    const duration = parseInt(document.getElementById('duration').value) || 0;
    const estEl    = document.getElementById('est-result');
    const subEl    = document.getElementById('est-sub');

    if (duration <= 0) {
        estEl.textContent = '—';
        subEl.textContent = 'Enter workout name + duration above';
        return;
    }

    const rate      = getBurnRate(name);
    const estimated = Math.round(duration * rate);

    estEl.textContent = estimated + ' kcal';
    subEl.textContent = (name || 'General workout') + ' · ' + rate + ' kcal/min × ' + duration + ' min';
}

// ── Apply estimate to calories field ──────────
function applyEstimate() {
    const name     = document.getElementById('workout_name').value.trim();
    const duration = parseInt(document.getElementById('duration').value) || 0;
    if (duration <= 0) {
        alert('Please enter duration first!');
        return;
    }
    const rate      = getBurnRate(name);
    const estimated = Math.round(duration * rate);
    document.getElementById('calories').value = estimated;
}

// ── Quick preset fill ─────────────────────────
function fillPreset(name, duration, calories) {
    document.getElementById('workout_name').value = name;
    document.getElementById('duration').value     = duration;
    document.getElementById('calories').value     = calories;

    // Update estimator display
    const rate = getBurnRate(name);
    document.getElementById('est-result').textContent = calories + ' kcal';
    document.getElementById('est-sub').textContent    = name + ' · ' + rate + ' kcal/min × ' + duration + ' min';
}

// ── Auto-estimate when duration changes ───────
document.getElementById('duration').addEventListener('input', function() {
    estimateCalories();
    // Auto apply to calories field as user types duration
    const name     = document.getElementById('workout_name').value.trim();
    const duration = parseInt(this.value) || 0;
    if (duration > 0) {
        const rate = getBurnRate(name);
        document.getElementById('calories').value = Math.round(duration * rate);
    }
});
</script>
</body>
</html>
