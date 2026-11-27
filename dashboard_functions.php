<?php
/**
 * dashboard_functions.php
 * Person 2 — All logic functions for the Dashboard page
 * Fitness Tracking App — IBM 4202 Final Project
 * 
 * FUNCTIONS LIST:
 * 1.  getTotalCalories()      — total kcal burned all time
 * 2.  getTotalWorkouts()      — total sessions all time
 * 3.  getWeeklySummary()      — this week totals + per day breakdown
 * 4.  getWeeklyChartData()    — last 7 days for Chart.js
 * 5.  getRecentWorkouts()     — last 5 workouts
 * 6.  getWorkoutStreak()      — consecutive days worked out ⭐ NEW
 * 7.  getBestWeek()           — most active week ever ⭐ NEW
 * 8.  getCalorieGoal()        — get user's saved daily calorie goal ⭐ NEW
 * 9.  saveCalorieGoal()       — save/update daily calorie goal ⭐ NEW
 * 10. getTodayCalories()      — calories burned today ⭐ NEW
 * 11. getGreeting()           — morning/afternoon/evening
 * 12. getWorkoutEmoji()       — emoji based on workout name
 */

// ─────────────────────────────────────────────
// 1. Total calories burned (all time)
// ─────────────────────────────────────────────
function getTotalCalories(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(calories), 0) AS total
        FROM workouts
        WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetch()['total'];
}

// ─────────────────────────────────────────────
// 2. Total workouts done (all time)
// ─────────────────────────────────────────────
function getTotalWorkouts(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total
        FROM workouts
        WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetch()['total'];
}

// ─────────────────────────────────────────────
// 3. Weekly summary (this week totals + per day)
// ─────────────────────────────────────────────
function getWeeklySummary(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS count,
            COALESCE(SUM(calories), 0) AS calories
        FROM workouts
        WHERE user_id = :user_id
          AND date >= DATE(NOW() - INTERVAL WEEKDAY(NOW()) DAY)
    ");
    $stmt->execute([':user_id' => $user_id]);
    $totals = $stmt->fetch();

    $stmt2 = $pdo->prepare("
        SELECT 
            DAYNAME(date) AS day_name,
            COUNT(*) AS count,
            COALESCE(SUM(calories), 0) AS calories
        FROM workouts
        WHERE user_id = :user_id
          AND date >= DATE(NOW() - INTERVAL WEEKDAY(NOW()) DAY)
        GROUP BY DATE(date), DAYNAME(date)
        ORDER BY DATE(date) ASC
    ");
    $stmt2->execute([':user_id' => $user_id]);

    return [
        'count'    => (int) $totals['count'],
        'calories' => (int) $totals['calories'],
        'days'     => $stmt2->fetchAll()
    ];
}

// ─────────────────────────────────────────────
// 4. Weekly chart data — last 7 days
// ─────────────────────────────────────────────
function getWeeklyChartData(PDO $pdo, int $user_id): array {
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $days[$date] = [
            'day'      => date('D', strtotime("-$i days")),
            'count'    => 0,
            'calories' => 0
        ];
    }

    $stmt = $pdo->prepare("
        SELECT 
            DATE(date) AS day_date,
            COUNT(*) AS count,
            COALESCE(SUM(calories), 0) AS calories
        FROM workouts
        WHERE user_id = :user_id
          AND date >= DATE(NOW() - INTERVAL 6 DAY)
        GROUP BY DATE(date)
    ");
    $stmt->execute([':user_id' => $user_id]);

    foreach ($stmt->fetchAll() as $row) {
        if (isset($days[$row['day_date']])) {
            $days[$row['day_date']]['count']    = (int) $row['count'];
            $days[$row['day_date']]['calories'] = (int) $row['calories'];
        }
    }

    return array_values($days);
}

// ─────────────────────────────────────────────
// 5. Recent workouts (last 5)
// ─────────────────────────────────────────────
function getRecentWorkouts(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT workout_name, duration, calories, date
        FROM workouts
        WHERE user_id = :user_id
        ORDER BY date DESC, id DESC
        LIMIT 5
    ");
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll();
}

// ─────────────────────────────────────────────
// 6. ⭐ NEW — Workout streak (consecutive days)
//    Counts how many days IN A ROW the user
//    has logged at least 1 workout up to today
// ─────────────────────────────────────────────
function getWorkoutStreak(PDO $pdo, int $user_id): int {
    // Get all distinct workout dates, newest first
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE(date) AS workout_date
        FROM workouts
        WHERE user_id = :user_id
        ORDER BY workout_date DESC
    ");
    $stmt->execute([':user_id' => $user_id]);
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($dates)) return 0;

    $streak   = 0;
    $checking = date('Y-m-d'); // start from today

    foreach ($dates as $date) {
        if ($date === $checking) {
            $streak++;
            // Move checking date back one day
            $checking = date('Y-m-d', strtotime($checking . ' -1 day'));
        } elseif ($date === date('Y-m-d', strtotime($checking . ' -1 day'))) {
            // Allow: if today has no workout yet, streak can start yesterday
            if ($streak === 0) {
                $checking = $date;
                $streak++;
                $checking = date('Y-m-d', strtotime($checking . ' -1 day'));
            } else {
                break;
            }
        } else {
            break; // Gap found — streak ends
        }
    }

    return $streak;
}

// ─────────────────────────────────────────────
// 7. ⭐ NEW — Best week (most workouts in a week)
//    Returns the week start date, workout count,
//    and total calories for the best week
// ─────────────────────────────────────────────
function getBestWeek(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT 
            DATE(date - INTERVAL WEEKDAY(date) DAY) AS week_start,
            COUNT(*) AS count,
            COALESCE(SUM(calories), 0) AS calories,
            COALESCE(SUM(duration), 0) AS duration
        FROM workouts
        WHERE user_id = :user_id
        GROUP BY week_start
        ORDER BY count DESC, calories DESC
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['week_start' => null, 'count' => 0, 'calories' => 0, 'duration' => 0, 'label' => '—'];
    }

    $start = strtotime($row['week_start']);
    $end   = strtotime($row['week_start'] . ' +6 days');

    return [
        'week_start' => $row['week_start'],
        'count'      => (int) $row['count'],
        'calories'   => (int) $row['calories'],
        'duration'   => (int) $row['duration'],
        'label'      => date('M j', $start) . ' – ' . date('M j', $end)
    ];
}

// ─────────────────────────────────────────────
// 8. ⭐ NEW — Get saved calorie goal for user
//    Returns the daily calorie burn goal (kcal)
// ─────────────────────────────────────────────
function getCalorieGoal(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT daily_calorie_goal
        FROM calorie_goals
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $row = $stmt->fetch();
    return $row ? (int) $row['daily_calorie_goal'] : 500; // default 500 kcal
}

// ─────────────────────────────────────────────
// 9. ⭐ NEW — Save / update calorie goal
// ─────────────────────────────────────────────
function saveCalorieGoal(PDO $pdo, int $user_id, int $goal): bool {
    // Use INSERT ... ON DUPLICATE KEY UPDATE so it works for new and existing users
    $stmt = $pdo->prepare("
        INSERT INTO calorie_goals (user_id, daily_calorie_goal)
        VALUES (:user_id, :goal)
        ON DUPLICATE KEY UPDATE daily_calorie_goal = :goal2
    ");
    return $stmt->execute([
        ':user_id' => $user_id,
        ':goal'    => $goal,
        ':goal2'   => $goal
    ]);
}

// ─────────────────────────────────────────────
// 10. ⭐ NEW — Today's total calories burned
// ─────────────────────────────────────────────
function getTodayCalories(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(calories), 0) AS total
        FROM workouts
        WHERE user_id = :user_id
          AND DATE(date) = CURDATE()
    ");
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetch()['total'];
}

// ─────────────────────────────────────────────
// 11. Helper — greeting based on time of day
// ─────────────────────────────────────────────
function getGreeting(): string {
    $hour = (int) date('G');
    if ($hour < 12) return 'morning';
    if ($hour < 17) return 'afternoon';
    return 'evening';
}

// ─────────────────────────────────────────────
// 12. Helper — emoji icon based on workout name
// ─────────────────────────────────────────────
function getWorkoutEmoji(string $name): string {
    $name = strtolower($name);
    if (str_contains($name, 'run') || str_contains($name, 'jog'))   return '🏃';
    if (str_contains($name, 'swim'))                                  return '🏊';
    if (str_contains($name, 'cycl') || str_contains($name, 'bike'))  return '🚴';
    if (str_contains($name, 'yoga'))                                  return '🧘';
    if (str_contains($name, 'gym') || str_contains($name, 'weight')) return '🏋️';
    if (str_contains($name, 'walk'))                                  return '🚶';
    if (str_contains($name, 'hik'))                                   return '⛰️';
    if (str_contains($name, 'box'))                                   return '🥊';
    return '💪';
}
