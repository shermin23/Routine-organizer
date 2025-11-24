<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Define today's date
$today = date('Y-m-d');

// Get user's theme preference
$theme_sql = "SELECT theme FROM users WHERE user_id = ?";
$theme_stmt = $pdo->prepare($theme_sql);
$theme_stmt->execute([$user_id]);
$user_theme = $theme_stmt->fetchColumn() ?: 'default';

// Fetch habits active for today with streak calculation
$sql = "
    SELECT h.habit_id, h.title, h.description, h.category, 
           ht.status, ht.track_id,
           COALESCE(
               (SELECT COUNT(*) 
                FROM habit_tracking ht2 
                WHERE ht2.habit_id = h.habit_id 
                AND ht2.status = 'completed'
                AND ht2.track_date <= ?
                GROUP BY ht2.habit_id), 0
           ) as streak_count
    FROM habits h
    LEFT JOIN habit_tracking ht 
      ON h.habit_id = ht.habit_id AND ht.track_date = ?
    WHERE h.user_id = ? 
      AND ? BETWEEN h.start_date AND h.end_date
    ORDER BY h.habit_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$today, $today, $user_id, $today]);
$habits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Habit category icons
$habitIcons = [
    "health"   => "🏃",
    "study"    => "📚",
    "finance"  => "💰",
    "social"   => "🤝",
    "personal" => "🌱"
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($user_theme); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Today's Challenge</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary, #f5f5f5);
            color: var(--text-dark, #333);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--bg-secondary, #fff);
            padding: 60px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        h1 {
            text-align: center;
            margin-bottom: 20px;
            color: var(--primary-color, #4CAF50);
        }
        h2 {
            color: var(--primary-color, #4CAF50);
            margin-bottom: 15px;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: center;
            vertical-align: middle;
        }
        th {
            background: #f2f2f2;
            font-weight: 600;
        }
        tr.completed .habit-text {
            text-decoration: line-through;
            color: #888;
        }
        
        .habit-icon {
            font-size: 1.5em;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        
        .btn-modify {
            background: var(--primary-color);
        }
        .btn-modify:hover { background: var(--accent-color); }
        
        .btn-delete {
            background: #f44336;
        }
        .btn-delete:hover { background: #d32f2f; }
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .no-habits {
            text-align: center;
            padding: 40px;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <?php include("side_navbar.php");?>

    <div class="container mt-4">
        <h1>Personalized Habit Tracker</h1>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
            
        <h2>Today's Challenge (<?php echo date('F j, Y'); ?>)</h2>
        
        <?php if (empty($habits)): ?>
            <div class="no-habits">
                <p>No habits scheduled for today. <a href="habit_creation.php">Create your first habit</a>!</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>✓</th>
                        <th>Category</th>
                        <th>Habit Title</th>
                        <th>Description</th>
                        <th>Streak🔥</th>
                        <th>Modify📝</th>
                        <th>Delete🗑️</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($habits as $index => $habit): 
                        $icon = $habitIcons[$habit['category']] ?? "🌟";
                        $isCompleted = $habit['status'] === 'completed';
                    ?>
                    <tr class="<?php echo $isCompleted ? 'completed' : ''; ?>">
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <input type="checkbox" 
                                   class="checkbox-custom"
                                   <?php echo $isCompleted ? 'checked' : ''; ?>
                                   onchange="toggleComplete('<?php echo $habit['track_id'] ?? ''; ?>', this, '<?php echo $habit['habit_id']; ?>')">
                        </td>
                        <td class="habit-icon"><?php echo $icon; ?></td>
                        <td class="habit-text"><?php echo htmlspecialchars($habit['title']); ?></td>
                        <td class="habit-text"><?php echo htmlspecialchars($habit['description']); ?></td>
                        <td><?php echo $habit['streak_count'] ?? 0; ?></td>
                        <td>
                            <a href="habit_creation.php?habit_id=<?php echo $habit['habit_id']; ?>" 
                               class="btn btn-modify">Modify</a>
                        </td>
                        <td>
                            <button class="btn btn-delete" 
                                    onclick="deleteHabit('<?php echo $habit['habit_id']; ?>', '<?php echo $habit['streak_count'] ?? 0; ?>')">
                                Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    </div>

    <script>
        function toggleComplete(trackId, checkbox, habitId) {
            const row = checkbox.closest("tr");
            const originalChecked = checkbox.checked;
            
            // Update UI immediately for better user experience
            if (checkbox.checked) {
                row.classList.add("completed");
            } else {
                row.classList.remove("completed");
            }

            // Prepare form data
            const formData = new FormData();
            formData.append('habit_id', habitId);
            formData.append('status', checkbox.checked ? 'completed' : 'pending');
            if (trackId && trackId !== '') {
                formData.append('track_id', trackId);
            }

            // Disable checkbox temporarily to prevent rapid clicking
            checkbox.disabled = true;

            fetch("habit_update_status.php", {
                method: "POST",
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response:', data); // For debugging
                
                if (data.success) {
                    // Update streak count in the table
                    const streakCell = row.cells[5]; // Streak column (0-indexed)
                    if (data.streak_count !== undefined) {
                        streakCell.textContent = data.streak_count;
                    }
                    
                    // Update track_id for future updates if it was newly created
                    if (data.track_id && (!trackId || trackId === '')) {
                        checkbox.setAttribute('onchange', 
                            `toggleComplete('${data.track_id}', this, '${habitId}')`);
                    }
                    
                    // Keep the checkbox state as user intended
                    checkbox.checked = originalChecked;
                    
                    // Update row class based on final state
                    if (checkbox.checked) {
                        row.classList.add("completed");
                    } else {
                        row.classList.remove("completed");
                    }
                } else {
                    console.error('Error updating status:', data.message);
                    alert('Error updating habit status: ' + data.message);
                    
                    // Revert checkbox state and UI
                    checkbox.checked = !originalChecked;
                    if (checkbox.checked) {
                        row.classList.add("completed");
                    } else {
                        row.classList.remove("completed");
                    }
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('Network error. Please try again.');
                
                // Revert checkbox state and UI
                checkbox.checked = !originalChecked;
                if (checkbox.checked) {
                    row.classList.add("completed");
                } else {
                    row.classList.remove("completed");
                }
            })
            .finally(() => {
                // Re-enable checkbox
                checkbox.disabled = false;
            });
        }

        function deleteHabit(habitId, streak) {
            const message = `This habit has a streak of ${streak ?? 0}. Do you want to delete it?\n\n` +
                          `Click "OK" to delete anyway, or "Cancel" to continue the challenge.`;
                          
            if (confirm(message)) {
                window.location.href = "habit_deletion.php?habit_id=" + habitId;
            }
        }
    </script>
</body>
</html>