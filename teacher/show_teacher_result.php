<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';
include 'menu.php';

// Get logged-in user's ID from session
$logged_in_user_id = $_SESSION['user_id'];

// Fetch teacher details based on logged-in user
$teacher_query = "SELECT teacher_id, teacher_name FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($teacher_query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$teacher_result = $stmt->get_result();
$teacher_data = $teacher_result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id'];
    $teacher_name = $teacher_data['teacher_name'];
} else {
    die("No teacher found for the logged-in user.");
}

// Retrieve the GET parameters
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;
$teacher_id = $_GET['teacher_id'] ?? $teacher_id; // Use teacher_id from GET or fallback to session

/* Debugging output
echo "Admission Year: " . htmlspecialchars($admission_year) . "<br>";
echo "Subject ID: " . htmlspecialchars($subject_id) . "<br>";
echo "Teacher ID: " . htmlspecialchars($teacher_id) . "<br>";*/

// Fetch assigned students for the selected teacher
$query = "
    SELECT s.bise_roll_no, s.reg_no, s.name AS student_name, r.result_status 
    FROM students s 
    JOIN student_teacher_assignments sta ON s.student_id = sta.student_id 
    LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND sta.subject_id = r.subject_id 
    WHERE s.admission_year = ? 
      AND sta.subject_id = ? 
      AND sta.teacher_id = ?
    ORDER BY s.bise_roll_no ASC";  // Added ORDER BY clause to sort by BISE roll number
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $admission_year, $subject_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die("SQL Error: " . $conn->error);
}

$students = $result->fetch_all(MYSQLI_ASSOC);


// Initialize counters for pass/fail statistics
$total_students = count($students);
$pass_count = 0;
$fail_count = 0;
$absent_count = 0;
$absent_students = [];

// Count pass, fail, and absent based on the result_status
foreach ($students as $student) {
    if (isset($student['result_status'])) {
        if ($student['result_status'] === 'pass') {
            $pass_count++;
        } elseif ($student['result_status'] === 'fail') {
            $fail_count++;
        } elseif ($student['result_status'] === 'absent') {
            $absent_count++;
            $absent_students[] = $student['bise_roll_no'];
        }
    }
}

// Calculate pass percentage based on pass and fail counts
$total_valid_students = $pass_count + $fail_count;
$pass_percentage = ($total_valid_students > 0) ? ($pass_count / $total_valid_students) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Students Results</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
<?php
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']); // Get current page name

// Log the page visit
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
    <div class="container mt-5">
        <h1 class="text-center">Results for <?= htmlspecialchars($teacher_name); ?></h1> <!-- Display the teacher's name -->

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

     
    </div>

    <!-- Bootstrap JS and dependencies -->
   <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

