<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve the BISE Roll No and attendance status from the form
    $bise_roll_no = isset($_POST['bise_roll_no']) ? mysqli_real_escape_string($conn, $_POST['bise_roll_no']) : null;
    $attendance_status = isset($_POST['attendance_status']) ? mysqli_real_escape_string($conn, $_POST['attendance_status']) : null;

    // Validate form inputs
    if (empty($bise_roll_no) || empty($attendance_status)) {
        die("BISE Roll No and Attendance Status are required.");
    }

    // Check if the student exists based on BISE Roll No
    $check_student_query = "SELECT student_id FROM students WHERE bise_roll_no = '$bise_roll_no'";
    $student_result = mysqli_query($conn, $check_student_query);

    if (mysqli_num_rows($student_result) == 0) {
        die("Student with BISE Roll No $bise_roll_no does not exist.");
    }

    // Fetch student_id for later use
    $student_data = mysqli_fetch_assoc($student_result);
    $student_id = $student_data['student_id'];

    // Insert attendance record into the `attendance` table
    $insert_attendance_query = "INSERT INTO attendance (student_id, attendance_status, attendance_date) 
                                VALUES ('$student_id', '$attendance_status', NOW())";

    if (mysqli_query($conn, $insert_attendance_query)) {
        echo "Attendance marked successfully for student with BISE Roll No $bise_roll_no!";
    } else {
        echo "Error marking attendance: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance</title>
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
    <div class="container">
        <h1 class="text-center">Mark Attendance for Student</h1>
        
        <form method="POST" action="mark_attendance.php">
            <div class="form-group">
                <label for="bise_roll_no">College Roll No:</label>
                <input type="text" name="bise_roll_no" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="attendance_status">Attendance Status:</label>
                <select name="attendance_status" class="form-control" required>
                    <option value="present">Present</option>
                    <option value="absent">Absent</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Mark Attendance</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

