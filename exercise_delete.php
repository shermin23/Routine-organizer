<?php
session_start();
require('database.php');

$user_id = $_SESSION['user_id'];

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: exercise_list.php");
    exit;
}

$id = intval($_GET['id']);

// Delete only if the record belongs to the logged-in user
$delete_query = "DELETE FROM exercise WHERE id = '$id' AND user_id = '$user_id'";
mysqli_query($con, $delete_query) or die(mysqli_error($con));

header("Location: exercise_list.php");
exit;
?>
