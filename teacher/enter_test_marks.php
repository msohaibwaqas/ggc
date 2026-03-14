<?php
include 'menu.php';
include '../includes/db_connection.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

$logged_in_user_id = $_SESSION['user_id'];
$admission_year = $_GET['admission_year'];
$subject_id = $_GET['subject_id'];

// Fetch teacher_id based on logged-in user
$query = "SELECT teacher_id FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
$teacher_data = $result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id'];
} else {
    die("No teacher found for the logged-in user.");
}

// Fetch students based on the admission year, subject, and teacher ID
$query = "SELECT s.student_id, s.bise_roll_no, s.name 
          FROM students s
          JOIN student_teacher_assignments sa ON s.student_id = sa.student_id
          WHERE s.admission_year = ? AND sa.subject_id = ? AND sa.teacher_id = ?
          ORDER BY s.bise_roll_no";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $admission_year, $subject_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enter Test Marks</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Enter Test Marks for Admission Year <?php echo htmlspecialchars($admission_year); ?></h2>
    <form method="POST" action="process_test_results.php">
        <div class="form-group">
            <label for="test_date">Test Date:</label>
            <input type="date" name="test_date" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="t_total_marks">Total Marks:</label>
            <input type="number" name="t_total_marks" class="form-control" min="1" required>
        </div>

        <table class="table mt-3">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>BISE Roll No</th>
                    <th>Student Name</th>
                    <th>Obtained Marks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['bise_roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                        <td>
                            <input type="number" name="students[<?php echo $student['student_id']; ?>][t_o_marks]" 
                                   class="form-control" min="0">
                            <input type="hidden" name="students[<?php echo $student['student_id']; ?>][student_id]" 
                                   value="<?php echo $student['student_id']; ?>">
                            <input type="hidden" name="students[<?php echo $student['student_id']; ?>][bise_roll_no]" 
                                   value="<?php echo $student['bise_roll_no']; ?>">
                            <input type="hidden" name="students[<?php echo $student['student_id']; ?>][subject_id]" 
                                   value="<?php echo htmlspecialchars($subject_id); ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="text-center">
            <button type="submit" class="btn btn-primary">Save Test Results</button>
        </div>
    </form>
</div>
</body>
</html>

