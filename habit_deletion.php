<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$habit_id = $_GET['habit_id'] ?? null;

if (!$habit_id) {
    header("Location: habit_tracker.php?error=" . urlencode("Invalid habit ID"));
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Verify that this habit belongs to the current user
    $verify_sql = "SELECT habit_id FROM habits WHERE habit_id = ? AND user_id = ?";
    $verify_stmt = $pdo->prepare($verify_sql);
    $verify_stmt->execute([$habit_id, $user_id]);
    
    if (!$verify_stmt->fetchColumn()) {
        throw new Exception('Habit not found or access denied');
    }
    
    // Delete habit tracking records first (due to foreign key constraint)
    $delete_tracking_sql = "DELETE FROM habit_tracking WHERE habit_id = ?";
    $delete_tracking_stmt = $pdo->prepare($delete_tracking_sql);
    $delete_tracking_stmt->execute([$habit_id]);
    
    // Delete the habit
    $delete_habit_sql = "DELETE FROM habits WHERE habit_id = ? AND user_id = ?";
    $delete_habit_stmt = $pdo->prepare($delete_habit_sql);
    $delete_habit_stmt->execute([$habit_id, $user_id]);
    
    if ($delete_habit_stmt->rowCount() === 0) {
        throw new Exception('Failed to delete habit');
    }
    
    $pdo->commit();
    
    header("Location: habit_tracker.php?success=" . urlencode("Habit deleted successfully"));
    exit();
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    header("Location: habit_tracker.php?error=" . urlencode("Error deleting habit: " . $e->getMessage()));
    exit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    header("Location: habit_tracker.php?error=" . urlencode("Database error occurred"));
    exit();
}
?>