<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';

// Fetch admission years
$years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year";
$years_result = mysqli_query($conn, $years_query);
$years = mysqli_fetch_all($years_result, MYSQLI_ASSOC);

// Initialize variables for calculations and output
$students = [];
$subject_wise = [];
$total_students = 0;
$pass_count = 0;
$fail_count = 0;
$absent_count = 0;
$absent_students = [];

// If admission year is selected
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admission_year'])) {
    $admission_year = $_POST['admission_year'];

    // Fetch students and their results
    $students_query = "
        SELECT s.bise_roll_no, s.reg_no, s.name AS student_name,s.father_name AS father_name, sub.subject_name, r.marks_obtained, r.total_marks, r.result_status 
        FROM students s
        JOIN student_subjects ss ON s.student_id = ss.student_id
        JOIN subjects sub ON ss.subject_id = sub.subject_id
        LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND ss.subject_id = r.subject_id
        WHERE s.admission_year = '$admission_year'
        ORDER BY s.bise_roll_no ASC, sub.subject_name ASC";

    $students_result = mysqli_query($conn, $students_query);
    $students_data = mysqli_fetch_all($students_result, MYSQLI_ASSOC);

    // Group results by student
    $students = [];
    foreach ($students_data as $row) {
        $bise_roll_no = $row['bise_roll_no'];
        if (!isset($students[$bise_roll_no])) {
            $students[$bise_roll_no] = [
                'bise_roll_no' => $bise_roll_no,
                'reg_no' => $row['reg_no'],
                'student_name' => $row['student_name'],
                'father_name' => $row['father_name'],
                'subjects' => [],
                'overall_status' => 'pass' // default to pass
            ];
        }

        $students[$bise_roll_no]['subjects'][] = $row;

        // Update overall status based on subject results
        if ($row['result_status'] === 'fail') {
            $students[$bise_roll_no]['overall_status'] = 'fail'; // Mark student as fail if any subject fails
        } elseif ($row['result_status'] === 'absent') {
            $students[$bise_roll_no]['overall_status'] = 'absent'; // Mark as absent if absent in any subject
        }
    }

    // Calculate overall pass/fail/absent counts
    foreach ($students as $student) {
        if ($student['overall_status'] === 'absent') {
            $absent_count++;
            $absent_students[] = $student['bise_roll_no'];
            continue; // Skip absent students from pass/fail calculations
        }

        if ($student['overall_status'] === 'fail') {
            $fail_count++;
        } else {
            $pass_count++;
        }

        // Calculate subject-wise pass percentage
        foreach ($student['subjects'] as $subject) {
            $subject_name = $subject['subject_name'];
            if (!isset($subject_wise[$subject_name])) {
                $subject_wise[$subject_name] = ['total' => 0, 'pass' => 0];
            }
            $subject_wise[$subject_name]['total']++;
            if ($subject['result_status'] === 'pass') {
                $subject_wise[$subject_name]['pass']++;
            }
        }
    }

    $total_students = count($students) - $absent_count; // Total students excluding absent
    $pass_percentage = ($total_students > 0) ? ($pass_count / $total_students) * 100 : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Results by Admission Year</title>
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
    <h1>Select Admission Year to View Results</h1>

    <form method="POST" class="mb-4">
        <div class="form-group">
            <label for="admission_year">Select Admission Year</label>
            <select name="admission_year" id="admission_year" class="form-control" required>
                <option value="">-- Select Year --</option>
                <?php foreach ($years as $year): ?>
                    <option value="<?= $year['admission_year']; ?>"><?= $year['admission_year']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Show Results</button>
    </form>

    <?php if (!empty($students)): ?>
        <h2>Results for Admission Year: <?= $admission_year; ?></h2>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>BISE Roll No</th>
                    <th>Registration No</th>
                    <th>Student Name</th>
                    <th>Father Name</th>
                    <th>Subject</th>
                    <th>Marks Obtained</th>
                    <th>Total Marks</th>
                    <th>Result Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $student): ?>
                <?php foreach ($student['subjects'] as $subject): ?>
                    <tr>
                        <td><?= $student['bise_roll_no']; ?></td>
                        <td><?= $student['reg_no']; ?></td>
                        <td><?= $student['student_name']; ?></td>
                        <td><?= $student['father_name']; ?></td>
                        <td><?= $subject['subject_name']; ?></td>
                        <td><?= $subject['marks_obtained'] !== null ? $subject['marks_obtained'] : '-'; ?></td>
                        <td><?= $subject['total_marks'] !== null ? $subject['total_marks'] : '-'; ?></td>
                        <td><?= ucfirst($subject['result_status'] ?? 'No Result'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Summary</h3>
        <ul class="list-group mb-4">
            <li class="list-group-item">Total Students (Excluding Absent): <?= $total_students; ?></li>
            <li class="list-group-item">Pass: <?= $pass_count; ?></li>
            <li class="list-group-item">Fail: <?= $fail_count; ?></li>
            <li class="list-group-item">Absent: <?= $absent_count; ?></li>
            <li class="list-group-item">Absent Roll Numbers: <?= !empty($absent_students) ? implode(', ', $absent_students) : 'None'; ?></li>
            <li class="list-group-item">Overall Pass Percentage (Excluding Absent): <?= number_format($pass_percentage, 2); ?>%</li>
        </ul>

        <h3>Subject-wise Pass Percentage</h3>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Total Students</th>
                    <th>Pass</th>
                    <th>Pass Percentage</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($subject_wise as $subject => $data): ?>
                <tr>
                    <td><?= $subject; ?></td>
                    <td><?= $data['total']; ?></td>
                    <td><?= $data['pass']; ?></td>
                    <td><?= number_format(($data['pass'] / $data['total']) * 100, 2); ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="../js/jquery.min.js"></script>
<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
</body>
</html>

