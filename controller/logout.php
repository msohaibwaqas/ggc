<?php
session_start();
include '../includes/db_connection.php';

$user_id = $_SESSION['user_id']; // Assuming user_id is stored in session
$activity = "Logged out";

// Insert login activity into the log table
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
// Destroy all session data
session_unset();
session_destroy();

// Redirect to index.php
header("Location: ../index.php");
exit();
?>

