<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Database connection
include '../includes/db_connection.php';

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_POST['teacher_id'];
    $teacher_status = $_POST['teacher_status'];

    // Update teacher status in the database
    $query = "UPDATE teachers SET teacher_status = ? WHERE teacher_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $teacher_status, $teacher_id);

    if ($stmt->execute()) {
        echo "Teacher status updated successfully.";
    } else {
        echo "Error updating status: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    // Redirect back to the teacher list page
    header("Location: view_teachers.php");
    exit();
} else {
    die("Invalid request.");
}
?>