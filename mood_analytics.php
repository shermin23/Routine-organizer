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

// Get mood data for the last 30 days
$mood_flow_sql = "SELECT entry_date, mood FROM diary_entries 
                  WHERE user_id = ? AND entry_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  ORDER BY entry_date ASC";
$mood_flow_stmt = $pdo->prepare($mood_flow_sql);
$mood_flow_stmt->execute([$user_id]);
$mood_flow_data = $mood_flow_stmt->fetchAll();

// Get mood statistics
$mood_stats_sql = "SELECT mood, COUNT(*) as count FROM diary_entries 
                   WHERE user_id = ? AND entry_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   GROUP BY mood ORDER BY count DESC";
$mood_stats_stmt = $pdo->prepare($mood_stats_sql);
$mood_stats_stmt->execute([$user_id]);
$mood_stats = $mood_stats_stmt->fetchAll();

// Get insights
$total_entries = count($mood_flow_data);
$happy_days = count(array_filter($mood_flow_data, function ($entry) {
    return in_array($entry['mood'], ['very_happy', 'happy', 'excited']);
}));
$happiness_rate = $total_entries > 0 ? round(($happy_days / $total_entries) * 100) : 0;

// Most common mood
$most_common_mood = $mood_stats[0]['mood'] ?? 'neutral';

// Calculate weekly averages for trend
$weekly_sql = "SELECT 
                   WEEK(entry_date) as week_number,
                   DATE(entry_date) as date,
                   AVG(CASE 
                       WHEN mood = 'very_happy' THEN 5
                       WHEN mood = 'happy' THEN 4
                       WHEN mood = 'excited' THEN 4
                       WHEN mood = 'neutral' THEN 3
                       WHEN mood = 'anxious' THEN 2
                       WHEN mood = 'sad' THEN 2
                       WHEN mood = 'angry' THEN 1
                       WHEN mood = 'very_sad' THEN 1
                       ELSE 3
                   END) as avg_mood
               FROM diary_entries 
               WHERE user_id = ? AND entry_date >= DATE_SUB(NOW(), INTERVAL 4 WEEK)
               GROUP BY DATE(entry_date)
               ORDER BY entry_date ASC";
$weekly_stmt = $pdo->prepare($weekly_sql);
$weekly_stmt->execute([$user_id]);
$weekly_data = $weekly_stmt->fetchAll();

// Prepare data for JavaScript
$mood_trend_data = [];
foreach ($weekly_data as $data) {
    $mood_trend_data[] = [
        'date' => $data['date'],
        'mood_score' => round($data['avg_mood'], 2)
    ];
}

$mood_distribution_data = [];
foreach ($mood_stats as $stat) {
    $mood_distribution_data[] = [
        'mood' => $stat['mood'],
        'count' => $stat['count']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mood Analytics - Student Routine Organizer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            padding-top: 70px;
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
            position: fixed;
            top: 0;
            left: var(--sidebar-width-collapsed);
            right: 0;
            z-index: 100;
            box-shadow: var(--shadow);
            height: 70px;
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
            flex-wrap: wrap;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-light);
            font-weight: 500;
            transition: var(--transition);
            font-size: 14px;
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
            gap: 8px;
            padding: 6px 12px;
            background: var(--bg-primary);
            border-radius: 12px;
            font-weight: 500;
            font-size: 14px;
        }

        .theme-selector {
            background: var(--bg-primary);
            border: none;
            border-radius: 12px;
            width: 36px;
            height: 36px;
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

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-top: 1rem;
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

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-light);
            font-weight: 500;
        }

        .analytics-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }

        .card-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 1rem;
        }

        .mood-distribution {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .mood-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-primary);
            border-radius: 12px;
            transition: var(--transition);
        }

        .mood-item:hover {
            transform: translateY(-2px);
            background: var(--primary-color);
            color: white;
        }

        .mood-emoji {
            font-size: 2rem;
        }

        .mood-info {
            display: flex;
            flex-direction: column;
        }

        .mood-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .mood-count {
            font-size: 14px;
            opacity: 0.8;
        }

        .insights-section {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .insights-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .insight-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: var(--bg-primary);
            border-radius: 12px;
        }

        .insight-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .insight-content h4 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-size: 16px;
        }

        .insight-content p {
            color: var(--text-light);
            font-size: 14px;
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
            .analytics-section {
                grid-template-columns: 1fr;
            }

            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 120px;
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

            .stats-overview {
                grid-template-columns: 1fr;
            }

            .mood-distribution {
                grid-template-columns: 1fr;
            }

            .insights-grid {
                grid-template-columns: 1fr;
            }

            .theme-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .theme-modal-content {
                margin: 1rem;
                padding: 1.5rem;
            }

            .page-header {
                padding-top: 0.5rem;
            }
        }
    </style>
</head>

<?php include("side_navbar.php"); ?>

<body data-theme="<?php echo $user_theme; ?>">

    <div class="main-container">
        <div class="content-wrapper">
            <div class="page-header">
                <h1>📊 Mood Analytics</h1>
                <p>Track your emotional journey over time</p>
            </div>

            <div class="stats-overview">
                <div class="stat-card">
                    <div class="stat-icon">📖</div>
                    <div class="stat-number"><?php echo $total_entries; ?></div>
                    <div class="stat-label">Total Entries</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">😊</div>
                    <div class="stat-number"><?php echo $happiness_rate; ?>%</div>
                    <div class="stat-label">Happiness Rate</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🌟</div>
                    <div class="stat-number"><?php echo $happy_days; ?></div>
                    <div class="stat-label">Happy Days</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-number"><?php echo count($weekly_data); ?></div>
                    <div class="stat-label">Days Tracked</div>
                </div>
            </div>

            <div class="analytics-section">
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i>
                        Mood Trend - Last 30 Days
                    </h3>
                    <div class="chart-container">
                        <canvas id="moodTrendChart"></canvas>
                    </div>
                    <p style="text-align: center; color: var(--text-light); font-size: 14px;">
                        Your emotional journey over the past month
                    </p>
                </div>

                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Mood Distribution
                    </h3>
                    <div class="mood-distribution">
                        <?php
                        $mood_emojis = [
                            'very_happy' => '😄',
                            'happy' => '😊',
                            'excited' => '🤩',
                            'neutral' => '😐',
                            'anxious' => '😰',
                            'sad' => '😢',
                            'angry' => '😠',
                            'very_sad' => '😭'
                        ];

                        foreach ($mood_stats as $mood_stat):
                            $mood = $mood_stat['mood'];
                            $count = $mood_stat['count'];
                            $emoji = $mood_emojis[$mood] ?? '😐';
                            $percentage = $total_entries > 0 ? round(($count / $total_entries) * 100) : 0;
                        ?>
                            <div class="mood-item">
                                <div class="mood-emoji"><?php echo $emoji; ?></div>
                                <div class="mood-info">
                                    <div class="mood-name"><?php echo ucwords(str_replace('_', ' ', $mood)); ?></div>
                                    <div class="mood-count"><?php echo $count; ?> times (<?php echo $percentage; ?>%)</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="insights-section">
                <h3 class="card-title">
                    <i class="fas fa-lightbulb"></i>
                    Key Insights
                </h3>
                <div class="insights-grid">
                    <div class="insight-item">
                        <div class="insight-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="insight-content">
                            <h4>Most Common Mood</h4>
                            <p>You feel <?php echo ucwords(str_replace('_', ' ', $most_common_mood)); ?> most often in your entries</p>
                        </div>
                    </div>

                    <div class="insight-item">
                        <div class="insight-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="insight-content">
                            <h4>Happiness Trend</h4>
                            <p><?php echo $happiness_rate >= 70 ? 'You\'re maintaining great emotional wellness!' : 'Consider focusing on activities that boost your mood'; ?></p>
                        </div>
                    </div>

                    <div class="insight-item">
                        <div class="insight-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="insight-content">
                            <h4>Journaling Consistency</h4>
                            <p><?php echo $total_entries >= 20 ? 'Excellent! You\'re very consistent with journaling' : 'Try to journal more regularly for better insights'; ?></p>
                        </div>
                    </div>

                    <div class="insight-item">
                        <div class="insight-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="insight-content">
                            <h4>Emotional Balance</h4>
                            <p><?php
                                $negative_moods = count(array_filter($mood_flow_data, function ($entry) {
                                    return in_array($entry['mood'], ['sad', 'very_sad', 'angry', 'anxious']);
                                }));
                                echo $negative_moods <= ($total_entries * 0.3) ? 'You maintain good emotional balance' : 'Consider self-care activities to improve mood';
                                ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Theme Modal -->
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
        // Prepare data for charts
        const moodTrendData = <?php echo json_encode($mood_trend_data); ?>;
        const moodDistributionData = <?php echo json_encode($mood_distribution_data); ?>;

        // Create mood trend chart
        const ctx = document.getElementById('moodTrendChart').getContext('2d');
        const moodTrendChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: moodTrendData.map(item => {
                    const date = new Date(item.date);
                    return date.toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric'
                    });
                }),
                datasets: [{
                    label: 'Mood Score',
                    data: moodTrendData.map(item => item.mood_score),
                    borderColor: 'rgb(76, 175, 80)',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgb(76, 175, 80)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5,
                        ticks: {
                            stepSize: 1,
                            callback: function(value) {
                                const moodLabels = {
                                    1: 'Very Sad',
                                    2: 'Sad',
                                    3: 'Neutral',
                                    4: 'Happy',
                                    5: 'Very Happy'
                                };
                                return moodLabels[value] || value;
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    }
                },
                elements: {
                    point: {
                        hoverBackgroundColor: 'rgb(76, 175, 80)'
                    }
                }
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
                }
            });
        });
    </script>
</body>

</html>