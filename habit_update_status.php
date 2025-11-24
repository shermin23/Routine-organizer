<?php
session_start();
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $habit_id = $_POST['habit_id'] ?? null;
    $status = $_POST['status'] ?? 'pending';
    $track_id = $_POST['track_id'] ?? null;

    if (!$habit_id) {
        throw new Exception('Habit ID is required');
    }

    // Verify that this habit belongs to the current user
    $verify_sql = "SELECT habit_id FROM habits WHERE habit_id = ? AND user_id = ?";
    $verify_stmt = $pdo->prepare($verify_sql);
    $verify_stmt->execute([$habit_id, $user_id]);
    
    if (!$verify_stmt->fetchColumn()) {
        throw new Exception('Habit not found or access denied');
    }

    $pdo->beginTransaction();

    if ($track_id) {
        // Update existing tracking record
        $update_sql = "UPDATE habit_tracking 
                       SET status = ?, 
                           completed_at = ?,
                           updated_at = CURRENT_TIMESTAMP
                       WHERE track_id = ? AND habit_id = ?";
        
        $completed_at = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$status, $completed_at, $track_id, $habit_id]);
        
        if ($update_stmt->rowCount() === 0) {
            throw new Exception('Failed to update tracking record');
        }
        
        $current_track_id = $track_id;
    } else {
        // Create new tracking record
        $insert_sql = "INSERT INTO habit_tracking (habit_id, track_date, status, completed_at, created_at, updated_at) 
                       VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                       ON DUPLICATE KEY UPDATE 
                       status = VALUES(status),
                       completed_at = VALUES(completed_at),
                       updated_at = CURRENT_TIMESTAMP";
        
        $completed_at = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $insert_stmt = $pdo->prepare($insert_sql);
        $insert_stmt->execute([$habit_id, $today, $status, $completed_at]);
        
        // Get the track_id (either newly inserted or existing one that was updated)
        $get_track_id_sql = "SELECT track_id FROM habit_tracking WHERE habit_id = ? AND track_date = ?";
        $track_stmt = $pdo->prepare($get_track_id_sql);
        $track_stmt->execute([$habit_id, $today]);
        $current_track_id = $track_stmt->fetchColumn();
        
        if (!$current_track_id) {
            throw new Exception('Failed to get tracking record ID');
        }
    }

    // Calculate current streak
    $streak_sql = "SELECT COUNT(*) as streak_count
                   FROM habit_tracking 
                   WHERE habit_id = ? AND status = 'completed'
                   ORDER BY track_date DESC";
    
    $streak_stmt = $pdo->prepare($streak_sql);
    $streak_stmt->execute([$habit_id]);
    $streak_result = $streak_stmt->fetch(PDO::FETCH_ASSOC);
    $streak_count = $streak_result['streak_count'] ?? 0;

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'track_id' => $current_track_id,
        'streak_count' => $streak_count,
        'status' => $status
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>