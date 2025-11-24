<?php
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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
            /* Main text - white */
            --text-light: #E0E0E0;
            /* Secondary text - light gray */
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
            left: 0;
            width: 100%;
            z-index: 100;
            box-shadow: var(--shadow);
            margin-left: 0;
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

                <?php if (in_array(basename($_SERVER['PHP_SELF']), ['edit_entry.php', 'mood_analytics.php', 'view_entries.php', 'add_entry.php'])): ?>
                    <a href="view_entries.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'view_entries.php' ? 'active' : ''; ?>" data-tooltip="My Journal" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-book-open"></i>
                        <span class="sidebar-item-text">My Journal</span>
                    </a>
                    <a href="mood_analytics.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'mood_analytics.php' ? 'active' : ''; ?>" data-tooltip="Mood Analytics" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-chart-line"></i>
                        <span class="sidebar-item-text">Mood Analytics</span>
                    </a>
                <?php endif; ?>


                <a href="exercise_analytics.php" class="sidebar-item <?= in_array(basename($_SERVER['PHP_SELF']), ['exercise_analytics.php']) ? 'active' : ''; ?>" data-tooltip="Exercise Tracker Dashboard">
                    <i class="fas fa-dumbbell"></i>
                    <span class="sidebar-item-text">Exercise Tracker</span>
                </a>

                <?php if (in_array(basename($_SERVER['PHP_SELF']), ['exercise_update.php','exercise_delete.php', 'exercise_list.php', 'exercise_insert.php', 'exercise_analytics.php'])): ?>
                    <a href="exercise_insert.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'exercise_insert.php' ? 'active' : ''; ?>" data-tooltip="Add Exercise" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-plus-circle"></i>
                        <span class="sidebar-item-text">Add Exercise</span>
                    </a>
                    <a href="exercise_list.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'exercise_list.php' ? 'active' : ''; ?>" data-tooltip="View Exercise" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-list"></i>
                        <span class="sidebar-item-text">View Exercise</span>
                    </a>
                <?php endif; ?>


                <a href="money_tracker.php" class="sidebar-item <?= in_array(basename($_SERVER['PHP_SELF']), ['money_tracker.php']) ? 'active' : ''; ?>" data-tooltip="Money Tracker Dashboard">
                    <i class="fas fa-wallet"></i>
                    <span class="sidebar-item-text">Money Tracker</span>
                </a>

                <?php if (in_array(basename($_SERVER['PHP_SELF']), ['add_transaction.php', 'transaction_list.php', 'edit_transaction.php', 'money_tracker.php'])): ?>
                    <a href="add_transaction.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'add_transaction.php' ? 'active' : ''; ?>" data-tooltip="Add Transaction" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-plus-circle"></i>
                        <span class="sidebar-item-text">Add Transaction</span>
                    </a>
                    <a href="transaction_list.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'transaction_list.php' ? 'active' : ''; ?>" data-tooltip="View Transactions" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-list"></i>
                        <span class="sidebar-item-text">My Transaction</span>
                    </a>
                <?php endif; ?>

                <a href="habit_tracker.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'habit_tracker.php' ? 'active' : ''; ?>" data-tooltip="Habit Tracker">
                    <i class="fas fa-book"></i>
                    <span class="sidebar-item-text">Habit Tracker</span>
                </a>

                <?php if (in_array(basename($_SERVER['PHP_SELF']), ['habit_tracker.php','habit_creation.php', 'habit_analytics.php', 'habit_deletion.php', 'habit_update_status.php'])): ?>
                    <a href="habit_creation.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'habit_creation.php' ? 'active' : ''; ?>" data-tooltip="Habit Creation" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-plus-circle"></i>
                        <span class="sidebar-item-text">Habit Creation</span>
                    </a>
                    <a href="habit_analytics.php" class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'habit_analytics.php' ? 'active' : ''; ?>" data-tooltip="Habit Analytics" style="margin-left: 20px; font-size: 0.9em;">
                        <i class="fas fa-chart-line"></i>
                        <span class="sidebar-item-text">Habit Analytics</span>
                    </a>
                <?php endif; ?>
                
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
                <button class="theme-selector" onclick="toggleThemeModal()">
                    <i class="fas fa-palette"></i>
                </button>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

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


</body>
<script>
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

    // Theme Management System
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

        // Animate module cards on load
        const moduleCards = document.querySelectorAll('.module-card');
        moduleCards.forEach((card, index) => {
            setTimeout(() => {
                card.style.transform = 'translateY(0)';
                card.style.opacity = '1';
            }, index * 150);
        });

        // Animate stat cards on load
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach((card, index) => {
            setTimeout(() => {
                card.style.transform = 'translateY(0)';
                card.style.opacity = '1';
            }, index * 100 + 600);
        });
    });
</script>