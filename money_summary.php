<?php
session_start();
include 'config.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch total money entries
$money = $pdo->query("SELECT COUNT(*) AS total, MAX(date) AS latest_date FROM transactions")->fetch(PDO::FETCH_ASSOC);

// Fetch income counts grouped by category
$incomeCounts = $pdo->query("
    SELECT mc.name, COUNT(t.id) AS count
    FROM transactions t
    JOIN money_categories mc ON t.category_id = mc.id
    WHERE mc.type = 'income'
    GROUP BY mc.name
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch expense counts grouped by category
$expenseCounts = $pdo->query("
    SELECT mc.name, COUNT(t.id) AS count
    FROM transactions t
    JOIN money_categories mc ON t.category_id = mc.id
    WHERE mc.type = 'expense'
    GROUP BY mc.name
")->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$incomeLabels = [];
$incomeData = [];
foreach ($incomeCounts as $c) {
    $incomeLabels[] = $c['name'];
    $incomeData[] = $c['count'];
}

$expenseLabels = [];
$expenseData = [];
foreach ($expenseCounts as $c) {
    $expenseLabels[] = $c['name'];
    $expenseData[] = $c['count'];
}

// Fetch all transaction records with proper category name and type
$moneyRecords = $pdo->query("
    SELECT t.*, mc.name AS category_name, mc.type AS category_type, u.username
    FROM transactions t
    JOIN money_categories mc ON t.category_id = mc.id
    JOIN users u ON t.user_id = u.user_id
    ORDER BY t.date DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Money Summary</title>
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
        <h2>Money Summary</h2>
        <div class="summary-box">
            <strong>Total Entries:</strong> <?= $money['total'] ?><br>
            <strong>Latest Entry Date:</strong> <?= $money['latest_date'] ?? 'N/A' ?>
        </div>

        <div class="chart-container">
            <canvas id="incomeChart"></canvas>
        </div>

        <div class="chart-container">
            <canvas id="expenseChart"></canvas>
        </div>

        <script>
            const totalEntries = <?= $money['total'] ?>;

            const incomeCtx = document.getElementById('incomeChart').getContext('2d');
            new Chart(incomeCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($incomeLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($incomeData) ?>,
                        backgroundColor: [
                            '#1e88e5', '#4bc0c0', '#9966ff', '#ffcd56', '#ff6384', '#ff9f40'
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
                            text: 'Income Categories',
                            font: {
                                size: 18,
                                weight: '600'
                            }
                        }
                    }
                },
                plugins: [{
                    id: 'totalText',
                    beforeDraw: chart => {
                        const ctx = chart.ctx;
                        const width = chart.width;
                        const height = chart.height;
                        ctx.restore();
                        ctx.font = (height / 114).toFixed(2) + "em sans-serif";
                        ctx.textBaseline = "middle";
                        const text = <?= array_sum($incomeData) ?>;
                        const textX = (width - ctx.measureText(text).width) / 2;
                        const textY = height / 2 - 10;
                        ctx.fillText(text, textX, textY);
                        ctx.save();
                    }
                }]
            });

            const expenseCtx = document.getElementById('expenseChart').getContext('2d');
            new Chart(expenseCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($expenseLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($expenseData) ?>,
                        backgroundColor: [
                            '#ff6384', '#ffcd56', '#1e88e5', '#4bc0c0', '#9966ff', '#ff9f40'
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
                            text: 'Expense Categories',
                            font: {
                                size: 18,
                                weight: '600'
                            }
                        }
                    }
                },
                plugins: [{
                    id: 'totalText',
                    beforeDraw: chart => {
                        const ctx = chart.ctx;
                        const width = chart.width;
                        const height = chart.height;
                        ctx.restore();
                        const fontSize = (height / 114).toFixed(2);
                        ctx.font = fontSize + "em sans-serif";
                        ctx.textBaseline = "middle";
                        const text = <?= array_sum($expenseData) ?>;
                        const textX = (width - ctx.measureText(text).width) / 2;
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
                        <th style="padding:8px; border:1px solid #ddd;">Date</th>
                        <th style="padding:8px; border:1px solid #ddd;">Type</th>
                        <th style="padding:8px; border:1px solid #ddd;">Category</th>
                        <th style="padding:8px; border:1px solid #ddd;">Amount</th>
                        <th style="padding:8px; border:1px solid #ddd;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; // Initialize row number 
                    ?>
                    <?php foreach ($moneyRecords  as $d): ?>
                        <tr>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $no++ ?></td> <!-- Row number -->
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['username']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= $d['date'] ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['category_type']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['category_name']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['amount']) ?></td>
                            <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($d['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>