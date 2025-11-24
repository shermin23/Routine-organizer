<?php
session_start();
include 'config.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch total habit entries
$habit = $pdo->query("SELECT COUNT(*) AS total, MAX(created_at) AS latest_date FROM habits")->fetch(PDO::FETCH_ASSOC);

// Fetch habit counts grouped by habit_name
$habitCounts = $pdo->query("SELECT category, COUNT(*) AS count FROM habits GROUP BY category")->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$habits = [];
$counts = [];
foreach ($habitCounts as $h) {
    $habits[] = $h['category'];
    $counts[] = $h['count'];
}

// Fetch all habit records with username
$habitRecords = $pdo->query("
    SELECT h.*, u.username
    FROM habits h
    JOIN users u ON h.user_id = u.user_id
    ORDER BY h.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Habits Summary</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            background: #f5f7fa;
        }

        .main {
            margin-left: 220px;
            padding: 20px;
        }

        h2 {
            color: #1e88e5;
        }

        .summary-box {
            background: #fff;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
        }

        .chart-container {
            width: 400px;
            height: 400px;
            margin: 40px auto;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <div class="main">
        <h2>Habits Summary</h2>
        <div class="summary-box">
            <strong>Total Entries:</strong> <?= $habit['total'] ?><br>
            <strong>Latest Entry Date:</strong> <?= $habit['latest_date'] ?? 'N/A' ?>
        </div>

        <div class="chart-container">
            <canvas id="habitChart"></canvas>
        </div>

        <script>
            const ctx = document.getElementById('habitChart').getContext('2d');
            const totalHabit = <?= $habit['total'] ?>;
            const habitChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($habits) ?>,
                    datasets: [{
                        data: <?= json_encode($counts) ?>,
                        backgroundColor: [
                            '#1e88e5', '#ff6384', '#ffcd56', '#4bc0c0', '#9966ff', '#ff9f40'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        title: {
                            display: true,
                            text: 'Habit Distribution',
                            font: {
                                size: 18,
                                weight: '600'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.raw;
                                }
                            }
                        }
                    }
                },
                plugins: [{
                    id: 'totalText',
                    beforeDraw: function(chart) {
                        const width = chart.width,
                            height = chart.height,
                            ctx = chart.ctx;
                        ctx.restore();
                        const fontSize = (height / 114).toFixed(2);
                        ctx.font = fontSize + "em sans-serif";
                        ctx.textBaseline = "middle";
                        const text = totalHabit;
                        const textX = Math.round((width - ctx.measureText(text).width) / 2);
                        const textY = height / 2 - 10;
                        ctx.fillText(text, textX, textY);
                        ctx.save();
                    }
                }]
            });
        </script>

        <h3 style="color:#1e88e5; margin-top:40px;">All Money Data</h3>
        <div class="summary-box" style="overflow-x:auto;">
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="background:#1e88e5; color:white;">
                        <th style="padding:8px; border:1px solid #ddd;">No</th>
                        <th style="padding:8px; border:1px solid #ddd;">Username</th>
                        <th style="padding:8px; border:1px solid #ddd;">Title</th>
                        <th style="padding:8px; border:1px solid #ddd;">Description</th>
                        <th style="padding:8px; border:1px solid #ddd;">Category</th>
                        <th style="padding:8px; border:1px solid #ddd;">Type</th>
                        <th style="padding:8px; border:1px solid #ddd;">Time of Day</th>
                        <th style="padding:8px; border:1px solid #ddd;">Start Date</th>
                        <th style="padding:8px; border:1px solid #ddd;">End Date</th>
                        <th style="padding:8px; border:1px solid #ddd;">Status</th>
                        <th style="padding:8px; border:1px solid #ddd;">Total Days</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; // Initialize row number 
                    ?>
                    <?php foreach ($habitRecords  as $d): ?>
                        <tr>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $no++ ?></td> <!-- Row number -->
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['username']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['title'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['description']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['category']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['type']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['time_of_day']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['start_date']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['end_date']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['status']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['total_days']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>