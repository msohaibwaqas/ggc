<?php
// Database connection
include '../includes/db_connection.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_ids = $_POST['student_ids'];
    $subject_ids = $_POST['subject_ids'];
    $marks_obtained = $_POST['marks_obtained'];
    $total_marks = $_POST['total_marks'];

    foreach ($student_ids as $index => $student_id) {
        $subject_id = $subject_ids[$index];
        $marks = $marks_obtained[$index];
        $total = $total_marks[$index];

        // Server-side validation: Ensure marks do not exceed total marks
        if ($marks > $total) {
            die("Error: Marks obtained ($marks) cannot be greater than total marks ($total).");
        }

        // Calculate pass or fail status
        $result_status = ($marks >= ($total * 0.33)) ? 'pass' : 'fail';

        // Insert the result into the database
        $insert_query = "
            INSERT INTO results (bise_roll_no, subject_id, marks_obtained, total_marks, result_status) 
            VALUES ((SELECT bise_roll_no FROM students WHERE student_id = $student_id), $subject_id, $marks, $total, '$result_status')
        ";
        mysqli_query($conn, $insert_query);
    }

    // Redirect to the results page or display success message
    header("Location: add_results.php?success=1");
    exit();
}
?>

