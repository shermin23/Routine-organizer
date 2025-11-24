<?php
session_start();
include 'config.php';

$redirect_error = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $redirect_error = 'Invalid entry ID provided.';
            break;
        case 'not_found':
            $redirect_error = 'Entry not found or you don\'t have permission to edit it.';
            break;
        case 'deleted':
            $redirect_error = 'Entry has been deleted successfully.';
            break;
    }
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// Handle search and filters (removed category filter)
$search = $_GET['search'] ?? '';
$mood_filter = $_GET['mood'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$sort_by = $_GET['sort'] ?? 'date_desc';

// Build the query
$where_conditions = ['user_id = ?'];
$params = [$user_id];

if (!empty($search)) {
    $where_conditions[] = '(title LIKE ? OR content LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($mood_filter)) {
    $where_conditions[] = 'mood = ?';
    $params[] = $mood_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = 'entry_date >= ?';
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = 'entry_date <= ?';
    $params[] = $date_to;
}

// Sort options
$sort_options = [
    'date_desc' => 'entry_date DESC, created_at DESC',
    'date_asc' => 'entry_date ASC, created_at ASC',
    'title_asc' => 'title ASC',
    'mood_asc' => 'mood ASC'
];

$order_by = $sort_options[$sort_by] ?? $sort_options['date_desc'];

$where_clause = implode(' AND ', $where_conditions);
$sql = "SELECT * FROM diary_entries WHERE $where_clause ORDER BY $order_by";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entries = $stmt->fetchAll();


// Function to get mood emoji and color
function getMoodEmoji($mood)
{
    $moods = [
        'very_happy' => ['emoji' => '😄', 'color' => '#4CAF50'],
        'happy' => ['emoji' => '😊', 'color' => '#8BC34A'],
        'excited' => ['emoji' => '🤩', 'color' => '#9C27B0'],
        'neutral' => ['emoji' => '😐', 'color' => '#FFC107'],
        'anxious' => ['emoji' => '😰', 'color' => '#607D8B'],
        'sad' => ['emoji' => '😢', 'color' => '#FF9800'],
        'angry' => ['emoji' => '😠', 'color' => '#E91E63'],
        'very_sad' => ['emoji' => '😭', 'color' => '#F44336']
    ];
    return $moods[$mood] ?? $moods['neutral'];
}

function getMoodText($mood)
{
    return ucwords(str_replace('_', ' ', $mood));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Entries - Student Routine Organizer</title>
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
            padding-top: 120px; /* Increased from original to give more space below navbar */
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

        /* Tooltip for collapsed sidebar */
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
            border-radius: 8px;
            width: 40px;
            height: 40px;
            cursor: pointer;
            box-shadow: var(--shadow);
        }

        .navbar {
            background: var(--bg-secondary);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 0;
            position: fixed; /* Changed from sticky to fixed */
            top: 0;
            left: var(--sidebar-width-collapsed);
            right: 0;
            z-index: 100;
            box-shadow: var(--shadow);
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .navbar-content {
            max-width: 1200px;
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
            gap: 1rem;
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

        .nav-item:hover,
        .nav-item.active {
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
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: calc(100vh - 120px); /* Adjusted to match body padding */
        }

        .content-wrapper {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-top: 1rem; /* Added padding to ensure title is visible */
        }

        .page-header h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: var(--text-light);
            font-size: 18px;
        }

        .filters-section {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-label {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        .filter-input,
        .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            font-size: 14px;
            transition: var(--transition);
            background: var(--bg-primary);
            color: var(--text-dark);
        }

        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .search-input {
            position: relative;
        }

        .search-input i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .search-input input {
            padding-left: 2.5rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6C757D;
            color: white;
        }

        .btn-secondary:hover {
            background: #5A6268;
            transform: translateY(-2px);
        }

        .entries-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .entries-count {
            color: var(--text-light);
            font-weight: 500;
        }

        .view-toggle {
            display: flex;
            gap: 0.5rem;
        }

        .view-btn {
            padding: 0.5rem;
            border: 2px solid var(--primary-color);
            background: transparent;
            color: var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
        }

        .view-btn.active {
            background: var(--primary-color);
            color: white;
        }

        .entries-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .entries-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .entry-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .entry-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--mood-color, var(--primary-color));
        }

        .entry-card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-4px);
        }

        .entry-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .entry-date-mood {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .entry-date {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 16px;
        }

        .mood-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background: var(--bg-primary);
            font-size: 14px;
            font-weight: 500;
        }

        .mood-emoji {
            font-size: 18px;
        }

        .entry-actions {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            padding: 0.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            background: var(--bg-primary);
            color: var(--text-light);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-1px);
        }

        .entry-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }

        .entry-content {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .entry-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: var(--text-light);
            border-top: 1px solid #F0F0F0;
            padding-top: 1rem;
        }

        .no-entries {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-light);
        }

        .no-entries i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .no-entries h3 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        /* Theme Modal Styles */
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

        .theme-option.active .theme-name,
        .theme-option.active .theme-description {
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

        /* Theme Preview Colors */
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

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
            }

            to {
                transform: translateX(0);
            }
        }

        @media (max-width: 1200px) {
            .filters-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            .filter-group:first-child {
                grid-column: span 2;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 180px; /* Increased mobile padding */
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
                display: block;
            }

            .navbar {
                left: 0;
                height: auto;
                min-height: 70px;
            }

            .main-container {
                margin-left: 0;
                padding: 1rem;
                min-height: calc(100vh - 180px); /* Adjusted for mobile */
            }

            .navbar-content {
                flex-direction: column;
                height: auto;
                padding: 1rem;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .filter-group:first-child {
                grid-column: span 1;
            }

            .entries-grid {
                grid-template-columns: 1fr;
            }

            .entries-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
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

    <div class="main-container">
        <div class="content-wrapper">
            <div class="page-header">
                <h1>📖 My Diary Entries</h1>
                <p>Your personal journey through thoughts and emotions</p>
            </div>

            <div class="filters-section">
                <form method="GET" id="filtersForm">
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label class="filter-label">Search entries</label>
                            <div class="search-input">
                                <i class="fas fa-search"></i>
                                <input type="text" name="search" class="filter-input" placeholder="Search in titles and content..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">Mood</label>
                            <select name="mood" class="filter-select">
                                <option value="">All moods</option>
                                <option value="very_happy" <?php echo $mood_filter === 'very_happy' ? 'selected' : ''; ?>>😄 Amazing</option>
                                <option value="happy" <?php echo $mood_filter === 'happy' ? 'selected' : ''; ?>>😊 Happy</option>
                                <option value="excited" <?php echo $mood_filter === 'excited' ? 'selected' : ''; ?>>🤩 Excited</option>
                                <option value="neutral" <?php echo $mood_filter === 'neutral' ? 'selected' : ''; ?>>😐 Neutral</option>
                                <option value="anxious" <?php echo $mood_filter === 'anxious' ? 'selected' : ''; ?>>😰 Anxious</option>
                                <option value="sad" <?php echo $mood_filter === 'sad' ? 'selected' : ''; ?>>😢 Sad</option>
                                <option value="angry" <?php echo $mood_filter === 'angry' ? 'selected' : ''; ?>>😠 Angry</option>
                                <option value="very_sad" <?php echo $mood_filter === 'very_sad' ? 'selected' : ''; ?>>😭 Very Sad</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">From Date</label>
                            <input type="date" name="date_from" class="filter-input" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">To Date</label>
                            <input type="date" name="date_to" class="filter-input" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>

                    <div class="filter-buttons" style="margin-top: 1rem; display: flex; justify-content: center; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="view_entries.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear All
                        </a>
                    </div>
                </form>
            </div>

            <div class="entries-header">
                <div class="entries-count">
                    <strong><?php echo count($entries); ?></strong> entries found
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <div class="filter-group" style="margin: 0;">
                        <select name="sort" class="filter-select" onchange="updateSort(this.value)">
                            <option value="date_desc" <?php echo $sort_by === 'date_desc' ? 'selected' : ''; ?>>Newest first</option>
                            <option value="date_asc" <?php echo $sort_by === 'date_asc' ? 'selected' : ''; ?>>Oldest first</option>
                            <option value="title_asc" <?php echo $sort_by === 'title_asc' ? 'selected' : ''; ?>>Title A-Z</option>
                            <option value="mood_asc" <?php echo $sort_by === 'mood_asc' ? 'selected' : ''; ?>>By mood</option>
                        </select>
                    </div>
                    <div class="view-toggle">
                        <button class="view-btn active" id="gridView" onclick="toggleView('grid')">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-btn" id="listView" onclick="toggleView('list')">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>

            <?php if (empty($entries)): ?>
                <div class="no-entries">
                    <i class="fas fa-book-open"></i>
                    <h3>No entries found</h3>
                    <p>Try adjusting your filters or <a href="add_entry.php">create your first entry</a>!</p>
                </div>
            <?php else: ?>
                <div class="entries-grid" id="entriesContainer">
                    <?php foreach ($entries as $entry):
                        $mood_info = getMoodEmoji($entry['mood']);
                    ?>
                        <div class="entry-card" style="--mood-color: <?php echo $mood_info['color']; ?>">
                            <div class="entry-header">
                                <div class="entry-date-mood">
                                    <div class="entry-date">
                                        <?php echo date('F j, Y', strtotime($entry['entry_date'])); ?>
                                    </div>
                                    <div class="mood-indicator">
                                        <span class="mood-emoji"><?php echo $mood_info['emoji']; ?></span>
                                        <span><?php echo getMoodText($entry['mood']); ?></span>
                                    </div>
                                </div>
                                <div class="entry-actions">
                                    <a href="edit_entry.php?id=<?php echo $entry['entry_id']; ?>" class="action-btn" title="Edit entry">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="action-btn" onclick="deleteEntry(<?php echo $entry['entry_id']; ?>)" title="Delete entry">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <?php if (!empty($entry['title'])): ?>
                                <h3 class="entry-title"><?php echo htmlspecialchars($entry['title']); ?></h3>
                            <?php endif; ?>

                            <div class="entry-content">
                                <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
                            </div>

                            <div class="entry-meta">
                                <span>Created: <?php echo date('M j, Y g:i A', strtotime($entry['created_at'])); ?></span>
                                <?php if ($entry['updated_at'] != $entry['created_at']): ?>
                                    <span>Updated: <?php echo date('M j, Y g:i A', strtotime($entry['updated_at'])); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Theme Modal -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-modal-content">
            <div class="theme-modal-header">
                <h3>ðŸŽ¨ Choose Your Theme</h3>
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
        function updateSort(sortValue) {
            const url = new URL(window.location);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }

        function toggleView(viewType) {
            const container = document.getElementById('entriesContainer');
            const gridBtn = document.getElementById('gridView');
            const listBtn = document.getElementById('listView');

            if (viewType === 'grid') {
                container.className = 'entries-grid';
                gridBtn.classList.add('active');
                listBtn.classList.remove('active');
            } else {
                container.className = 'entries-list';
                listBtn.classList.add('active');
                gridBtn.classList.remove('active');
            }
        }

        function deleteEntry(entryId) {
            if (confirm('Are you sure you want to delete this entry? This action cannot be undone.')) {
                window.location.href = `delete_entry.php?id=${entryId}`;
            }
        }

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
                        showNotification('Theme changed successfully! ðŸŽ¨', 'success');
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
                }
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                document.querySelector('input[name="search"]').focus();
            }
        });
    </script>
</body>

</html>