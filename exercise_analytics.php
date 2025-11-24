<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php'; // contains $pdo

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ---- Fetch user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// ---- Fetch exercise records for the user
$sql = "SELECT * FROM exercise WHERE user_id = ? ORDER BY date DESC, time DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Analytics calculations
$total_exercises = count($exercises);
$latest_exercise = $exercises[0] ?? null;

// Group by exercise type
$type_counts = [];
foreach ($exercises as $ex) {
    $type = $ex['exercise_type'] ?? 'Unknown';
    $type_counts[$type] = ($type_counts[$type] ?? 0) + 1;
}

// ---- Weekly stats (past 7 days)
$start_date = date('Y-m-d', strtotime('-7 days'));
$weekly_sql = "SELECT COUNT(*) as total_exercises, SUM(calories_burned) as total_calories 
               FROM exercise 
               WHERE user_id = ? AND date >= ?";
$weekly_stmt = $pdo->prepare($weekly_sql);
$weekly_stmt->execute([$user_id, $start_date]);
$weekly_data = $weekly_stmt->fetch(PDO::FETCH_ASSOC);

$weekly_exercises = $weekly_data['total_exercises'] ?? 0;
$weekly_calories = $weekly_data['total_calories'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Exercise Tracker</title>
    <style>
        h1 {
            text-align: center;
            margin: 20px 0;
            padding: 10px;
            font-size: 2.5rem;
            font-weight: bold;
            color: #27ae60; /* Green color */
        }

        body {
            font-family: Arial, sans-serif;
            background: <?= $user_theme === 'dark' ? '#222' : '#f5f5f5' ?>;
            color: <?= $user_theme === 'dark' ? '#fff' : '#000' ?>;
            padding: 20px;
            margin: 0;
        }

        .card-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            width: 100%;
            padding: 20px;
            margin: 10px;
        }

        .card {
            display: flex;
            flex: 1 1 calc(33.333% - 20px);
            flex-direction: column;
            min-width: 250px;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            padding: 20px;
            margin: 10px;
            background-color: #f8f9fa;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .card-value {
            font-size: 3rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .card p {
            font-size: 1.2rem;
            margin: 5px 0;
        }

        .chart-container {
            width: 80%;
            max-width: 400px;
            margin: auto;
            height: 300px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: var(--text-light);
            font-size: 16px;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
</head>
<?php include("side_navbar.php"); ?>
<body>
    <!-- Add margin-top to push the heading below the navbar -->
    <div class="page-header" style="margin-top: 80px;">
        <h1>🏋️ Exercise Tracker</h1>
        <p>Track Your Exercise Activities</p>
    </div>

    <div class="card-container">
        <div class="card total-exercises">
            <h2>Total Exercises</h2>
            <div class="card-value"><?= $total_exercises ?></div>
            <p>In the last 7 days: <strong><?= $weekly_exercises ?></strong> exercises</p>
            <p>Total Calories Burned: <strong><?= $weekly_calories ?></strong></p>
        </div>

        <div class="card most-recent-exercise">
            <h2>Most Recent Exercise</h2>
            <?php if ($latest_exercise): ?>
                <p><strong>Type:</strong> <?= htmlspecialchars($latest_exercise['exercise_type']) ?></p>
                <p><strong>Calories Burned:</strong> <?= htmlspecialchars($latest_exercise['calories_burned']) ?></p>
                <p><strong>Date:</strong> <?= htmlspecialchars($latest_exercise['date']) ?></p>
                <p><strong>Time:</strong> <?= htmlspecialchars($latest_exercise['time']) ?></p>
            <?php else: ?>
                <p>No exercises found.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Exercise Type Distribution (Past 7 Days)</h2>
            <div class="chart-container">
            <canvas id="typeChart"></canvas>
            </div>
        </div>
        </div>

        <?php
        // Get exercise type counts for the past 7 days
        $weekly_type_sql = "SELECT exercise_type, COUNT(*) as count 
                FROM exercise 
                WHERE user_id = ? AND date >= ?
                GROUP BY exercise_type";
        $weekly_type_stmt = $pdo->prepare($weekly_type_sql);
        $weekly_type_stmt->execute([$user_id, $start_date]);
        $weekly_type_counts = [];
        while ($row = $weekly_type_stmt->fetch(PDO::FETCH_ASSOC)) {
        $type = $row['exercise_type'] ?? 'Unknown';
        $weekly_type_counts[$type] = (int)$row['count'];
        }
        ?>

        <script>
        const ctx = document.getElementById('typeChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
            labels: <?= json_encode(array_keys($weekly_type_counts)) ?>,
            datasets: [{
                label: 'Exercise Count',
                data: <?= json_encode(array_values($weekly_type_counts)) ?>,
                backgroundColor: [
                '#ff6384', '#36a2eb', '#ffce56', '#4bc0c0',
                '#9966ff', '#ff9f40', '#d4e157', '#81c784'
                ]
            }]
            },
            options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
            }
        });
        </script>
        <!-- ✅ New card for today's exercise plan -->
        <div class="card">
            <h2>Today's Exercise Plan</h2>
            <?php
            // Set timezone to Malaysia
            date_default_timezone_set('Asia/Kuala_Lumpur');
            $today = date('Y-m-d');
            // Handle cancel (delete) action
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_plan_id'])) {
            $del_sql = "DELETE FROM exercise_plan WHERE id = ? AND user_id = ?";
            $del_stmt = $pdo->prepare($del_sql);
            $del_stmt->execute([$_POST['cancel_plan_id'], $user_id]);
            // Refresh to update the list
            echo "<meta http-equiv='refresh' content='0'>";
            }

            $plan_sql = "SELECT id, exercise_type, duration_minutes FROM exercise_plan WHERE user_id = ? AND date = ?";
            $plan_stmt = $pdo->prepare($plan_sql);
            $plan_stmt->execute([$user_id, $today]);
            $plans = $plan_stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($plans && count($plans) > 0): ?>
            <ul style="list-style:none; padding:0;">
            <?php foreach ($plans as $plan): ?>
            <li>
            <strong><?= htmlspecialchars($plan['exercise_type']) ?></strong>
            - <?= htmlspecialchars($plan['duration_minutes']) ?> min
            <form method="post" style="display:inline;">
            <input type="hidden" name="cancel_plan_id" value="<?= $plan['id'] ?>">
            <a href="exercise_plan_insert.php?id=<?= $plan['id'] ?>" style="margin-left:10px; background:#36a2eb; color:white; border:none; border-radius:5px; padding:5px 12px; cursor:pointer;">Done</a>
            <button type="submit" style="margin-left:10px; background:#e74c3c; color:white; border:none; border-radius:5px; padding:5px 12px; cursor:pointer;">
                Cancel
            </button>
            </form>
            </li>
            <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p>No exercise plan for today.</p>
            <?php endif; ?>
            <a href="exercise_plan.php"
               style="display:inline-block; padding:10px 20px; margin-top:15px;
              background:#27ae60; color:white; font-weight:bold;
              border-radius:8px; text-decoration:none;">
            ➕ Add Plan
            </a>
        </div>

    <!-- ✅ New card for adding exercise -->
    <div class="card">
        <h2>Add New Exercise</h2>
        <p>Click below to log a new exercise</p>
        <a href="exercise_insert.php" 
           style="display:inline-block; padding:10px 20px; margin-top:15px; 
                  background:#36a2eb; color:white; font-weight:bold; 
                  border-radius:8px; text-decoration:none;">
           ➕ Add Exercise
        </a>
    </div>

    <div class="card" onclick="window.location.href='exercise_list.php'" style="cursor:pointer;">
        <h2>View All Exercises</h2>
        <p>Click to see your full exercise history</p>
        <span style="font-size:2rem;">📋</span>
    </div>
</body>
</html>
