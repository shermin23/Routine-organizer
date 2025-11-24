<?php
session_start();
include 'config.php'; // contains $pdo

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if plan id is provided
if (!isset($_GET['id'])) {
    die("Error: No exercise plan selected.");
}

$plan_id = intval($_GET['id']);

// Fetch exercise plan data
$stmt = $pdo->prepare("SELECT * FROM exercise_plan WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) {
    die("Error: Exercise plan not found.");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $exercise_type = $_POST['exercise_type'];
    $duration = $_POST['duration'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $calories = $_POST['calories'];
    $note = $_POST['note'];

    $insert_sql = "INSERT INTO exercise (user_id, exercise_type, duration_minutes, calories_burned, date, time, note) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
    $insert_stmt = $pdo->prepare($insert_sql);
    $insert_stmt->execute([$user_id, $exercise_type, $duration, $calories, $date, $time, $note]);

    // Redirect back to exercise list after insertion
    header("Location: exercise_list.php?msg=Exercise added successfully");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Insert Exercise From Plan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        /* Background */
        body {
            background-color: #fff5f7; /* light pink */
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Container */
        .container {
            max-width: 600px;
            margin-top: 40px;
        }

        /* Form card */
        .form-card {
            background: #ffffff;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0px 6px 25px rgba(0, 0, 0, 0.1);
        }

        /* Heading */
        h2 {
            text-align: center;
            font-weight: 700;
            font-size: 28px;
            color: #e75480; /* main pink */
            margin-bottom: 25px;
        }

        /* Labels */
        .form-label {
            font-weight: 500;
            margin-bottom: 6px;
            color: #333;
        }

        /* Inputs */
        .form-control {
            border-radius: 10px;
            padding: 12px;
            font-size: 15px;
            border: 1px solid #ddd;
        }

        .form-control:focus {
            border-color: #e75480;
            box-shadow: 0 0 6px rgba(231, 84, 128, 0.4);
        }

        /* Buttons */
        .btn-success {
            background-color: #e75480;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-success:hover {
            background-color: #d64571;
        }

        .btn-secondary {
            border-radius: 10px;
            padding: 10px 20px;
            margin-left: 10px;
        }

        /* Textarea */
        textarea.form-control {
            resize: none;
        }
    </style>
</head>

<?php include("side_navbar.php"); ?>
<body>
<div class="container mt-4">
    <h2>Insert Exercise From Plan</h2>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Exercise Type</label>
            <input type="text" class="form-control" name="exercise_type" value="<?= htmlspecialchars($plan['exercise_type']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Duration (minutes)</label>
            <input type="number" class="form-control" name="duration" value="<?= htmlspecialchars($plan['duration_minutes']) ?>" min="1" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($plan['date']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Time</label>
            <input type="time" class="form-control" name="time" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Calories Burned</label>
            <input type="number" class="form-control" name="calories" step="0.01" min="0" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="note" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-success">Insert Exercise</button>
        <a href="exercise_list.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
