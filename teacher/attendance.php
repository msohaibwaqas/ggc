<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
// Check if the user is logged in and their role
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Fetch teacher_id using the logged-in user's user_id from users table
$logged_in_user_id = $_SESSION['user_id'];
$query = "SELECT teacher_id, subject_id FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
$teacher_data = $result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id'];
    $subject_id = $teacher_data['subject_id'];
} else {
    die("No teacher found for the logged-in user.");
}

// Fetch admission years from students assigned to this teacher
$query = "SELECT DISTINCT admission_year FROM students s 
          JOIN student_teacher_assignments sa ON s.student_id = sa.student_id 
          WHERE sa.teacher_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$admission_years = $result->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $month = $_POST['month'];
    $year = $_POST['year'];

    if (isset($_POST['mark_attendance'])) {
        // Redirect to attendance2.php with the selected parameters
        header("Location: mark_attendance.php?admission_year=$admission_year&month=$month&year=$year&subject_id=$subject_id");
        exit();
    } elseif (isset($_POST['show_attendance'])) {
        // Redirect to show_attendance.php with the selected parameters
        header("Location: show_attendance.php?admission_year=$admission_year&month=$month&year=$year");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Attendance Month</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
       
    </style>
</head>
<body>
    <div class="container mt-5">
        <h2>Select Attendance Month</h2>
        <form method="POST" action="">
            <div class="form-group">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" class="form-control" required>
                    <option value="">Select Admission Year</option>
                    <?php foreach ($admission_years as $year): ?>
                        <option value="<?php echo htmlspecialchars($year['admission_year']); ?>"><?php echo htmlspecialchars($year['admission_year']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="month">Select Month:</label>
                <select name="month" class="form-control" required>
                    <option value="">Select Month</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>"><?php echo date("F", mktime(0, 0, 0, $m, 1)); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year">Select Year:</label>
                <select name="year" class="form-control" required>
                    <option value="">Select Year</option>
                    <?php
                    $currentYear = date("Y");
                    for ($y = $currentYear; $y <= $currentYear + 5; $y++): ?>
                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="text-center">
                <button type="submit" name="mark_attendance" class="btn btn-primary">Mark Attendance</button>
                <button type="submit" name="show_attendance" class="btn btn-secondary">Show Attendance</button>
            </div>
        </form>
    </div>
</body>
</html>

