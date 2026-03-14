<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';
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
    <title>Assigned Students Results</title>
   <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'menu.php'; 
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']); // Get current page name

// Log the page visit
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
    <div class="container mt-5">
        <h1 class="text-center">Results for <?= htmlspecialchars($teacher ?? ''); ?></h1> <!-- Display the teacher's name -->

        <?php 
        if (!empty($students)): ?>
            <table class="table table-bordered table-striped mt-4">
                <thead class="thead-light">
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
            <br>
            <h3>Summary</h3>
            <div class="list-group mt-3">
                <p class="list-group-item">Total Students: <?= $total_students; ?></p>
                <p class="list-group-item">Pass: <?= $pass_count; ?></p>
                <p class="list-group-item">Fail: <?= $fail_count; ?></p>
                <p class="list-group-item">Absent: <?= $absent_count; ?></p> <!-- Display the count of absent students -->
                <p class="list-group-item">Absent Roll Numbers: <?= !empty($absent_students) ? implode(', ', $absent_students) : 'None'; ?></p> <!-- Display absent roll numbers -->
                <p class="list-group-item">Pass Percentage: <?= number_format($pass_percentage, 2); ?>%</p> <!-- Display pass percentage -->
            </div>
        <?php else: ?>
            <div class="alert alert-warning mt-4" role="alert">
                No students found for the selected teacher.
            </div>
        <?php endif; ?>

        <form action="college_result.php" method="get" class="mt-4">
            <button type="submit" class="btn btn-primary">Return to Home Page</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
     <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

