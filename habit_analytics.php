<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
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

// Function to get category icon
function getCategoryIcon($category) {
    $icons = [
        'health' => '🏃',
        'study' => '📚',
        'finance' => '💰',
        'social' => '🤝',
        'personal' => '🌱'
    ];
    return $icons[$category] ?? '📌';
}

// Function to calculate current streak for a habit
function getCurrentStreak($pdo, $habit_id) {
    $query = "
        SELECT track_date, status 
        FROM habit_tracking 
        WHERE habit_id = ? AND track_date <= CURDATE()
        ORDER BY track_date DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$habit_id]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $streak = 0;
    foreach ($records as $record) {
        if ($record['status'] === 'completed') {
            $streak++;
        } else {
            break;
        }
    }
    return $streak;
}

// Update habit statuses before displaying data
$updatedCount = updateHabitStatuses($pdo, $user_id);

// Query 1: Active Habits
$activeHabitsQuery = "
    SELECT h.*, 
           DATEDIFF(h.end_date, CURDATE()) as days_remaining,
           COUNT(ht.track_id) as total_tracked_days,
           SUM(CASE WHEN ht.status = 'completed' THEN 1 ELSE 0 END) as completed_days
    FROM habits h
    LEFT JOIN habit_tracking ht ON h.habit_id = ht.habit_id
    WHERE h.user_id = ? AND h.status = 'active' AND h.end_date >= CURDATE()
    GROUP BY h.habit_id
    ORDER BY h.created_at DESC
";
$stmt = $pdo->prepare($activeHabitsQuery);
$stmt->execute([$user_id]);
$activeHabits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query 2: Summary Statistics
$statsQuery = "
    SELECT 
        COUNT(*) as total_habits,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_habits,
        AVG(CASE WHEN total_days > 0 THEN 
            (SELECT COUNT(*) FROM habit_tracking ht 
             WHERE ht.habit_id = h.habit_id AND ht.status = 'completed') / total_days * 100 
            ELSE 0 END) as avg_completion_rate
    FROM habits h
    WHERE user_id = ?
";
$stmt = $pdo->prepare($statsQuery);
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Query 3: Longest Streak
$longestStreakQuery = "
    SELECT MAX(streak_length) as longest_streak
    FROM (
        SELECT habit_id,
               COUNT(*) as streak_length
        FROM (
            SELECT habit_id, track_date, status,
                   ROW_NUMBER() OVER (PARTITION BY habit_id ORDER BY track_date) - 
                   ROW_NUMBER() OVER (PARTITION BY habit_id, status ORDER BY track_date) as grp
            FROM habit_tracking 
            WHERE status = 'completed'
        ) t
        WHERE status = 'completed'
        GROUP BY habit_id, grp
    ) streaks
    WHERE EXISTS (SELECT 1 FROM habits WHERE habit_id = streaks.habit_id AND user_id = ?)
";
$stmt = $pdo->prepare($longestStreakQuery);
$stmt->execute([$user_id]);
$longestStreak = $stmt->fetchColumn() ?: 0;

// Query 4: Category Distribution
$categoryQuery = "
    SELECT category, COUNT(*) as count
    FROM habits
    WHERE user_id = ?
    GROUP BY category
    ORDER BY count DESC
";
$stmt = $pdo->prepare($categoryQuery);
$stmt->execute([$user_id]);
$categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query 5: Time of Day Completion Rate
$timeCompletionQuery = "
    SELECT h.time_of_day,
           COUNT(ht.track_id) as total_tracked,
           SUM(CASE WHEN ht.status = 'completed' THEN 1 ELSE 0 END) as completed,
           ROUND(SUM(CASE WHEN ht.status = 'completed' THEN 1 ELSE 0 END) / COUNT(ht.track_id) * 100, 1) as completion_rate
    FROM habits h
    LEFT JOIN habit_tracking ht ON h.habit_id = ht.habit_id
    WHERE h.user_id = ?
    GROUP BY h.time_of_day
    HAVING total_tracked > 0
    ORDER BY completion_rate DESC
";
$stmt = $pdo->prepare($timeCompletionQuery);
$stmt->execute([$user_id]);
$timeCompletion = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query 6: Weekly Progress Data
$weeklyProgressQuery = "
    SELECT 
        CONCAT('Week ', WEEK(ht.track_date) - WEEK(CURDATE() - INTERVAL 8 WEEK) + 1) as week_label,
        SUM(CASE WHEN ht.status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN ht.status = 'missed' THEN 1 ELSE 0 END) as missed
    FROM habit_tracking ht
    JOIN habits h ON ht.habit_id = h.habit_id
    WHERE h.user_id = ? 
    AND ht.track_date >= CURDATE() - INTERVAL 8 WEEK
    GROUP BY WEEK(ht.track_date)
    ORDER BY WEEK(ht.track_date)
    LIMIT 8
";
$stmt = $pdo->prepare($weeklyProgressQuery);
$stmt->execute([$user_id]);
$weeklyProgress = $stmt->fetchAll(PDO::FETCH_ASSOC);


// -----------------------------
// 1) Improved updateHabitStatuses
// -----------------------------
function updateHabitStatuses($pdo, $user_id) {
    // 1A) Update by end_date first (same as yours)
    $updateStatusQuery = "
        UPDATE habits 
        SET status = 'completed', updated_at = CURRENT_TIMESTAMP
        WHERE user_id = ? 
          AND status = 'active' 
          AND end_date <= CURDATE()
    ";
    $stmt = $pdo->prepare($updateStatusQuery);
    $stmt->execute([$user_id]);
    $updatedByDate = $stmt->rowCount();

    // 1B) Update by checking tracking rows.
    // NOTE: use DISTINCT ht.track_date to avoid duplicate track rows per date.
    $updateCompletedQuery = "
        UPDATE habits h
        JOIN (
            SELECT h2.habit_id,
                   DATEDIFF(h2.end_date, h2.start_date) + 1 AS total_days_calc,
                   COUNT(DISTINCT ht.track_date) AS tracked_days,
                   COUNT(DISTINCT CASE WHEN ht.status = 'completed' THEN ht.track_date END) AS completed_days
            FROM habits h2
            LEFT JOIN habit_tracking ht ON h2.habit_id = ht.habit_id
            WHERE h2.user_id = ? AND h2.status = 'active'
            GROUP BY h2.habit_id, h2.start_date, h2.end_date
            HAVING tracked_days >= total_days_calc
               AND completed_days >= total_days_calc
        ) AS completed_habits ON completed_habits.habit_id = h.habit_id
        SET h.status = 'completed', h.updated_at = CURRENT_TIMESTAMP
        WHERE h.user_id = ? AND h.status = 'active'
    ";
    $stmt = $pdo->prepare($updateCompletedQuery);
    $stmt->execute([$user_id, $user_id]);
    $updatedByCompletion = $stmt->rowCount();

    return $updatedByDate + $updatedByCompletion;
}

// Run the updater BEFORE fetching finished habits:
$updatedCount = updateHabitStatuses($pdo, $user_id);


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Analytics Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #6366f1;
            --accent-color: #10b981;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --text-light: #6b7280;
            --text-dark: #111827;
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --border-radius: 12px;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 10px 25px -3px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --sidebar-width-collapsed: 80px;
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
            padding-top: 80px;
            margin-left: var(--sidebar-width-collapsed);
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header Section */
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 3rem 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* Section Containers */
        .section {
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Active Habits Section */
        .active-habits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .habit-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-color);
        }

        .habit-card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }

        .habit-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .habit-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .category-icon {
            font-size: 1.5rem;
        }

        .days-left {
            background: var(--warning-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .days-left.negative {
            background: var(--danger-color);
        }

        .habit-description {
            color: var(--text-light);
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .habit-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .streak-count {
            color: var(--accent-color);
            font-weight: 600;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
        }

        .stat-card.total { color: var(--primary-color); }
        .stat-card.completed { color: var(--success-color); }
        .stat-card.rate { color: var(--accent-color); }
        .stat-card.streak { color: var(--warning-color); }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-light);
            font-weight: 500;
        }

        /* Charts Section */
        .charts-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-container {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: center;
            color: var(--text-dark);
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        /* Progress Chart - Full Width */
        .progress-chart-container {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .progress-chart-wrapper {
            position: relative;
            height: 400px;
        }

        /* History Table */
        .history-table-container {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th,
        .history-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .history-table th {
            background: var(--bg-primary);
            font-weight: 600;
            color: var(--text-dark);
        }

        .history-table tbody tr:hover {
            background: var(--bg-primary);
        }

        .success-rate {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .success-rate.high { background: #dcfce7; color: #166534; }
        .success-rate.medium { background: #fef3c7; color: #92400e; }
        .success-rate.low { background: #fecaca; color: #991b1b; }

        /* Footer */
        .motivation-footer {
            text-align: center;
            padding: 3rem 2rem;
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
            color: white;
            border-radius: var(--border-radius);
            margin-top: 3rem;
        }

        .motivation-quote {
            font-size: 1.5rem;
            font-weight: 600;
            font-style: italic;
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            body {
                margin-left: 0;
            }

            .charts-container {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .active-habits-grid {
                grid-template-columns: 1fr;
            }

            .habit-meta {
                grid-template-columns: 1fr;
            }
        }
        .completion-type.perfect {
            color: #22c55e;
            font-weight: bold;
        }

        .completion-type.partial {
            color: #f59e0b;
        }

        .text-muted {
            color: #6b7280;
            font-size: 0.8em;
        }
    </style>
</head>

<body>
    <?php include("side_navbar.php");?>

    <div class="main-container">
        <!-- Header Section -->
        <div class="page-header">
            <h1><i class="fas fa-chart-line"></i> Habit Analytics Dashboard</h1>
            <p>Track your progress and stay motivated!</p>
        </div>

        <!-- Section A: Active Habits -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-fire"></i>
                Active Habits (<?php echo count($activeHabits); ?>)
            </h2>
            
            <div class="active-habits-grid">
                <?php if (empty($activeHabits)): ?>
                    <div class="empty-state">
                        <i class="fas fa-plus-circle"></i>
                        <h3>No Active Habits</h3>
                        <p>Start your journey by creating your first habit!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($activeHabits as $habit): ?>
                        <?php 
                            $currentStreak = getCurrentStreak($pdo, $habit['habit_id']);
                            $daysLeft = $habit['days_remaining'];
                        ?>
                        <div class="habit-card">
                            <div class="habit-header">
                                <div class="habit-title">
                                    <span class="category-icon"><?php echo getCategoryIcon($habit['category']); ?></span>
                                    <span><?php echo htmlspecialchars($habit['title']); ?></span>
                                </div>
                                <span class="days-left <?php echo $daysLeft < 0 ? 'negative' : ''; ?>">
                                    <?php echo $daysLeft >= 0 ? $daysLeft . ' days left' : 'Overdue'; ?>
                                </span>
                            </div>
                            <div class="habit-description">
                                <?php echo htmlspecialchars($habit['description'] ?: 'No description available'); ?>
                            </div>
                            <div class="habit-meta">
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo ucfirst($habit['time_of_day']); ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-fire"></i>
                                    <span class="streak-count"><?php echo $currentStreak; ?> day streak</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section B: Summary & Analysis -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-analytics"></i>
                Summary & Analysis
            </h2>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <i class="fas fa-plus-circle stat-icon"></i>
                    <div class="stat-value"><?php echo $stats['total_habits']; ?></div>
                    <div class="stat-label">Total Habits Created</div>
                </div>

                <div class="stat-card completed">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <div class="stat-value">
                        <?php echo round(!empty($stats['completed_habits']) ? $stats['completed_habits'] : 0, 1); ?>
                    </div>
                    <div class="stat-label">Habits Completed</div>
                </div>

                <div class="stat-card rate">
                    <i class="fas fa-percentage stat-icon"></i>
                    <div class="stat-value"><?php echo round(!empty($stats['avg_completion_rate']) ? $stats['avg_completion_rate'] : 0, 1); ?></div>
                    <div class="stat-label">Average Completion Rate</div>
                </div>

                <div class="stat-card streak">
                    <i class="fas fa-fire stat-icon"></i>
                    <div class="stat-value"><?php echo $longestStreak; ?></div>
                    <div class="stat-label">Longest Streak</div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-container">
                <!-- Pie Chart: Habits by Category -->
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-chart-pie"></i> Habits by Category
                    </div>
                    <div class="chart-wrapper">
                        <?php if (empty($categoryData)): ?>
                            <div class="empty-state">
                                <i class="fas fa-chart-pie"></i>
                                <p>No category data available</p>
                            </div>
                        <?php else: ?>
                            <canvas id="categoryPieChart"></canvas>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Bar Chart: Completion Rate by Time -->
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-chart-bar"></i> Completion Rate by Time
                    </div>
                    <div class="chart-wrapper">
                        <?php if (empty($timeCompletion)): ?>
                            <div class="empty-state">
                                <i class="fas fa-chart-bar"></i>
                                <p>No completion data available</p>
                            </div>
                        <?php else: ?>
                            <canvas id="timeBarChart"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Progress Trend Chart -->
            <div class="progress-chart-container">
                <div class="chart-title">
                    <i class="fas fa-chart-line"></i> Progress Trend Over Time
                </div>
                <div class="progress-chart-wrapper">
                    <?php if (empty($weeklyProgress)): ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-line"></i>
                            <p>No progress data available</p>
                        </div>
                    <?php else: ?>
                        <canvas id="progressLineChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="motivation-footer">
            <div class="motivation-quote">
                "Small steps build big habits! Keep going, you're doing amazing!"
            </div>
        </div>
    </div>

    <script>
        // Chart initialization with real data
        document.addEventListener('DOMContentLoaded', function() {
            // Category Pie Chart
            <?php if (!empty($categoryData)): ?>
            const categoryCtx = document.getElementById('categoryPieChart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($categoryData, 'category')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($categoryData, 'count')); ?>,
                        backgroundColor: [
                            '#22c55e', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
            <?php endif; ?>

            // Time Bar Chart
            <?php if (!empty($timeCompletion)): ?>
            const timeCtx = document.getElementById('timeBarChart').getContext('2d');
            new Chart(timeCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_map('ucfirst', array_column($timeCompletion, 'time_of_day'))); ?>,
                    datasets: [{
                        label: 'Completion Rate (%)',
                        data: <?php echo json_encode(array_column($timeCompletion, 'completion_rate')); ?>,
                        backgroundColor: '#4f46e5',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
            <?php endif; ?>

            // Progress Line Chart
            <?php if (!empty($weeklyProgress)): ?>
            const progressCtx = document.getElementById('progressLineChart').getContext('2d');
            new Chart(progressCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_column($weeklyProgress, 'week_label')); ?>,
                    datasets: [{
                        label: 'Completed',
                        data: <?php echo json_encode(array_column($weeklyProgress, 'completed')); ?>,
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.4
                    }, {
                        label: 'Missed',
                        data: <?php echo json_encode(array_column($weeklyProgress, 'missed')); ?>,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>