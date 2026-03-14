<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Database connection
include '../includes/db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $select_year = $_POST['select_year'];
    $user_id = $_SESSION['user_id']; // Assume user_id is stored in the session

    // Fetch the corresponding teacher_id for the logged-in user from the teachers table
    $teacher_query = "SELECT teacher_id, teacher_name FROM teachers WHERE teacher_name = (
        SELECT username FROM users WHERE user_id = ?
    )";

    $stmt = $conn->prepare($teacher_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Debugging: Check if the user_id is correctly associated
    if ($result->num_rows > 0) {
        $teacher_row = $result->fetch_assoc();
        $teacher_id = $teacher_row['teacher_id'];

        // Now use teacher_id to fetch attendance records
        $query = "SELECT s.bise_roll_no, s.name, a.attendance_date, a.attendance_status
                  FROM students s
                  JOIN student_teacher_assignments sta ON s.student_id = sta.student_id
                  LEFT JOIN attendance a ON s.student_id = a.student_id 
                  WHERE sta.teacher_id = ? 
                  AND s.admission_year = ? 
                  AND YEAR(a.attendance_date) = ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("iii", $teacher_id, $admission_year, $select_year);
        $stmt->execute();
        $result = $stmt->get_result();

        // Check if there are any results
        if ($result->num_rows > 0) {
            echo "<table class='table table-bordered'>";
            echo "<thead><tr><th>Bise Roll No</th><th>Student Name</th><th>Date</th><th>Status</th></tr></thead>";
            echo "<tbody>";

            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['bise_roll_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                echo "<td>" . (!empty($row['attendance_date']) ? htmlspecialchars($row['attendance_date']) : "No record") . "</td>";
                echo "<td class='attendance-status'>" . (!empty($row['attendance_status']) ? htmlspecialchars($row['attendance_status']) : "No record") . "</td>";
                echo "</tr>";
            }

            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<div class='alert alert-danger'>No attendance records found for the selected year.</div>";
        }
    } else {
        // Debugging output
        echo "No teacher found for the logged-in user. User ID: " . htmlspecialchars($user_id);
        
        // Fetch and display the username to confirm
        $user_query = "SELECT username FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($user_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user_result = $stmt->get_result();
        
        if ($user_result->num_rows > 0) {
            $user_row = $user_result->fetch_assoc();
            echo "<br>Logged-in Username: " . htmlspecialchars($user_row['username']);
        } else {
            echo "<br>No user found for the provided user ID.";
        }
    }
}
// Get the logged-in user's ID
$user_id = $_SESSION['user_id'];

// Query to get the teacher ID based on the logged-in user's ID
$teacher_query = "SELECT teacher_id FROM attendance WHERE user_id = ?";
$stmt = $conn->prepare($teacher_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Fetch the teacher ID
    $teacher = $result->fetch_assoc();
    $teacher_id = $teacher['teacher_id'];
} else {
    die("No teacher found for the logged-in user. User ID: $user_id");
}

?>

