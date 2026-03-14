<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check if the logged-in user is a teacher
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Get the necessary data from the URL
$admission_year = $_GET['admission_year'] ?? null;
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;

// Check if all necessary data is present
if (!$admission_year || !$month || !$year) {
    die("Incomplete data. Please go back and fill in all fields.");
}

// Get the logged-in teacher's username
$logged_in_username = $_SESSION['username'];

// Extract the name part of the username (remove the trailing ID)
$name_parts = explode('__', $logged_in_username);
$teacher_name = strtoupper(str_replace('_', ' ', $name_parts[0])); // This gives "ABDUL REHMAN"

// Fetch the teacher ID based on the username
$query = "SELECT teacher_id FROM teachers WHERE teacher_name = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $teacher_name);
$stmt->execute();
$result = $stmt->get_result();
$teacher_data = $result->fetch_assoc();

// Check if the teacher data is found
if (!$teacher_data || !isset($teacher_data['teacher_id'])) {
    die("No teacher data found for the logged-in user.");
}

$teacher_id = $teacher_data['teacher_id'];

// Fetch students assigned to this teacher and in the selected admission year, ordered by BISE roll number
$query = "SELECT sa.student_id, s.name, s.bise_roll_no
          FROM student_teacher_assignments sa
          JOIN students s ON sa.student_id = s.student_id
          WHERE sa.teacher_id = ? AND s.admission_year = ?
          ORDER BY s.bise_roll_no ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $teacher_id, $admission_year);
$stmt->execute();
$result = $stmt->get_result();
$students = $result->fetch_all(MYSQLI_ASSOC);

// Check if any students are found
if (empty($students)) {
    die("No students found for the selected year and teacher.");
}
// Fetch attendance records for the selected month, year, and teacher
$query = "SELECT student_id, DAY(attendance_date) AS day, attendance_status 
          FROM attendance 
          WHERE teacher_id = ? AND admission_year = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("isii", $teacher_id, $admission_year, $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$attendance_records = $result->fetch_all(MYSQLI_ASSOC);

// Organize attendance records for quick lookup by student ID and day
$attendance_data = [];
foreach ($attendance_records as $record) {
    $attendance_data[$record['student_id']][$record['day']] = $record['attendance_status'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Show Attendance</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
    .sunday {
        background-color: #f8d7da !important; /* light red background */
        color: #721c24; /* dark red text for better visibility */
    }
</style>
</head>
<body>
    <div class="mt-5">
        <h2>Attendance of Admission in <?php echo htmlspecialchars($admission_year); ?> for <?php echo date('F', mktime(0, 0, 0, $month, 1)); ?> <?php echo htmlspecialchars($year); ?></h2>

        <!-- Display Attendance Table -->
        <div class="table-responsive">
            <table class="table table-bordered mt-3">
                <thead>
                    <tr>
                        <th>Bise Roll No</th>
                        <th>Student Name</th>
                        <?php
                        // Generate the day headers for the selected month
                        $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                        for ($day = 1; $day <= $days_in_month; $day++):
                            // Get the day of the week (0 = Sunday, 6 = Saturday)
                            $date_str = "$year-$month-$day";
                            $day_of_week = date('w', strtotime($date_str));
                            $sunday_class = ($day_of_week == 0) ? 'sunday' : '';
                        ?>
                            <th class="<?php echo $sunday_class; ?>"><?php echo $day; ?></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['bise_roll_no']); ?></td>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                            <?php
                            // Show attendance status for each day
                            for ($day = 1; $day <= $days_in_month; $day++):
                                // Get the day of the week (0 = Sunday, 6 = Saturday)
                                $date_str = "$year-$month-$day";
                                $day_of_week = date('w', strtotime($date_str));
                                $sunday_class = ($day_of_week == 0) ? 'sunday' : '';
                                
                                // Get the attendance status
                                $status = $attendance_data[$student['student_id']][$day] ?? 'N/A';
                                $status_class = ($status === 'present') ? 'present' : (($status === 'absent') ? 'absent' : 'empty');
                            ?>
                                <td class="<?php echo $sunday_class; ?>">
                                    <span class="<?php echo $status_class; ?>">
                                        <?php echo $status === 'present' ? 'P' : ($status === 'absent' ? 'Absent' : '.'); ?>
                                    </span>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

