<?php
session_start();
include 'config.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch diary records with username
$diaryRecords = $pdo->query("
    SELECT d.entry_id AS entry_id, d.entry_date, d.mood, d.content, u.username
    FROM diary_entries d
    JOIN users u ON d.user_id = u.user_id
    ORDER BY d.entry_date DESC
")->fetchAll(PDO::FETCH_ASSOC);


// Fetch total diary stats
$diary = $pdo->query("SELECT COUNT(*) AS total, MAX(entry_date) AS latest_date FROM diary_entries")->fetch(PDO::FETCH_ASSOC);

// Fetch diary counts grouped by mood
$moodCounts = $pdo->query("SELECT mood, COUNT(*) AS count FROM diary_entries GROUP BY mood")->fetchAll(PDO::FETCH_ASSOC);



// Prepare data for Chart.js
$moods = [];
$counts = [];
foreach ($moodCounts as $m) {
    $moods[] = $m['mood'];
    $counts[] = $m['count'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Diary Summary</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        <h2>Diary Summary</h2>
        <div class="summary-box">
            <strong>Total Entries:</strong> <?= $diary['total'] ?><br>
            <strong>Latest Entry Date:</strong> <?= $diary['latest_date'] ?? 'N/A' ?>
        </div>

        <div class="chart-container">
            <!-- <h3 style="text-align:center; color:#1e88e5; margin-bottom:15px;">Mood Distribution</h3> -->
            <canvas id="moodChart"></canvas>
        </div>

        <script>
            const ctx = document.getElementById('moodChart').getContext('2d');
            const totalDiary = <?= $diary['total'] ?>;
            const moodChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($moods) ?>,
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
                            text: 'Mood Distribution',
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
                        },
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

                        const text = totalDiary;
                        const textX = Math.round((width - ctx.measureText(text).width) / 2);
                        const textY = height / 2;

                        ctx.fillText(text, textX, textY);
                        ctx.save();
                    }
                }]
            });
        </script>

        <h3 style="color:#1e88e5; margin-top:40px;">All Diary Data</h3>
        <div class="summary-box" style="overflow-x:auto;">
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="background:#1e88e5; color:white;">
                        <th style="padding:8px; border:1px solid #ddd;">No</th>
                        <th style="padding:8px; border:1px solid #ddd;">Username</th>
                        <th style="padding:8px; border:1px solid #ddd;">Date</th>
                        <th style="padding:8px; border:1px solid #ddd;">Mood</th>
                        <th style="padding:8px; border:1px solid #ddd;">Content</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; // Initialize row number ?>
                    <?php foreach ($diaryRecords as $d): ?>
                        <tr>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $no++ ?></td> <!-- Row number -->
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['username']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['entry_date'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['mood'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['content']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>



</body>

</html>