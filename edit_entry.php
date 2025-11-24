<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$entry_id = $_GET['id'] ?? 0;

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// Initialize variables
$entry = null;
$success = '';
$error = '';
$photos = [];

// Validate entry ID
if (!$entry_id || !is_numeric($entry_id)) {
    header("Location: view_entries.php?error=invalid_id");
    exit();
}

// Get the entry to edit
$sql = "SELECT * FROM diary_entries WHERE entry_id = ? AND user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$entry_id, $user_id]);
$entry = $stmt->fetch();

// If entry not found or doesn't belong to user
if (!$entry) {
    header("Location: view_entries.php?error=not_found");
    exit();
}

// Get existing photos for this entry
$photos_sql = "SELECT * FROM diary_photos WHERE entry_id = ? ORDER BY uploaded_at ASC";
$photos_stmt = $pdo->prepare($photos_sql);
$photos_stmt->execute([$entry_id]);
$photos = $photos_stmt->fetchAll();

// Handle form submission
if ($_POST) {
    $entry_date = $_POST['entry_date'] ?? '';
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $mood = $_POST['mood'] ?? '';
    $photo_caption = $_POST['photo_caption'] ?? '';

    if (empty($entry_date) || empty($content) || empty($mood)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            // Begin transaction
            $pdo->beginTransaction();

            // Update diary entry
            $sql = "UPDATE diary_entries SET entry_date = ?, title = ?, content = ?, mood = ?, updated_at = CURRENT_TIMESTAMP WHERE entry_id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$entry_date, $title, $content, $mood, $entry_id, $user_id]);

            // Handle photo deletion if requested
            if (isset($_POST['delete_photos']) && is_array($_POST['delete_photos'])) {
                foreach ($_POST['delete_photos'] as $photo_id) {
                    // Get photo path before deleting from database
                    $photo_sql = "SELECT photo_path FROM diary_photos WHERE photo_id = ? AND entry_id = ?";
                    $photo_stmt = $pdo->prepare($photo_sql);
                    $photo_stmt->execute([$photo_id, $entry_id]);
                    $photo_data = $photo_stmt->fetch();

                    if ($photo_data) {
                        // Delete file from filesystem
                        if (file_exists($photo_data['photo_path'])) {
                            unlink($photo_data['photo_path']);
                        }

                        // Delete from database
                        $delete_sql = "DELETE FROM diary_photos WHERE photo_id = ? AND entry_id = ?";
                        $delete_stmt = $pdo->prepare($delete_sql);
                        $delete_stmt->execute([$photo_id, $entry_id]);
                    }
                }
            }

            // Handle new photo upload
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
                $photo_insert_sql = "INSERT INTO diary_photos (entry_id, photo_path, photo_caption, uploaded_at) VALUES (?, ?, ?, NOW())";
                $photo_insert_stmt = $pdo->prepare($photo_insert_sql);
                $photo_insert_stmt->execute([$entry_id, $photo_path, $photo_caption]);
            }

            // Commit transaction
            $pdo->commit();

            $success = "Entry updated successfully! ✨";

            // Refresh the entry and photos data
            $sql = "SELECT * FROM diary_entries WHERE entry_id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$entry_id, $user_id]);
            $entry = $stmt->fetch();

            $photos_sql = "SELECT * FROM diary_photos WHERE entry_id = ? ORDER BY uploaded_at ASC";
            $photos_stmt = $pdo->prepare($photos_sql);
            $photos_stmt->execute([$entry_id]);
            $photos = $photos_stmt->fetchAll();
        } catch (Exception $e) {
            // Rollback transaction
            $pdo->rollback();
            $error = "Error updating entry: " . $e->getMessage();

            // Clean up uploaded file if database insert failed
            if (isset($photo_path) && file_exists($photo_path)) {
                unlink($photo_path);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Entry - Student Routine Organizer</title>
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

        /* Hover Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width-collapsed);
            height: 100vh;
            background: var(--bg-secondary);
            border-right: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: var(--shadow);
            z-index: 1000;
            overflow: hidden;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar:hover {
            width: var(--sidebar-width-expanded);
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            white-space: nowrap;
            display: flex;
            align-items: center;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            text-decoration: none;
            width: 100%;
        }

        .sidebar-logo i {
            margin-right: 10px;
            font-size: 24px;
            color: var(--primary-color);
            min-width: 24px;
            flex-shrink: 0;
        }

        .sidebar-logo-text {
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar:hover .sidebar-logo-text {
            opacity: 1;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .sidebar-section {
            margin-bottom: 2rem;
        }

        .sidebar-section-title {
            padding: 0 1.5rem 0.75rem;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-light);
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar:hover .sidebar-section-title {
            opacity: 1;
        }

        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 1.5rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
            white-space: nowrap;
            position: relative;
        }

        .sidebar-item:hover {
            background: var(--bg-primary);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }

        .sidebar-item.active {
            background: var(--bg-primary);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
            font-weight: 600;
        }

        .sidebar-item i {
            width: 20px;
            text-align: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .sidebar-item-text {
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar:hover .sidebar-item-text {
            opacity: 1;
        }

        .sidebar-item::after {
            content: attr(data-tooltip);
            position: absolute;
            left: 60px;
            background: var(--text-dark);
            color: var(--bg-secondary);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transform: translateX(-10px);
            transition: all 0.3s ease;
            z-index: 1001;
        }

        .sidebar:not(:hover) .sidebar-item:hover::after {
            opacity: 1;
            transform: translateX(0);
        }

        .sidebar:hover .sidebar-item::after {
            display: none;
        }

        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            width: 48px;
            height: 48px;
            cursor: pointer;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            font-size: 18px;
        }

        .sidebar-toggle:hover {
            background: var(--secondary-color);
            transform: scale(1.05);
        }

        .navbar {
            background: var(--bg-secondary);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 0;
            position: fixed;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
            margin-left: var(--sidebar-width-collapsed);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: calc(100% - var(--sidebar-width-collapsed));
        }

        .navbar-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
            text-decoration: none;
        }

        .logo i {
            margin-right: 12px;
            font-size: 28px;
            color: var(--primary-color);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-light);
            font-weight: 500;
            transition: var(--transition);
        }

        .nav-item:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: var(--bg-primary);
            border-radius: 12px;
            font-weight: 500;
        }

        .theme-selector {
            background: var(--bg-primary);
            border: none;
            border-radius: 12px;
            width: 44px;
            height: 44px;
            cursor: pointer;
            transition: var(--transition);
            color: var(--text-dark);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .theme-selector:hover {
            background: var(--primary-color);
            color: white;
            transform: rotate(180deg);
        }

        .main-container {
            margin-left: var(--sidebar-width-collapsed);
            padding: 2rem;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .content-area {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }

        .content-area:hover {
            box-shadow: var(--shadow-hover);
        }

        .page-header {
            text-align: center;
            margin-bottom: 2.5rem;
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

        .form-section {
            margin-bottom: 2.5rem;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 1.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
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
            min-height: 150px;
            resize: vertical;
        }

        .mood-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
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

        /* Photo Management Styles */
        .photo-section {
            margin-bottom: 2rem;
        }

        .existing-photos {
            margin-bottom: 2rem;
        }

        .existing-photos h4 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
        }

        .photos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
            justify-items: center;
        }

        .photo-item {
            position: relative;
            border-radius: var(--border-radius);
            overflow: hidden;
            background: var(--bg-primary);
            border: 2px solid #E9ECEF;
            transition: var(--transition);
        }

        .photo-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .photo-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            cursor: pointer;
        }

        .photo-info {
            padding: 0.75rem;
        }

        .photo-caption {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 0.5rem;
            word-wrap: break-word;
        }

        .photo-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .photo-date {
            font-size: 11px;
            color: var(--text-light);
        }

        .delete-photo-checkbox {
            margin-right: 0.5rem;
        }

        .delete-label {
            font-size: 12px;
            color: #dc3545;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .photo-upload-section {
            border: 2px dashed #E9ECEF;
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            background: #FAFBFC;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            max-width: 500px;
            margin: 0 auto;
        }

        .photo-upload-section:hover {
            border-color: var(--primary-color);
            background: var(--bg-primary);
        }

        .photo-upload-section.dragover {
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
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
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

        /* Photo Modal */
        .photo-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(5px);
        }

        .photo-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 90%;
            max-height: 90%;
        }

        .photo-modal-image {
            width: 100%;
            height: auto;
            max-width: 90vw;
            max-height: 90vh;
            object-fit: contain;
            border-radius: var(--border-radius);
        }

        .photo-modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10000;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .photo-modal-close:hover {
            background: rgba(0, 0, 0, 0.8);
            transform: scale(1.1);
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2.5rem;
            flex-wrap: wrap;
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

        .btn-danger {
            background: #DC3545;
            color: white;
        }

        .btn-danger:hover {
            background: #C82333;
            transform: translateY(-2px);
        }

        .char-counter {
            text-align: right;
            font-size: 12px;
            color: var(--text-light);
            margin-top: 0.5rem;
        }

        /* Theme Modal Styles - Same as before */
        .theme-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease-out;
        }

        .theme-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .theme-modal-content {
            background: var(--bg-secondary);
            border-radius: 20px;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s ease-out;
        }

        .theme-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .theme-modal-header h3 {
            margin: 0;
            color: var(--text-dark);
            font-size: 1.5rem;
        }

        .theme-modal-close {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: var(--text-light);
            transition: color 0.3s ease;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .theme-modal-close:hover {
            color: var(--primary-color);
            background: var(--bg-primary);
        }

        .theme-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .theme-option {
            border: 2px solid transparent;
            border-radius: 15px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            background: var(--bg-primary);
        }

        .theme-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .theme-option.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }

        .theme-preview {
            width: 100%;
            height: 120px;
            border-radius: 10px;
            margin-bottom: 1rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .preview-header {
            height: 25px;
            width: 100%;
        }

        .preview-content {
            padding: 8px;
            display: flex;
            gap: 8px;
            flex-direction: column;
        }

        .preview-card {
            height: 20px;
            border-radius: 4px;
            opacity: 0.8;
        }

        /* Theme Preview Colors - Same as before */
        .theme-preview-default {
            background: #F8FDF8;
        }

        .theme-preview-default .preview-header {
            background: #4CAF50;
        }

        .theme-preview-default .preview-card {
            background: #81C784;
        }

        .theme-preview-pastel {
            background: #FFF5F8;
        }

        .theme-preview-pastel .preview-header {
            background: #FFB6C1;
        }

        .theme-preview-pastel .preview-card {
            background: #FFC0CB;
        }

        .theme-preview-ocean {
            background: #E1F5FE;
        }

        .theme-preview-ocean .preview-header {
            background: #4FC3F7;
        }

        .theme-preview-ocean .preview-card {
            background: #81D4FA;
        }

        .theme-preview-sunset {
            background: #FFF3E0;
        }

        .theme-preview-sunset .preview-header {
            background: #FF7043;
        }

        .theme-preview-sunset .preview-card {
            background: #FFAB91;
        }

        .theme-preview-dark {
            background: #121212;
        }

        .theme-preview-dark .preview-header {
            background: #BB86FC;
        }

        .theme-preview-dark .preview-card {
            background: #9C27B0;
        }

        .theme-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .theme-description {
            font-size: 0.875rem;
            opacity: 0.8;
            color: var(--text-light);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 140px;
            }

            .sidebar {
                transform: translateX(-100%);
                width: var(--sidebar-width-expanded);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .sidebar:hover {
                width: var(--sidebar-width-expanded);
            }

            .sidebar-item-text {
                opacity: 1;
            }

            .sidebar-section-title {
                opacity: 1;
            }

            .sidebar-logo-text {
                opacity: 1;
            }

            .sidebar-toggle {
                display: flex;
            }

            .navbar {
                margin-left: 0;
                width: 100%;
            }

            .main-container {
                margin-left: 0;
                padding: 1rem;
                justify-content: center;
            }

            .content-area {
                padding: 1.5rem;
                max-width: 100%;
                margin: 0;
            }

            .navbar-content {
                flex-direction: column;
                height: auto;
                padding: 1rem;
                gap: 1rem;
            }

            .nav-links {
                gap: 0.5rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .nav-item {
                padding: 6px 10px;
                font-size: 13px;
            }

            .mood-grid {
                grid-template-columns: repeat(2, 1fr);
                max-width: 400px;
            }

            .photos-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .btn-group {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 100%;
                max-width: 300px;
            }

            .photo-upload-section {
                max-width: 100%;
            }

            .theme-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .theme-modal-content {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<?php include("side_navbar.php"); ?>
<body data-theme="<?php echo htmlspecialchars($user_theme); ?>">
    
    <div class="main-container" id="mainContainer">
        <div class="content-area">
            <div class="page-header">
                <h1>✏️ Edit Entry</h1>
                <p>Update your thoughts and feelings</p>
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

            <form method="POST" id="editForm" enctype="multipart/form-data">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-smile"></i>
                        How are you feeling?
                    </h3>
                    <div class="mood-grid">
                        <div class="mood-option">
                            <input type="radio" id="very_happy" name="mood" value="very_happy" <?php echo ($entry['mood'] == 'very_happy') ? 'checked' : ''; ?> required>
                            <label for="very_happy" class="mood-label">
                                <span class="mood-emoji">😄</span>
                                <span class="mood-text">Amazing</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="happy" name="mood" value="happy" <?php echo ($entry['mood'] == 'happy') ? 'checked' : ''; ?>>
                            <label for="happy" class="mood-label">
                                <span class="mood-emoji">😊</span>
                                <span class="mood-text">Happy</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="excited" name="mood" value="excited" <?php echo ($entry['mood'] == 'excited') ? 'checked' : ''; ?>>
                            <label for="excited" class="mood-label">
                                <span class="mood-emoji">🤩</span>
                                <span class="mood-text">Excited</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="neutral" name="mood" value="neutral" <?php echo ($entry['mood'] == 'neutral') ? 'checked' : ''; ?>>
                            <label for="neutral" class="mood-label">
                                <span class="mood-emoji">😐</span>
                                <span class="mood-text">Neutral</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="anxious" name="mood" value="anxious" <?php echo ($entry['mood'] == 'anxious') ? 'checked' : ''; ?>>
                            <label for="anxious" class="mood-label">
                                <span class="mood-emoji">😰</span>
                                <span class="mood-text">Anxious</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="sad" name="mood" value="sad" <?php echo ($entry['mood'] == 'sad') ? 'checked' : ''; ?>>
                            <label for="sad" class="mood-label">
                                <span class="mood-emoji">😢</span>
                                <span class="mood-text">Sad</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="angry" name="mood" value="angry" <?php echo ($entry['mood'] == 'angry') ? 'checked' : ''; ?>>
                            <label for="angry" class="mood-label">
                                <span class="mood-emoji">😠</span>
                                <span class="mood-text">Angry</span>
                            </label>
                        </div>
                        <div class="mood-option">
                            <input type="radio" id="very_sad" name="mood" value="very_sad" <?php echo ($entry['mood'] == 'very_sad') ? 'checked' : ''; ?>>
                            <label for="very_sad" class="mood-label">
                                <span class="mood-emoji">😭</span>
                                <span class="mood-text">Very Sad</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Photo Management Section -->
                <div class="photo-section">
                    <h3 class="section-title">
                        <i class="fas fa-camera"></i>
                        Photo Management
                    </h3>

                    <?php if (!empty($photos)): ?>
                        <div class="existing-photos">
                            <h4>Existing Photos</h4>
                            <div class="photos-grid">
                                <?php foreach ($photos as $photo): ?>
                                    <div class="photo-item">
                                        <img src="<?php echo htmlspecialchars($photo['photo_path']); ?>"
                                            alt="Entry photo"
                                            onclick="openPhotoModal('<?php echo htmlspecialchars($photo['photo_path']); ?>')">
                                        <div class="photo-info">
                                            <?php if (!empty($photo['photo_caption'])): ?>
                                                <div class="photo-caption"><?php echo htmlspecialchars($photo['photo_caption']); ?></div>
                                            <?php endif; ?>
                                            <div class="photo-controls">
                                                <div class="photo-date"><?php echo date('M j, Y g:i A', strtotime($photo['uploaded_at'])); ?></div>
                                                <label class="delete-label">
                                                    <input type="checkbox" name="delete_photos[]" value="<?php echo $photo['photo_id']; ?>" class="delete-photo-checkbox">
                                                    <i class="fas fa-trash"></i> Delete
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Add New Photo -->
                    <div style="margin-top: 2rem;">
                        <h4 style="margin-bottom: 1rem; color: var(--text-dark); text-align: center;">Add New Photo</h4>
                        <div class="photo-upload-section" onclick="document.getElementById('photoInput').click()">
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

                        <div class="form-group" style="margin-top: 1rem;">
                            <label for="photo_caption" class="form-label">
                                <i class="fas fa-comment"></i> Photo Caption (Optional)
                            </label>
                            <input type="text" id="photo_caption" name="photo_caption" class="form-input" placeholder="Add a caption for your photo...">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="entry_date" class="form-label">
                        <i class="fas fa-calendar-alt"></i> Date
                    </label>
                    <input type="date" id="entry_date" name="entry_date" class="form-input" value="<?php echo htmlspecialchars($entry['entry_date']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="title" class="form-label">
                        <i class="fas fa-heading"></i> Title
                    </label>
                    <input type="text" id="title" name="title" class="form-input" value="<?php echo htmlspecialchars($entry['title']); ?>" placeholder="Give your entry a meaningful title...">
                </div>

                <div class="form-group">
                    <label for="content" class="form-label">
                        <i class="fas fa-pen"></i> Your thoughts and experiences
                    </label>
                    <textarea id="content" name="content" class="form-input form-textarea" placeholder="What's on your mind?" required><?php echo htmlspecialchars($entry['content']); ?></textarea>
                    <div class="char-counter">
                        <span id="charCount"><?php echo strlen($entry['content']); ?></span> characters
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Entry
                    </button>
                    <a href="view_entries.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Entries
                    </a>
                    <button type="button" class="btn btn-danger" onclick="deleteEntry()">
                        <i class="fas fa-trash"></i> Delete Entry
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Photo Modal -->
    <div id="photoModal" class="photo-modal" onclick="closePhotoModal()">
        <span class="photo-modal-close">&times;</span>
        <div class="photo-modal-content">
            <img class="photo-modal-image" id="modalImage" src="" alt="Entry Photo">
        </div>
    </div>

    <!-- Theme Modal (same as before) -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-modal-content">
            <div class="theme-modal-header">
                <h3>🎨 Choose Your Theme</h3>
                <button class="theme-modal-close" onclick="closeThemeModal()">&times;</button>
            </div>
            <div class="theme-grid">
                <div class="theme-option" data-theme="default">
                    <div class="theme-preview theme-preview-default">
                        <div class="preview-header"></div>
                        <div class="preview-content">
                            <div class="preview-card"></div>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="theme-name">Default Green</div>
                    <div class="theme-description">Fresh and natural</div>
                </div>

                <div class="theme-option" data-theme="pastel">
                    <div class="theme-preview theme-preview-pastel">
                        <div class="preview-header"></div>
                        <div class="preview-content">
                            <div class="preview-card"></div>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="theme-name">Pastel Pink</div>
                    <div class="theme-description">Soft and calming</div>
                </div>

                <div class="theme-option" data-theme="ocean">
                    <div class="theme-preview theme-preview-ocean">
                        <div class="preview-header"></div>
                        <div class="preview-content">
                            <div class="preview-card"></div>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="theme-name">Ocean Blue</div>
                    <div class="theme-description">Cool and refreshing</div>
                </div>

                <div class="theme-option" data-theme="sunset">
                    <div class="theme-preview theme-preview-sunset">
                        <div class="preview-header"></div>
                        <div class="preview-content">
                            <div class="preview-card"></div>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="theme-name">Sunset Orange</div>
                    <div class="theme-description">Warm and energetic</div>
                </div>

                <div class="theme-option" data-theme="dark">
                    <div class="theme-preview theme-preview-dark">
                        <div class="preview-header"></div>
                        <div class="preview-content">
                            <div class="preview-card"></div>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="theme-name">Dark Mode</div>
                    <div class="theme-description">Easy on the eyes</div>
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
        const uploadArea = document.querySelector('.photo-upload-section');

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

        // Photo modal functions
        function openPhotoModal(photoPath) {
            const modal = document.getElementById('photoModal');
            const modalImage = document.getElementById('modalImage');
            modal.style.display = 'block';
            modalImage.src = photoPath;
            document.body.style.overflow = 'hidden';
        }

        function closePhotoModal() {
            const modal = document.getElementById('photoModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Form submission
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const mood = document.querySelector('input[name="mood"]:checked');
            const content = document.querySelector('textarea[name="content"]').value.trim();

            if (!mood) {
                e.preventDefault();
                alert('Please select your mood! 😊');
                return;
            }

            if (!content) {
                e.preventDefault();
                alert('Please write something in your diary entry! ✏️');
                return;
            }

            // Check if photos are marked for deletion
            const deletedPhotos = document.querySelectorAll('input[name="delete_photos[]"]:checked');
            if (deletedPhotos.length > 0) {
                if (!confirm(`Are you sure you want to delete ${deletedPhotos.length} photo(s)? This action cannot be undone.`)) {
                    e.preventDefault();
                    return;
                }
            }
        });

        function deleteEntry() {
            if (confirm('Are you sure you want to delete this entry and all its photos? This action cannot be undone.')) {
                window.location.href = 'delete_entry.php?id=<?php echo $entry_id; ?>';
            }
        }

        // Auto-save indication
        let hasChanges = false;
        let formSubmitting = false;
        
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('input', function() {
                hasChanges = true;
            });
        });

        // Track form submission
        document.getElementById('editForm').addEventListener('submit', function() {
            formSubmitting = true;
        });

        window.addEventListener('beforeunload', function(e) {
            if (hasChanges && !formSubmitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Sidebar toggle for mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.querySelector('.sidebar-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });

        // Theme functionality
        function toggleThemeModal() {
            const modal = document.getElementById('themeModal');
            modal.classList.add('show');

            // Set current theme as active
            const currentTheme = document.body.getAttribute('data-theme') || 'default';
            document.querySelectorAll('.theme-option').forEach(option => {
                option.classList.remove('active');
                if (option.getAttribute('data-theme') === currentTheme) {
                    option.classList.add('active');
                }
            });
        }

        function closeThemeModal() {
            const modal = document.getElementById('themeModal');
            modal.classList.remove('show');
        }

        function changeTheme(theme) {
            // Apply theme immediately
            document.body.setAttribute('data-theme', theme);

            // Save theme to server
            fetch('save_theme.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        theme: theme
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Theme saved successfully');
                        showNotification('Theme changed successfully! 🎨', 'success');
                    } else {
                        console.error('Failed to save theme');
                        showNotification('Failed to save theme', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error saving theme:', error);
                    showNotification('Error saving theme', 'error');
                });
        }

        // Show notification function
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#F44336' : '#2196F3'};
                color: white;
                border-radius: 8px;
                z-index: 3000;
                font-weight: 500;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                animation: slideInRight 0.3s ease-out;
            `;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideInRight 0.3s ease-out reverse';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 3000);
        }

        // Initialize theme functionality when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Theme option click handlers
            document.querySelectorAll('.theme-option').forEach(option => {
                option.addEventListener('click', function() {
                    const theme = this.getAttribute('data-theme');
                    changeTheme(theme);

                    // Update active state
                    document.querySelectorAll('.theme-option').forEach(opt => opt.classList.remove('active'));
                    this.classList.add('active');

                    // Close modal after a short delay
                    setTimeout(() => {
                        closeThemeModal();
                    }, 500);
                });
            });

            // Close modal when clicking outside
            const themeModal = document.getElementById('themeModal');
            if (themeModal) {
                themeModal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeThemeModal();
                    }
                });
            }

            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeThemeModal();
                    closePhotoModal();
                }
            });
        });
    </script>
</body>

</html>