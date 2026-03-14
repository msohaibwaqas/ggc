<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';

// Initialize variables
$admission_year = '';
$results = [];
$error = '';
$view_type = isset($_POST['view_type']) ? $_POST['view_type'] : 'student'; // Default to 'student'
$result_students_results = null; // Initialize
$result_teachers_results = null; // Initialize

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];

    // Check if admission year is selected
    if (empty($admission_year)) {
        $error = "Please select an admission year.";
    } else {
        // Handle selection of viewing results
        if ($view_type == 'student') {
            // Fetch students with their results
            $query_students_results = "
                SELECT s.bise_roll_no, s.name, r.subject_id, sub.subject_name, r.marks_obtained, r.total_marks, r.result_status 
                FROM students s 
                LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no 
                LEFT JOIN subjects sub ON r.subject_id = sub.subject_id
                WHERE s.admission_year = '$admission_year'
                ORDER BY s.bise_roll_no
            ";
            $result_students_results = mysqli_query($conn, $query_students_results);
        } else if ($view_type == 'teacher') {
            // Fetch teachers with their assigned students' results
            $query_teachers_results = "
                SELECT t.teacher_id, teacher_name AS teacher_name, s.bise_roll_no, s.name AS student_name, r.subject_id, sub.subject_name, r.marks_obtained, r.total_marks, r.result_status 
                FROM teachers t 
                LEFT JOIN student_teacher_assignments sta ON t.teacher_id = sta.teacher_id 
                LEFT JOIN students s ON sta.student_id = s.student_id 
                LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND sta.subject_id = r.subject_id
                LEFT JOIN subjects sub ON r.subject_id = sub.subject_id
                WHERE s.admission_year = '$admission_year'
                ORDER BY teacher_name, subject_id,s.bise_roll_no
            ";
            $result_teachers_results = mysqli_query($conn, $query_teachers_results);
        }

        // Check for errors in the queries
        if (!$result_students_results && $view_type == 'student') {
            $error = "Error fetching student results: " . mysqli_error($conn);
        } elseif (!$result_teachers_results && $view_type == 'teacher') {
            $error = "Error fetching teacher results: " . mysqli_error($conn);
        }
    }
}

// Fetch admission years for the dropdown
$years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year";
$years_result = mysqli_query($conn, $years_query);
$years = mysqli_fetch_all($years_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results</title>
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
        <h1 class="text-center">View Results</h1>
        <form method="POST" action="" class="output-form mt-4">
            <div class="form-group">
                <label for="view_type">Select View Type</label>
                <select name="view_type" id="view_type" class="form-control" required>
                    <option value="student" <?= $view_type == 'student' ? 'selected' : ''; ?>>View Student Results</option>
                    <option value="teacher" <?= $view_type == 'teacher' ? 'selected' : ''; ?>>View Teacher Results</option>
                </select>
            </div>
            <div class="form-group">
                <label for="admission_year">Select Admission Year</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">-- Select Year --</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= $year['admission_year']; ?>" <?= $year['admission_year'] == $admission_year ? 'selected' : ''; ?>><?= $year['admission_year']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Show Results</button>
        </form>

        <?php if (!empty($error)): ?>
            <p class="text-danger"><?= $error; ?></p>
        <?php endif; ?>

        <?php if ($view_type == 'student' && $result_students_results && mysqli_num_rows($result_students_results) > 0): ?>
            <h2 class="mt-4">Student Results</h2>
            <table class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>BISE Roll No</th>
                        <th>Name</th>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Total Marks</th>
                        <th>Result Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result_students_results)): ?>
                        <tr>
                            <td><?php echo $row['bise_roll_no']; ?></td>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['subject_name']; ?></td>
                            <td><?php echo $row['marks_obtained'] ?? 'N/A'; ?></td>
                            <td><?php echo $row['total_marks'] ?? 'N/A'; ?></td>
                            <td><?php echo $row['result_status'] ?? 'N/A'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

        <?php elseif ($view_type == 'teacher' && $result_teachers_results && mysqli_num_rows($result_teachers_results) > 0): ?>
            <h2 class="mt-4">Teacher Results</h2>
            <table class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Teacher Name</th>
                        <th>BISE Roll No</th>
                        <th>Student Name</th>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Total Marks</th>
                        <th>Result Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result_teachers_results)): ?>
                        <tr>
                            <td><?php echo $row['teacher_name']; ?></td>
                            <td><?php echo $row['bise_roll_no']; ?></td>
                            <td><?php echo $row['student_name']; ?></td>
                            <td><?php echo $row['subject_name']; ?></td>
                            <td><?php echo $row['marks_obtained'] ?? 'N/A'; ?></td>
                            <td><?php echo $row['total_marks'] ?? 'N/A'; ?></td>
                            <td><?php echo $row['result_status'] ?? 'N/A'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center">No results found for the selected criteria.</p>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

