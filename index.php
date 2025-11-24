<?php
session_start();
include 'config.php';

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

// Get quick stats for dashboard
$stats = [];

// Diary entries count
$diary_sql = "SELECT COUNT(*) FROM diary_entries WHERE user_id = ?";
$diary_stmt = $pdo->prepare($diary_sql);
$diary_stmt->execute([$user_id]);
$stats['diary_entries'] = $diary_stmt->fetchColumn();

// Recent mood
$recent_mood_sql = "SELECT mood FROM diary_entries WHERE user_id = ? ORDER BY entry_date DESC, created_at DESC LIMIT 1";
$recent_mood_stmt = $pdo->prepare($recent_mood_sql);
$recent_mood_stmt->execute([$user_id]);
$stats['recent_mood'] = $recent_mood_stmt->fetchColumn();

// Money tracker balance
$query = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) AS balance
    FROM transactions
    WHERE user_id = ?");
$query->execute([$_SESSION['user_id']]);
$stats['money_balance'] = $query->fetchColumn();

// ---- Fetch exercise records for the user
$sql = "SELECT * FROM exercise WHERE user_id = ? ORDER BY date DESC, time DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_exercises = count($exercises);

// ---- Fetch Category Champion (category with most habits)
$sql = "SELECT category, COUNT(*) as cnt 
        FROM habits 
        WHERE user_id = ? 
        GROUP BY category 
        ORDER BY cnt DESC 
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$categoryChampion = $stmt->fetch(PDO::FETCH_ASSOC);

$champion_category = $categoryChampion['category'] ?? 'None';
$champion_count = $categoryChampion['cnt'] ?? 0;

// ---- Fetch total habits for the user
$sql = "SELECT * FROM habits WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$habits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_habits = count($habits);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Routine Organizer - Dashboard</title>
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
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --shadow-hover: 0 8px 30px rgba(0,0,0,0.12);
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
            --text-dark: #FFFFFF;          /* Main text - white */
            --text-light: #E0E0E0;         /* Secondary text - light gray */
            --shadow: 0 4px 20px rgba(255,255,255,0.05);
            --shadow-hover: 0 8px 30px rgba(255,255,255,0.1);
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
        }

        /* Hover Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width-collapsed);
            height: 100vh;
            background: var(--bg-secondary);
            border-right: 1px solid rgba(0,0,0,0.05);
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
            border-bottom: 1px solid rgba(0,0,0,0.05);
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
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
            margin-left: var(--sidebar-width-collapsed);
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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

        .nav-item:hover, .nav-item.active {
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
            min-height: calc(100vh - 70px);
        }

        .content-wrapper {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .hero-section {
            text-align: center;
            margin-bottom: 3rem;
            padding: 3rem 0;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: var(--border-radius);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="white" opacity="0.1"><path d="M0,0 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z"/></svg>');
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }

        .modules-section {
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 2rem;
            color: var(--text-dark);
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .module-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .module-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--module-color);
        }

        .module-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--module-color);
        }

        .module-card.available {
            --module-color: #4CAF50;
        }

        .module-card.available:hover {
            background: linear-gradient(135deg, #4CAF50, #81C784);
            color: white;
        }

        .module-card.exercise {
            --module-color: #FF7043;
        }

        .module-card.money {
            --module-color: #4FC3F7;
        }

        .module-card.habit {
            --module-color: #9C27B0;
        }

        .module-card.coming-soon:hover {
            background: linear-gradient(135deg, var(--module-color), var(--module-color));
            color: white;
        }

        .module-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--module-color);
        }

        .module-card:hover .module-icon {
            color: white;
        }

        .module-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }

        .module-card:hover .module-title {
            color: white;
        }

        .module-description {
            color: var(--text-light);
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .module-card:hover .module-description {
            color: white;
            opacity: 0.9;
        }

        .module-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--module-color);
            color: white;
            font-size: 12px;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-weight: 600;
        }

        .module-stats {
            font-size: 2rem;
            font-weight: 700;
            color: var(--module-color);
            margin-bottom: 0.5rem;
        }

        .module-card:hover .module-stats {
            color: white;
        }

        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--stat-color, var(--primary-color));
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--stat-color, var(--primary-color));
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-light);
            font-weight: 500;
            font-size: 1.1rem;
        }

        .recent-activity {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            max-width: 800px;
            margin: 0 auto;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: var(--bg-primary);
            border-radius: 12px;
        }

        .activity-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .activity-content {
            flex: 1;
            text-align: left;
        }

        .activity-title {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
        }

        .activity-time {
            font-size: 1rem;
            color: var(--text-light);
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
            opacity: 0;
            transition: opacity 0.3s ease-out;
        }

        .theme-modal.show {
            display: flex !important;
            align-items: center;
            justify-content: center;
            opacity: 1;
        }

        .theme-modal.closing {
            animation: fadeOut 0.3s ease-out forwards;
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
            transform: translateY(30px);
            opacity: 0;
            transition: all 0.3s ease-out;
        }

        .theme-modal.show .theme-modal-content {
            transform: translateY(0);
            opacity: 1;
        }

        .theme-modal.closing .theme-modal-content {
            animation: slideDown 0.3s ease-out forwards;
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
            from { opacity: 0; }
            to { opacity: 1; }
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

        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        @keyframes slideDown {
            from { 
                opacity: 1;
                transform: translateY(0);
            }
            to { 
                opacity: 0;
                transform: translateY(30px);
            }
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @media (max-width: 768px) {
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
                margin-left: 0;
            }
            
            .main-container {
                margin-left: 0;
                padding: 1rem;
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
            
            .hero-title {
                font-size: 2rem;
            }
            
            .modules-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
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
<body data-theme="<?php echo $user_theme; ?>">
    <!-- Mobile Sidebar Toggle -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Hover Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <i class="fas fa-graduation-cap"></i>
                <span class="sidebar-logo-text">Student Organizer</span>
            </a>
        </div>
        
        <nav class="sidebar-nav">
            <div class="sidebar-section">
                <div class="sidebar-section-title">Quick Access</div>
                <a href="index.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" data-tooltip="Dashboard">
                    <i class="fas fa-home"></i>
                    <span class="sidebar-item-text">Dashboard</span>
                </a>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Modules</div>
                <a href="add_entry.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_entry.php' ? 'active' : ''; ?>" data-tooltip="Diary Journal">
                    <i class="fas fa-book"></i>
                    <span class="sidebar-item-text">Diary Journal</span>
                </a>
                <a href="exercise_analytics.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'exercise_analytics.php' ? 'active' : ''; ?>" data-tooltip="Exercise Tracker">
                    <i class="fas fa-dumbbell"></i>
                    <span class="sidebar-item-text">Exercise Tracker</span>
                </a>
                <a href="money_tracker.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'money_tracker.php' ? 'active' : ''; ?>" data-tooltip="Money Tracker">
                    <i class="fas fa-wallet"></i>
                    <span class="sidebar-item-text">Money Tracker</span>
                </a>
                <a href="habit_tracker.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'habit_tracker.php' ? 'active' : ''; ?>" data-tooltip="Habit Tracker">
                    <i class="fas fa-check-circle"></i>
                    <span class="sidebar-item-text">Habit Tracker</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Top Navbar -->
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="logo">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            
            <div class="nav-links">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                </div>
                <button class="theme-selector" id="themeButton" title="Change Theme">
                    <i class="fas fa-palette"></i>
                </button>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <div class="content-wrapper">
            <div class="hero-section">
                <div class="hero-content">
                    <h1 class="hero-title">Welcome Back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 🎓</h1>
                    <p class="hero-subtitle">Your personal growth journey starts here - choose a module to begin</p>
                </div>
            </div>

            <div class="modules-section">
                <h2 class="section-title">Choose Your Module</h2>
                <div class="modules-grid">
                    <!-- 1. Exercise Tracker Module -->
                    <div class="module-card exercise coming-soon" onclick="window.location.href='exercise_analytics.php'">
                        <div class="module-icon">
                            <i class="fas fa-dumbbell"></i>
                        </div>
                        <div class="module-stats"><?= $total_exercises ?></div>
                        <h3 class="module-title">Exercise Tracker</h3>
                        <p class="module-description">Log your workouts, track your fitness progress, and stay motivated on your health journey.</p>
                    </div>
                    
                    <!-- 2. Diary Journal Module (Available) -->
                    <div class="module-card available" onclick="window.location.href='add_entry.php'">
                        <div class="module-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="module-stats"><?php echo $stats['diary_entries']; ?></div>
                        <h3 class="module-title">Diary Journal</h3>
                        <p class="module-description">Record your thoughts, emotions, and daily experiences. Track your mood patterns and reflect on your journey.</p>
                    </div>
                    
                    <!-- 3. Money Tracker Module -->
                    <div class="module-card money available" onclick="window.location.href='money_tracker.php'">
                        <div class="module-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div class="module-stats">
                            RM <?php echo number_format($stats['money_balance'], 2); ?>
                        </div>
                        <h3 class="module-title">Money Tracker</h3>
                        <p class="module-description">Manage your finances, track expenses, and build better spending habits as a student.</p>
                    </div>

                    <!-- 4. Habit Tracker Module -->
                    <div class="module-card habit coming-soon" onclick="window.location.href='habit_tracker.php'">
                        <div class="module-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="module-stats">
                            <?= $total_habits ?>
                        </div>
                        <h3 class="module-title">Habit Tracker</h3>
                        <p class="module-description">Build positive habits, break bad ones, and track your daily progress towards your goals.</p>
                    </div>
                </div>
            </div>

            <div class="quick-stats">
                <div class="stat-card" style="--stat-color: #FF7043;">
                    <div class="stat-icon">💪</div>
                    <div class="stat-number"><?= $total_exercises ?></div>
                    <div class="stat-label">Workouts Logged</div>
                </div>
                <div class="stat-card" style="--stat-color: #4CAF50;">
                    <div class="stat-icon">📖</div>
                    <div class="stat-number"><?php echo $stats['diary_entries']; ?></div>
                    <div class="stat-label">Diary Entries</div>
                </div>
                <!-- Money Stats -->
                <div class="stat-card" style="--stat-color: #4FC3F7;">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number">
                        RM <?php echo number_format($stats['money_balance'], 2); ?>
                    </div>
                    <div class="stat-label">Balance</div>
                </div>
                <div class="stat-card" style="--stat-color: #a65ab4ff;">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-number">
                        <?= $champion_category ?>
                    </div>
                    <div class="stat-label">Your Strongest Habit Arena</div>
                </div>
            </div>

        </div>
    </div>

    <!-- Theme Modal -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-modal-content">
            <div class="theme-modal-header">
                <h3>🎨 Choose Your Theme</h3>
                <button class="theme-modal-close" id="closeModalBtn" title="Close">&times;</button>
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
    console.log('🔧 Theme system loading...');

    // Theme Management System - Simplified and Debug-Friendly
    let themeModal = null;
    let themeButton = null;
    let closeBtn = null;

    // Initialize theme functionality
    function initThemeSystem() {
        console.log('🚀 Initializing theme system...');
        
        // Get DOM elements
        themeModal = document.getElementById('themeModal');
        themeButton = document.getElementById('themeButton') || document.querySelector('.theme-selector');
        closeBtn = document.getElementById('closeModalBtn') || document.querySelector('.theme-modal-close');
        
        // Debug: Check if elements exist
        console.log('Theme Modal:', themeModal ? '✅ Found' : '❌ Missing');
        console.log('Theme Button:', themeButton ? '✅ Found' : '❌ Missing');
        console.log('Close Button:', closeBtn ? '✅ Found' : '❌ Missing');
        
        if (!themeModal) {
            console.error('❌ Theme modal not found! Make sure the modal HTML exists.');
            return;
        }
        
        if (!themeButton) {
            console.error('❌ Theme button not found! Make sure the button has id="themeButton"');
            return;
        }
        
        // Add event listeners
        setupEventListeners();
        setupThemeOptions();
        
        console.log('✅ Theme system initialized successfully!');
    }

    function setupEventListeners() {
        // Theme button click
        themeButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('🎨 Theme button clicked!');
            openThemeModal();
        });
        
        // Close button click
        if (closeBtn) {
            closeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('❌ Close button clicked!');
                closeThemeModal();
            });
        }
        
        // Click outside modal to close
        themeModal.addEventListener('click', function(e) {
            if (e.target === themeModal) {
                console.log('🖱️ Clicked outside modal, closing...');
                closeThemeModal();
            }
        });
        
        // Escape key to close
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && themeModal.classList.contains('show')) {
                console.log('⌨️ Escape key pressed, closing modal...');
                closeThemeModal();
            }
        });
    }

    function setupThemeOptions() {
        const themeOptions = document.querySelectorAll('.theme-option');
        console.log(`🎭 Found ${themeOptions.length} theme options`);
        
        themeOptions.forEach((option, index) => {
            const theme = option.getAttribute('data-theme');
            console.log(`Theme option ${index + 1}: ${theme}`);
            
            option.addEventListener('click', function() {
                console.log(`🎨 Selected theme: ${theme}`);
                changeTheme(theme);
                updateActiveTheme();
                
                // Close modal after short delay
                setTimeout(() => {
                    closeThemeModal();
                }, 500);
            });
        });
        
        // Set initial active theme
        updateActiveTheme();
    }

    function openThemeModal() {
        console.log('🔓 Opening theme modal...');
        themeModal.style.display = 'flex';
        
        // Force reflow to ensure display change takes effect
        themeModal.offsetHeight;
        
        themeModal.classList.add('show');
        updateActiveTheme();
        console.log('✅ Theme modal opened!');
    }

    function closeThemeModal() {
        console.log('🔒 Closing theme modal...');
        
        // Add closing animation
        themeModal.classList.add('closing');
        
        // Remove show class after animation
        setTimeout(() => {
            themeModal.classList.remove('show', 'closing');
            themeModal.style.display = 'none';
            console.log('✅ Theme modal closed!');
        }, 300);
    }

    function updateActiveTheme() {
        const currentTheme = document.body.getAttribute('data-theme') || 'default';
        console.log(`🎯 Current theme: ${currentTheme}`);
        
        const themeOptions = document.querySelectorAll('.theme-option');
        themeOptions.forEach(option => {
            option.classList.remove('active');
            if (option.getAttribute('data-theme') === currentTheme) {
                option.classList.add('active');
                console.log(`✅ Marked ${currentTheme} as active`);
            }
        });
    }

    function changeTheme(theme) {
        console.log(`🎨 Changing theme to: ${theme}`);
        
        // Apply theme immediately
        document.body.setAttribute('data-theme', theme);
        
        // Save to server
        saveTheme(theme);
    }

    async function saveTheme(theme) {
        try {
            console.log(`💾 Saving theme to server: ${theme}`);
            
            const response = await fetch('save_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme: theme })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Theme saved successfully!');
                showNotification(`Theme changed to ${theme}! 🎨`, 'success');
            } else {
                console.error('❌ Server returned error:', data);
                showNotification('Failed to save theme', 'error');
            }
        } catch (error) {
            console.error('❌ Error saving theme:', error);
            showNotification('Error saving theme', 'error');
        }
    }

    function showNotification(message, type = 'info') {
        // Remove existing notifications
        const existing = document.querySelectorAll('.theme-notification');
        existing.forEach(notif => notif.remove());
        
        const notification = document.createElement('div');
        notification.className = 'theme-notification';
        
        const colors = {
            success: '#4CAF50',
            error: '#F44336',
            info: '#2196F3'
        };
        
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            background: ${colors[type]};
            color: white;
            border-radius: 8px;
            z-index: 10000;
            font-weight: 500;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            animation: slideInRight 0.3s ease-out;
            max-width: 300px;
        `;
        
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideInRight 0.3s ease-out reverse';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, 3000);
        
        console.log(`📢 Notification: ${message}`);
    }

    // Sidebar functionality
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
            sidebar.classList.toggle('active');
            console.log('📱 Sidebar toggled');
        }
    }

    // Close sidebar when clicking outside
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        
        if (window.innerWidth <= 768 && sidebar && sidebarToggle &&
            !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    });

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThemeSystem);
    } else {
        // DOM is already ready
        initThemeSystem();
    }

    // Backup initialization after a delay
    setTimeout(() => {
        if (!themeButton) {
            console.log('🔄 Backup initialization...');
            initThemeSystem();
        }
    }, 1000);

    console.log('🔧 Theme system script loaded!');
    </script>
</body>
</html>