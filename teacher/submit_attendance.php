<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Check if the user is logged in and their role
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Retrieve form data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $subject_id = $_POST['subject_id'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $attendance = $_POST['attendance']; // Selected attendance data

    // Fetch teacher_id using the logged-in user's username
    $logged_in_username = $_SESSION['username'];

    // Extract the name part of the username (remove the trailing ID)
    $name_parts = explode('__', $logged_in_username);
    $teacher_name = strtoupper(str_replace('_', ' ', $name_parts[0]));

    // Prepare the query to fetch teacher_id
    $query = "SELECT teacher_id FROM teachers WHERE teacher_name = ?";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("s", $teacher_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $teacher_data = $result->fetch_assoc();

        // Check if the teacher_id is retrieved
        if (!$teacher_data || !isset($teacher_data['teacher_id'])) {
            die("Error: Teacher data not found. Please ensure your account is correctly linked to the teacher profile.");
        }

        $teacher_id = $teacher_data['teacher_id'];

        // Insert attendance records for each selected student and day
        foreach ($attendance as $student_id => $days) {
            foreach ($days as $day => $value) {
                // Create the attendance date
                $attendance_date = "$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT);

                // Insert attendance into the database
                $query = "INSERT INTO attendance (student_id, attendance_date, attendance_status, subject_id, teacher_id, admission_year)
                          VALUES (?, ?, 'present', ?, ?, ?)";
                $stmt = $conn->prepare($query);
                if ($stmt) {
                    $stmt->bind_param("isssi", $student_id, $attendance_date, $subject_id, $teacher_id, $admission_year);
                    $stmt->execute();
                } else {
                    die("Error preparing statement for attendance insertion.");
                }
            }
        }

        // Show a success message and redirect to index.php after 3 seconds
        echo "<script>alert('Attendance submitted successfully.'); window.location.href = 'index.php';</script>";
    } else {
        die("Error preparing statement for teacher ID lookup.");
    }
} else {
    die("Invalid submission.");
}
?>