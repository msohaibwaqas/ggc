<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Fetch teacher_id using the logged-in user's username
$logged_in_user_id = $_SESSION['user_id'];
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

// Fetch available admission years dynamically from students table
$query = "SELECT DISTINCT admission_year FROM students";
$stmt = $conn->prepare($query);
$stmt->execute();
$years_result = $stmt->get_result();
$admission_years = $years_result->fetch_all(MYSQLI_ASSOC);

// Get filter options from URL or form submission
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;

// Fetch subjects taught by the logged-in teacher
$query = "SELECT s.subject_id, s.subject_name 
          FROM subjects s
          JOIN teachers t ON s.subject_id = t.subject_id
          WHERE t.teacher_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$subjects_result = $stmt->get_result();
$subjects = $subjects_result->fetch_all(MYSQLI_ASSOC);

// Handle the form submission if all filters are selected
$attendance_summary = [];
if ($admission_year && $subject_id && $month && $year) {
    $query = "SELECT s.student_id, s.name, s.bise_roll_no, 
                     COUNT(a.attendance_status) AS total_attendance
              FROM students s
              LEFT JOIN attendance a ON s.student_id = a.student_id 
                                      AND MONTH(a.attendance_date) = ? 
                                      AND YEAR(a.attendance_date) = ?
                                      AND a.subject_id = ? 
                                      AND a.attendance_status = 'present'
              WHERE s.admission_year = ? AND a.teacher_id = ?
              GROUP BY s.student_id ORDER BY s.bise_roll_no ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiisi", $month, $year, $subject_id, $admission_year, $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance_summary = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Attendance Summary</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        
    </style>
</head>
<body>
    <div class="container mt-5">
        <h2>Student Attendance Summary</h2>
        <form method="GET" class="mb-4">
            <div class="form-row">
                <div class="col-md-3">
                    <label for="admission_year">Admission Year</label>
                    <select class="form-control" id="admission_year" name="admission_year" required>
                        <option value="">Select Year</option>
                        <?php foreach ($admission_years as $year_option): ?>
                            <option value="<?php echo htmlspecialchars($year_option['admission_year']); ?>" 
                                    <?php echo ($year_option['admission_year'] == $admission_year) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year_option['admission_year']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="subject_id">Subject</label>
                    <select class="form-control" id="subject_id" name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['subject_id']; ?>" 
                                    <?php echo ($subject['subject_id'] == $subject_id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['subject_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="month">Month</label>
                    <select class="form-control" id="month" name="month" required>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" 
                                    <?php echo ($m == $month) ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
    <label for="year">Year</label>
    <input type="text" class="form-control" id="year" name="year" 
           placeholder="e.g., 2023" 
           value="<?php echo isset($year) ? htmlspecialchars($year) : ''; ?>" required>
</div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </form>

        <?php if ($attendance_summary): ?>
            <table class="table table-bordered mt-3">
                <thead>
                    <tr>
                        <th>Bise Roll No</th>
                        <th>Student Name</th>
                        <th>Total Days Attended</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_summary as $attendance): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($attendance['bise_roll_no']); ?></td>
                            <td><?php echo htmlspecialchars($attendance['name']); ?></td>
                            <td><?php echo htmlspecialchars($attendance['total_attendance']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No attendance records found for the selected filters.</p>
        <?php endif; ?>
    </div>
</body>
</html>

