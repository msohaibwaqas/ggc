<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'menu.php';
// Database connection
include '../includes/db_connection.php';

// Variables for holding error or success messages
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $bise_roll_no = $_POST['bise_roll_no'];

    // Validate inputs
    if (!empty($admission_year) && !empty($bise_roll_no)) {
        // Fetch student details from the database
        $query_student = "SELECT * FROM students WHERE admission_year = '$admission_year' AND bise_roll_no = '$bise_roll_no'";
        $result_student = mysqli_query($conn, $query_student);

        if (mysqli_num_rows($result_student) > 0) {
            // Get the student details
            $student = mysqli_fetch_assoc($result_student);
            $student_id = $student['student_id'];

            // Fetch subjects assigned to the student
            $query_subjects = "SELECT ss.subject_id, s.subject_name 
                               FROM student_subjects ss
                               JOIN subjects s ON ss.subject_id = s.subject_id
                               WHERE ss.student_id = '$student_id'";
            $result_subjects = mysqli_query($conn, $query_subjects);

            // If delete request is confirmed
            if (isset($_POST['confirm_delete'])) {
                // Delete student subjects first
                $query_delete_subjects = "DELETE FROM student_subjects WHERE student_id = '$student_id'";
                mysqli_query($conn, $query_delete_subjects);

                // Delete student record
                $query_delete_student = "DELETE FROM students WHERE student_id = '$student_id'";
                if (mysqli_query($conn, $query_delete_student)) {
                    // Log the delete activity
                    $user_id = $_SESSION['user_id']; // Assuming session is active
                    $activity = "Deleted student with BISE Roll No $bise_roll_no and Student ID $student_id";
                    $log_sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
                    $log_stmt = $conn->prepare($log_sql);
                    $log_stmt->bind_param("is", $user_id, $activity);
                    $log_stmt->execute();

                    $success_message = "Student with BISE Roll No $bise_roll_no and their subjects were successfully deleted.";
                } else {
                    $error_message = "Error deleting student record: " . mysqli_error($conn);
                }
            }
        } else {
            $error_message = "No student found with the provided BISE Roll No and Admission Year.";
        }
    } else {
        $error_message = "Please enter both Admission Year and BISE Roll No.";
    }
}

// Fetch admission years from the database
$query_years = "SELECT DISTINCT admission_year FROM students";
$result_years = mysqli_query($conn, $query_years);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Student</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        <h1>Delete Student Record</h1>

        <?php if ($error_message): ?>
            <p class="error-message"><?php echo $error_message; ?></p>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <p class="success-message"><?php echo $success_message; ?></p>
        <?php endif; ?>

        <form method="POST" action="delete_student.php" class="mb-4">
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">Select Year</option>
                    <?php while ($year = mysqli_fetch_assoc($result_years)): ?>
                        <option value="<?php echo $year['admission_year']; ?>"><?php echo $year['admission_year']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="bise_roll_no">Enter College Roll No:</label>
                <input type="text" name="bise_roll_no" id="bise_roll_no" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary">Search Student</button>
        </form>

        <?php if (isset($student) && mysqli_num_rows($result_subjects) > 0): ?>
            <h3>Student Details</h3>
            <p><strong>Name:</strong> <?php echo $student['name']; ?></p>
            <p><strong>Father Name:</strong> <?php echo $student['father_name']; ?></p>
            <p><strong>College Roll No:</strong> <?php echo $student['bise_roll_no']; ?></p>

            <h4>Subjects Assigned</h4>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Subject ID</th>
                        <th>Subject Name</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($subject = mysqli_fetch_assoc($result_subjects)): ?>
                    <tr>
                        <td><?php echo $subject['subject_id']; ?></td>
                        <td><?php echo $subject['subject_name']; ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>

            <form method="POST" action="delete_student.php">
                <input type="hidden" name="admission_year" value="<?php echo $admission_year; ?>">
                <input type="hidden" name="bise_roll_no" value="<?php echo $bise_roll_no; ?>">
                <input type="hidden" name="confirm_delete" value="1">
                <button type="submit" class="btn delete-button">Delete Student</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

