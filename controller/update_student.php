<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php';

$student = null; // Initialize student variable
$elective_subjects = []; // Initialize elective subjects array

if (isset($_POST['find'])) {
    $bise_roll_no = trim($_POST['bise_roll_no']); // Trim input

    // Prepare the query to prevent SQL injection
    $query = "SELECT * FROM students WHERE bise_roll_no = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $bise_roll_no);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();

        if ($result && mysqli_num_rows($result) > 0) {
            $student = mysqli_fetch_assoc($result);

            // Fetch current elective subjects for the student
            $elective_query = "
                SELECT subjects.subject_id, subjects.subject_name 
                FROM student_subjects 
                JOIN subjects ON student_subjects.subject_id = subjects.subject_id 
                WHERE student_subjects.student_id = ? AND subjects.subject_type = 'elective'
            ";
            $elective_stmt = $conn->prepare($elective_query);
            $elective_stmt->bind_param("i", $student['student_id']);
            $elective_stmt->execute();
            $elective_result = $elective_stmt->get_result();

            // Store the student's current elective subjects
            while ($row = mysqli_fetch_assoc($elective_result)) {
                $elective_subjects[] = $row;
            }

            // Fetch all available elective subjects from the subjects table
            $available_subjects_query = "SELECT subject_id, subject_name FROM subjects WHERE subject_type = 'elective' ORDER BY subject_name ASC";
            $available_subjects_result = mysqli_query($conn, $available_subjects_query);
        } else {
            $error = "No student found with this BISE Roll No.";
        }
    }
}

if (isset($_POST['update'])) {
    $new_bise_roll_no = trim($_POST['new_bise_roll_no']);
    $name = trim($_POST['name']);
    $father_name = trim($_POST['father_name']);
    $cnic = trim($_POST['cnic']);
    $reg_no = trim($_POST['reg_no']);
    $admission_year = trim($_POST['admission_year']); // New field for admission year
    $student_id = $_POST['student_id'];

    // Update the results table first
    $update_results_query = "UPDATE results SET bise_roll_no = ? WHERE bise_roll_no = ?";
    $update_results_stmt = $conn->prepare($update_results_query);
    $update_results_stmt->bind_param("ss", $new_bise_roll_no, $bise_roll_no);
    $update_results_stmt->execute();

    // Now update the students table
    $update_query = "UPDATE students SET bise_roll_no = ?, name = ?, father_name = ?, cnic = ?, reg_no = ?, admission_year = ? WHERE student_id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("sssssii", $new_bise_roll_no, $name, $father_name, $cnic, $reg_no, $admission_year, $student_id);

    if ($update_stmt->execute()) {
        // Remove existing elective subjects for this student
        $delete_elective_query = "DELETE FROM student_subjects WHERE student_id = ? AND subject_id IN (SELECT subject_id FROM subjects WHERE subject_type = 'elective')";
        $delete_stmt = $conn->prepare($delete_elective_query);
        $delete_stmt->bind_param("i", $student_id);
        $delete_stmt->execute();

        // Insert the newly selected elective subjects
        if (isset($_POST['elective_subjects'])) {
            foreach ($_POST['elective_subjects'] as $subject_id) {
                $insert_elective_query = "INSERT INTO student_subjects (student_id, subject_id) VALUES (?, ?)";
                $insert_elective_stmt = $conn->prepare($insert_elective_query);
                $insert_elective_stmt->bind_param("ii", $student_id, $subject_id);
                $insert_elective_stmt->execute();
            }
        }

        $success = "Student updated successfully!";
    } else {
        $error = "Error updating student: " . $update_stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Student</title>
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
        <h2 class="text-center">Update Student</h2>
        <form method="POST" action="" class="output-form mt-4">
            <div class="form-group">
                <label for="bise_roll_no">Enter College Roll No:</label>
                <input type="text" name="bise_roll_no" class="form-control" required>
            </div>
            <input type="submit" name="find" value="Find Student" class="btn btn-primary">
        </form>

        <?php if (isset($student)): ?>
            <h3 class="mt-4">Found Student</h3>
            <form method="POST" action="" class="output-form mt-3">
                <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                
                <div class="form-group">
                    <label for="new_bise_roll_no">New BISE Roll No:</label>
                    <input type="text" name="new_bise_roll_no" class="form-control" value="<?php echo $student['bise_roll_no']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="reg_no">College Roll No:</label>
                    <input type="text" name="reg_no" class="form-control" value="<?php echo $student['reg_no']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="name">Name:</label>
                    <input type="text" name="name" class="form-control" value="<?php echo $student['name']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="father_name">Father's Name:</label>
                    <input type="text" name="father_name" class="form-control" value="<?php echo $student['father_name']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="cnic">Contact No:</label>
                    <input type="text" name="cnic" class="form-control" value="<?php echo $student['cnic']; ?>" required>
                </div>

                <!-- New Admission Year Field -->
                <div class="form-group">
                    <label for="admission_year">Admission Year:</label>
                    <input type="number" name="admission_year" class="form-control" value="<?php echo $student['admission_year']; ?>" required>
                </div>

                <h4>Current Elective Subjects:</h4>
                <ul>
                    <?php foreach ($elective_subjects as $subject): ?>
                        <li><?php echo htmlspecialchars($subject['subject_name']); ?></li>
                    <?php endforeach; ?>
                </ul>

                <h4>Update Elective Subjects:</h4>
                <p>Select new elective subjects (hold Ctrl to select multiple):</p>
                <div class="form-group">
                    <select name="elective_subjects[]" class="form-control" multiple size="10">
                        <?php while ($subject = mysqli_fetch_assoc($available_subjects_result)): ?>
                            <option value="<?php echo $subject['subject_id']; ?>" 
                                <?php echo in_array($subject, $elective_subjects) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['subject_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <input type="submit" name="update" value="Update Student" class="btn btn-success">
            </form>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <p class="text-danger mt-3"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (isset($success)): ?>
            <p class="text-success mt-3"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
    </div>
</body>
</html>
