<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$theme = $input['theme'] ?? 'default';
$user_id = $_SESSION['user_id'];

try {
    // Update user's theme preference
    $sql = "UPDATE users SET theme = ? WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$theme, $user_id]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>