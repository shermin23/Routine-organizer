<?php
session_start();
include 'config.php';

// Only allow admin
if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = (int) $_POST['user_id'];

    // Prevent deleting admin account
    $check = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
    $check->execute([$user_id]);
    $user = $check->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['username'] !== 'admin') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
}

header("Location: admin_dashboard.php");
exit();
