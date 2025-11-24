<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch theme
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// Get transaction ID
if (!isset($_GET['id'])) {
    header("Location: transaction_list.php");
    exit();
}

$transaction_id = (int)$_GET['id'];

// Fetch transaction
$sql = "SELECT * FROM transactions WHERE id = ? AND user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$transaction_id, $user_id]);
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    header("Location: transaction_list.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'];
    $type = $_POST['type'];
    $category = $_POST['category'];
    $notes = $_POST['notes'];
    $amount = $_POST['amount'];

    $update_sql = "UPDATE transactions 
                   SET date = ?, type = ?, category = ?, notes = ?, amount = ? 
                   WHERE id = ? AND user_id = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute([$date, $type, $category, $notes, $amount, $transaction_id, $user_id]);

    header("Location: transaction_list.php");
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Edit Transaction</title>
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
            margin-left: calc(50px + 20px);
            padding: 20px;
        }

        .page-header {
            text-align: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #36a2eb, #4bc0c0);
            color: white;
            border-radius: 15px;
        }

        form {
            background: <?= $user_theme === 'dark' ? '#2a2a2a' : '#fff' ?>;
            padding: 20px;
            border-radius: 10px;
            max-width: 600px;
            margin: 20px auto;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        button,
        a.button {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        button {
            background: #1e88e5;
            color: white;
        }

        a.button {
            background: #e53935;
            color: white;
            margin-left: 10px;
        }

        button:hover,
        a.button:hover {
            opacity: 0.85;
        }

        .form-buttons {
            text-align: center;
            /* 👈 centers the buttons */
            margin-top: 20px;
        }

        .button.save-btn {
            background: #1e88e5;
            /* same green as Add New */
            color: white;
            font-size: 16px;
        }

        .button.cancel-btn {
            background: #e53935;
            /* red for cancel */
            color: white;
            margin-left: 10px;
            font-size: 16px;
        }

        .button.save-btn:hover,
        .button.cancel-btn:hover {
            opacity: 0.85;
        }
    </style>
</head>

<body>
    <?php include("side_navbar.php"); ?>
    <div class="main-content">
        <div class="page-header" style="margin-top: 50px;">
            <h1>✏️ Edit Transaction</h1>
        </div>

        <form method="post">
            <label>Date
                <input type="date" name="date" value="<?= $transaction['date'] ?>" required>
            </label>
            <label>Type
                <select name="type" required>
                    <option value="income" <?= $transaction['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                    <option value="expense" <?= $transaction['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
                </select>
            </label>
            <label>Category
                <input type="text" name="category" value="<?= $transaction['category'] ?>" required>
            </label>
            <label>Notes
                <input type="text" name="notes" value="<?= $transaction['notes'] ?>">
            </label>
            <label>Amount (RM)
                <input type="number" step="0.01" name="amount" value="<?= $transaction['amount'] ?>" required>
            </label>

            <div class="form-buttons">
                <button type="submit" class="button save-btn">💾 Save Changes</button>
                <a href="transaction_list.php" class="button cancel-btn">❌ Cancel</a>
            </div>
        </form>

    </div>
</body>

</html>