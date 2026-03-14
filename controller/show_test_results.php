<?php
// Start session
session_start();

// Include the menu
include 'menu.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'admin') {
    die("Access denied. Please log in as an admin.");
}

// Database connection
include '../includes/db_connection.php';

// Retrieve parameters from POST request
$admission_year = $_POST['admission_year'] ?? '';
$subject_id = $_POST['subject_id'] ?? '';
$test_date = $_POST['test_date'] ?? '';

// Check if admission year, subject ID, and test date are provided
if (empty($admission_year) || empty($subject_id) || empty($test_date)) {
    die("Please provide admission year, subject ID, and test date.");
}

// Fetch subject name based on subject ID
$subject_query = "SELECT subject_name FROM subjects WHERE subject_id = ?";
$stmt = $conn->prepare($subject_query);
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$subject_result = $stmt->get_result();
$subject_data = $subject_result->fetch_assoc();
$subject_name = $subject_data['subject_name'] ?? "Unknown Subject";

// Fetch test results for the selected admission year, subject, and test date
$query = "SELECT s.bise_roll_no, s.name, tr.t_o_marks, tr.t_total_marks, tr.test_date AS test_date
          FROM test_results tr
          JOIN students s ON tr.student_id = s.student_id
          WHERE s.admission_year = ? AND tr.subject_id = ? AND tr.test_date = ?
          ORDER BY s.bise_roll_no ASC, tr.test_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("iis", $admission_year, $subject_id, $test_date);
$stmt->execute();
$result = $stmt->get_result();
$test_results = $result->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Show Test Results</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Test Results for <?php echo htmlspecialchars($subject_name); ?> - Admission Year <?php echo htmlspecialchars($admission_year); ?> - Test Date <?php echo htmlspecialchars($test_date); ?></h2>

    <?php if (!empty($test_results)): ?>
        <table class="table table-bordered table-striped mt-4">
            <thead>
                <tr>
                    <th>BISE Roll No</th>
                    <th>Student Name</th>
                    <th>Marks Obtained</th>
                    <th>Total Marks</th>
                    <th>Percentage</th>
                    <th>Test Date</th>
                </tr>
            </thead>
           <tbody>
    <?php foreach ($test_results as $result): ?>
        <tr>
            <td><?php echo htmlspecialchars($result['bise_roll_no']); ?></td>
            <td><?php echo htmlspecialchars($result['name']); ?></td>
            <td><?php echo htmlspecialchars($result['t_o_marks']); ?></td>
            <td><?php echo htmlspecialchars($result['t_total_marks']); ?></td>
            <td><?php 
                $percentage = ($result['t_o_marks'] / $result['t_total_marks']) * 100;
                echo round($percentage, 2) . '%';
            ?></td>
            <td><?php echo htmlspecialchars($result['test_date']); ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-warning mt-4">No test results found for the selected admission year, subject, and date.</div>
    <?php endif; ?>

</div>
</body>
</html>

