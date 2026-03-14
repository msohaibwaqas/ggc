<?php
include '../includes/db_connection.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Initialize variables
$errors = [];
$success = '';
$admission_year = '';
$bise_roll_no = '';
$result_students = null; // Initialize result_students as null

// Handle form submission for updating results
// Handle form submission for updating results
// Process marks and absence status
// Process marks and absence status
if (isset($_POST['update_results'])) {
    $student_ids = $_POST['student_id'];
    $subject_ids = $_POST['subject_id'];
    $marks_obtained = $_POST['marks_obtained'];
    $total_marks_list = $_POST['total_marks'];
    $bise_roll_no = $_POST['bise_roll_no'];
    $absent_flags = isset($_POST['absent']) ? $_POST['absent'] : [];

    // Ensure the lengths match
    if (count($student_ids) !== count($subject_ids) || 
        count($student_ids) !== count($marks_obtained) || 
        count($student_ids) !== count($total_marks_list)) {
        
        $errors[] = "Mismatched data. Please ensure all fields are filled correctly.";
    } else {
        foreach ($student_ids as $index => $student_id) {
            $subject_id = $subject_ids[$index];
            $marks = $marks_obtained[$index];

            // Check if the student is marked as absent for this subject
            $is_absent = in_array($student_id . '-' . $subject_id, $absent_flags);

            if ($is_absent) {
                $marks = null; // Set marks to null if the student is absent
                $result_status = 'absent'; // Set result status to 'absent'
            } else {
                // Validate marks if not absent
                if ($marks > $total_marks_list[$index]) {
                    $errors[] = "Marks obtained for BISE Roll No: {$bise_roll_no[$index]} in Subject ID: $subject_id cannot exceed {$total_marks_list[$index]}.";
                    continue; // Skip to the next iteration
                }

                // Calculate result status based on marks
                $result_status = ($marks >= ($total_marks_list[$index] * 0.33)) ? 'pass' : 'fail';
            }

            // Prepare the query
            $query_update = "
                INSERT INTO results (bise_roll_no, subject_id, marks_obtained, total_marks, result_status)
                VALUES ('{$bise_roll_no[$index]}', '$subject_id', " . ($marks === null ? 'NULL' : "'$marks'") . ", '{$total_marks_list[$index]}', '$result_status')
                ON DUPLICATE KEY UPDATE 
                marks_obtained = VALUES(marks_obtained), 
                total_marks = VALUES(total_marks), 
                result_status = '$result_status'
            ";

            if (!mysqli_query($conn, $query_update)) {
                $errors[] = "Error updating results for BISE Roll No: {$bise_roll_no[$index]}";
            }
        }

        if (empty($errors)) {
            $success = "Results updated successfully.";
        }
    }
}



// Fetch student based on admission year and BISE roll no
if (isset($_POST['search_student'])) {
    $admission_year = $_POST['admission_year'];
    $bise_roll_no = $_POST['bise_roll_no'];

    if (empty($admission_year) || empty($bise_roll_no)) {
        $errors[] = "Please provide both admission year and BISE Roll No.";
    } else {
        // Fetch the student and their subjects regardless of whether the result is entered or not
        $query_students = "
            SELECT s.student_id, s.bise_roll_no, s.name AS student_name, ss.subject_id, sub.subject_name, sub.total_marks, r.marks_obtained 
            FROM students s 
            JOIN student_subjects ss ON s.student_id = ss.student_id
            JOIN subjects sub ON ss.subject_id = sub.subject_id
            LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND ss.subject_id = r.subject_id
            WHERE s.admission_year = '$admission_year' 
            AND s.bise_roll_no = '$bise_roll_no'
	    ORDER BY sub.subject_name ASC
        ";

        $result_students = mysqli_query($conn, $query_students);

        if (mysqli_num_rows($result_students) == 0) {
            $errors[] = "No students found for the given BISE Roll No and admission year.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Results</title>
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
        <h1 class="text-center">Add Student Result</h1>
        <!-- Display success message -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Display errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Form to select admission year and BISE Roll No -->
        <form method="post" action="update_results.php" class="mt-4">
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">--Select Year--</option>
                    <?php
                    // Fetch available admission years
                    $query_years = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
                    $result_years = mysqli_query($conn, $query_years);

                    while ($row = mysqli_fetch_assoc($result_years)) {
                        $selected = ($admission_year == $row['admission_year']) ? 'selected' : '';
                        echo "<option value='{$row['admission_year']}' $selected>{$row['admission_year']}</option>";
                    }
                    ?>
                </select>
            </div>

           <div class="form-group">
    <label for="bise_roll_no">Enter BISE Roll No:</label>
    <input 
        type="text" 
        name="bise_roll_no" 
        class="form-control" 
        value="<?= isset($bise_roll_no) && !is_array($bise_roll_no) ? htmlspecialchars($bise_roll_no, ENT_QUOTES, 'UTF-8') : ''; ?>" 
        required>
</div>

            <button type="submit" name="search_student" class="btn btn-primary">Search Student</button>
        </form>

        <!-- Display student result form if a student is found -->
        <?php if ($result_students && mysqli_num_rows($result_students) > 0): ?>
            <form action="update_results.php" method="post" class="mt-4">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>BISE Roll No</th>
                            <th>Student Name</th>
                            <th>Subject Name</th>
                            <th>Total Marks</th>
                            <th>Marks Obtained</th>
                            <th>Absent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result_students)): ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="bise_roll_no[]" value="<?php echo $row['bise_roll_no']; ?>">
                                    <?php echo $row['bise_roll_no']; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <td>
                                    <input type="hidden" name="subject_id[]" value="<?php echo $row['subject_id']; ?>">
                                    <?php echo htmlspecialchars($row['subject_name']); ?>
                                </td>
                                <td>
                                    <input type="hidden" name="total_marks[]" value="<?php echo $row['total_marks']; ?>">
                                    <?php echo $row['total_marks']; ?>
                                </td>
                                <td>
                                    <input type="number" name="marks_obtained[]" class="form-control" min="0" max="<?php echo $row['total_marks']; ?>" value="<?php echo isset($row['marks_obtained']) ? $row['marks_obtained'] : ''; ?>" required>
                                </td>
                                <td>
                                    <input type="checkbox" name="absent[]" value="<?php echo $row['student_id'] . '-' . $row['subject_id']; ?>">
                                </td>
                                <input type="hidden" name="student_id[]" value="<?php echo $row['student_id']; ?>">
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <button type="submit" name="update_results" class="btn btn-success">Add Result</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
   <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>

</body>
</html>

