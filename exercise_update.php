<?php
session_start();
require('database.php');

$user_id = $_SESSION['user_id'];

// Get ID from query string
if (!isset($_GET['id'])) {
    header("Location: exercise_list.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch record
$query = "SELECT * FROM exercise WHERE id = '$id' AND user_id = '$user_id'";
$result = mysqli_query($con, $query);
$exercise = mysqli_fetch_assoc($result);

if (!$exercise) {
    echo "Record not found or access denied.";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exercise_type = $_POST['exercise_type'];
    $duration = $_POST['duration'];
    $time = $_POST['time'];
    $calories = $_POST['calories'];
    $date = $_POST['date'];
    $note = $_POST['note'];

    $update_query = "UPDATE exercise SET 
        exercise_type = '$exercise_type',
        duration_minutes = '$duration',
        calories_burned = '$calories',
        date = '$date',
        time = '$time',
        note = '$note'
        WHERE id = '$id' AND user_id = '$user_id'";

    mysqli_query($con, $update_query) or die(mysqli_error($con));

    header("Location: exercise_list.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    
    <meta charset="UTF-8">
    
    <title>Edit Exercise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<?php include("side_navbar.php"); ?>
<body>

<div class="container mt-4">
    <h1 class="text-center">Edit Exercise</h1>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Exercise Type</label>
            <input type="text" class="form-control" name="exercise_type" value="<?= htmlspecialchars($exercise['exercise_type']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Duration (minutes)</label>
            <input type="number" class="form-control" name="duration" value="<?= htmlspecialchars($exercise['duration_minutes']) ?>" min="1" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Time</label>
            <input type="time" class="form-control" name="time" value="<?= htmlspecialchars($exercise['time']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Calories Burned</label>
            <input type="number" class="form-control" name="calories" value="<?= htmlspecialchars($exercise['calories_burned']) ?>" step="0.01" min="0" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($exercise['date']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="note" rows="3"><?= htmlspecialchars($exercise['note']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-success">Save Changes</button>
        <a href="exercise_list.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
