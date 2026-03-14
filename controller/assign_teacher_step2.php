<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Get admission year and subject_id from the query parameters
$admission_year = isset($_GET['admission_year']) ? $_GET['admission_year'] : null;
$subject_id = isset($_GET['subject_id']) ? $_GET['subject_id'] : null;

if (!$admission_year || !$subject_id) {
    die("Invalid admission year or subject ID.");
}

// Fetch only active teachers for the selected subject
$query_teachers = "SELECT * FROM teachers WHERE subject_id = $subject_id AND teacher_status = 'active'";
$result_teachers = mysqli_query($conn, $query_teachers);
if (!$result_teachers) {
    die("Teacher query failed: " . mysqli_error($conn));
}

// Fetch unassigned students for the selected admission year who are enrolled in the selected subject
$query_students = "
    SELECT s.student_id, s.name, s.reg_no, s.bise_roll_no 
    FROM students s 
    JOIN student_subjects ss ON s.student_id = ss.student_id 
    WHERE s.admission_year = '$admission_year' 
    AND ss.subject_id = $subject_id 
    AND s.student_id NOT IN (
        SELECT student_id FROM student_teacher_assignments WHERE subject_id = $subject_id
    )
    ORDER BY s.bise_roll_no ASC
";
$result_students = mysqli_query($conn, $query_students);
if (!$result_students) {
    die("Student query failed: " . mysqli_error($conn));
}

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $teacher_id = $_POST['teacher_id'];
    $assigned_students = $_POST['students'] ?? [];

    foreach ($assigned_students as $student_id) {
        $check_assignment = "
            SELECT * FROM student_teacher_assignments 
            WHERE student_id = $student_id AND subject_id = $subject_id
        ";
        $check_result = mysqli_query($conn, $check_assignment);
        
        if (mysqli_num_rows($check_result) == 0) {
            $query_assign = "
                INSERT INTO student_teacher_assignments (student_id, subject_id, teacher_id) 
                VALUES ($student_id, $subject_id, $teacher_id)
            ";
            mysqli_query($conn, $query_assign);
        }
    }

    header("Location: assign_teacher_step2.php?admission_year=$admission_year&subject_id=$subject_id");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Teacher - Step 2</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
<?php 
include 'menu.php'; 
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
<div class="container mt-5">
    <h1>Assign Teacher: Select Students</h1>
    <form method="POST" action="assign_teacher_step2.php?admission_year=<?php echo $admission_year; ?>&subject_id=<?php echo $subject_id; ?>">
        <div class="form-group">
            <label for="teacher_id">Select Teacher:</label>
            <select name="teacher_id" class="form-control" required>
                <option value="">Select a teacher</option>
                <?php while ($teacher = mysqli_fetch_assoc($result_teachers)): ?>
                    <option value="<?php echo $teacher['teacher_id']; ?>">
                        <?php echo htmlspecialchars((string)$teacher['teacher_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <label>Select Students:</label>
        <table class="table table-bordered mt-3">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"> Select All</th>
                    <th>BISE Roll No</th>
                    <th>Registration No</th>
                    <th>Student Name</th>
                    <th>Elective 1</th>
                    <th>Elective 2</th>
                    <th>Elective 3</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($result_students) > 0): ?>
                <?php while ($student = mysqli_fetch_assoc($result_students)): ?>
                    <?php
                    // ✅ Fetch elective subjects for this student
                    $sub_query = "
                        SELECT sub.subject_name 
                        FROM student_subjects ss
                        JOIN subjects sub ON ss.subject_id = sub.subject_id
                        WHERE ss.student_id = {$student['student_id']}
                        AND sub.subject_type = 'elective'
                        ORDER BY sub.subject_name ASC
                    ";
                    $sub_result = mysqli_query($conn, $sub_query);
                    $electives = [];
                    while ($sub_row = mysqli_fetch_assoc($sub_result)) {
                        $electives[] = $sub_row['subject_name'];
                    }
                    // Ensure exactly 3 columns
                    for ($i = count($electives); $i < 3; $i++) {
                        $electives[] = '';
                    }
                    ?>
                    <tr>
                        <td><input type="checkbox" name="students[]" value="<?php echo $student['student_id']; ?>"></td>
                        <td><?php echo htmlspecialchars((string)$student['bise_roll_no']); ?></td>
                        <td><?php echo htmlspecialchars((string)$student['reg_no']); ?></td>
                        <td><?php echo htmlspecialchars((string)$student['name']); ?></td>
                        <td><?php echo htmlspecialchars((string)$electives[0]); ?></td>
                        <td><?php echo htmlspecialchars((string)$electives[1]); ?></td>
                        <td><?php echo htmlspecialchars((string)$electives[2]); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">No unassigned students found for this admission year.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <button type="submit" class="btn btn-primary mt-3">Assign Selected Students</button>
    </form>
</div>

<script src="../js/jquery.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('input[name="students[]"]').forEach(cb => cb.checked = this.checked);
});
</script>
</body>
</html>

