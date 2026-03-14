<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Get the selected test date, admission year, and subject ID from query parameters
$test_date = $_GET['test_date'];
$admission_year = $_GET['admission_year'];
$subject_id = $_GET['subject_id'];
$logged_in_user_id = $_SESSION['user_id'];

// Fetch test records for the selected test date, admission year, and entered by the logged-in teacher
$query = "SELECT s.bise_roll_no, s.name, tr.t_o_marks, tr.t_total_marks 
          FROM test_results tr
          JOIN students s ON tr.bise_roll_no = s.bise_roll_no
          WHERE tr.test_date = ? AND tr.subject_id = ? 
          AND tr.teacher_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)
          AND s.admission_year = ?
          ORDER BY s.bise_roll_no ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("siis", $test_date, $subject_id, $logged_in_user_id, $admission_year);
$stmt->execute();
$result = $stmt->get_result();
$test_records = $result->fetch_all(MYSQLI_ASSOC);

// Fetch total marks for display
$total_marks_query = "SELECT t_total_marks FROM test_results WHERE test_date = ? AND subject_id = ? AND teacher_id = (SELECT teacher_id FROM teachers WHERE user_id = ?) LIMIT 1";
$total_marks_stmt = $conn->prepare($total_marks_query);
$total_marks_stmt->bind_param("sii", $test_date, $subject_id, $logged_in_user_id);
$total_marks_stmt->execute();
$total_marks_result = $total_marks_stmt->get_result();
$total_marks = $total_marks_result->fetch_assoc();
$t_total_marks = $total_marks['t_total_marks'] ?? 'N/A';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Records for <?php echo htmlspecialchars($test_date); ?></title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Records for Date: <?php echo htmlspecialchars($test_date); ?></h2>
        <h4>Total Marks: <?php echo htmlspecialchars($t_total_marks); ?></h4>

        <?php if ($test_records): ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>BISE Roll No</th>
                        <th>Student Name</th>
                        <th>Obtained Marks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($test_records as $record): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['bise_roll_no']); ?></td>
                            <td><?php echo htmlspecialchars($record['name']); ?></td>
                            <td><?php echo htmlspecialchars($record['t_o_marks']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning">No records found for this test date.</div>
        <?php endif; ?>
        
        </div>
</body>
</html>
