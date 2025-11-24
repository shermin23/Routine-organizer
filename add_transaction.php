<?php
session_start();
include 'config.php';

// Redirect if not logged in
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

// Fetch categories grouped by type
$cat_stmt = $pdo->prepare("SELECT * FROM money_categories");
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate into income and expense arrays
$income_categories = array_filter($categories, fn($c) => $c['type'] === 'income');
$expense_categories = array_filter($categories, fn($c) => $c['type'] === 'expense');


// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $amount = floatval($_POST['amount']);
    $date = $_POST['date'];
    $notes = $_POST['notes'] ?? '';
    $category_id = $_POST['category_id'];

    // Validate required fields
    if ($amount > 0 && !empty($type) && !empty($date) && !empty($category_id)) {

        // Insert into transactions using category_id instead of free-text
        $insert_sql = "INSERT INTO transactions (user_id, type, amount, category_id, date, notes) 
                       VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insert_sql);
        $stmt->execute([$user_id, $type, $amount, $category_id, $date, $notes]);

        echo "<script>
        alert('✅ Transaction added successfully!');
        window.location.href = 'transaction_list.php';
      </script>";
        exit();
    } else {
        $error = "Please fill in all required fields.";
    }
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Add Transaction</title>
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
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            margin-top: 10px;
        }

        form label {
            display: block;
            margin: 10px 0 5px;
        }

        form input,
        form select,
        form textarea {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
            font-size: 16px;
        }

        button.add-transaction {
            display: block;
            /* Make it block so it can be centered */
            margin: 5px;
            /* Center horizontally and add spacing on top */
            padding: 12px 0px;
            /* Make button larger */
            font-size: 18px;
            /* Bigger text */
            font-weight: bold;
            background: #43a047;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        button.add-transaction:hover {
            opacity: 0.85;
        }

        .error {
            color: #ff5252;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
    <?php include("side_navbar.php"); ?>
    <div class="main-content">
        <div class="page-header" style="margin-top: 50px;">
            <h1>➕ Add Transaction</h1>
        </div>

        <form method="POST">
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>

            <label style="font-weight:bold;">Type</label>
            <select name="type" id="type-select" required>
                <option value="">-- Select --</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>

            <label style="font-weight:bold;">Amount (RM)</label>
            <input type="number" step="0.01" name="amount" required>

            <label style="font-weight:bold;">Category</label>
            <select name="category_id" id="category-select" required>
                <option value="">-- Select Type First --</option>
            </select>

            <script>
                const incomeCategories = <?= json_encode(array_values($income_categories)) ?>;
                const expenseCategories = <?= json_encode(array_values($expense_categories)) ?>;

                const typeSelect = document.getElementById('type-select');
                const categorySelect = document.getElementById('category-select');

                typeSelect.addEventListener('change', function() {
                    const type = this.value;
                    let options = '<option value="">-- Select --</option>';

                    if (type === 'income') {
                        incomeCategories.forEach(c => {
                            options += `<option value="${c.id}">${c.name}</option>`;
                        });
                    } else if (type === 'expense') {
                        expenseCategories.forEach(c => {
                            options += `<option value="${c.id}">${c.name}</option>`;
                        });
                    } else {
                        // Reset if no type selected
                        options = '<option value="">-- Select Type First --</option>';
                    }

                    categorySelect.innerHTML = options;
                });
            </script>


            <label style="font-weight:bold;">Date</label>
            <input type="date" name="date" required>

            <label style="font-weight:bold;">Notes</label>
            <textarea name="notes" rows="3"></textarea>

            <div style="display:flex; justify-content:center; gap:15px; margin-top:15px;">
                <button type="submit" class="add-transaction" style="flex:1; max-width:100px;">Add</button>
                <button type="reset" class="add-transaction" style="flex:1; max-width:100px; background:#9e9e9e;">Clear</button>
            </div>

        </form>
    </div>
</body>

</html>