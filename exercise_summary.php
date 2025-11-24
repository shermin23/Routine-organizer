<?php
session_start();
include 'config.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch total exercise stats
$exercise = $pdo->query("SELECT COUNT(*) AS total, MAX(date) AS latest_date FROM exercise")->fetch(PDO::FETCH_ASSOC);

// Fetch exercise counts grouped by exercise_type
$typeCounts = $pdo->query("SELECT exercise_type, COUNT(*) AS count FROM exercise GROUP BY exercise_type")->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$types = [];
$counts = [];
foreach ($typeCounts as $t) {
    $types[] = $t['exercise_type'];
    $counts[] = $t['count'];
}

// Fetch all exercise records with username
$exerciseRecords = $pdo->query("
    SELECT e.id, e.date, e.exercise_type, e.duration_minutes, u.username
    FROM exercise e
    JOIN users u ON e.user_id = u.user_id
    ORDER BY e.date DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Exercise Summary</title>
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
        <h2>Exercise Summary</h2>
        <div class="summary-box">
            <strong>Total Entries:</strong> <?= $exercise['total'] ?><br>
            <strong>Latest Entry Date:</strong> <?= $exercise['latest_date'] ?? 'N/A' ?>
        </div>

        <div class="chart-container">
            <canvas id="typeChart"></canvas>
        </div>

        <script>
            const ctx = document.getElementById('typeChart').getContext('2d');
            const totalExercise = <?= $exercise['total'] ?>;
            const typeChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($types) ?>,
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
                            text: 'Exercise Type Distribution',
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
                        const width = chart.width;
                        const height = chart.height;
                        const ctx = chart.ctx;
                        ctx.restore();
                        const fontSize = (height / 114).toFixed(2);
                        ctx.font = fontSize + "em sans-serif";
                        ctx.textBaseline = "middle";

                        const text = totalExercise;
                        const textX = Math.round((width - ctx.measureText(text).width) / 2);
                        const textY = height / 2 - 10;

                        ctx.fillText(text, textX, textY);
                        ctx.save();
                    }
                }]
            });
        </script>

        <h3 style="color:#1e88e5; margin-top:40px;">All Exercise Data</h3>
        <div class="summary-box" style="overflow-x:auto;">
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="background:#1e88e5; color:white;">
                        <th style="padding:8px; border:1px solid #ddd;">No</th>
                        <th style="padding:8px; border:1px solid #ddd;">Username</th>
                        <th style="padding:8px; border:1px solid #ddd;">Date</th>
                        <th style="padding:8px; border:1px solid #ddd;">Exercise Type</th>
                        <th style="padding:8px; border:1px solid #ddd;">Duration(mins)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; // Initialize row number ?>
                    <?php foreach ($exerciseRecords as $d): ?>
                        <tr>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $no++ ?></td> <!-- Row number -->
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['username']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['date'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['exercise_type'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['duration_minutes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>