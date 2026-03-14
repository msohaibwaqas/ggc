<!-- attendance2.php -->
<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
// Check if the user is logged in and their role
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

// Get admission year, month, year, and subject from URL
$admission_year = $_GET['admission_year'] ?? null;
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$admission_year || !$month || !$year || !$subject_id) {
    die("Incomplete data. Please go back and fill in all fields.");
}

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

// Fetch assigned students for the selected admission year, ordered by BISE roll number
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Days for Attendance</title>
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
        <h2>Select Days for Attendance</h2>
        <form action="submit_attendance.php" method="POST">
            <input type="hidden" name="admission_year" value="<?php echo htmlspecialchars($admission_year); ?>">
            <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_id); ?>">
            <input type="hidden" name="month" value="<?php echo htmlspecialchars($month); ?>">
            <input type="hidden" name="year" value="<?php echo htmlspecialchars($year); ?>">
            <table class="table table-bordered mt-3">
                <thead>
                    <tr>
                        <th>Bise Roll No</th>
                        <th>Student Name</th>
                        <?php
                        // Calculate days in the selected month
                        $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                        for ($day = 1; $day <= $days_in_month; $day++):
                            // Get the day of the week (0 = Sunday, 6 = Saturday)
                            $date_str = "$year-$month-$day";
                            $day_of_week = date('w', strtotime($date_str));
                            // Add 'sunday' class if it's Sunday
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
                            // Generate checkboxes for each day
                            for ($day = 1; $day <= $days_in_month; $day++):
                                // Get the day of the week (0 = Sunday, 6 = Saturday)
                                $date_str = "$year-$month-$day";
                                $day_of_week = date('w', strtotime($date_str));
                                $sunday_class = ($day_of_week == 0) ? 'sunday' : '';
                            ?>
                                <td class="<?php echo $sunday_class; ?>">
                                    <input type="checkbox" name="attendance[<?php echo $student['student_id']; ?>][<?php echo $day; ?>]">
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-primary">Submit Attendance</button>
        </form>
    </div>
</body>
</html>

