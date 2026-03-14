<?php
// Database connection
include '../includes/db_connection.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Variables
$admission_year = isset($_POST['admission_year']) ? $_POST['admission_year'] : '';
$page_length = isset($_POST['page_length']) ? (int)$_POST['page_length'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $page_length;
$error = "";

// Fetch students for selected admission year with no results entered
if (isset($_POST['next'])) {
    if (empty($admission_year)) {
        $error = "Please select an admission year.";
    } else {
        $query_students = "
            SELECT s.student_id, s.bise_roll_no, s.name, ss.subject_id, sub.subject_name, sub.total_marks 
            FROM students s 
            JOIN student_subjects ss ON s.student_id = ss.student_id
            JOIN subjects sub ON ss.subject_id = sub.subject_id
            LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND ss.subject_id = r.subject_id
            WHERE s.admission_year = '$admission_year' 
            AND r.result_id IS NULL
            ORDER BY s.bise_roll_no,sub.subject_name
            LIMIT $page_length OFFSET $offset
        ";
        $result_students = mysqli_query($conn, $query_students);
    }
}

// Process result submission
if (isset($_POST['submit_results'])) {
    $submitted_results = $_POST['results'];
    
    foreach ($submitted_results as $bise_roll_no => $result) {
        foreach ($result as $subject_result) {
            $subject_id = $subject_result['subject_id'];
            $marks_obtained = isset($subject_result['marks_obtained']) ? (int)$subject_result['marks_obtained'] : null;
            $total_marks = (int)$subject_result['total_marks'];
            $is_absent = isset($subject_result['absent']) ? 1 : 0;

            // Check if the student was absent
            if ($is_absent) {
                // Insert absent record into results with a note
                $query_insert_absent = "
                    INSERT INTO results (bise_roll_no, subject_id, marks_obtained, total_marks, result_status) 
                    VALUES ('$bise_roll_no', '$subject_id', NULL, '$total_marks', 'absent')
                ";
                mysqli_query($conn, $query_insert_absent);
            } else {
                // Validate obtained marks do not exceed total marks
                if ($marks_obtained > $total_marks) {
                    echo "<p style='color: red;'>Marks for BISE Roll No $bise_roll_no exceed total marks!</p>";
                } else {
                    // Calculate pass/fail based on 33% rule
                    $pass_threshold = 0.33 * $total_marks;
                    $result_status = ($marks_obtained >= $pass_threshold) ? 'pass' : 'fail';

                    // Insert result into database
                    $query_insert_result = "
                        INSERT INTO results (bise_roll_no, subject_id, marks_obtained, total_marks, result_status) 
                        VALUES ('$bise_roll_no', '$subject_id', '$marks_obtained', '$total_marks', '$result_status')
                    ";
                    mysqli_query($conn, $query_insert_result);
                }
            }
        }
    }

    echo "<p style='color: green;'>Results submitted successfully!</p>";
}

// Fetch total student count for pagination
$query_count = "
    SELECT COUNT(*) AS total_students 
    FROM students s
    JOIN student_subjects ss ON s.student_id = ss.student_id
    LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no AND ss.subject_id = r.subject_id
    WHERE s.admission_year = '$admission_year' 
    AND r.result_id IS NULL
";
$result_count = mysqli_query($conn, $query_count);
$total_students = mysqli_fetch_assoc($result_count)['total_students'];
$total_pages = ceil($total_students / $page_length);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Results</title>
    
    <!-- Include Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .highlight { background-color: yellow; }
    </style>
    <script>
        function toggleMarksInput(checkbox, input) {
            input.disabled = checkbox.checked;
            input.value = checkbox.checked ? '' : input.value; // Clear value if absent
        }
    </script>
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
    <h1 class="mb-4">Add Results</h1>
    
    <!-- Include Menu -->
    

    <form method="post" action="" class="form-inline mb-4">
        <div class="form-group mr-3">
            <label for="admission_year" class="mr-2">Admission Year:</label>
            <input type="number" class="form-control" name="admission_year" id="admission_year" value="<?php echo $admission_year; ?>" required>
        </div>

        <div class="form-group mr-3">
            <label for="page_length" class="mr-2">Results per page:</label>
            <input type="number" class="form-control" name="page_length" id="page_length" value="<?php echo $page_length; ?>" required>
        </div>

        <input type="submit" class="btn btn-primary" name="next" value="Next">
    </form>

    <!-- Error message display -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Results form and table -->
    <?php if (isset($result_students) && mysqli_num_rows($result_students) > 0): ?>
        <form method="post" action="">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="thead-dark">
                        <tr>
                            <th>BISE Roll No</th>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Marks Obtained</th>
                            <th>Total Marks</th>
                            <th>Absent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result_students)): ?>
                            <tr>
                                <td><?php echo $row['bise_roll_no']; ?></td>
                                <td><?php echo $row['name']; ?></td>
                                <td><?php echo $row['subject_name']; ?></td>
                                <td>
                                    <input type="number" class="form-control" name="results[<?php echo $row['bise_roll_no']; ?>][<?php echo $row['subject_id']; ?>][marks_obtained]" 
                                           value="" min="0" max="<?php echo $row['total_marks']; ?>" required
                                           id="marks_<?php echo $row['bise_roll_no']; ?>_<?php echo $row['subject_id']; ?>">
                                </td>
                                <td><?php echo $row['total_marks']; ?></td>
                                <td>
                                    <input type="checkbox" name="results[<?php echo $row['bise_roll_no']; ?>][<?php echo $row['subject_id']; ?>][absent]" 
                                           onchange="toggleMarksInput(this, document.getElementById('marks_<?php echo $row['bise_roll_no']; ?>_<?php echo $row['subject_id']; ?>'))">
                                    Absent
                                </td>
                                <input type="hidden" name="results[<?php echo $row['bise_roll_no']; ?>][<?php echo $row['subject_id']; ?>][subject_id]" value="<?php echo $row['subject_id']; ?>">
                                <input type="hidden" name="results[<?php echo $row['bise_roll_no']; ?>][<?php echo $row['subject_id']; ?>][total_marks]" value="<?php echo $row['total_marks']; ?>">
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Submit Results Button -->
            <input type="submit" class="btn btn-success" name="submit_results" value="Submit Results">
        </form>

        <!-- Pagination Links -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&admission_year=<?php echo $admission_year; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-warning">
            No students found for the selected admission year.
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="../js/jquery.min.js"></script>
<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
</body>
</html>

