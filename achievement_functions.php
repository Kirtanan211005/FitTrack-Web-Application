<?php
/**
 * achievement_functions.php
 * Person 6 — Smart Features: Achievements & Workout Recommendations
 * Fitness Tracking App — IBM 4202 Final Project
 *
 * FUNCTIONS LIST:
 * 1. getAllBadges()           — master list of every badge with threshold & meta
 * 2. getTotalWorkoutCount()  — total workouts logged by user
 * 3. getTotalCaloriesBurned()— total kcal burned by user
 * 4. checkAndAwardBadges()   — auto-award any badges the user has now earned
 * 5. getUserBadges()         — earned badges (for display)
 * 6. getNextBadge()          — the badge the user is working toward
 * 7. getSmartRecommendations()— context-aware workout suggestions
 */

// ─────────────────────────────────────────────
// 1. Master badge definitions
// ─────────────────────────────────────────────
function getAllBadges(): array {
    return [
        'First Step'    => ['icon' => '👟', 'color' => '#38bdf8',  'threshold' => 1,   'desc' => 'Log your very first workout'],
        'Beginner'      => ['icon' => '🌱', 'color' => '#4ade80',  'threshold' => 5,   'desc' => 'Complete 5 workouts'],
        'Regular'       => ['icon' => '💪', 'color' => '#fbbf24',  'threshold' => 10,  'desc' => 'Complete 10 workouts'],
        'Pro'           => ['icon' => '🔥', 'color' => '#f472b6',  'threshold' => 20,  'desc' => 'Complete 20 workouts'],
        'Elite'         => ['icon' => '⚡', 'color' => '#a78bfa',  'threshold' => 50,  'desc' => 'Complete 50 workouts'],
        'Legend'        => ['icon' => '🏆', 'color' => '#fbbf24',  'threshold' => 100, 'desc' => 'Complete 100 workouts'],
    ];
}

// ─────────────────────────────────────────────
// 2. Total workouts logged by user
// ─────────────────────────────────────────────
function getTotalWorkoutCount(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM workouts WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetchColumn();
}

// ─────────────────────────────────────────────
// 3. Total calories burned (all time)
// ─────────────────────────────────────────────
function getTotalCaloriesBurned(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(calories), 0) FROM workouts WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetchColumn();
}

// ─────────────────────────────────────────────
// 4. Award any badges the user has now earned
//    Uses INSERT IGNORE so it never duplicates
// ─────────────────────────────────────────────
function checkAndAwardBadges(PDO $pdo, int $user_id): void {
    $total = getTotalWorkoutCount($pdo, $user_id);
    $stmt  = $pdo->prepare("
        INSERT IGNORE INTO achievements (user_id, badge_name)
        VALUES (:user_id, :badge)
    ");
    foreach (getAllBadges() as $badge_name => $data) {
        if ($total >= $data['threshold']) {
            $stmt->execute([':user_id' => $user_id, ':badge' => $badge_name]);
        }
    }
}

// ─────────────────────────────────────────────
// 5. Fetch earned badges for a user
// ─────────────────────────────────────────────
function getUserBadges(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT badge_name, earned_at
        FROM achievements
        WHERE user_id = :user_id
        ORDER BY earned_at ASC
    ");
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll();
}

// ─────────────────────────────────────────────
// 6. Find the next badge the user hasn't earned
//    Returns the badge name + how many workouts away
// ─────────────────────────────────────────────
function getNextBadge(int $total_workouts): ?array {
    foreach (getAllBadges() as $name => $data) {
        if ($total_workouts < $data['threshold']) {
            return array_merge(['name' => $name], $data, [
                'remaining' => $data['threshold'] - $total_workouts,
            ]);
        }
    }
    return null; // all badges earned
}

// ─────────────────────────────────────────────
// 7. Smart workout recommendations
//    Logic:
//      • 0 workouts       → absolute beginner tips
//      • 1–4 workouts     → beginner cardio
//      • 5–19 workouts    → intermediate
//      • 20+ workouts     → advanced
//      • has weight goal  → weight-loss or muscle-gain tips added
// ─────────────────────────────────────────────
function getSmartRecommendations(PDO $pdo, int $user_id): array {
    $total = getTotalWorkoutCount($pdo, $user_id);

    // Try to read target weight (goals table may not exist yet)
    $target_weight  = null;
    $current_weight = null;
    try {
        $s = $pdo->prepare("SELECT target_weight FROM goals WHERE user_id = :uid LIMIT 1");
        $s->execute([':uid' => $user_id]);
        $row = $s->fetch();
        $target_weight = $row ? (float) $row['target_weight'] : null;

        $s2 = $pdo->prepare("SELECT weight FROM users WHERE id = :uid LIMIT 1");
        $s2->execute([':uid' => $user_id]);
        $row2 = $s2->fetch();
        $current_weight = ($row2 && $row2['weight']) ? (float) $row2['weight'] : null;
    } catch (Exception $e) {
        // tables may not exist — gracefully skip
    }

    $recs = [];

    // ── Level-based recommendations ──────────
    if ($total === 0) {
        $recs[] = ['icon'=>'🚶','title'=>'Start with Walking',     'desc'=>'A 30-minute brisk walk daily is the perfect starting point.',         'tag'=>'Beginner',     'color'=>'#38bdf8'];
        $recs[] = ['icon'=>'🧘','title'=>'Try Yoga',               'desc'=>'Improves flexibility, balance, and reduces stress — ideal for day 1.', 'tag'=>'Beginner',     'color'=>'#38bdf8'];
        $recs[] = ['icon'=>'🏊','title'=>'Swimming',               'desc'=>'Low-impact full-body workout, gentle on joints.',                       'tag'=>'Beginner',     'color'=>'#38bdf8'];
    } elseif ($total < 5) {
        $recs[] = ['icon'=>'🏃','title'=>'Light Jogging',          'desc'=>'Start with 15–20 min jogs 3× per week. Walk when tired.',             'tag'=>'Beginner',     'color'=>'#4ade80'];
        $recs[] = ['icon'=>'💪','title'=>'Bodyweight Circuit',     'desc'=>'Push-ups, squats, lunges — 3 sets of 10 each, no gym needed.',         'tag'=>'Beginner',     'color'=>'#4ade80'];
    } elseif ($total < 20) {
        $recs[] = ['icon'=>'🔥','title'=>'HIIT Session',           'desc'=>'20-min High Intensity Intervals burn fat fast and boost metabolism.',   'tag'=>'Intermediate', 'color'=>'#fbbf24'];
        $recs[] = ['icon'=>'🚴','title'=>'Cycling',                'desc'=>'45-min ride — great cardio and low impact on knees.',                  'tag'=>'Intermediate', 'color'=>'#fbbf24'];
        $recs[] = ['icon'=>'🥊','title'=>'Boxing / Kickboxing',    'desc'=>'Burns 500+ kcal/hour and keeps things exciting.',                       'tag'=>'Intermediate', 'color'=>'#fbbf24'];
    } else {
        $recs[] = ['icon'=>'🏋️','title'=>'Progressive Overload',  'desc'=>'Increase weights by 5% each week to continuously build strength.',      'tag'=>'Advanced',     'color'=>'#a78bfa'];
        $recs[] = ['icon'=>'⚡','title'=>'CrossFit WOD',           'desc'=>'Daily varied functional workouts that push your limits.',               'tag'=>'Advanced',     'color'=>'#a78bfa'];
        $recs[] = ['icon'=>'⛰️','title'=>'Trail Running / Hiking', 'desc'=>'Builds endurance and mental toughness — nature included.',             'tag'=>'Advanced',     'color'=>'#a78bfa'];
    }

    // ── Goal-based extra recommendations ─────
    if ($target_weight !== null && $current_weight !== null) {
        if ($current_weight > $target_weight) {
            // Weight-loss focus
            $recs[] = ['icon'=>'🏃','title'=>'Daily Cardio Zone',  'desc'=>'Aim for 150 min of moderate cardio per week to create a calorie deficit.','tag'=>'Weight Loss',  'color'=>'#f472b6'];
            $recs[] = ['icon'=>'🥗','title'=>'Track Your Meals',   'desc'=>'Pair your workouts with a 300–500 kcal daily deficit for steady loss.',   'tag'=>'Weight Loss',  'color'=>'#f472b6'];
        } else {
            // Muscle gain / maintenance
            $recs[] = ['icon'=>'🏋️','title'=>'Compound Lifts',    'desc'=>'Squats, deadlifts, bench press — the foundation for muscle gain.',        'tag'=>'Muscle Gain',  'color'=>'#38bdf8'];
            $recs[] = ['icon'=>'🥩','title'=>'Protein Intake',     'desc'=>'Aim for 1.6–2.2g of protein per kg of bodyweight daily.',                 'tag'=>'Muscle Gain',  'color'=>'#38bdf8'];
        }
    } else {
        // No goal set
        $recs[] = ['icon'=>'⛰️','title'=>'Try Hiking',            'desc'=>'A full-body workout disguised as an adventure — 400–700 kcal/hour.',      'tag'=>'General',      'color'=>'#4ade80'];
    }

    return $recs;
}
