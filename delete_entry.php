<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$entry_id = $_GET['id'] ?? 0;

// Verify the entry belongs to the current user
$sql = "SELECT * FROM diary_entries WHERE entry_id = ? AND user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$entry_id, $user_id]);
$entry = $stmt->fetch();

if ($entry) {
    // Delete the entry
    $sql = "DELETE FROM diary_entries WHERE entry_id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$entry_id, $user_id])) {
        // Redirect with success message
        header("Location: view_entries.php?deleted=1");
        exit();
    } else {
        // Redirect with error
        header("Location: view_entries.php?error=1");
        exit();
    }
} else {
    // Entry not found or doesn't belong to user
    header("Location: view_entries.php");
    exit();
}
?>