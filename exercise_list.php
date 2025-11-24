<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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

// --- Search filter logic ---
$where = "user_id = ?";
$params = [$user_id];

if (!empty($_GET['exercise_type'])) {
    $where .= " AND exercise_type LIKE ?";
    $params[] = '%' . $_GET['exercise_type'] . '%';
}
if (!empty($_GET['date'])) {
    $where .= " AND date = ?";
    $params[] = $_GET['date'];
}
if (!empty($_GET['cal_min'])) {
    $where .= " AND calories_burned >= ?";
    $params[] = $_GET['cal_min'];
}
if (!empty($_GET['cal_max'])) {
    $where .= " AND calories_burned <= ?";
    $params[] = $_GET['cal_max'];
}
if (!empty($_GET['time_min'])) {
    $where .= " AND duration_minutes >= ?";
    $params[] = $_GET['time_min'];
}
if (!empty($_GET['time_max'])) {
    $where .= " AND duration_minutes <= ?";
    $params[] = $_GET['time_max'];
}

$sql = "SELECT * FROM exercise WHERE $where ORDER BY date DESC, time DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exercise History</title>
    
    <style>
    body {
        background-color: #ffecec; /* light pink */
        font-family: 'Arial', sans-serif;
    }

    .container {
        max-width: 900px;
        margin: auto;
    }

    .page-header h1 {
        font-size: 2rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 2rem;
        color: #ff6f91; /* pinkish heading */
    }

    /* Search Form */
    form input, form button, form a {
        border-radius: 10px !important;
    }
    form .btn-success {
        background-color: #28a745;
        border: none;
    }
    form .btn-secondary {
        background-color: #6c757d;
        border: none;
    }

    /* Date Header */
    .date-header {
        font-weight: 600;
        font-size: 1.1rem;
        margin-top: 25px;
        margin-bottom: 10px;
        color: #333;
    }

    /* Exercise Entry Card */
    .exercise-entry {
        background: #fff;
        border-radius: 15px;
        padding: 15px 20px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0px 2px 6px rgba(0,0,0,0.1);
        transition: transform 0.2s ease-in-out;
    }
    .exercise-entry:hover {
        transform: translateY(-3px);
    }

    .exercise-info {
        display: flex;
        align-items: center;
    }
    .exercise-icon {
        font-size: 1.8rem;
        margin-right: 12px;
    }

    .fw-bold {
        font-size: 1.1rem;
        text-transform: capitalize;
        color: #444;
    }
    .text-muted-small {
        font-size: 0.9rem;
        color: #777;
    }

    /* Buttons */
    .btn-warning {
        background-color: #ffb347;
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 8px;
        padding: 5px 12px;
    }
    .btn-warning:hover {
        background-color: #ffa500;
    }

    .btn-danger {
        background-color: #ff6b6b;
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 8px;
        padding: 5px 12px;
    }
    .btn-danger:hover {
        background-color: #ff4c4c;
    }

    /* No records found */
    p.text-center {
        margin-top: 30px;
        font-size: 1.1rem;
        color: #555;
    }
/* Container for the search form */
.search-form {
  background: #f8f9fa; /* light gray background */
  padding: 15px 20px;
  border-radius: 10px;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
}

/* Form inputs */
.search-form .form-control {
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 8px 12px;
  font-size: 14px;
}

/* Input focus effect */
.search-form .form-control:focus {
  border-color: #0d6efd;
  box-shadow: 0 0 4px rgba(13, 110, 253, 0.3);
}

/* Labels */
.search-form .form-label {
  font-weight: 500;
  font-size: 13px;
  color: #444;
  margin-bottom: 5px;
}

/* Buttons */
.search-form .btn {
  border-radius: 8px;
  padding: 8px 18px;
  font-size: 14px;
}

/* Remove underline from Clear button */
.search-form .btn-secondary {
  text-decoration: none;
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .search-form .row > div {
    margin-bottom: 10px;
  }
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
        <h1 class="text-center">Your Exercise History</h1>
    </div>

    `<!-- Search Container -->
<form method="GET" action="exercise_list.php" class="search-form">
  <div class="row g-2 align-items-end">

    <!-- Exercise Type -->
    <div class="col-md-2">
      <label class="form-label">Exercise Type</label>
      <input type="text" name="exercise_type" class="form-control" placeholder="Type">
    </div>

    <!-- Date -->
    <div class="col-md-2">
      <label class="form-label">Date</label>
      <input type="date" name="date" class="form-control">
    </div>

    <!-- Min Calories -->
    <div class="col-md-2">
      <label class="form-label">Min Calories</label>
      <input type="number" name="min_calories" class="form-control" placeholder="Min">
    </div>

    <!-- Max Calories -->
    <div class="col-md-2">
      <label class="form-label">Max Calories</label>
      <input type="number" name="max_calories" class="form-control" placeholder="Max">
    </div>

    <!-- Min Duration -->
    <div class="col-md-2">
      <label class="form-label">Min Duration (min)</label>
      <input type="number" name="min_duration" class="form-control" placeholder="Min">
    </div>

    <!-- Max Duration -->
    <div class="col-md-2">
      <label class="form-label">Max Duration (min)</label>
      <input type="number" name="max_duration" class="form-control" placeholder="Max">
    </div>

    <!-- Buttons -->
    <div class="col-md-12 mt-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="exercise_list.php" class="btn btn-secondary">Clear</a>
    </div>

  </div>
</form>





    <?php
    $lastDate = "";

    foreach ($exercises as $row) {
        $dateObj = new DateTime($row['date']);
        $dateStr = $dateObj->format('D, M d');
        $timeStr = date("H:i", strtotime($row['time']));
        $duration = $row['duration_minutes'];
        $exercise = htmlspecialchars($row['exercise_type']);
        $calories = htmlspecialchars($row['calories_burned']);
        $note = htmlspecialchars($row['note']);
        $id = $row['id'];

        if ($dateStr !== $lastDate) {
            echo "<div class='date-header'>$dateStr</div>";
            $lastDate = $dateStr;
        }

        echo "<div class='exercise-entry'>";
        echo "  <div class='exercise-info'>";
        echo "      <div class='exercise-icon'>🏋️</div>";
        echo "      <div>";
        echo "          <div class='fw-bold'>$exercise</div>";
        echo "          <div class='text-muted-small'>⏱️ {$duration} min &nbsp;&nbsp;🔥 $calories kcal</div>";
        echo "          <div class='text-muted-small'>📝 $note</div>";
        echo "      </div>";
        echo "  </div>";
        echo "  <div class='text-end'>";
        echo "      <span class='text-muted-small me-3'>$timeStr</span>";
        echo "      <a href='exercise_update.php?id=$id' class='btn btn-sm btn-warning me-2'>Edit</a>";
        echo "      <a href='exercise_delete.php?id=$id' class='btn btn-sm btn-danger' onclick=\"return confirm('Delete this record?');\">Delete</a>";
        echo "  </div>";
        echo "</div>";
    }

    if (empty($exercises)) {
        echo "<p class='text-center'>No exercise records found.</p>";
    }
    ?>
</div>
</body>
</html>

