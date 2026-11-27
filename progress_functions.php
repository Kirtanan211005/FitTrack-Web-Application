<?php
/**
 * progress_functions.php
 * Person 4 — All logic functions for Progress & Goal System
 * Fitness Tracking App — IBM 4202 Final Project
 *
 * FUNCTIONS LIST:
 * 1.  saveWeightEntry()        — insert a new weight log
 * 2.  getWeightHistory()       — all weight entries for chart + table
 * 3.  getLatestWeight()        — most recent logged weight
 * 4.  saveGoal()               — insert/update target weight goal
 * 5.  getGoal()                — fetch current goal for user
 * 6.  getProgressPercent()     — % progress from start weight to target
 * 7.  getStartWeight()         — first-ever logged weight
 * 8.  getWeightChange()        — total change since first entry
 * 9.  deleteWeightEntry()      — delete a single weight log by id
 * 10. getBMI()                 — calculate BMI given weight (kg) & height (cm)
 * 11. getBMICategory()         — label: Underweight / Normal / Overweight / Obese
 */
 
// ─────────────────────────────────────────────
// 1. Save a new weight entry
// ─────────────────────────────────────────────
function saveWeightEntry(PDO $pdo, int $user_id, float $weight, string $date): bool {
    $stmt = $pdo->prepare("
        INSERT INTO progress (user_id, weight, date)
        VALUES (:user_id, :weight, :date)
    ");
    return $stmt->execute([
        ':user_id' => $user_id,
        ':weight'  => $weight,
        ':date'    => $date,
    ]);
}
 
// ─────────────────────────────────────────────
// 2. Fetch all weight entries (newest first)
// ─────────────────────────────────────────────
function getWeightHistory(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT id, weight, date
        FROM progress
        WHERE user_id = :user_id
        ORDER BY date DESC, id DESC
    ");
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
 
// ─────────────────────────────────────────────
// 3. Most recent logged weight
// ─────────────────────────────────────────────
function getLatestWeight(PDO $pdo, int $user_id): ?float {
    $stmt = $pdo->prepare("
        SELECT weight
        FROM progress
        WHERE user_id = :user_id
        ORDER BY date DESC, id DESC
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $row = $stmt->fetch();
    return $row ? (float) $row['weight'] : null;
}
 
// ─────────────────────────────────────────────
// 4. Save / update goal for user
// ─────────────────────────────────────────────
function saveGoal(PDO $pdo, int $user_id, float $target_weight): bool {
    $stmt = $pdo->prepare("
        INSERT INTO goals (user_id, target_weight)
        VALUES (:user_id, :target_weight)
        ON DUPLICATE KEY UPDATE target_weight = :target_weight2
    ");
    return $stmt->execute([
        ':user_id'        => $user_id,
        ':target_weight'  => $target_weight,
        ':target_weight2' => $target_weight,
    ]);
}
 
// ─────────────────────────────────────────────
// 5. Fetch goal for user
// ─────────────────────────────────────────────
function getGoal(PDO $pdo, int $user_id): ?float {
    $stmt = $pdo->prepare("
        SELECT target_weight
        FROM goals
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $row = $stmt->fetch();
    return $row ? (float) $row['target_weight'] : null;
}
 
// ─────────────────────────────────────────────
// 6. Progress percentage toward goal
//    Formula: (start - current) / (start - target) × 100
//    Clamped to 0–100. Returns null if no goal or no data.
// ─────────────────────────────────────────────
function getProgressPercent(PDO $pdo, int $user_id): ?float {
    $start   = getStartWeight($pdo, $user_id);
    $current = getLatestWeight($pdo, $user_id);
    $target  = getGoal($pdo, $user_id);
 
    if ($start === null || $current === null || $target === null) return null;
    if ($start == $target) return 100.0; // already at goal from the start
 
    $percent = (($start - $current) / ($start - $target)) * 100;
    return max(0.0, min(100.0, round($percent, 1)));
}
 
// ─────────────────────────────────────────────
// 7. First-ever logged weight (starting point)
// ─────────────────────────────────────────────
function getStartWeight(PDO $pdo, int $user_id): ?float {
    $stmt = $pdo->prepare("
        SELECT weight
        FROM progress
        WHERE user_id = :user_id
        ORDER BY date ASC, id ASC
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $row = $stmt->fetch();
    return $row ? (float) $row['weight'] : null;
}
 
// ─────────────────────────────────────────────
// 8. Total weight change since first entry
//    Negative = lost weight, Positive = gained
// ─────────────────────────────────────────────
function getWeightChange(PDO $pdo, int $user_id): ?float {
    $start   = getStartWeight($pdo, $user_id);
    $current = getLatestWeight($pdo, $user_id);
    if ($start === null || $current === null) return null;
    return round($current - $start, 1);
}
 
// ─────────────────────────────────────────────
// 9. Delete a single weight entry
// ─────────────────────────────────────────────
function deleteWeightEntry(PDO $pdo, int $user_id, int $entry_id): bool {
    // user_id check prevents deleting other users' data
    $stmt = $pdo->prepare("
        DELETE FROM progress
        WHERE id = :id AND user_id = :user_id
    ");
    return $stmt->execute([
        ':id'      => $entry_id,
        ':user_id' => $user_id,
    ]);
}
 
// ─────────────────────────────────────────────
// 10. Calculate BMI
//     weight in kg, height in cm
// ─────────────────────────────────────────────
function getBMI(float $weight_kg, float $height_cm): ?float {
    if ($height_cm <= 0 || $weight_kg <= 0) return null;
    $height_m = $height_cm / 100;
    return round($weight_kg / ($height_m * $height_m), 1);
}
 
// ─────────────────────────────────────────────
// 11. BMI category label
// ─────────────────────────────────────────────
function getBMICategory(float $bmi): string {
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25.0) return 'Normal';
    if ($bmi < 30.0) return 'Overweight';
    return 'Obese';
}