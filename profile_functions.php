<?php
/**
 * profile_functions.php
 * Person 5 — Profile & BMI Calculator
 * Fitness Tracking App — IBM 4202 Final Project
 *
 * FUNCTIONS LIST:
 * 1. getProfile()       — fetch user profile (username, email, age, height, weight)
 * 2. updateProfile()    — save age, height, weight to users table
 * 3. calcBMI()          — compute BMI from weight (kg) and height (cm)
 * 4. getBMIInfo()       — return label, color, tip, and gauge % for a BMI value
 */

// ─────────────────────────────────────────────
// 1. Fetch user profile row
// ─────────────────────────────────────────────
function getProfile(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("
        SELECT username, email, age, height, weight, created_at
        FROM users
        WHERE id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetch() ?: [];
}

// ─────────────────────────────────────────────
// 2. Update age, height, weight in users table
// ─────────────────────────────────────────────
function updateProfile(PDO $pdo, int $user_id, ?int $age, ?float $height, ?float $weight): bool {
    $stmt = $pdo->prepare("
        UPDATE users
        SET age = :age, height = :height, weight = :weight
        WHERE id = :user_id
    ");
    return $stmt->execute([
        ':age'     => $age,
        ':height'  => $height,
        ':weight'  => $weight,
        ':user_id' => $user_id,
    ]);
}

// ─────────────────────────────────────────────
// 3. Calculate BMI
//    weight in kg, height in cm → BMI value
// ─────────────────────────────────────────────
function calcBMI(float $weight_kg, float $height_cm): ?float {
    if ($height_cm <= 0 || $weight_kg <= 0) return null;
    $h = $height_cm / 100;
    return round($weight_kg / ($h * $h), 1);
}

// ─────────────────────────────────────────────
// 4. BMI info: label, colour, tip, gauge %
//    BMI scale: 0–40+ mapped to 0–100%
//    Visual zones: <18.5 | 18.5–24.9 | 25–29.9 | 30+
// ─────────────────────────────────────────────
function getBMIInfo(float $bmi): array {
    // Gauge: clamp BMI 10–40 → 0–100%
    $gauge_pct = (int) min(100, max(0, (($bmi - 10) / 30) * 100));

    if ($bmi < 18.5) {
        return [
            'label'     => 'Underweight',
            'color'     => '#38bdf8',
            'bg'        => 'rgba(56,189,248,0.12)',
            'tip'       => 'Consider a calorie surplus diet and add strength training to build muscle mass.',
            'gauge_pct' => $gauge_pct,
            'emoji'     => '🪶',
        ];
    }
    if ($bmi < 25.0) {
        return [
            'label'     => 'Normal',
            'color'     => '#4ade80',
            'bg'        => 'rgba(74,222,128,0.12)',
            'tip'       => 'Great shape! Maintain your balanced diet and regular exercise routine.',
            'gauge_pct' => $gauge_pct,
            'emoji'     => '✅',
        ];
    }
    if ($bmi < 30.0) {
        return [
            'label'     => 'Overweight',
            'color'     => '#fbbf24',
            'bg'        => 'rgba(251,191,36,0.12)',
            'tip'       => 'Focus on consistent cardio (3–5×/week) and a moderate calorie deficit.',
            'gauge_pct' => $gauge_pct,
            'emoji'     => '⚠️',
        ];
    }
    return [
        'label'     => 'Obese',
        'color'     => '#f87171',
        'bg'        => 'rgba(248,113,113,0.12)',
        'tip'       => 'Please consult a healthcare professional. Start with low-impact exercise like walking or swimming.',
        'gauge_pct' => $gauge_pct,
        'emoji'     => '🔴',
    ];
}
