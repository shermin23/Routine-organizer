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

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// Ensure diary_photos table exists
try {
    $check_table = $pdo->query("SHOW TABLES LIKE 'diary_photos'");
    if ($check_table->rowCount() == 0) {
        $create_photos_table = "
        CREATE TABLE `diary_photos` (
            `photo_id` int(11) NOT NULL AUTO_INCREMENT,
            `entry_id` int(11) NOT NULL,
            `photo_path` varchar(500) NOT NULL,
            `photo_caption` varchar(255) DEFAULT NULL,
            `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`photo_id`),
            KEY `entry_id` (`entry_id`),
            CONSTRAINT `diary_photos_ibfk_1` FOREIGN KEY (`entry_id`) REFERENCES `diary_entries` (`entry_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $pdo->exec($create_photos_table);
    }
} catch (Exception $e) {
    error_log("Error creating diary_photos table: " . $e->getMessage());
}

if ($_POST) {
    $entry_date = $_POST['entry_date'] ?? '';
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $mood = $_POST['mood'] ?? '';
    $photo_caption = $_POST['photo_caption'] ?? '';

    if (empty($entry_date) || empty($content) || empty($mood)) {
        $error = "Please fill in all required fields. Missing: ";
        if (empty($entry_date)) $error .= "Date ";
        if (empty($content)) $error .= "Content ";
        if (empty($mood)) $error .= "Mood ";
    } else {
        try {
            // Begin transaction
            $pdo->beginTransaction();

            // Insert diary entry
            $sql = "INSERT INTO diary_entries (user_id, entry_date, title, content, mood) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            $result = $stmt->execute([$user_id, $entry_date, $title, $content, $mood]);
            if ($result) {
                $entry_id = $pdo->lastInsertId();

                // Handle photo upload if provided
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/diary_photos/';

                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $file_info = pathinfo($_FILES['photo']['name']);
                    $file_extension = strtolower($file_info['extension']);

                    // Validate file type
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (!in_array($file_extension, $allowed_extensions)) {
                        throw new Exception("Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.");
                    }

                    // Validate file size (5MB max)
                    if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                        throw new Exception("File size too large. Please upload images smaller than 5MB.");
                    }

                    // Generate unique filename
                    $new_filename = 'diary_' . $user_id . '_' . $entry_id . '_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $photo_path = $upload_dir . $new_filename;

                    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
                        throw new Exception("Failed to upload photo. Please try again.");
                    }

                    // Insert into diary_photos table
                    $photo_sql = "INSERT INTO diary_photos (entry_id, photo_path, photo_caption, uploaded_at) VALUES (?, ?, ?, NOW())";
                    $photo_stmt = $pdo->prepare($photo_sql);
                    $photo_stmt->execute([$entry_id, $photo_path, $photo_caption]);
                }

                // Commit transaction
                $pdo->commit();
                $success = "Entry saved successfully!";
                $_POST = array(); // Clear form data
            } else {
                throw new Exception("Failed to insert diary entry into database");
            }
        } catch (Exception $e) {
            // Rollback transaction
            $pdo->rollback();
            $error = "Error saving entry: " . $e->getMessage();
            // Clean up uploaded file if database insert failed
            if (isset($photo_path) && file_exists($photo_path)) {
                unlink($photo_path);
            }
        }
    }
}

// Get mood data for calendar view
$mood_data_sql = "SELECT entry_date, mood FROM diary_entries WHERE user_id = ? AND MONTH(entry_date) = MONTH(NOW()) AND YEAR(entry_date) = YEAR(NOW())";
$mood_data_stmt = $pdo->prepare($mood_data_sql);
$mood_data_stmt->execute([$user_id]);
$mood_calendar = [];
while ($row = $mood_data_stmt->fetch()) {
    $mood_calendar[$row['entry_date']] = $row['mood'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Entry - Student Routine Organizer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4CAF50;
            --secondary-color: #81C784;
            --accent-color: #FFC107;
            --text-dark: #2E2E2E;
            --text-light: #666;
            --bg-primary: #F8FDF8;
            --bg-secondary: #FFFFFF;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 8px 30px rgba(0, 0, 0, 0.12);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --sidebar-width-collapsed: 70px;
            --sidebar-width-expanded: 280px;
        }

        [data-theme="pastel"] {
            --primary-color: #FFB6C1;
            --secondary-color: #FFC0CB;
            --accent-color: #DDA0DD;
            --bg-primary: #FFF5F8;
        }

        [data-theme="ocean"] {
            --primary-color: #4FC3F7;
            --secondary-color: #81D4FA;
            --accent-color: #00BCD4;
            --bg-primary: #E1F5FE;
        }

        [data-theme="sunset"] {
            --primary-color: #FF7043;
            --secondary-color: #FFAB91;
            --accent-color: #FF5722;
            --bg-primary: #FFF3E0;
        }

        [data-theme="dark"] {
            --primary-color: #BB86FC;
            --secondary-color: #03DAC6;
            --accent-color: #CF6679;
            --bg-primary: #121212;
            --bg-secondary: #1E1E1E;
            --text-dark: #FFFFFF;
            --text-light: #E0E0E0;
            --shadow: 0 4px 20px rgba(255, 255, 255, 0.05);
            --shadow-hover: 0 8px 30px rgba(255, 255, 255, 0.1);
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
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            max-width: 1400px;
            width: 100%;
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

        .sidebar-card {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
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

        .mood-selector {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mood-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }

        .mood-option {
            position: relative;
        }

        .mood-option input[type="radio"] {
            display: none;
        }

        .mood-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            background: #F8F9FA;
            border: 2px solid transparent;
            text-align: center;
            color: var(--text-dark);
        }

        [data-theme="dark"] .mood-label {
            background: #2A2A2A;
            color: var(--text-dark);
        }

        .mood-label:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
            border-color: var(--primary-color);
        }

        .mood-option input[type="radio"]:checked+.mood-label {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            transform: translateY(-4px) scale(1.05);
            box-shadow: var(--shadow-hover);
        }

        .mood-emoji {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .mood-text {
            font-size: 14px;
            font-weight: 600;
        }

        .photo-upload-section {
            margin-bottom: 2rem;
        }

        .photo-upload-area {
            border: 2px dashed #E9ECEF;
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            background: #FAFBFC;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .photo-upload-area:hover {
            border-color: var(--primary-color);
            background: var(--bg-primary);
        }

        .photo-upload-area.dragover {
            border-color: var(--primary-color);
            background: var(--bg-primary);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .upload-text {
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .upload-subtext {
            color: var(--text-light);
            font-size: 14px;
        }

        .file-input {
            display: none;
        }

        .photo-preview {
            margin-top: 1rem;
            text-align: center;
        }

        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 1rem;
        }

        .remove-photo {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 20px;
            padding: 0.5rem 1rem;
            font-size: 12px;
            cursor: pointer;
            transition: var(--transition);
        }

        .remove-photo:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
            background: #FAFBFC;
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .form-textarea {
            min-height: 200px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: 12px;
            color: var(--text-light);
            margin-top: 0.5rem;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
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

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }

        .calendar-day {
            aspect-ratio: 1;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            background: #F5F5F5;
            position: relative;
            color: var(--text-dark);
        }

        [data-theme="dark"] .calendar-day {
            background: #3A3A3A;
            color: var(--text-dark);
        }

        .calendar-day:hover {
            transform: scale(1.1);
        }

        .calendar-day.has-entry {
            color: white;
            font-weight: 600;
        }

        .calendar-day.today {
            border: 3px solid var(--primary-color);
            font-weight: 700;
        }

        .calendar-day.very_happy { background: #4CAF50; }
        .calendar-day.happy { background: #8BC34A; }
        .calendar-day.neutral { background: #FFC107; }
        .calendar-day.sad { background: #FF9800; }
        .calendar-day.very_sad { background: #F44336; }
        .calendar-day.angry { background: #E91E63; }
        .calendar-day.excited { background: #9C27B0; }
        .calendar-day.anxious { background: #607D8B; }

        .mood-legend {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
        }

        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 50%;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--bg-primary);
            border-radius: 12px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 4px;
        }

        @media (max-width: 1024px) {
            .content-wrapper {
                grid-template-columns: 1fr;
                padding: 0;
            }

            .main-container {
                padding: 1rem;
            }

            .sidebar-card {
                order: -1;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 160px;
            }

            .main-container {
                margin-left: 0;
                padding: 1rem;
            }

            .content-wrapper {
                grid-template-columns: 1fr;
            }

            .mood-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body data-theme="<?php echo htmlspecialchars($user_theme); ?>">
    <?php include("side_navbar.php"); ?>

    <div class="main-container" id="mainContainer">
        <div class="content-wrapper">
            <div class="content-area">
            <div class="page-header">
                <h1>Create New Entry</h1>
                <p>Capture your thoughts, feelings, and experiences</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="entryForm" enctype="multipart/form-data">
                <div class="mood-selector">
                    <h3 class="section-title">
                        <i class="fas fa-smile"></i>
                        How are you feeling today?
                    </h3>
                    <div class="mood-grid">
                        <div class="mood-option">
                            <input type="radio" id="very_happy" name="mood" value="very_happy" required>
                            <label for="very_happy" class="mood-label">
                                <span class="mood-emoji">😄</span>
                                <span class="mood-text">Amazing</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="happy" name="mood" value="happy">
                            <label for="happy" class="mood-label">
                                <span class="mood-emoji">😊</span>
                                <span class="mood-text">Happy</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="neutral" name="mood" value="neutral">
                            <label for="neutral" class="mood-label">
                                <span class="mood-emoji">😐</span>
                                <span class="mood-text">Neutral</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="sad" name="mood" value="sad">
                            <label for="sad" class="mood-label">
                                <span class="mood-emoji">😢</span>
                                <span class="mood-text">Sad</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="very_sad" name="mood" value="very_sad">
                            <label for="very_sad" class="mood-label">
                                <span class="mood-emoji">😭</span>
                                <span class="mood-text">Very Sad</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="angry" name="mood" value="angry">
                            <label for="angry" class="mood-label">
                                <span class="mood-emoji">😠</span>
                                <span class="mood-text">Angry</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="excited" name="mood" value="excited">
                            <label for="excited" class="mood-label">
                                <span class="mood-emoji">🤩</span>
                                <span class="mood-text">Excited</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="anxious" name="mood" value="anxious">
                            <label for="anxious" class="mood-label">
                                <span class="mood-emoji">😰</span>
                                <span class="mood-text">Anxious</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Photo Upload Section -->
                <div class="photo-upload-section">
                    <h3 class="section-title">
                        <i class="fas fa-camera"></i>
                        Add a Photo (Optional)
                    </h3>
                    <div class="photo-upload-area" onclick="document.getElementById('photoInput').click()">
                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                        <div class="upload-text">Click to upload or drag and drop</div>
                        <div class="upload-subtext">JPG, PNG, GIF, WebP up to 5MB</div>
                        <input type="file" id="photoInput" name="photo" class="file-input" accept="image/*">
                    </div>
                    <div class="photo-preview" id="photoPreview" style="display: none;">
                        <img id="previewImage" class="preview-image" src="" alt="Preview">
                        <br>
                        <button type="button" class="remove-photo" onclick="removePhoto()">
                            <i class="fas fa-trash"></i> Remove Photo
                        </button>
                    </div>

                    <!-- Photo Caption -->
                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="photo_caption" class="form-label">
                            <i class="fas fa-comment"></i> Photo Caption (Optional)
                        </label>
                        <input type="text" id="photo_caption" name="photo_caption" class="form-input" placeholder="Add a caption for your photo...">
                    </div>
                </div>

                <div class="form-group">
                    <label for="entry_date" class="form-label">
                        <i class="fas fa-calendar-alt"></i> Date
                    </label>
                    <input type="date" id="entry_date" name="entry_date" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="title" class="form-label">
                        <i class="fas fa-heading"></i> Title
                    </label>
                    <input type="text" id="title" name="title" class="form-input" placeholder="Give your entry a meaningful title...">
                </div>

                <div class="form-group">
                    <label for="content" class="form-label">
                        <i class="fas fa-pen"></i> Your thoughts and experiences
                    </label>
                    <textarea id="content" name="content" class="form-input form-textarea" placeholder="What's on your mind today? Write about your day, thoughts, experiences, dreams, or anything you'd like to remember..." required></textarea>
                    <div class="char-counter">
                        <span id="charCount">0</span> characters
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Entry
                    </button>
                    <a href="view_entries.php" class="btn btn-secondary">
                        <i class="fas fa-list"></i> View All Entries
                    </a>
                </div>
            </form>
        </div>

        <div class="sidebar-card">
            <div class="card">
                <h3 class="card-title">
                    <i class="fas fa-calendar-alt"></i>
                    Mood Calendar - <?php echo date('F Y'); ?>
                </h3>
                <div class="calendar-grid">
                    <?php
                    $daysInMonth = date('t');
                    $firstDay = date('w', mktime(0, 0, 0, date('m'), 1, date('Y')));

                    // Day headers
                    $days = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
                    foreach ($days as $day) {
                        echo "<div style='text-align: center; font-weight: 600; color: var(--text-light); padding: 4px;'>$day</div>";
                    }

                    // Empty cells for days before month starts
                    for ($i = 0; $i < $firstDay; $i++) {
                        echo '<div class="calendar-day"></div>';
                    }

                    // Days of the month
                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $dateStr = date('Y-m-') . sprintf('%02d', $day);
                        $isToday = ($dateStr == date('Y-m-d')) ? 'today' : '';
                        $mood = isset($mood_calendar[$dateStr]) ? $mood_calendar[$dateStr] : '';
                        $hasEntry = $mood ? 'has-entry' : '';

                        echo "<div class='calendar-day $mood $hasEntry $isToday' title='$dateStr' data-date='$dateStr'>$day</div>";
                    }
                    ?>
                </div>
                <div class="mood-legend">
                    <div class="legend-item">
                        <div class="legend-color" style="background: #4CAF50;"></div>
                        <span>Amazing</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #8BC34A;"></div>
                        <span>Happy</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #FFC107;"></div>
                        <span>Neutral</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #FF9800;"></div>
                        <span>Sad</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #F44336;"></div>
                        <span>Very Sad</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #E91E63;"></div>
                        <span>Angry</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #9C27B0;"></div>
                        <span>Excited</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #607D8B;"></div>
                        <span>Anxious</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title">
                    <i class="fas fa-chart-bar"></i>
                    Monthly Stats
                </h3>
                <div class="stats-grid">
                    <?php
                    $stats_sql = "SELECT COUNT(*) as total_entries, 
                                         COUNT(CASE WHEN mood IN ('very_happy', 'happy') THEN 1 END) as happy_days,
                                         COUNT(CASE WHEN mood IN ('sad', 'very_sad') THEN 1 END) as sad_days
                                  FROM diary_entries 
                                  WHERE user_id = ? AND MONTH(entry_date) = MONTH(NOW()) AND YEAR(entry_date) = YEAR(NOW())";
                    $stats_stmt = $pdo->prepare($stats_sql);
                    $stats_stmt->execute([$user_id]);
                    $stats = $stats_stmt->fetch();
                    ?>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $stats['total_entries']; ?></div>
                        <div class="stat-label">Total Entries</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $stats['happy_days']; ?></div>
                        <div class="stat-label">Happy Days</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $stats['sad_days']; ?></div>
                        <div class="stat-label">Difficult Days</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $stats['total_entries'] > 0 ? round(($stats['happy_days'] / $stats['total_entries']) * 100) : 0; ?>%</div>
                        <div class="stat-label">Happiness Rate</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        // Character counter
        const textarea = document.getElementById('content');
        const charCount = document.getElementById('charCount');

        textarea.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });

        // Photo upload functionality
        const photoInput = document.getElementById('photoInput');
        const photoPreview = document.getElementById('photoPreview');
        const previewImage = document.getElementById('previewImage');
        const uploadArea = document.querySelector('.photo-upload-area');

        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                handleFileUpload(file);
            }
        });

        // Drag and drop functionality
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const file = files[0];
                if (file.type.startsWith('image/')) {
                    photoInput.files = files;
                    handleFileUpload(file);
                } else {
                    alert('Please upload an image file.');
                }
            }
        });

        function handleFileUpload(file) {
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size too large. Please upload images smaller than 5MB.');
                return;
            }

            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.');
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                photoPreview.style.display = 'block';
                uploadArea.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }

        function removePhoto() {
            photoInput.value = '';
            photoPreview.style.display = 'none';
            uploadArea.style.display = 'block';
            previewImage.src = '';
            document.getElementById('photo_caption').value = '';
        }

        // Calendar day interaction
        document.querySelectorAll('.calendar-day[data-date]').forEach(day => {
            day.addEventListener('click', function() {
                const date = this.dataset.date;
                document.getElementById('entry_date').value = date;

                // Smooth scroll to form
                document.getElementById('entry_date').scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

                // Highlight the input
                document.getElementById('entry_date').focus();
            });
        });

        // Prevent "leave site" prompt on form submission
        let formSubmitting = false;
        
        document.getElementById('entryForm').addEventListener('submit', function() {
            formSubmitting = true;
        });

        // Disable beforeunload warning when form is being submitted
        window.addEventListener('beforeunload', function(e) {
            if (formSubmitting) {
                return undefined;
            }
        });
    </script>
</body>

</html>