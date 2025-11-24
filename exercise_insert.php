<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$showSuccessModal = false;
$user_id = $_SESSION['user_id'];

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $exercise_type = $_POST['exercise_type'];
    $duration      = $_POST['duration'];
    $calories      = $_POST['calories'];
    $date          = $_POST['date'];
    $note          = $_POST['note'];
    $time          = $_POST['time'];

    try {
        $stmt = $pdo->prepare("INSERT INTO exercise 
            (exercise_type, duration_minutes, calories_burned, date, note, user_id, time) 
            VALUES (:exercise_type, :duration, :calories, :date, :note, :user_id, :time)");

        $stmt->execute([
            ':exercise_type' => $exercise_type,
            ':duration'      => $duration,
            ':calories'      => $calories,
            ':date'          => $date,
            ':note'          => $note,
            ':user_id'       => $user_id,
            ':time'          => $time
        ]);

        $showSuccessModal = true; // Flag to trigger modal
    } catch (PDOException $e) {
        echo "❌ Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    

    <style>
        .btn-green-back {
            background-color: #27ae60;
            color: #fff;
            border: none;
            transition: background 0.2s, color 0.2s;
        }
        .btn-green-back:hover, .btn-green-back:focus {
            background-color: #219150;
            color: #fff;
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
</head>


<?php include("side_navbar.php"); ?>
<body>


<div class="container mt-4">
    <div class="row mb-3">
        <div class="col-12 col-md-2">
            <a href="exercise_analytics.php" class="btn btn-green-back w-100">
                ← Back
            </a>
        </div>
    </div>

    <!-- Add margin-top to push the heading below the navbar -->
    <div class="page-header d-flex flex-column align-items-center" style="margin-top: 80px;">
        <h1 class="text-center">Exercise Tracker 🏃‍♂️</h1>
        <p class="text-center">Input your exercise.</p>
    </div>

    <div class="card shadow-sm p-4">
        <h2 class="mb-4">Add Exercise</h2>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Exercise Type</label>
                <input type="text" class="form-control" name="exercise_type" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Duration (in minutes)</label>
                <input type="number" class="form-control" name="duration" min="1" required>
            </div>
            <label for="time">Time:</label>
            <input type="time" id="time" name="time" class="form-control mb-3" required>
            <div class="mb-3">
                <label class="form-label">Calories Burned</label>
                <input type="number" class="form-control" name="calories" step="0.01" min="0" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Date</label>
                <input type="date" class="form-control" name="date" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes (optional)</label>
                <textarea class="form-control" name="note" rows="4"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Submit</button>
            <a href="exercise_analytics.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Success</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        ✅ New Exercise Inserted Successfully!
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($showSuccessModal): ?>
<script>
    var successModal = new bootstrap.Modal(document.getElementById('successModal'));
    successModal.show();
</script>
<?php endif; ?>

</body>
</html>
