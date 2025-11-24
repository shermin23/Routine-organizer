<?php
session_start();
include 'config.php';

// Only allow admin
if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

// Handle search and sorting
$search = $_GET['search'] ?? '';
$order = ($_GET['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Fetch users excluding admin and search by username or full_name
$sql = "SELECT user_id, username, full_name, email, created_at 
        FROM users 
        WHERE (username LIKE :search OR full_name LIKE :search) 
          AND username != 'admin'
        ORDER BY created_at $order";

$stmt = $pdo->prepare($sql);
$stmt->execute(['search' => "%$search%"]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <?php include 'sidebar.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            background: var(--bg-light);
            color: var(--text-dark);
            box-sizing: border-box;
            /* ADD THIS LINE */
        }




        .main {
            margin-left: calc(var(--sidebar-width));
            /* add 20px to avoid overlap */
            /* keeps content offset */
            padding: 20px;
            min-height: 100vh;
            /* ensures main content fills page height */
        }


        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background: var(--primary-color);
            color: #fff;
            cursor: pointer;
        }

        .actions button {
            margin-right: 5px;
            padding: 4px 8px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            color: #fff;
        }

        .edit-btn {
            background: #4caf50;
        }

        .delete-btn {
            background: #f44336;
        }

        form.search-form {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        form.search-form input[type="text"] {
            padding: 5px;
            width: 250px;
        }

        form.search-form button {
            padding: 5px 10px;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
    


    <!-- Main Content -->
    <div class="main">
        <h1>👨‍💻 Admin Dashboard</h1>
        <p>Total registered users: <?= count($users) ?></p>

        <!-- Search form -->
        <form class="search-form" method="get">
            <input type="text" name="search" placeholder="Search username or full name..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
            <a href="admin_dashboard.php"><button type="button">Clear</button></a>
        </form>

        <!-- User Table -->
        <table>
            <tr>
                <th>No.</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>
                    <a href="?search=<?= urlencode($search) ?>&order=<?= $order === 'asc' ? 'desc' : 'asc' ?>" style="color:#fff; text-decoration:none;">
                        Created At <i class="fas fa-sort"></i>
                    </a>
                </th>
                <th>Actions</th>
            </tr>
            <?php $no = 1; ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <a href="user_detail.php?user_id=<?= $u['user_id'] ?>">
                            <?= htmlspecialchars($u['username']) ?>
                        </a>
                    </td>

                    <td><?= htmlspecialchars($u['full_name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= $u['created_at'] ?></td>
                    <td class="actions">
                        <form method="post" action="delete_user.php" style="display:inline;"
                            onsubmit="return confirm('Are you sure you want to delete this user?');">
                            <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                            <button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>

                </tr>
            <?php endforeach; ?>
        </table>
    </div>

</body>

</html>