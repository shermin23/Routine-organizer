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

// --- Handle filters ---
$type_filter = $_GET['type'] ?? 'all';       // income, expense, or all
$category_filter = $_GET['category'] ?? 'all';
$from_date = $_GET['from_date'] ?? date('Y-m-01'); // default start of month
$to_date   = $_GET['to_date'] ?? date('Y-m-d');    // default today

// --- Fetch categories for filter dropdown (with type info) ---
$cat_sql = "SELECT id, name, type FROM money_categories ORDER BY name";
$cat_stmt = $pdo->query($cat_sql);
$categories_list = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Build SQL dynamically with filters ---
$sql = "SELECT t.*, c.name AS category_name
        FROM transactions t
        JOIN money_categories c ON t.category_id = c.id
        WHERE t.user_id = :user_id
        AND t.date BETWEEN :from_date AND :to_date";

$params = [
    ':user_id'   => $user_id,
    ':from_date' => $from_date,
    ':to_date'   => $to_date
];

if ($type_filter !== 'all') {
    $sql .= " AND t.type = :type";
    $params[':type'] = $type_filter;
}

if ($category_filter !== 'all') {
    $sql .= " AND t.category_id = :category";
    $params[':category'] = $category_filter;
}

// --- Sorting (default: date desc) ---
$sort  = $_GET['sort'] ?? 'date';
$order = $_GET['order'] ?? 'desc';

$valid_sorts  = ['date', 'amount'];
$valid_orders = ['asc', 'desc'];

if (!in_array($sort, $valid_sorts))  $sort  = 'date';
if (!in_array($order, $valid_orders)) $order = 'desc';

$sql .= " ORDER BY t.$sort $order, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Calculate filtered balance ---
$balance_sql = "SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE -amount END),0) 
                FROM transactions
                WHERE user_id = :user_id
                AND date BETWEEN :from_date AND :to_date";

$balance_params = [
    ':user_id'   => $user_id,
    ':from_date' => $from_date,
    ':to_date'   => $to_date
];

if ($type_filter !== 'all') {
    $balance_sql .= " AND type = :type";
    $balance_params[':type'] = $type_filter;
}

if ($category_filter !== 'all') {
    $balance_sql .= " AND category_id = :category";
    $balance_params[':category'] = $category_filter;
}

$balance_stmt = $pdo->prepare($balance_sql);
$balance_stmt->execute($balance_params);
$filtered_balance = $balance_stmt->fetchColumn();
?>

<!DOCTYPE html>
<html>

<head>
    <title>My Transaction</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: <?= $user_theme === 'dark' ? '#2a2a2a' : '#fff' ?>;
            border-radius: 10px;
            overflow: hidden;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
        }

        th {
            background: #1e88e5;
            color: white;
        }

        tr:nth-child(even) {
            background: <?= $user_theme === 'dark' ? '#333' : '#f2f2f2' ?>;
        }

        .button {
            background: #43a047;
            color: white;
        }

        a.button {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        a.button:hover {
            opacity: 0.85;
        }

        .action-buttons a {
            margin: 0 5px;
            font-size: 14px;
            /* icon size */
            color: white;
            padding: 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .edit-btn {
            background: #1e88e5;
        }

        .delete-btn {
            background: #e53935;
        }


        .add-new-container {
            text-align: center;
            margin-top: 20px;
        }

        .filter-form {
            margin: 0px auto;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            /* center horizontally */
        }

        .filter-form input,
        .filter-form select {
            margin-top: 10px;
            padding: 5px 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .btn-search,
        .btn-clear {
            margin-top: 10px;
            flex: 1;
            display: inline-flex;
            /* ✅ Flex for icon + text */
            align-items: center;
            /* ✅ Vertically center */
            justify-content: center;
            /* ✅ Horizontally center */
            gap: 6px;
            /* ✅ Space between icon and text */
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-search i,
        .btn-clear i {
            font-size: 14px;
            /* ✅ Adjust icon size */
        }


        .btn-search {
            background: #43a047;
            color: white;
        }

        .btn-clear {
            background: #9e9e9e;
            color: white;
        }

        .btn-clear:hover,
        .btn-search:hover {
            opacity: 0.85;
        }

        td.notes-col {
            max-width: 250px;
            /* adjust as needed */
            word-wrap: break-word;
            white-space: normal;
            /* allow wrapping */
        }

        th a {
            color: white;
            margin-left: 5px;
            font-size: 12px;
            text-decoration: none;
        }

        th a:hover {
            color: #ffd54f;
        }
    </style>
</head>

<body>
    <?php include("side_navbar.php"); ?>
    <div class="main-content">
        <div class="page-header" style="margin-top: 50px;">
            <h1>📋 My Transactions</h1>
        </div>

        <!-- Filter Form -->
        <form class="filter-form" method="GET">
            <label style="font-weight:bold;">From: <input type="date" name="from_date" value="<?= $from_date ?>"></label>
            <label style="font-weight:bold;">To: <input type="date" name="to_date" value="<?= $to_date ?>"></label>
            <label style="font-weight:bold;">Type:
                <select name="type">
                    <option value="all" <?= $type_filter == 'all' ? 'selected' : '' ?>>All</option>
                    <option value="income" <?= $type_filter == 'income' ? 'selected' : '' ?>>Income</option>
                    <option value="expense" <?= $type_filter == 'expense' ? 'selected' : '' ?>>Expense</option>
                </select>
            </label>
            <label style="font-weight:bold;">Category:
                <select name="category" id="categorySelect">
                    <option value="all">All</option>
                    <?php foreach ($categories_list as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            data-type="<?= $c['type'] ?>"
                            <?= $category_filter == $c['id'] ? 'selected' : '' ?>>
                            <?= $c['name'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            </label style="font-weight:bold;">
            <div style="display:flex; gap:10px;">
                <button type="submit" name="search" class="btn-search">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="transaction_list.php" class="btn-clear">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>


        </form>

        <table>
            <tr>
                <th>
                    Date
                    <a href="?sort=date&order=asc"><i class="fas fa-arrow-up"></i></a>
                    <a href="?sort=date&order=desc"><i class="fas fa-arrow-down"></i></a>
                </th>
                <th>Type</th>
                <th>Category</th>
                <th>
                    Amount (RM)
                    <a href="?sort=amount&order=asc"><i class="fas fa-arrow-up"></i></a>
                    <a href="?sort=amount&order=desc"><i class="fas fa-arrow-down"></i></a>
                </th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= $t['date'] ?></td>
                        <td><?= ucfirst($t['type']) ?></td>
                        <td><?= $t['category_name'] ?></td>
                        <td><?= number_format($t['amount'], 2) ?></td>
                        <td class="notes-col"><?= $t['notes'] ?></td>
                        <td class="action-buttons">
                            <!-- Edit -->
                            <a href="edit_transaction.php?id=<?= $t['id'] ?>"
                                class="edit-btn"
                                title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <!-- Delete -->
                            <a href="delete_transaction.php?id=<?= $t['id'] ?>"
                                class="delete-btn"
                                onclick="return confirm('Are you sure you want to delete this transaction?')"
                                title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>

        <div class="add-new-container">
            <a href="add_transaction.php" class="button">➕ Add New Transaction</a>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const typeSelect = document.querySelector("select[name='type']");
            const categorySelect = document.getElementById("categorySelect");
            const allOptions = [...categorySelect.options]; // clone all options

            function filterCategories() {
                const selectedType = typeSelect.value;

                // Clear current options
                categorySelect.innerHTML = "";

                // Always add "All" first
                const allOpt = document.createElement("option");
                allOpt.value = "all";
                allOpt.textContent = "All";
                categorySelect.appendChild(allOpt);

                if (selectedType === "all") {
                    // Only show "All" and stop
                    return;
                }

                // Filter and append only matching categories
                allOptions.forEach(opt => {
                    if (opt.dataset.type === selectedType) {
                        categorySelect.appendChild(opt.cloneNode(true));
                    }
                });
            }

            typeSelect.addEventListener("change", filterCategories);

            // Run once on page load (respect current selection)
            filterCategories();
        });
    </script>

</body>

</html>