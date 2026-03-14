<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';

// Fetch subjects
$subjects_query = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name";
$subjects_result = mysqli_query($conn, $subjects_query);
$subjects = mysqli_fetch_all($subjects_result, MYSQLI_ASSOC);

// Initialize variables
$teachers = [];
$assigned_students = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $subject_id = $_POST['subject_id'];

    // Fetch teachers for the selected subject and admission year
    $teachers_query = "
        SELECT t.teacher_id, t.teacher_name 
        FROM teachers t
        JOIN student_teacher_assignments sta ON t.teacher_id = sta.teacher_id 
        JOIN students s ON s.student_id = sta.student_id
        WHERE sta.subject_id = '$subject_id' AND s.admission_year = '$admission_year'
        GROUP BY t.teacher_id";
    $teachers_result = mysqli_query($conn, $teachers_query);
    $teachers = mysqli_fetch_all($teachers_result, MYSQLI_ASSOC);

    // Only process the teacher-related logic if teacher_id is set
    if (isset($_POST['teacher_id'])) {
        $teacher_id = $_POST['teacher_id'];
    
        // Fetch assigned students for selected teacher, subject, and admission year
        $students_query = "
            SELECT s.student_id, s.bise_roll_no, s.name 
            FROM students s
            JOIN student_teacher_assignments sta ON s.student_id = sta.student_id
            WHERE sta.subject_id = '$subject_id' AND sta.teacher_id = '$teacher_id' AND s.admission_year = '$admission_year'
        ";
        $students_result = mysqli_query($conn, $students_query);
        $assigned_students = mysqli_fetch_all($students_result, MYSQLI_ASSOC);
    }

    // Handle unassignment
    if (isset($_POST['unassign'])) {
        $students_to_unassign = $_POST['students'] ?? [];
        if (!empty($students_to_unassign)) {
            foreach ($students_to_unassign as $student_id) {
                $unassign_query = "DELETE FROM student_teacher_assignments WHERE student_id = '$student_id' AND subject_id = '$subject_id' AND teacher_id = '$teacher_id'";
                mysqli_query($conn, $unassign_query);
            }
            echo "<p>Selected students have been unassigned.</p>";
        } else {
            echo "<p>No students selected for unassignment.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unassign Students</title>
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
    <h1 class="text-center">Unassign Students from Teacher</h1>

    <form method="POST" class="mt-4">
        <div class="form-group">
            <label for="admission_year">Select Admission Year</label>
            <select name="admission_year" id="admission_year" class="form-control" required>
                <option value="">-- Select Admission Year --</option>
                <?php
                // Fetch distinct admission years from students table
                $years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
                $years_result = mysqli_query($conn, $years_query);
                while ($year = mysqli_fetch_assoc($years_result)) {
                    echo "<option value='{$year['admission_year']}' " . (isset($_POST['admission_year']) && $_POST['admission_year'] == $year['admission_year'] ? 'selected' : '') . ">{$year['admission_year']}</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="subject_id">Select Subject</label>
            <select name="subject_id" id="subject_id" class="form-control" required>
                <option value="">-- Select Subject --</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= $subject['subject_id']; ?>" <?= isset($_POST['subject_id']) && $_POST['subject_id'] == $subject['subject_id'] ? 'selected' : '' ?>>
                        <?= $subject['subject_name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (!empty($teachers)): ?>
            <div class="form-group">
                <label for="teacher_id">Select Teacher</label>
                <select name="teacher_id" id="teacher_id" class="form-control" required>
                    <option value="">-- Select Teacher --</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= $teacher['teacher_id']; ?>" <?= isset($_POST['teacher_id']) && $_POST['teacher_id'] == $teacher['teacher_id'] ? 'selected' : '' ?>>
                            <?= $teacher['teacher_name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary">Show Assigned Students</button>
    </form>

    <?php if (!empty($assigned_students)): ?>
        <h2 class="mt-5">Assigned Students</h2>
        <form method="POST">
            <input type="hidden" name="subject_id" value="<?= $subject_id; ?>">
            <input type="hidden" name="teacher_id" value="<?= $teacher_id; ?>">
            <input type="hidden" name="admission_year" value="<?= $admission_year; ?>">
            <table class="table table-bordered mt-3">
                <thead>
    <tr>
        <th>
            <input type="checkbox" id="selectAll"> Select All
        </th>
        <th>BISE Roll No</th>
        <th>Student Name</th>
    </tr>
</thead>

                <tbody>
                    <?php foreach ($assigned_students as $student): ?>
                        <tr>
                            <td><input type="checkbox" name="students[]" value="<?= $student['student_id']; ?>"></td>
                            <td><?= htmlspecialchars($student['bise_roll_no']); ?></td>
                            <td><?= htmlspecialchars($student['name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" name="unassign" class="btn btn-danger">Unassign Selected Students</button>
        </form>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['teacher_id'])): ?>
        <p class="alert alert-warning">No students assigned for the selected teacher, subject, and admission year.</p>
    <?php endif; ?>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="../js/jquery.min.js"></script>
<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('input[name="students[]"]');

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => cb.checked = this.checked);
        });

        // Optional: keep Select All synced with individual checkboxes
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                if (!this.checked) {
                    selectAll.checked = false;
                } else if (Array.from(checkboxes).every(x => x.checked)) {
                    selectAll.checked = true;
                }
            });
        });
    }
});
</script>

</body>
</html>

