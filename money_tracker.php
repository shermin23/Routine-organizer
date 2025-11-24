<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php'; // contains $pdo

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ---- Fetch user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// ---- Fetch all transactions
$sql = "SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Calculate balance
$balance_sql = "SELECT 
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) as balance
    FROM transactions WHERE user_id = ?";
$balance_stmt = $pdo->prepare($balance_sql);
$balance_stmt->execute([$user_id]);
$current_balance = $balance_stmt->fetchColumn();

// ---- Income over time
$income_sql = "SELECT date, SUM(amount) as total FROM transactions 
               WHERE user_id = ? AND type = 'income'
               GROUP BY date ORDER BY date ASC";
$income_stmt = $pdo->prepare($income_sql);
$income_stmt->execute([$user_id]);
$income_data = $income_stmt->fetchAll(PDO::FETCH_ASSOC);

$income_labels = array_column($income_data, 'date');
$income_values = array_column($income_data, 'total');

// ---- Expense over time
$expense_sql = "SELECT date, SUM(amount) as total FROM transactions 
                WHERE user_id = ? AND type = 'expense'
                GROUP BY date ORDER BY date ASC";
$expense_stmt = $pdo->prepare($expense_sql);
$expense_stmt->execute([$user_id]);
$expense_data = $expense_stmt->fetchAll(PDO::FETCH_ASSOC);

$expense_labels = array_column($expense_data, 'date');
$expense_values = array_column($expense_data, 'total');


// ---- Monthly totals (income vs expense)
$month_start = date('Y-m-01');
$monthly_sql = "SELECT type, SUM(amount) as total
                FROM transactions 
                WHERE user_id = ? AND date >= ?
                GROUP BY type";
$monthly_stmt = $pdo->prepare($monthly_sql);
$monthly_stmt->execute([$user_id, $month_start]);
$monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

$monthly_income = 0;
$monthly_expense = 0;
foreach ($monthly_data as $row) {
    if ($row['type'] === 'income') $monthly_income = $row['total'];
    if ($row['type'] === 'expense') $monthly_expense = $row['total'];
}

$type = $_GET['type'] ?? 'expense';
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

$category_sql = "SELECT c.name AS category_name, SUM(t.amount) AS total
                 FROM transactions t
                 JOIN money_categories c ON t.category_id = c.id
                 WHERE t.user_id = ? AND t.type = ? 
                   AND YEAR(t.date) = ? AND MONTH(t.date) = ?
                 GROUP BY t.category_id";
$category_stmt = $pdo->prepare($category_sql);
$category_stmt->execute([$user_id, $type, $year, $month]);
$category_data = $category_stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = array_column($category_data, 'category_name');
$category_totals = array_map('floatval', array_column($category_data, 'total'));

if (empty($category_data)) {
    $categories = [];
    $category_totals = [];
    $showNoData = true;
} else {
    $categories = array_column($category_data, 'category_name');
    $category_totals = array_map('floatval', array_column($category_data, 'total'));
    $showNoData = false;
}


?>

<!DOCTYPE html>
<html>

<head>
    <title>Money Tracker</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: <?= $user_theme === 'dark' ? '#1a1a1a' : '#eef2f7' ?>;
            color: <?= $user_theme === 'dark' ? '#f0f0f0' : '#333' ?>;
            margin: 0;
            padding: 0;
        }

        .main-content {
            max-width: auto;
            margin: 20px auto;
            padding: 20px;
            margin-left: calc(50px + 20px);
            /* sidebar width + some padding */
        }


        .page-header {
            text-align: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #36a2eb, #4bc0c0);
            color: white;
            border-radius: 15px;
            width: 100%;
        }



        .page-header h1 {
            font-size: 36px;
            margin-bottom: 8px;
        }

        .stats-row {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            margin: 30px auto;
            width: 90%;
            gap: 20px;
        }

        .stat-banner {
            flex: 1 1 250px;
            padding: 20px;
            border-radius: 15px;
            background: white;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: transform .2s;
        }

        .stat-banner:hover {
            transform: translateY(-4px);
        }

        .stat-icon {
            font-size: 2.5rem;
        }

        .stat-text h2 {
            margin: 0;
            font-size: 20px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-top: 5px;
        }

        .chart-section {
            background: <?= $user_theme === 'dark' ? '#2a2a2a' : '#fff' ?>;
            padding: 30px;
            margin: 40px auto;
            border-radius: 15px;
            width: 90%;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .chart-section h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .chart-container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            /* center horizontally */
            height: 350px;
            display: flex;
            justify-content: center;
            align-items: center;
        }


        .actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 30px auto;
        }

        a.button {
            display: inline-block;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            color: white;
            transition: 0.2s;
        }

        a.add-btn {
            background: #43a047;
        }

        a.view-btn {
            background: #1e88e5;
        }

        a.button:hover {
            opacity: 0.85;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<?php include("side_navbar.php"); ?>

<body>
    <div class="main-content">
        <div class="page-header" style="margin-top: 50px;">
            <h1>💰 Money Tracker</h1>
            <p>Keep your finances on track with ease</p>
        </div>

        <div class="stats-row">
            <div class="stat-banner" style="background: #e8f5e9;">
                <div class="stat-icon">💵</div>
                <div class="stat-text">
                    <h2>Balance</h2>
                    <div class="stat-value">RM <?= number_format($current_balance, 2) ?></div>
                </div>
            </div>

            <div class="stat-banner" style="background: #e3f2fd;">
                <div class="stat-icon">📈</div>
                <div class="stat-text">
                    <h2>This Month</h2>
                    <div class="stat-value">+RM <?= number_format($monthly_income, 2) ?> / -RM <?= number_format($monthly_expense, 2) ?></div>
                </div>
            </div>
        </div>

        <div class="chart-section">
            <h2>📊 <?= ucfirst($type) ?> by Category</h2>

            <div class="actions">
                <form method="GET" id="filterForm">
                    <select name="type" onchange="document.getElementById('filterForm').submit();">
                        <option value="income" <?= $type == 'income' ? 'selected' : '' ?>>Income</option>
                        <option value="expense" <?= $type == 'expense' ? 'selected' : '' ?>>Expense</option>
                    </select>

                    <select name="year" onchange="document.getElementById('filterForm').submit();">
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>

                    <select name="month" onchange="document.getElementById('filterForm').submit();">
                        <?php for ($m = 1; $m <= 12; $m++):
                            $m_padded = str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                            <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= $m_padded ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>


            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <div class="actions">
            <a href="add_transaction.php" class="button add-btn">➕ Add Transaction</a>
            <a href="transaction_list.php" class="button view-btn">📋 My Transactions</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('categoryChart').getContext('2d');
        <?php if (!$showNoData): ?>
            const data = {
                labels: <?= json_encode($categories) ?>,
                datasets: [{
                    data: <?= json_encode($category_totals) ?>,
                    backgroundColor: [
                        '#4BC0C0', '#FF6384', '#FFCE56', '#36A2EB', '#9966FF', '#FF9F40', '#8BC34A'
                    ]
                }]
            };

            const centerTextPlugin = {
                id: 'centerText',
                beforeDraw(chart) {
                    const {
                        ctx,
                        width,
                        height
                    } = chart;
                    ctx.save();
                    // Use a fixed reasonable font size
                    const fontSize = Math.min(width, height) / 12; // adjust divisor for size
                    ctx.font = fontSize + "px sans-serif";
                    ctx.textBaseline = "middle";
                    ctx.textAlign = "center"; // easier than calculating x manually

                    const totalValue = <?= array_sum($category_totals) ?>;
                    const showNoData = <?= $showNoData ? 'true' : 'false' ?>;
                    const text = showNoData ? "No <?= $type ?> this month" : "RM " + totalValue.toFixed(2); // force 2 decimals

                    ctx.fillText(text, width / 2, height / 2.2);
                    ctx.restore();
                }
            };


            new Chart(ctx, {
                type: 'doughnut',
                data: data,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let value = context.raw;
                                    return 'RM ' + value.toFixed(2);
                                }
                            }
                        }
                    }
                },
                plugins: [centerTextPlugin]
            });
        <?php else: ?>
            ctx.font = "50px sans-serif";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText("💸", ctx.canvas.width / 2, ctx.canvas.height / 2 - 20); // money emoji

            ctx.font = "20px sans-serif";
            ctx.fillText("No <?= $type ?> this month", ctx.canvas.width / 2, ctx.canvas.height / 2 + 30);
        <?php endif; ?>
    </script>


</body>

</html>