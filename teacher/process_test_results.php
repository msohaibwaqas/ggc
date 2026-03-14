<?php
ob_start(); // Start output buffering
// Include database connection
include '../includes/db_connection.php'; // Adjust the path as necessary

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if the user is logged in as a teacher
session_start();
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

$logged_in_user_id = $_SESSION['user_id']; // Logged-in user's ID
$test_date = $_POST['test_date']; // Expected format: YYYY-MM-DD
$t_total_marks = $_POST['t_total_marks']; // Total marks for the test
$students = $_POST['students']; // Array of students data

// Fetch the correct teacher ID from the database
$query = "SELECT teacher_id FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
$teacher_data = $result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id']; // Store the actual teacher_id
} else {
    die("No teacher found for the logged-in user.");
}

// Prepare the statement once
$stmt = $conn->prepare("INSERT INTO test_results (student_id, bise_roll_no, teacher_id, subject_id, test_date, t_total_marks, t_o_marks) VALUES (?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    die("Statement preparation failed: " . $conn->error);
}

// Loop through each student to insert the results
foreach ($students as $student_id => $data) {
    $bise_roll_no = $data['bise_roll_no']; // BISE Roll No
    $subject_id = $data['subject_id'];
    $t_o_marks = isset($data['t_o_marks']) && $data['t_o_marks'] !== '' ? $data['t_o_marks'] : null;

    // Check if obtained marks are not null
    if ($t_o_marks !== null) {
        // Debugging output
        echo "Debug: Inserting for Student ID = $student_id, BISE Roll No = $bise_roll_no, Teacher ID = $teacher_id, Subject ID = $subject_id, Test Date = $test_date, Total Marks = $t_total_marks, Obtained Marks = $t_o_marks<br>";

        // Bind parameters for insertion
        if (!$stmt->bind_param("iisissi", $student_id, $bise_roll_no, $teacher_id, $subject_id, $test_date, $t_total_marks, $t_o_marks)) {
            echo "Error binding parameters: " . $stmt->error . "<br>";
        }

        // Execute and check for errors
        if (!$stmt->execute()) {
            echo "Error executing statement: " . $stmt->error . "<br>";
        } else {
            echo "Successfully inserted result for Student ID = $student_id<br>";
        }
    } else {
        echo "Skipping insertion for Student ID = $student_id because Obtained Marks is null.<br>";
    }
}

// Close the statement
$stmt->close();

// Redirect to a success page or show a success message
header("Location: index.php"); // Change to your success page
exit();

// Close the database connection
$conn->close();
ob_end_flush(); // Flush the output buffer
?>

