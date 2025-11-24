<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get transaction ID from URL
if (!isset($_GET['id'])) {
    header("Location: transaction_list.php");
    exit();
}

$transaction_id = (int)$_GET['id'];

// Delete transaction only if it belongs to the logged-in user
$sql = "DELETE FROM transactions WHERE id = ? AND user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$transaction_id, $user_id]);

header("Location: transaction_list.php");
exit();
?>
