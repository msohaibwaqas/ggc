<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';
// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Get bise_roll_no and due amount from the form
    $bise_roll_no = isset($_POST['bise_roll_no']) ? mysqli_real_escape_string($conn, $_POST['bise_roll_no']) : null;
    $due_amount = isset($_POST['due_amount']) ? mysqli_real_escape_string($conn, $_POST['due_amount']) : null;

    // Validate form inputs
    if (empty($bise_roll_no) || empty($due_amount)) {
        die("BISE Roll No and Due Amount are required.");
    }

    // Check if student exists based on BISE Roll No
    $check_student_query = "SELECT student_id FROM students WHERE bise_roll_no = '$bise_roll_no'";
    $student_result = mysqli_query($conn, $check_student_query);

    if (mysqli_num_rows($student_result) == 0) {
        die("Student with BISE Roll No $bise_roll_no does not exist.");
    }

    // Fetch student_id for later use
    $student_data = mysqli_fetch_assoc($student_result);
    $student_id = $student_data['student_id'];

    // Insert dues record into the `dues` table
    $insert_due_query = "INSERT INTO dues (student_id, due_amount, due_status, due_date) 
                         VALUES ('$student_id', '$due_amount', 'paid', NOW())";

    if (mysqli_query($conn, $insert_due_query)) {
        // If dues are successfully submitted, update the student's enrollment status to 'enrolled'
        $update_status_query = "UPDATE students SET enrollment_status = 'enrolled' WHERE student_id = '$student_id'";

        if (mysqli_query($conn, $update_status_query)) {
            echo "Dues submitted successfully, and student with BISE Roll No $bise_roll_no is now enrolled!";
        } else {
            echo "Error updating student's enrollment status: " . mysqli_error($conn);
        }
    } else {
        echo "Error submitting dues: " . mysqli_error($conn);
    }
}
?>

<!-- Simple HTML form to submit dues -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Dues</title>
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
        <h1 class="text-center">Submit Dues for Student</h1>
        


        <form method="POST" action="submit_dues.php" class="mt-4">
            <div class="form-group">
                <label for="bise_roll_no">BISE Roll No:</label>
                <input type="text" class="form-control" name="bise_roll_no" id="bise_roll_no" required>
            </div>

            <div class="form-group">
                <label for="due_amount">Due Amount:</label>
                <input type="number" class="form-control" name="due_amount" id="due_amount" required>
            </div>

            <button type="submit" class="btn btn-primary">Submit Dues</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

