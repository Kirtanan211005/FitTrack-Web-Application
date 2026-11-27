<?php
/**
 * profile.php
 * Person 5 — Profile & BMI Calculator
 * Fitness Tracking App — IBM 4202 Final Project
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';
require_once 'config/profile_functions.php';

$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];

$success = '';
$error   = '';

// ── Handle form submissions ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    // ── Update profile fields ─────────────────────────────
    if ($action === 'update_profile') {
        $age    = (isset($_POST['age'])    && $_POST['age']    !== '') ? (int)   $_POST['age']    : null;
        $height = (isset($_POST['height']) && $_POST['height'] !== '') ? (float) $_POST['height'] : null;
        $weight = (isset($_POST['weight']) && $_POST['weight'] !== '') ? (float) $_POST['weight'] : null;

        if ($age !== null && ($age < 1 || $age > 120)) {
            $error = 'Age must be between 1 and 120.';
        } elseif ($height !== null && ($height < 50 || $height > 250)) {
            $error = 'Height must be between 50 and 250 cm.';
        } elseif ($weight !== null && ($weight < 10 || $weight > 500)) {
            $error = 'Weight must be between 10 and 500 kg.';
        } else {
            updateProfile($pdo, $user_id, $age, $height, $weight);
            $success = 'Profile updated successfully!';
        }
    }

    // ── Change password ───────────────────────────────────
    if ($action === 'change_password') {
        $current_pw = trim($_POST['current_password'] ?? '');
        $new_pw     = trim($_POST['new_password'] ?? '');
        $confirm_pw = trim($_POST['confirm_password'] ?? '');

        $s = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $s->execute([$user_id]);
        $row = $s->fetch();

        if (!password_verify($current_pw, $row['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new_pw !== $confirm_pw) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_pw) < 6 || !preg_match('/[A-Z]/', $new_pw) || !preg_match('/[0-9]/', $new_pw) || !preg_match('/[@#$%^&*]/', $new_pw)) {
            $error = 'New password must be 6+ characters with an uppercase letter, number, and symbol (@#$%^&*).';
        } else {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
            $success = 'Password changed successfully!';
        }
    }
}

// ── Fetch profile data ────────────────────────────────────
$profile = getProfile($pdo, $user_id);

// ── BMI calculation ───────────────────────────────────────
$bmi      = null;
$bmi_info = null;
if (!empty($profile['weight']) && !empty($profile['height'])) {
    $bmi      = calcBMI((float) $profile['weight'], (float) $profile['height']);
    $bmi_info = $bmi !== null ? getBMIInfo($bmi) : null;
}

// BMI category zone markers (for visual reference bar)
// Scale: BMI 10–40 mapped to 0–100%
function bmiToPercent(float $bmi): int {
    return (int) min(100, max(0, (($bmi - 10) / 30) * 100));
}
$underweight_end = bmiToPercent(18.5);  // ~28%
$normal_end      = bmiToPercent(25.0);  // ~50%
$overweight_end  = bmiToPercent(30.0);  // ~67%

// ── Food plan based on BMI category ──────────────────────
$food_plans = [
    'Underweight' => [
        'goal'      => 'Gain healthy weight with calorie-dense, nutrient-rich foods.',
        'daily_cal' => '2,500 – 3,000 kcal',
        'color'     => '#38bdf8',
        'meals'     => [
            ['time'=>'Breakfast','icon'=>'🍳','items'=>['3 whole eggs (scrambled/boiled)','1 glass full-fat milk','1 banana','Oats with honey & nuts']],
            ['time'=>'Lunch',    'icon'=>'🍗','items'=>['Grilled chicken breast','Brown rice (1 cup)','Avocado (half)','Steamed broccoli with olive oil']],
            ['time'=>'Snack',    'icon'=>'🥜','items'=>['Handful of mixed nuts','Peanut butter on whole-wheat toast','Protein shake (if possible)']],
            ['time'=>'Dinner',   'icon'=>'🥩','items'=>['Salmon or tuna fillet','Sweet potato','Full-fat Greek yogurt','Quinoa or lentils']],
        ],
        'avoid' => ['Skipping meals', 'Low-fat / diet products', 'Excessive cardio without eating enough'],
        'tips'  => ['Eat every 3–4 hours', 'Add olive oil or avocado to every meal', 'Strength train 3× per week to build muscle'],
    ],
    'Normal' => [
        'goal'      => 'Maintain your healthy weight with a balanced, varied diet.',
        'daily_cal' => '1,800 – 2,200 kcal',
        'color'     => '#4ade80',
        'meals'     => [
            ['time'=>'Breakfast','icon'=>'🥣','items'=>['Oatmeal with berries','Hard-boiled eggs (2)','Green tea or black coffee']],
            ['time'=>'Lunch',    'icon'=>'🥗','items'=>['Grilled chicken or fish','Large salad with olive oil dressing','Whole-grain bread (1 slice)']],
            ['time'=>'Snack',    'icon'=>'🍎','items'=>['Fresh fruit (apple / orange)','Low-fat yogurt or a small handful of nuts']],
            ['time'=>'Dinner',   'icon'=>'🍝','items'=>['Lean protein (turkey / tofu)','Half plate of non-starchy vegetables','Brown rice or whole-wheat pasta (small portion)']],
        ],
        'avoid' => ['Ultra-processed snacks', 'Sugary drinks & alcohol', 'Late-night heavy meals'],
        'tips'  => ['Drink 8 glasses of water daily', 'Eat a rainbow of vegetables', 'Keep consistent meal times'],
    ],
    'Overweight' => [
        'goal'      => 'Lose weight steadily with a moderate calorie deficit and high satiety foods.',
        'daily_cal' => '1,400 – 1,700 kcal',
        'color'     => '#fbbf24',
        'meals'     => [
            ['time'=>'Breakfast','icon'=>'🥚','items'=>['2 egg omelette with spinach','Black coffee or unsweetened tea','1 cup berries (no sugar)']],
            ['time'=>'Lunch',    'icon'=>'🥗','items'=>['Large leafy salad (kale, spinach, arugula)','Grilled chicken or chickpeas','Lemon-olive oil dressing']],
            ['time'=>'Snack',    'icon'=>'🥦','items'=>['Raw veggies (cucumber, celery, carrots)','Hummus (2 tbsp)']],
            ['time'=>'Dinner',   'icon'=>'🐟','items'=>['Steamed fish or baked chicken','Roasted non-starchy vegetables','Small portion of sweet potato (optional)']],
        ],
        'avoid' => ['White bread, white rice, white pasta', 'Fried foods & fast food', 'Sugary drinks, juices, sodas', 'High-calorie sauces & dressings'],
        'tips'  => ['Start meals with a glass of water', 'Fill half your plate with vegetables', 'Aim for 30-min cardio 5× per week'],
    ],
    'Obese' => [
        'goal'      => 'Reduce calorie intake significantly and focus on anti-inflammatory, filling foods.',
        'daily_cal' => '1,200 – 1,500 kcal',
        'color'     => '#f87171',
        'meals'     => [
            ['time'=>'Breakfast','icon'=>'🥬','items'=>['Green smoothie (spinach, cucumber, apple, water)','2 boiled eggs','Black coffee — no sugar']],
            ['time'=>'Lunch',    'icon'=>'🥗','items'=>['Large salad: mixed greens, tomato, onion, grilled chicken','Apple cider vinegar dressing','Sparkling water']],
            ['time'=>'Snack',    'icon'=>'🍵','items'=>['Unsweetened green tea','A small handful of almonds (10–12)']],
            ['time'=>'Dinner',   'icon'=>'🥦','items'=>['Steamed broccoli, cauliflower, zucchini','Grilled fish or tofu','Clear vegetable soup']],
        ],
        'avoid' => ['All fried & fast foods', 'Bread, rice, pasta (initially)', 'Sweets, cakes, biscuits', 'Alcohol & sugary beverages', 'High-sodium processed foods'],
        'tips'  => ['Consult a doctor or dietitian', 'Start with walking 20 min daily', 'Cook at home to control portions', 'Track every meal in a food diary'],
    ],
];
$food_plan = ($bmi_info !== null) ? ($food_plans[$bmi_info['label']] ?? null) : null;

// ── Motivation quotes (rotates daily) ────────────────────
$quotes = [
    ['text' => 'The secret of getting ahead is getting started.',                         'author' => 'Mark Twain'],
    ['text' => 'Take care of your body. It\'s the only place you have to live.',           'author' => 'Jim Rohn'],
    ['text' => 'A year from now you\'ll wish you had started today.',                     'author' => 'Karen Lamb'],
    ['text' => 'You don\'t have to be great to start, but you have to start to be great.','author' => 'Zig Ziglar'],
    ['text' => 'Success is the sum of small efforts repeated day in and day out.',        'author' => 'Robert Collier'],
    ['text' => 'Believe in yourself and all that you are.',                               'author' => 'Christian D. Larson'],
    ['text' => 'Every workout is progress, no matter how small.',                         'author' => 'FitTrack'],
    ['text' => 'Push yourself, because no one else is going to do it for you.',           'author' => 'Anonymous'],
    ['text' => 'Your body can stand almost anything. It\'s your mind you have to convince.','author' => 'Anonymous'],
    ['text' => 'The only bad workout is the one that didn\'t happen.',                    'author' => 'Anonymous'],
    ['text' => 'Strength doesn\'t come from what you can do. It comes from overcoming what you thought you couldn\'t.', 'author' => 'Rikki Rogers'],
    ['text' => 'Don\'t wish for it, work for it.',                                        'author' => 'Anonymous'],
    ['text' => 'It always seems impossible until it\'s done.',                            'author' => 'Nelson Mandela'],
    ['text' => 'Do something today that your future self will thank you for.',            'author' => 'Sean Patrick Flanery'],
    ['text' => 'The pain you feel today will be the strength you feel tomorrow.',         'author' => 'Arnold Schwarzenegger'],
];
$daily_quote = $quotes[(int) date('z') % count($quotes)];

// ── Goal progress for motivational context ────────────────
$goal_reached   = false;
$has_goal       = false;
$goal_remaining = null;
try {
    require_once 'config/progress_functions.php';
    $target  = getGoal($pdo, $user_id);
    $current = getLatestWeight($pdo, $user_id);
    $has_goal = ($target !== null);
    if ($target !== null && $current !== null) {
        $goal_remaining = round(abs($current - $target), 1);
        $goal_reached   = ($current <= $target);
    }
} catch (Exception $e) { /* gracefully skip if tables missing */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — My Profile</title>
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

        /* ── Alert ── */
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 24px; display: flex; align-items: center; gap: 8px; }
        .alert-success { background: rgba(74,222,128,0.1);  border: 1px solid rgba(74,222,128,0.3);  color: var(--accent); }
        .alert-error   { background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3); color: var(--danger); }

        /* ── Layout ── */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1.1fr;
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

        /* ── Avatar block ── */
        .profile-avatar-wrap {
            display: flex; flex-direction: column; align-items: center;
            padding: 28px 0 20px;
        }
        .profile-avatar {
            width: 80px; height: 80px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-weight: 800;
            font-size: 32px; color: #000; margin-bottom: 14px;
        }
        .profile-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 20px; }
        .profile-email { font-size: 13px; color: var(--muted); margin-top: 4px; }
        .profile-since { font-size: 12px; color: var(--muted); margin-top: 6px; }

        /* ── Info rows ── */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-top: 20px; }
        .info-box { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 16px; text-align: center; }
        .info-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); margin-bottom: 6px; }
        .info-value { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 22px; letter-spacing: -0.5px; }
        .info-unit  { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .info-box:nth-child(1) .info-value { color: var(--accent2); }
        .info-box:nth-child(2) .info-value { color: var(--accent); }
        .info-box:nth-child(3) .info-value { color: var(--accent3); }

        /* ── Form ── */
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 12px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); margin-bottom: 8px; }
        .form-control { width: 100%; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; color: var(--text); font-size: 14px; font-family: 'DM Sans', sans-serif; padding: 11px 14px; outline: none; transition: border-color 0.15s; }
        .form-control:focus { border-color: var(--accent); }
        .form-control::placeholder { color: var(--muted); }
        .form-hint { font-size: 11px; color: var(--muted); margin-top: 5px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .btn-submit { width: 100%; padding: 13px; background: var(--accent); color: #000; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; font-family: 'Syne', sans-serif; cursor: pointer; transition: opacity 0.15s; margin-top: 4px; }
        .btn-submit:hover { opacity: 0.85; }

        /* ── BMI Card ── */
        .bmi-result-block {
            display: flex; align-items: center; gap: 20px;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .bmi-big { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 56px; letter-spacing: -2px; line-height: 1; flex-shrink: 0; }
        .bmi-label-wrap .bmi-category { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 18px; }
        .bmi-label-wrap .bmi-tip { font-size: 13px; color: var(--muted); margin-top: 6px; line-height: 1.5; }

        /* ── BMI gauge bar ── */
        .bmi-gauge-wrap { margin-bottom: 14px; }
        .bmi-gauge-label { display: flex; justify-content: space-between; font-size: 10px; color: var(--muted); margin-bottom: 5px; letter-spacing: 0.5px; }
        .bmi-gauge-bar { position: relative; height: 10px; border-radius: 99px; overflow: visible; display: flex; }
        .bmi-zone { height: 10px; }
        .bmi-zone.under  { width: <?= $underweight_end ?>%;                                          border-radius: 99px 0 0 99px; background: #38bdf8; }
        .bmi-zone.normal { width: <?= $normal_end - $underweight_end ?>%;                            background: #4ade80; }
        .bmi-zone.over   { width: <?= $overweight_end - $normal_end ?>%;                             background: #fbbf24; }
        .bmi-zone.obese  { width: <?= 100 - $overweight_end ?>%;                                    border-radius: 0 99px 99px 0; background: #f87171; }
        .bmi-needle {
            position: absolute; top: -4px;
            width: 4px; height: 18px;
            background: #fff; border-radius: 99px;
            box-shadow: 0 0 6px rgba(255,255,255,0.6);
            transform: translateX(-50%);
            transition: left 0.6s ease;
        }
        .bmi-zone-labels { display: flex; justify-content: space-between; font-size: 10px; color: var(--muted); margin-top: 5px; }

        /* ── Edit Profile toggle button ── */
        .edit-toggle-btn {
            display: block; width: 100%; margin-top: 20px;
            padding: 12px; background: var(--accent); color: #000;
            border: none; border-radius: 10px;
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 14px; cursor: pointer; transition: opacity 0.15s;
            letter-spacing: 0.3px;
        }
        .edit-toggle-btn:hover { opacity: 0.85; }
        .edit-toggle-btn.open { background: var(--border); color: var(--muted); }

        /* ── Edit panel ── */
        .edit-panel { display: none; flex-direction: column; gap: 20px; }
        .edit-panel.open { display: flex; }

        /* ── Change-password toggle ── */
        .pw-toggle-btn {
            width: 100%; padding: 11px;
            background: transparent; border: 1px solid var(--border);
            border-radius: 10px; color: var(--muted);
            font-size: 13px; font-weight: 500; cursor: pointer;
            transition: all 0.15s; text-align: left;
            display: flex; align-items: center; justify-content: space-between;
        }
        .pw-toggle-btn:hover { border-color: var(--accent2); color: var(--accent2); }
        .pw-form { display: none; margin-top: 16px; }
        .pw-form.open { display: block; }

        /* ── Password requirements ── */
        .pw-rules {
            margin-top: 10px; padding: 12px 14px;
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border); border-radius: 10px;
            display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px;
        }
        .pw-rule { display:flex; align-items:center; gap:6px; font-size:12px; color:var(--muted); transition:color 0.2s; }
        .pw-rule .dot { width:7px; height:7px; border-radius:50%; background:var(--muted); flex-shrink:0; transition:background 0.2s; }
        .pw-rule.ok { color: var(--accent); }
        .pw-rule.ok .dot { background: var(--accent); }

        /* ── No BMI yet ── */
        .bmi-empty { text-align: center; padding: 40px 20px; color: var(--muted); }
        .bmi-empty .big { font-size: 48px; margin-bottom: 10px; }

        /* ── BMI calculator (manual, no profile data) ── */
        .bmi-calc-result { display: none; margin-top: 16px; padding: 16px; border-radius: 10px; text-align: center; }
        .bmi-calc-number { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 40px; letter-spacing: -1px; }
        .bmi-calc-cat    { font-size: 14px; font-weight: 600; margin-top: 4px; }

        /* ── Motivation banner ── */
        .motivation-banner {
            margin-top: 28px;
            padding: 28px 32px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(74,222,128,0.08), rgba(56,189,248,0.08));
            border: 1px solid rgba(74,222,128,0.2);
            display: flex; align-items: center; gap: 24px;
            position: relative; overflow: hidden;
        }
        .motivation-banner::before {
            content: '"';
            position: absolute; top: -10px; left: 20px;
            font-size: 120px; font-family: 'Syne', sans-serif; font-weight: 800;
            color: rgba(74,222,128,0.08); line-height: 1;
            pointer-events: none;
        }
        .motivation-icon { font-size: 44px; flex-shrink: 0; }
        .motivation-body { flex: 1; }
        .motivation-label {
            font-size: 10px; font-weight: 700; letter-spacing: 1.5px;
            text-transform: uppercase; color: var(--accent);
            margin-bottom: 8px;
        }
        .motivation-quote {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 18px; letter-spacing: -0.3px;
            color: var(--text); line-height: 1.4;
            margin-bottom: 8px;
        }
        .motivation-author { font-size: 13px; color: var(--muted); }
        .motivation-goal-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 99px;
            background: rgba(251,191,36,0.12);
            border: 1px solid rgba(251,191,36,0.3);
            color: var(--amber); font-size: 12px; font-weight: 600;
            margin-top: 10px;
        }

        /* ── Food plan section ── */
        .food-plan-section { margin-top: 28px; }
        .section-heading {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 18px; margin-bottom: 6px;
        }
        .section-sub { font-size: 13px; color: var(--muted); margin-bottom: 20px; }

        .meal-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }
        .meal-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px;
        }
        .meal-header { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .meal-icon { font-size: 22px; }
        .meal-time {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 13px;
        }
        .meal-item {
            display: flex; align-items: flex-start; gap: 6px;
            font-size: 12px; color: var(--muted); line-height: 1.4;
            padding: 4px 0;
        }
        .meal-item::before { content: '·'; color: var(--accent); font-weight: 700; flex-shrink: 0; }

        .food-plan-footer {
            display: grid; grid-template-columns: 1fr 1fr; gap: 16px;
        }
        .food-plan-box {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px;
        }
        .food-plan-box-title {
            font-size: 12px; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.8px; color: var(--muted); margin-bottom: 12px;
            display: flex; align-items: center; gap: 6px;
        }
        .food-list-item {
            display: flex; align-items: flex-start; gap: 7px;
            font-size: 13px; color: var(--text); padding: 4px 0;
            border-bottom: 1px solid rgba(42,47,66,0.5);
        }
        .food-list-item:last-child { border-bottom: none; }
        .food-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; margin-top: 5px; }
        .food-no-data {
            text-align: center; padding: 50px 20px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: 16px; color: var(--muted);
        }
        .food-no-data .big { font-size: 48px; margin-bottom: 12px; }

        .cal-goal-tag {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 99px;
            font-size: 12px; font-weight: 600;
            margin-bottom: 16px;
        }

        @media (max-width: 1200px) { .meal-grid { grid-template-columns: repeat(2,1fr); } }
        @media (max-width: 1000px) {
            .profile-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { padding: 20px; }
            .meal-grid { grid-template-columns: 1fr; }
            .food-plan-footer { grid-template-columns: 1fr; }
            .motivation-banner { flex-direction: column; text-align: center; }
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
        <a href="profile.php" class="active"><span class="icon">👤</span> Profile</a>
        <a href="achievements.php"><span class="icon">🏅</span> Achievements</a>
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
        <h1>👤 My Profile</h1>
        <p>View your info, update your stats, and check your BMI.</p>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- LEFT: Profile info + edit panel -->
        <div style="display:flex;flex-direction:column;gap:20px;">

            <!-- Profile card -->
            <div class="card">
                <div class="profile-avatar-wrap">
                    <div class="profile-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
                    <div class="profile-name"><?= htmlspecialchars($username) ?></div>
                    <div class="profile-email"><?= htmlspecialchars($profile['email'] ?? '') ?></div>
                    <div class="profile-since">Member since <?= date('F Y', strtotime($profile['created_at'] ?? 'now')) ?></div>
                </div>

                <!-- Age / Height / Weight summary -->
                <div class="info-grid">
                    <div class="info-box">
                        <div class="info-label">Age</div>
                        <div class="info-value"><?= !empty($profile['age']) ? $profile['age'] : '—' ?></div>
                        <div class="info-unit">years</div>
                    </div>
                    <div class="info-box">
                        <div class="info-label">Height</div>
                        <div class="info-value"><?= !empty($profile['height']) ? $profile['height'] : '—' ?></div>
                        <div class="info-unit">cm</div>
                    </div>
                    <div class="info-box">
                        <div class="info-label">Weight</div>
                        <div class="info-value"><?= !empty($profile['weight']) ? $profile['weight'] : '—' ?></div>
                        <div class="info-unit">kg</div>
                    </div>
                </div>

                <!-- Edit Profile toggle button -->
                <button class="edit-toggle-btn" id="editToggleBtn" onclick="toggleEdit()">
                    ✏️ Edit Profile
                </button>
            </div>

            <!-- Edit panel (hidden until button clicked) -->
            <div class="edit-panel" id="editPanel">

                <!-- Edit profile fields -->
                <div class="card">
                    <div class="card-title">✏️ Edit Profile</div>
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-group">
                            <label class="form-label">Age</label>
                            <input type="number" name="age" class="form-control"
                                   placeholder="e.g. 22" min="1" max="120"
                                   value="<?= htmlspecialchars($profile['age'] ?? '') ?>">
                            <div class="form-hint">Your current age in years</div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Height (cm)</label>
                                <input type="number" name="height" class="form-control"
                                       placeholder="e.g. 170" min="50" max="250" step="0.1"
                                       value="<?= htmlspecialchars($profile['height'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Weight (kg)</label>
                                <input type="number" name="weight" class="form-control"
                                       placeholder="e.g. 65.5" min="10" max="500" step="0.1"
                                       value="<?= htmlspecialchars($profile['weight'] ?? '') ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn-submit">Save Profile</button>
                    </form>
                </div>

                <!-- Change password -->
                <div class="card">
                    <div class="card-title">🔑 Change Password</div>
                    <button class="pw-toggle-btn" onclick="togglePwForm()">
                        <span>Update my password</span>
                        <span id="pwArrow">▼</span>
                    </button>

                    <div class="pw-form" id="pwForm">
                        <form method="POST" action="profile.php">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group" style="margin-top:0">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control"
                                       placeholder="Enter your current password" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" id="newPw" class="form-control"
                                       placeholder="e.g. MyPass@99" required oninput="checkPwRules(this.value)">
                                <div class="pw-rules">
                                    <div class="pw-rule" id="pr-len"><span class="dot"></span>Min. 6 characters</div>
                                    <div class="pw-rule" id="pr-upper"><span class="dot"></span>One uppercase letter</div>
                                    <div class="pw-rule" id="pr-num"><span class="dot"></span>One number (0–9)</div>
                                    <div class="pw-rule" id="pr-sym"><span class="dot"></span>One symbol (@#$%^&*)</div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" id="confirmPw" class="form-control"
                                       placeholder="Repeat new password" required>
                            </div>

                            <button type="submit" class="btn-submit" id="pwSubmitBtn" style="background:var(--accent2);" disabled>
                                Update Password
                            </button>
                        </form>
                    </div>
                </div>

            </div><!-- /edit-panel -->

        </div>

        <!-- RIGHT: BMI result + calculator -->
        <div style="display:flex;flex-direction:column;gap:20px;">

            <!-- BMI result from profile data -->
            <div class="card">
                <div class="card-title">⚖️ Your BMI</div>

                <?php if ($bmi !== null && $bmi_info !== null): ?>

                    <!-- Result block -->
                    <div class="bmi-result-block" style="background:<?= $bmi_info['bg'] ?>; border: 1px solid <?= $bmi_info['color'] ?>33;">
                        <div class="bmi-big" style="color:<?= $bmi_info['color'] ?>"><?= $bmi ?></div>
                        <div class="bmi-label-wrap">
                            <div class="bmi-category" style="color:<?= $bmi_info['color'] ?>"><?= $bmi_info['emoji'] ?> <?= $bmi_info['label'] ?></div>
                            <div class="bmi-tip"><?= $bmi_info['tip'] ?></div>
                        </div>
                    </div>

                    <!-- Visual gauge bar -->
                    <div class="bmi-gauge-wrap">
                        <div class="bmi-gauge-label">
                            <span>BMI 10</span>
                            <span>BMI 40+</span>
                        </div>
                        <div class="bmi-gauge-bar">
                            <div class="bmi-zone under"></div>
                            <div class="bmi-zone normal"></div>
                            <div class="bmi-zone over"></div>
                            <div class="bmi-zone obese"></div>
                            <!-- Needle at current BMI position -->
                            <div class="bmi-needle" style="left:<?= $bmi_info['gauge_pct'] ?>%"></div>
                        </div>
                        <div class="bmi-zone-labels">
                            <span style="color:#38bdf8">Underweight</span>
                            <span style="color:#4ade80">Normal</span>
                            <span style="color:#fbbf24">Overweight</span>
                            <span style="color:#f87171">Obese</span>
                        </div>
                    </div>

                    <!-- Reference table -->
                    <table style="width:100%;border-collapse:collapse;font-size:13px;margin-top:8px;">
                        <thead>
                            <tr>
                                <th style="text-align:left;color:var(--muted);font-size:11px;padding:6px 0;border-bottom:1px solid var(--border)">Category</th>
                                <th style="text-align:right;color:var(--muted);font-size:11px;padding:6px 0;border-bottom:1px solid var(--border)">BMI Range</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $ranges = [
                                ['Underweight', '< 18.5',   '#38bdf8'],
                                ['Normal',      '18.5 – 24.9', '#4ade80'],
                                ['Overweight',  '25 – 29.9',   '#fbbf24'],
                                ['Obese',       '≥ 30',        '#f87171'],
                            ];
                            foreach ($ranges as [$cat, $range, $col]):
                            ?>
                            <tr>
                                <td style="padding:8px 0;border-bottom:1px solid var(--border);color:<?= $col ?>;font-weight:<?= ($bmi_info['label'] === $cat) ? '700' : '400' ?>">
                                    <?= ($bmi_info['label'] === $cat) ? '▶ ' : '' ?><?= $cat ?>
                                </td>
                                <td style="text-align:right;padding:8px 0;border-bottom:1px solid var(--border);color:var(--muted)"><?= $range ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <?php else: ?>
                    <div class="bmi-empty">
                        <div class="big">⚖️</div>
                        <p style="margin-bottom:8px;">No BMI data yet.</p>
                        <p style="font-size:12px;">Fill in your <strong style="color:var(--accent)">height</strong> and <strong style="color:var(--accent)">weight</strong> in the edit form to see your BMI.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Standalone BMI calculator (always available) -->
            <div class="card">
                <div class="card-title">🔢 BMI Calculator</div>
                <p style="font-size:13px;color:var(--muted);margin-bottom:16px;">Calculate BMI without saving — just enter values below.</p>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Height (cm)</label>
                        <input type="number" id="calc-height" class="form-control" placeholder="e.g. 170" min="50" max="250" step="0.1" oninput="liveBMI()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Weight (kg)</label>
                        <input type="number" id="calc-weight" class="form-control" placeholder="e.g. 65" min="10" max="500" step="0.1" oninput="liveBMI()">
                    </div>
                </div>
                <div class="bmi-calc-result" id="calc-result">
                    <div class="bmi-calc-number" id="calc-number">—</div>
                    <div class="bmi-calc-cat"    id="calc-cat"></div>
                    <div style="font-size:12px;color:var(--muted);margin-top:6px;" id="calc-tip"></div>
                </div>
            </div>

        </div>
    </div><!-- /profile-grid -->

    <!-- ══════════════════════════════════════════════════
         MOTIVATION QUOTE BANNER
    ═══════════════════════════════════════════════════ -->
    <div class="motivation-banner">
        <div class="motivation-icon">
            <?php
            if ($goal_reached)          echo '🏆';
            elseif ($has_goal)          echo '🔥';
            elseif ($bmi_info !== null) echo $bmi_info['emoji'];
            else                        echo '💪';
            ?>
        </div>
        <div class="motivation-body">
            <div class="motivation-label">💡 Daily Motivation — <?= date('l, F j') ?></div>
            <div class="motivation-quote">"<?= htmlspecialchars($daily_quote['text']) ?>"</div>
            <div class="motivation-author">— <?= htmlspecialchars($daily_quote['author']) ?></div>

            <?php if ($goal_reached): ?>
                <div class="motivation-goal-pill">🏆 You've reached your target weight — incredible work!</div>
            <?php elseif ($has_goal && $goal_remaining !== null): ?>
                <div class="motivation-goal-pill">🎯 Only <?= $goal_remaining ?> kg away from your target — keep going!</div>
            <?php elseif (!$has_goal): ?>
                <div class="motivation-goal-pill" style="background:rgba(56,189,248,0.1);border-color:rgba(56,189,248,0.3);color:var(--accent2);">
                    💡 Set a weight goal in the Goals page to track your progress
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════
         FOOD PLAN BASED ON BMI
    ═══════════════════════════════════════════════════ -->
    <div class="food-plan-section">
        <div class="section-heading">🥗 Personalised Food Plan</div>
        <div class="section-sub">
            <?php if ($food_plan !== null): ?>
                Meal suggestions tailored to your <strong style="color:<?= $bmi_info['color'] ?>"><?= $bmi_info['label'] ?></strong> BMI category.
            <?php else: ?>
                Add your height and weight to get a personalised meal plan based on your BMI.
            <?php endif; ?>
        </div>

        <?php if ($food_plan !== null): ?>

            <!-- Goal tag + daily calories -->
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
                <span class="cal-goal-tag" style="background:<?= $food_plan['color'] ?>18;border:1px solid <?= $food_plan['color'] ?>44;color:<?= $food_plan['color'] ?>">
                    🎯 <?= htmlspecialchars($food_plan['goal']) ?>
                </span>
                <span class="cal-goal-tag" style="background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.3);color:var(--amber)">
                    🔥 Target: <?= $food_plan['daily_cal'] ?> / day
                </span>
            </div>

            <!-- Meal cards grid -->
            <div class="meal-grid">
                <?php foreach ($food_plan['meals'] as $meal): ?>
                <div class="meal-card">
                    <div class="meal-header">
                        <span class="meal-icon"><?= $meal['icon'] ?></span>
                        <span class="meal-time" style="color:<?= $food_plan['color'] ?>"><?= $meal['time'] ?></span>
                    </div>
                    <?php foreach ($meal['items'] as $item): ?>
                    <div class="meal-item"><?= htmlspecialchars($item) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Avoid + Tips -->
            <div class="food-plan-footer">
                <div class="food-plan-box">
                    <div class="food-plan-box-title">
                        <span style="color:var(--danger)">❌</span> Foods to Avoid
                    </div>
                    <?php foreach ($food_plan['avoid'] as $item): ?>
                    <div class="food-list-item">
                        <span class="food-dot" style="background:var(--danger)"></span>
                        <?= htmlspecialchars($item) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="food-plan-box">
                    <div class="food-plan-box-title">
                        <span style="color:var(--accent)">✅</span> Healthy Habits & Tips
                    </div>
                    <?php foreach ($food_plan['tips'] as $tip): ?>
                    <div class="food-list-item">
                        <span class="food-dot" style="background:var(--accent)"></span>
                        <?= htmlspecialchars($tip) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php else: ?>
            <div class="food-no-data">
                <div class="big">🥗</div>
                <p style="font-size:14px;margin-bottom:8px;">No food plan available yet.</p>
                <p style="font-size:13px;">Fill in your <strong style="color:var(--accent)">height</strong> and <strong style="color:var(--accent)">weight</strong> above — your personalised plan will appear here instantly.</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<script>
// ── Edit panel toggle ────────────────────────────────────
function toggleEdit() {
    const panel = document.getElementById('editPanel');
    const btn   = document.getElementById('editToggleBtn');
    const open  = panel.classList.toggle('open');
    btn.classList.toggle('open', open);
    btn.textContent = open ? '✕ Close Editor' : '✏️ Edit Profile';
}

// ── Change-password form toggle ──────────────────────────
function togglePwForm() {
    const form  = document.getElementById('pwForm');
    const arrow = document.getElementById('pwArrow');
    const open  = form.classList.toggle('open');
    arrow.textContent = open ? '▲' : '▼';
}

// ── Live password requirements checker ──────────────────
function checkPwRules(val) {
    const rules = {
        'pr-len':   val.length >= 6,
        'pr-upper': /[A-Z]/.test(val),
        'pr-num':   /[0-9]/.test(val),
        'pr-sym':   /[@#$%^&*]/.test(val),
    };
    let allOk = true;
    for (const [id, pass] of Object.entries(rules)) {
        const el = document.getElementById(id);
        el.classList.toggle('ok', pass);
        if (!pass) allOk = false;
    }
    document.getElementById('pwSubmitBtn').disabled = !allOk;
}

// ── Auto-open edit panel if there was an error/success ──
<?php if ($error || $success): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('editPanel').classList.add('open');
    document.getElementById('editToggleBtn').classList.add('open');
    document.getElementById('editToggleBtn').textContent = '✕ Close Editor';
    <?php if ($error && str_contains($error, 'password') || $success === 'Password changed successfully!'): ?>
    document.getElementById('pwForm').classList.add('open');
    document.getElementById('pwArrow').textContent = '▲';
    <?php endif; ?>
});
<?php endif; ?>

// ── BMI calculator ───────────────────────────────────────
const bmiCategories = [
    { max: 18.5, label: 'Underweight', color: '#38bdf8', tip: 'Consider a calorie surplus diet and add strength training.' },
    { max: 25.0, label: 'Normal',      color: '#4ade80', tip: 'Great shape! Keep up your balanced routine.' },
    { max: 30.0, label: 'Overweight',  color: '#fbbf24', tip: 'Focus on cardio and a moderate calorie deficit.' },
    { max: 999,  label: 'Obese',       color: '#f87171', tip: 'Please consult a healthcare professional. Start with low-impact exercise.' },
];

function liveBMI() {
    const h = parseFloat(document.getElementById('calc-height').value);
    const w = parseFloat(document.getElementById('calc-weight').value);
    const box = document.getElementById('calc-result');

    if (!h || !w || h < 50 || w < 10) {
        box.style.display = 'none';
        return;
    }

    const hm  = h / 100;
    const bmi = Math.round((w / (hm * hm)) * 10) / 10;
    const cat = bmiCategories.find(c => bmi < c.max);

    document.getElementById('calc-number').textContent = bmi;
    document.getElementById('calc-number').style.color = cat.color;
    document.getElementById('calc-cat').textContent    = cat.label;
    document.getElementById('calc-cat').style.color    = cat.color;
    document.getElementById('calc-tip').textContent    = cat.tip;

    box.style.display      = 'block';
    box.style.background   = cat.color + '18';
    box.style.border       = '1px solid ' + cat.color + '44';
    box.style.borderRadius = '10px';
}
</script>
</body>
</html>
