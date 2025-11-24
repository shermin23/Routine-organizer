<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$showSuccessModal = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $exercise_type = $_POST['exercise_type'];
    $duration      = $_POST['duration'];
    $date          = $_POST['date'];

    try {
        $stmt = $pdo->prepare("INSERT INTO exercise_plan 
            (user_id, exercise_type, duration_minutes, date) 
            VALUES (:user_id, :exercise_type, :duration, :date)");

        $stmt->execute([
            ':user_id'       => $user_id,
            ':exercise_type' => $exercise_type,
            ':duration'      => $duration,
            ':date'          => $date
        ]);

        $showSuccessModal = true;
    } catch (PDOException $e) {
        echo "❌ Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Exercise Plan</title>
    <style>
        .form-container {
            max-width: 400px;
            margin: 80px auto 0 auto;
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        label { display: block; margin-top: 1rem; }
        input[type="text"], input[type="number"], input[type="date"] {
            width: 100%; padding: 0.5rem; margin-top: 0.5rem;
            border-radius: 5px; border: 1px solid #ccc;
        }
        button { margin-top: 1.5rem; padding: 0.5rem 1.5rem; }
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
</head>

<?php include("side_navbar.php"); ?>
<body>
    <div class="form-container">
        <div class="page-header d-flex flex-column align-items-center" style="margin-top: 50px;">
            <h1 class="text-center">Add Exercise Plan</h1>
        </div>
        <form method="POST" action="">
            <label for="exercise_type">Exercise Type</label>
            <input type="text" id="exercise_type" name="exercise_type" required>

            <label for="duration">Duration (minutes)</label>
            <input type="number" id="duration" name="duration" min="1" required>

            <label for="date">Date</label>
            <input type="date" id="date" name="date" required>

            <button type="submit">Submit</button>
        </form>
        <?php if ($showSuccessModal): ?>
            <p style="color:green; margin-top:1rem;">✅ Exercise plan added successfully!</p>
        <?php endif; ?>
    </div>