<?php
session_start();
include 'config.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

$user_id = $_GET['user_id'] ?? 0;

// Fetch user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Diary Entries
$diary = $pdo->prepare("SELECT * FROM diary_entries WHERE user_id = ? ORDER BY entry_date DESC");
$diary->execute([$user_id]);
$diary_entries = $diary->fetchAll(PDO::FETCH_ASSOC);

// Fetch Exercise
$exercise = $pdo->prepare("SELECT * FROM exercise WHERE user_id = ? ORDER BY date DESC");
$exercise->execute([$user_id]);
$exercise_entries = $exercise->fetchAll(PDO::FETCH_ASSOC);

// Fetch Transactions
$transactions = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC");
$transactions->execute([$user_id]);
$transaction_entries = $transactions->fetchAll(PDO::FETCH_ASSOC);

// Fetch Habits
$habits = $pdo->prepare("SELECT * FROM habits WHERE user_id = ? ORDER BY created_at DESC");
$habits->execute([$user_id]);
$habit_entries = $habits->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
    
<head>
    <meta charset="UTF-8">
    <?php include 'sidebar.php'; ?>
    <title>User Details - <?= htmlspecialchars($user['username']) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 220px;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            display: flex;
        }

        .main {
            margin-left: var(--sidebar-width);
            padding: 20px;
            flex: 1;
            background: #f5f7fa;
            min-height: 100vh;
        }

        .top-header {
            background: #1e88e5;
            color: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .tabs {
            margin-bottom: 20px;
        }

        .tabs button {
            background: #eee;
            border: none;
            padding: 10px 20px;
            margin-right: 5px;
            cursor: pointer;
            border-radius: 6px;
            font-weight: bold;
        }

        .tabs button.active {
            background: #1e88e5;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        h2 {
            color: #1e88e5;
            margin-top: 10px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 30px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #1e88e5;
            color: #fff;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }
    </style>
</head>

<body>


    <div class="main">
        <div class="top-header">📂 User Records - <?= htmlspecialchars($user['username']) ?></div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('diary')">Diary</button>
            <button class="tab-btn" onclick="showTab('exercise')">Exercise</button>
            <button class="tab-btn" onclick="showTab('money')">Money</button>
            <button class="tab-btn" onclick="showTab('habit')">Habit</button>
        </div>

        <!-- Diary -->
        <div id="diary" class="tab-content active">
            <h2>Diary Entries</h2>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Title</th>
                    <th>Content</th>
                    <th>Mood</th>
                    <th>Created At</th>
                </tr>
                <?php foreach ($diary_entries as $d): ?>
                    <tr>
                        <td><?= $d['entry_date'] ?></td>
                        <td><?= htmlspecialchars($d['title']) ?></td>
                        <td><?= htmlspecialchars($d['content']) ?></td>
                        <td><?= htmlspecialchars($d['mood']) ?></td>
                        <td><?= $d['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Exercise -->
        <div id="exercise" class="tab-content">
            <h2>Exercise</h2>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Duration (min)</th>
                    <th>Calories Burned</th>
                    <th>Note</th>
                </tr>
                <?php foreach ($exercise_entries as $e): ?>
                    <tr>
                        <td><?= $e['date'] ?></td>
                        <td><?= $e['time'] ?></td>
                        <td><?= htmlspecialchars($e['exercise_type']) ?></td>
                        <td><?= $e['duration_minutes'] ?></td>
                        <td><?= $e['calories_burned'] ?></td>
                        <td><?= htmlspecialchars($e['note']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Money -->
        <div id="money" class="tab-content">
            <h2>Transactions</h2>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Category</th>
                    <th>Note</th>
                    <th>Created At</th>
                </tr>
                <?php foreach ($transaction_entries as $t): ?>
                    <tr>
                        <td><?= $t['date'] ?></td>
                        <td><?= htmlspecialchars($t['type']) ?></td>
                        <td><?= $t['amount'] ?></td>
                        <td><?= htmlspecialchars($t['category']) ?></td>
                        <td><?= htmlspecialchars($t['notes']) ?></td>
                        <td><?= $t['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Habit -->
        <div id="habit" class="tab-content">
            <h2>Habits</h2>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Type</th>
                    <th>Time of Day</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Total Days</th>
                    <th>Created At</th>
                </tr>
                <?php foreach ($habit_entries as $h): ?>
                    <tr>
                        <td><?= htmlspecialchars($h['title']) ?></td>
                        <td><?= htmlspecialchars($h['description']) ?></td>
                        <td><?= htmlspecialchars($h['category']) ?></td>
                        <td><?= htmlspecialchars($h['type']) ?></td>
                        <td><?= htmlspecialchars($h['time_of_day']) ?></td>
                        <td><?= $h['start_date'] ?></td>
                        <td><?= $h['end_date'] ?></td>
                        <td><?= htmlspecialchars($h['status']) ?></td>
                        <td><?= $h['total_days'] ?></td>
                        <td><?= $h['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <script>
        function showTab(tabId) {
            // hide all
            document.querySelectorAll('.tab-content').forEach(div => div.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

            // show selected
            document.getElementById(tabId).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>

</html>
