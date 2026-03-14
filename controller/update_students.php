<?php
include '../includes/db_connection.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_POST['find'])) {
    $bise_roll_nos = explode(',', $_POST['bise_roll_nos']); // Split input by commas
    $students = [];

    foreach ($bise_roll_nos as $bise_roll_no) {
        $bise_roll_no = trim($bise_roll_no); // Remove any whitespace
        $query = "SELECT * FROM students WHERE bise_roll_no = '$bise_roll_no'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $students[] = mysqli_fetch_assoc($result); // Collect found students
        } else {
            $error = "No student found with BISE Roll No: $bise_roll_no";
        }
    }
}

if (isset($_POST['update'])) {
    foreach ($_POST['students'] as $student_id => $data) {
        $new_bise_roll_no = $data['new_bise_roll_no'];
        $new_reg_no = $data['new_reg_no'];

        $update_query = "UPDATE students SET bise_roll_no = '$new_bise_roll_no', reg_no = '$new_reg_no' WHERE student_id = '$student_id'";

        if (!mysqli_query($conn, $update_query)) {
            $error = "Error updating student with ID $student_id: " . mysqli_error($conn);
        } else {
            $success = "Students updated successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Multiple Students</title>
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
        <h2 class="text-center">Update Students</h2>
        

        <!-- Search form to input multiple BISE Roll Numbers -->
        <form method="POST" action="" class="output-form mt-4">
            <div class="form-group">
                <label for="bise_roll_nos">Enter College Roll Nos (comma-separated):</label>
                <input type="text" name="bise_roll_nos" class="form-control" required>
            </div>
            <input type="submit" name="find" value="Find Students" class="btn btn-primary">
        </form>

        <!-- Display students if found -->
        <?php if (!empty($students)): ?>
            <form method="POST" action="" class="output-form mt-4">
                <?php foreach ($students as $student): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Student ID: <?php echo ($student['student_id']); ?> </h5>
                            <div class="form-group">
                                <label for="new_bise_roll_no">BISE Roll No:</label>
                                <input type="text" name="students[<?php echo $student['student_id']; ?>][new_bise_roll_no]" class="form-control" value="<?php echo ($student['bise_roll_no']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="new_reg_no">College Roll No:</label>
                                <input type="text" name="students[<?php echo $student['student_id']; ?>][new_reg_no]" class="form-control" value="<?php echo ($student['reg_no']); ?>" required>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <input type="submit" name="update" value="Update Students" class="btn btn-success">
            </form>
        <?php elseif (isset($error)): ?>
            <p class="text-danger mt-3"><?php echo ($error); ?></p>
        <?php endif; ?>

        <!-- Success or error messages -->
        <?php if (isset($success)): ?>
            <p class="text-success mt-3"><?php echo ($success); ?></p>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <p class="text-danger mt-3"><?php echo ($error); ?></p>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

