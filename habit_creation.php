<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';
$user_id = $_SESSION['user_id'];
$isEdit = false;
$habitData = null;

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

$habitIcons = [
    "health" => "🏃",
    "study" => "📚",
    "finance" => "💰",
    "social" => "🤝",
    "personal" => "🌱"
];

// Check if we're editing an existing habit
$habit_id = $_GET['habit_id'] ?? null;
if ($habit_id) {
    $isEdit = true;
    
    // Fetch existing habit data
    $fetch_sql = "SELECT * FROM habits WHERE habit_id = ? AND user_id = ?";
    $fetch_stmt = $pdo->prepare($fetch_sql);
    $fetch_stmt->execute([$habit_id, $user_id]);
    $habitData = $fetch_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$habitData) {
        $error = "Habit not found or access denied.";
        $isEdit = false;
        $habit_id = null;
    }
}

// Handle form submission
if ($_POST) {
    $habit_title = trim($_POST['habit_title'] ?? '');
    $habit_desc  = trim($_POST['habit_desc'] ?? '');
    $start_date  = $_POST['start_date'] ?? date('Y-m-d');
    $end_date    = $_POST['end_date'] ?? null;
    $habit_type  = $_POST['habit_type'] ?? ''; 
    $habit_time  = $_POST['habit_time'] ?? ''; 
    $habit_category = $_POST['habit_category'] ?? '';

    // Validation
    if (empty($habit_title)) {
        $error = "Habit title is required.";
    } elseif (empty($habit_desc)) {
        $error = "Habit description is required.";
    } elseif (empty($habit_category)) {
        $error = "Please select a habit category.";
    } elseif (empty($habit_type)) {
        $error = "Please select a habit type.";
    } elseif (empty($habit_time)) {
        $error = "Please select a habit time.";
    } elseif (empty($end_date)) {
        $error = "Please select an end date from the calendar.";
    } elseif ($end_date < $start_date) {
        $error = "End date must be on or after the start date.";
    } else {
        try {
            // Begin transaction
            $pdo->beginTransaction();
            
            if($isEdit && $habit_id){
                // Update habits table
                $update_sql = "UPDATE habits 
                            SET title = ?, description = ?, start_date = ?, end_date = ?, 
                                type = ?, time_of_day = ?, category = ?, updated_at = NOW() 
                            WHERE habit_id = ? AND user_id = ?";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->execute([
                    $habit_title, 
                    $habit_desc, 
                    $start_date, 
                    $end_date, 
                    $habit_type, 
                    $habit_time,
                    $habit_category,
                    $habit_id,
                    $user_id
                ]);

                if ($update_stmt->rowCount() === 0) {
                    throw new Exception('Failed to update habit');
                }

                // Refresh tracking records
                $delete_tracking_sql = "DELETE FROM habit_tracking WHERE habit_id = ?";
                $pdo->prepare($delete_tracking_sql)->execute([$habit_id]);

                $track_sql = "INSERT INTO habit_tracking (habit_id, track_date, status) VALUES (?, ?, 'pending')";
                $track_stmt = $pdo->prepare($track_sql);

                $start = new DateTime($start_date);
                $end = new DateTime($end_date);

                $current_date = clone $start;
                while ($current_date <= $end) {
                    $track_stmt->execute([$habit_id, $current_date->format('Y-m-d')]);
                    $current_date->add(new DateInterval('P1D'));
                }

                $success = "Habit updated successfully! 🎉 Tracking refreshed.";

                // Fetch updated data again
                $fetch_sql = "SELECT * FROM habits WHERE habit_id = ? AND user_id = ?";
                $fetch_stmt = $pdo->prepare($fetch_sql);
                $fetch_stmt->execute([$habit_id, $user_id]);
                $habitData = $fetch_stmt->fetch(PDO::FETCH_ASSOC);
            } else{
                // Insert into habits table
                $sql = "INSERT INTO habits 
                        (user_id, title, description, start_date, end_date, type, time_of_day, category, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
                $stmt = $pdo->prepare($sql);

                if ($stmt->execute([
                    $user_id, 
                    $habit_title, 
                    $habit_desc, 
                    $start_date, 
                    $end_date, 
                    $habit_type, 
                    $habit_time,
                    $habit_category
                ])) {
                        $habit_id = $pdo->lastInsertId();

                        // Calculate total days
                        $start = new DateTime($start_date);
                        $end = new DateTime($end_date);
                        $total_days = $end->diff($start)->days + 1;

                        // Create habit tracking entries for each day
                        $current_date = new DateTime($start_date);
                        $end_date_obj = new DateTime($end_date);
                        
                        $track_sql = "INSERT INTO habit_tracking (habit_id, track_date, status) VALUES (?, ?, 'pending')";
                        $track_stmt = $pdo->prepare($track_sql);
                        
                        while ($current_date <= $end_date_obj) {
                            $track_stmt->execute([$habit_id, $current_date->format('Y-m-d')]);
                            $current_date->add(new DateInterval('P1D'));
                        }

                        
                        $success = "Habit created successfully! 🎉 Your $total_days-day challenge starts today!";
                    }

                    // Clear form fields only on successful creation
                    if (!$isEdit) {
                        $_POST = array();
                    }
                }

                // Commit transaction
                $pdo->commit();
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Set form values (for prefilling)
$formData = [
    'habit_title' => $habitData['title'] ?? ($_POST['habit_title'] ?? ''),
    'habit_desc' => $habitData['description'] ?? ($_POST['habit_desc'] ?? ''),
    'habit_category' => $habitData['category'] ?? ($_POST['habit_category'] ?? ''),
    'habit_type' => $habitData['type'] ?? ($_POST['habit_type'] ?? ''),
    'habit_time' => $habitData['time_of_day'] ?? ($_POST['habit_time'] ?? ''),
    'start_date' => $habitData['start_date'] ?? ($_POST['start_date'] ?? date('Y-m-d')),
    'end_date' => $habitData['end_date'] ?? ($_POST['end_date'] ?? '')
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Edit Habit' : 'Create Habit'; ?> - Student Routine Organizer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* All your existing CSS styles here */
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #6366f1;
            --accent-color: #10b981;
            --text-light: #6b7280;
            --text-dark: #111827;
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --border-radius: 12px;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 10px 25px -3px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --sidebar-width-collapsed: 80px;
            --sidebar-width-expanded: 250px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-dark);
            line-height: 1.6;
            transition: var(--transition);
            min-height: 100vh;
            padding-top: 80px;
        }

        .main-container {
            margin-left: var(--sidebar-width-collapsed);
            padding: 2rem;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            min-height: calc(100vh - 70px);
            max-width: 1400px;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            align-items: center;
        }

        .content-area {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .content-area:hover {
            box-shadow: var(--shadow-hover);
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

        .edit-mode-indicator {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .habit-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .habit-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
            gap: 0.75rem;
        }

        .habit-option input[type="radio"] {
            display: none;
        }

        .habit-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1rem;
            font-size: 12px;
            border-radius: var(--border-radius);
            background: #F8F9FA;
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
            text-align: center;
        }

        .habit-label:hover {
            transform: translateY(-3px);
            border-color: var(--primary-color);
            box-shadow: var(--shadow);
        }

        .habit-option input[type="radio"]:checked + .habit-label {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-hover);
        }

        .habit-emoji {
            font-size: 1.8rem;
            margin-bottom: 0.25rem;
        }
        
        .habit-group {
            flex: 1;
        }

        #habit-create:checked + .habit-label {
            background: none;
            color: black;
            border: 2px solid var(--accent-color); 
            font-weight: 600;
        }

        #habit-destroy:checked + .habit-label {
            background: none;
            color: #dc3545;
            border: 2px solid #dc3545;
            font-weight: 600;
        }

        .habit-layout {
            display: flex;
            gap: 2rem;
            align-items: flex-start;
        }

        .habit-info {
            flex: 1;
        }

        .habit-info input,
        .habit-info textarea {
            width: 100%;
            padding: 1rem;
            margin-bottom: 1.2rem;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s ease,box-shadow 0.3s ease;
        }

        .habit-info input:focus,
        .habit-info textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.15);
        }

        .habit-info textarea {
            resize: vertical;
            min-height: 120px;
        }

        .habit-calendar {
            flex: 1;
            max-width: 450px;
        }

        .card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-weight: 600;
            font-size: 18px;
        }

        .calendar-header button {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .calendar-header button:hover {
            transform: scale(1.1);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
        }

        .calendar-day {
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s;
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }

        .calendar-day.header {
            font-weight: 600;
            color: var(--text-light);
            cursor: default;
            background: none;
        }

        .calendar-day.today {
            background: var(--accent-color);
            color: white;
            font-weight: bold;
        }

        .calendar-day.past {
            color: #bbb;
            cursor: not-allowed;
        }

        .calendar-day.selected {
            background: var(--primary-color) !important;
            color: white !important;
        }

        .calendar-day.in-range {
            background: var(--secondary-color) !important;
            color: white !important;
        }

        .calendar-day:not(.past):not(.header):hover {
            background: #e5e7eb;
        }

        .stats {
            margin-top: 1rem;
            text-align: center;
        }

        .stats p {
            margin-bottom: 0.5rem;
            color: #374151;
        }

        .stats strong {
            color: #111827;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-right: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-secondary {
            background: #6C757D;
            color: white;
        }

        .btn-secondary:hover {
            background: #5A6268;
            transform: translateY(-2px);
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: linear-gradient(135deg, #D4EDDA, #C3E6CB);
            color: #155724;
            border: 1px solid #C3E6CB;
        }

        .alert-error {
            background: linear-gradient(135deg, #F8D7DA, #F1AEB5);
            color: #721C24;
            border: 1px solid #F1AEB5;
        }

        @media (max-width: 1024px) {
            .main-container {
                grid-template-columns: 1fr;
                padding: 1rem;
            }
            
            .habit-layout {
                flex-direction: column;
            }
        }
    </style>
</head>

<?php include("side_navbar.php"); ?>

<body data-theme="<?php echo $user_theme; ?>">
    <div class="main-container" id="mainContainer">
        <div class="content-area">
            <div class="page-header">
                <h1><?php echo $isEdit ? 'Edit Habit' : 'Personalised Habit Tracker'; ?></h1>
                <p><?php echo $isEdit ? 'Update your habit details' : 'to build good ones & break bad ones'; ?></p>
            </div>
            
            <?php if ($isEdit): ?>
                <div class="edit-mode-indicator">
                    <i class="fas fa-edit"></i>
                    You are editing an existing habit. Make your changes and click "Update Habit" to save.
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="entryForm" action="<?php echo $isEdit ? "?habit_id=" . urlencode($habit_id) : ''; ?>">
                <!-- Hidden fields for dates -->
                <input type="hidden" id="start_date" name="start_date" value="<?php echo htmlspecialchars($formData['start_date']); ?>">
                <input type="hidden" id="end_date" name="end_date" value="<?php echo htmlspecialchars($formData['end_date']); ?>">

                <div class="habit-selector">
                    <!-- Habit Type + Time in one row -->
                    <div class="habit-row">
                        <!-- Habit Type -->
                        <div class="habit-group">
                            <h3 class="section-title">
                                <i class="fas fa-shapes"></i> Habit Type
                            </h3>
                            <div class="habit-type-grid habit-grid">
                                <div class="habit-option">
                                    <input type="radio" id="habit-create" name="habit_type" value="create" 
                                           <?php echo $formData['habit_type'] === 'create' ? 'checked' : ''; ?> required>
                                    <label for="habit-create" class="habit-label">
                                        <span class="habit-emoji">🔥</span>
                                        <span>Create</span>
                                    </label>
                                </div>
                                <div class="habit-option">
                                    <input type="radio" id="habit-destroy" name="habit_type" value="destroy"
                                           <?php echo $formData['habit_type'] === 'destroy' ? 'checked' : ''; ?>>
                                    <label for="habit-destroy" class="habit-label">
                                        <span class="habit-emoji">⚔️</span>
                                        <span>Destroy</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Habit Time -->
                        <div class="habit-group">
                            <h3 class="section-title">
                                <i class="fas fa-clock"></i> Habit Time
                            </h3>
                            <div class="habit-time-grid habit-grid">
                                <div class="habit-option">
                                    <input type="radio" id="time-morning" name="habit_time" value="morning" 
                                           <?php echo $formData['habit_time'] === 'morning' ? 'checked' : ''; ?> required>
                                    <label for="time-morning" class="habit-label">
                                        <span class="habit-emoji">☀️</span>
                                        <span>Morning</span>
                                    </label>
                                </div>
                                <div class="habit-option">
                                    <input type="radio" id="time-evening" name="habit_time" value="evening"
                                           <?php echo $formData['habit_time'] === 'evening' ? 'checked' : ''; ?>>
                                    <label for="time-evening" class="habit-label">
                                        <span class="habit-emoji">☁️</span>
                                        <span>Evening</span>
                                    </label>
                                </div>
                                <div class="habit-option">
                                    <input type="radio" id="time-night" name="habit_time" value="night"
                                           <?php echo $formData['habit_time'] === 'night' ? 'checked' : ''; ?>>
                                    <label for="time-night" class="habit-label">
                                        <span class="habit-emoji">🌙</span>
                                        <span>Night</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Habit Category -->
                    <div class="habit-group">
                        <h3 class="section-title">
                            <i class="fas fa-list"></i> Habit Category
                        </h3>
                        <div class="habit-category-grid habit-grid">
                            <div class="habit-option">
                                <input type="radio" id="category-health" name="habit_category" value="health" 
                                       <?php echo $formData['habit_category'] === 'health' ? 'checked' : ''; ?> required>
                                <label for="category-health" class="habit-label">
                                    <span class="habit-emoji">🏃</span>
                                    <span>Health</span>
                                </label>
                            </div>
                            <div class="habit-option">
                                <input type="radio" id="category-study" name="habit_category" value="study"
                                       <?php echo $formData['habit_category'] === 'study' ? 'checked' : ''; ?>>
                                <label for="category-study" class="habit-label">
                                    <span class="habit-emoji">📚</span>
                                    <span>Study</span>
                                </label>
                            </div>
                            <div class="habit-option">
                                <input type="radio" id="category-finance" name="habit_category" value="finance"
                                       <?php echo $formData['habit_category'] === 'finance' ? 'checked' : ''; ?>>
                                <label for="category-finance" class="habit-label">
                                    <span class="habit-emoji">💰</span>
                                    <span>Finance</span>
                                </label>
                            </div>
                            <div class="habit-option">
                                <input type="radio" id="category-social" name="habit_category" value="social"
                                       <?php echo $formData['habit_category'] === 'social' ? 'checked' : ''; ?>>
                                <label for="category-social" class="habit-label">
                                    <span class="habit-emoji">🤝</span>
                                    <span>Social</span>
                                </label>
                            </div>
                            <div class="habit-option">
                                <input type="radio" id="category-personal" name="habit_category" value="personal"
                                       <?php echo $formData['habit_category'] === 'personal' ? 'checked' : ''; ?>>
                                <label for="category-personal" class="habit-label">
                                    <span class="habit-emoji">🌱</span>
                                    <span>Personal</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <br>
                <div class="habit-layout">
                    <!-- Left: Habit Title & Description -->
                    <div class="habit-info">
                        <label for="habitTitle"><strong>Habit Title:</strong></label>
                        <input type="text" id="habitTitle" name="habit_title" 
                               placeholder="e.g. Read Books" 
                               value="<?php echo htmlspecialchars($formData['habit_title']); ?>" required>

                        <label for="habitDesc"><strong>Habit Description:</strong></label>
                        <textarea id="habitDesc" name="habit_desc" 
                                  placeholder="e.g. Read 20 minutes a day, jog 3 times a week, meditate before bed" 
                                  required><?php echo htmlspecialchars($formData['habit_desc']); ?></textarea>
                        <small style="color: var(--text-light); font-size: 12px;">
                            Tip: Be specific (e.g. "Read 20 mins a day" instead of just "Read").
                        </small>
                    
                        <!-- Buttons -->
                        <div style="margin-top: 20px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas <?php echo $isEdit ? 'fa-save' : 'fa-flag-checkered'; ?>"></i> 
                                <?php echo $isEdit ? 'Update Habit' : 'Challenge Yourself?'; ?>
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo-alt"></i> Reset
                            </button>
                            <?php if ($isEdit): ?>
                                <a href="habit_tracker.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Tracker
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right: Calendar -->
                    <div class="habit-calendar">
                        <div class="card">
                            <h3 class="card-title" id="calendarTitle">
                                <i class="fas fa-calendar-alt"></i>
                                Habit Duration - <?php echo date('F Y'); ?>
                            </h3>

                            <!-- Calendar Navigation -->
                            <div class="calendar-header">
                                <button type="button" id="prevMonth" title="Previous Month">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="monthYear"><?php echo date('F Y'); ?></span>
                                <button type="button" id="nextMonth" title="Next Month">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                            <!-- Interactive Calendar -->
                            <div class="calendar-grid" id="habitCalendar">
                                <!-- Calendar will be generated by JavaScript -->
                            </div>

                            <!-- Stats -->
                            <div class="stats">
                                <p><strong>Start Date:</strong> <span id="startDateDisplay"><?php echo date('F j, Y'); ?></span></p>
                                <p><strong>End Date:</strong> <span id="endDate">Not Selected</span></p>
                                <p><strong>Total Days:</strong> <span id="totalDays">0</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        class HabitCalendar {
            constructor() {
                this.currentDate = new Date();
                this.today = new Date().toISOString().split("T")[0];
                this.startDate = this.today;
                this.endDate = null;
                
                this.calendarEl = document.getElementById("habitCalendar");
                this.monthYearEl = document.getElementById("monthYear");
                this.calendarTitleEl = document.getElementById("calendarTitle");
                this.endDateEl = document.getElementById("endDate");
                this.totalDaysEl = document.getElementById("totalDays");
                this.startDateDisplayEl = document.getElementById("startDateDisplay");
                
                // Hidden form fields
                this.startDateInput = document.getElementById("start_date");
                this.endDateInput = document.getElementById("end_date");
                
                this.init();
            }
            
            init() {
                this.renderCalendar();
                this.bindEvents();
                this.updateStartDateDisplay();
                this.updateFormFields();
            }
            
            bindEvents() {
                document.getElementById("prevMonth").addEventListener("click", (e) => {
                    e.preventDefault();
                    this.currentDate.setMonth(this.currentDate.getMonth() - 1);
                    this.renderCalendar();
                });
                
                document.getElementById("nextMonth").addEventListener("click", (e) => {
                    e.preventDefault();
                    this.currentDate.setMonth(this.currentDate.getMonth() + 1);
                    this.renderCalendar();
                });

                // Reset form event
                document.getElementById("entryForm").addEventListener("reset", () => {
                    setTimeout(() => {
                        this.endDate = null;
                        this.endDateInput.value = "";
                        this.renderCalendar();
                        this.updateDisplay();
                    }, 100);
                });
            }
            
            renderCalendar() {
                const year = this.currentDate.getFullYear();
                const month = this.currentDate.getMonth();
                const monthNames = [
                    "January", "February", "March", "April", "May", "June",
                    "July", "August", "September", "October", "November", "December"
                ];
                
                // Update header
                const monthYearText = `${monthNames[month]} ${year}`;
                this.monthYearEl.textContent = monthYearText;
                this.calendarTitleEl.innerHTML = `<i class="fas fa-calendar-alt"></i>Habit Duration - ${monthYearText}`;
                
                // Clear calendar
                this.calendarEl.innerHTML = "";
                
                // Add day headers
                const days = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
                days.forEach(day => {
                    const dayEl = document.createElement("div");
                    dayEl.className = "calendar-day header";
                    dayEl.textContent = day;
                    this.calendarEl.appendChild(dayEl);
                });
                
                // Get first day of month and days in month
                const firstDay = new Date(year, month, 1).getDay();
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                
                // Add empty cells before month starts
                for (let i = 0; i < firstDay; i++) {
                    const emptyEl = document.createElement("div");
                    emptyEl.className = "calendar-day";
                    this.calendarEl.appendChild(emptyEl);
                }
                
                // Add days of the month
                for (let day = 1; day <= daysInMonth; day++) {
                    const dayEl = document.createElement("div");
                    const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    
                    dayEl.className = "calendar-day";
                    dayEl.textContent = day;
                    dayEl.dataset.date = dateStr;
                    
                    // Add classes based on date
                    if (dateStr === this.today) {
                        dayEl.classList.add("today");
                    } else if (dateStr < this.today) {
                        dayEl.classList.add("past");
                    }
                    
                    // Add selection classes if in range
                    if (this.startDate && this.endDate) {
                        if (dateStr >= this.startDate && dateStr <= this.endDate) {
                            if (dateStr === this.endDate) {
                                dayEl.classList.add("selected");
                            } else if (dateStr !== this.today) {
                                dayEl.classList.add("in-range");
                            }
                        }
                    }
                    
                    // Add click event
                    dayEl.addEventListener("click", () => this.selectDate(dateStr));
                    
                    this.calendarEl.appendChild(dayEl);
                }
            }
            
            selectDate(selectedDate) {
                // Ignore clicks on past days or empty cells
                if (!selectedDate || selectedDate < this.today) return;
                
                // Set end date
                this.endDate = selectedDate;
                
                // Update form fields
                this.updateFormFields();
                
                // Re-render calendar to update selection
                this.renderCalendar();
                
                // Update display
                this.updateDisplay();
            }
            
            updateFormFields() {
                this.startDateInput.value = this.startDate;
                this.endDateInput.value = this.endDate || "";
            }
            
            updateDisplay() {
                if (this.endDate) {
                    this.endDateEl.textContent = this.formatDate(this.endDate);
                    this.calculateTotalDays();
                } else {
                    this.endDateEl.textContent = "Not Selected";
                    this.totalDaysEl.textContent = "0";
                }
            }
            
            calculateTotalDays() {
                if (this.startDate && this.endDate) {
                    const start = new Date(this.startDate);
                    const end = new Date(this.endDate);
                    
                    // Calculate difference in days (inclusive)
                    const diffTime = end.getTime() - start.getTime();
                    const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24)) + 1;
                    
                    this.totalDaysEl.textContent = Math.max(0, diffDays);
                } else {
                    this.totalDaysEl.textContent = "0";
                }
            }
            
            formatDate(dateStr) {
                const date = new Date(dateStr);
                return date.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }
            
            updateStartDateDisplay() {
                if (this.startDateDisplayEl) {
                    this.startDateDisplayEl.textContent = this.formatDate(this.startDate);
                }
            }
        }
        
        // Initialize calendar when page loads
        document.addEventListener("DOMContentLoaded", () => {
            new HabitCalendar();
        });

    </script>
</body>
</html>