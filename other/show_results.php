<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';
 include 'menu.php';

// Retrieve the POST parameters
$admission_year = $_POST['admission_year'];
$subject_id = $_POST['subject_id'];
$teacher_id = $_POST['teacher_id'];

// Fetch the selected teacher's name
$teacher_query = "SELECT teacher_name FROM teachers WHERE teacher_id = '$teacher_id'";
$teacher_result = mysqli_query($conn, $teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result)['teacher_name'];

// Fetch assigned students for the selected teacher
$query = "
    SELECT s.bise_roll_no, s.reg_no, s.name AS student_name, r.result_status 
    FROM students s 
    JOIN student_teacher_assignments sta ON s.student_id = sta.student_id 
    LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND sta.subject_id = r.subject_id 
    WHERE s.admission_year = '$admission_year' 
      AND sta.subject_id = '$subject_id' 
      AND sta.teacher_id = '$teacher_id'";

$result = mysqli_query($conn, $query);
$students = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Initialize counters for pass/fail statistics
$total_students = count($students);
$pass_count = 0;
$fail_count = 0;
$absent_count = 0;
$absent_students = [];

// Count pass, fail, and absent based on the result_status
foreach ($students as $student) {
    if (isset($student['result_status'])) {  // Check if result_status exists
        if ($student['result_status'] === 'pass') {
            $pass_count++;
        } elseif ($student['result_status'] === 'fail') {
            $fail_count++;
        } elseif ($student['result_status'] === 'absent') {
            $absent_count++;
            $absent_students[] = $student['bise_roll_no']; // Store absent students' roll numbers
        }
    }
}

// Calculate pass percentage based on pass and fail counts
$total_valid_students = $pass_count + $fail_count; // Include only pass and fail in the total for percentage
$pass_percentage = ($total_valid_students > 0) ? ($pass_count / $total_valid_students) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Students Results</title>
    
    <!-- Include Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../controller/style.css"> <!-- Custom styles if any -->
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center mb-4">Results for <?= htmlspecialchars($teacher ?? ''); ?></h1> <!-- Display the teacher's name -->

        <?php 
       
        if (!empty($students)): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="thead-dark">
                        <tr>
                            <th>BISE Roll No</th>
                            <th>Registration No</th>
                            <th>Student Name</th>
                            <th>Result Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['bise_roll_no'] ?? ''); ?></td>
                                <td><?= htmlspecialchars($student['reg_no'] ?? ''); ?></td>
                                <td><?= htmlspecialchars($student['student_name'] ?? ''); ?></td>
                                <td><?= ucfirst($student['result_status'] ?? 'Absent'); ?></td> <!-- Show 'Absent' if no result status -->
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Summary Section -->
            <div class="mt-4">
                <h3>Summary</h3>
                <p><strong>Total Students:</strong> <?= $total_students; ?></p>
                <p><strong>Pass:</strong> <?= $pass_count; ?></p>
                <p><strong>Fail:</strong> <?= $fail_count; ?></p>
                <p><strong>Absent:</strong> <?= $absent_count; ?></p> <!-- Display the count of absent students -->
                <p><strong>Absent Roll Numbers:</strong> <?= !empty($absent_students) ? implode(', ', $absent_students) : 'None'; ?></p> <!-- Display absent roll numbers -->
                <p><strong>Pass Percentage:</strong> <?= number_format($pass_percentage, 2); ?>%</p> <!-- Display pass percentage -->
            </div>
        <?php else: ?>
            <div class="alert alert-warning" role="alert">
                No students found for the selected teacher.
            </div>
        <?php endif; ?>

        <!-- Return Button -->
        <form action="index.php" method="get" class="mt-3">
            <button type="submit" class="btn btn-primary">Return to Home Page</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>
