<?php
/**
 * export_csv.php
 * FIX: Removed fake session fallback. Uses real session user_id.
 *      Updated config path to config/config.php
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

require_once 'config/config.php';

$user_id  = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch all workouts for this user
$stmt = $pdo->prepare("
    SELECT workout_name, duration, calories, date
    FROM workouts
    WHERE user_id = :user_id
    ORDER BY date DESC
");
$stmt->execute([':user_id' => $user_id]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers so browser downloads the file
$filename = 'fittrack_workouts_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, ['Workout Name', 'Duration (min)', 'Calories (kcal)', 'Date']);

foreach ($workouts as $w) {
    fputcsv($output, [
        $w['workout_name'],
        $w['duration'],
        $w['calories'],
        $w['date']
    ]);
}

fputcsv($output, []);
fputcsv($output, ['TOTAL', array_sum(array_column($workouts, 'duration')), array_sum(array_column($workouts, 'calories')), '']);
fputcsv($output, ['Exported by', $username, 'Date', date('Y-m-d H:i:s')]);

fclose($output);
exit();
