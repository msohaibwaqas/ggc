<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';

// Fetch admission years
$years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year";
$years_result = mysqli_query($conn, $years_query);
$years = mysqli_fetch_all($years_result, MYSQLI_ASSOC);

// Fetch subjects
$subjects_query = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name";
$subjects_result = mysqli_query($conn, $subjects_query);
$subjects = mysqli_fetch_all($subjects_result, MYSQLI_ASSOC);

// Fetch teachers based on selected subject
$teachers = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject_id'])) {
    $subject_id = $_POST['subject_id'];
    $teachers_query = "
        SELECT t.teacher_id, teacher_name AS teacher_name 
        FROM teachers t 
        JOIN student_teacher_assignments sta ON t.teacher_id = sta.teacher_id 
        WHERE sta.subject_id = '$subject_id' 
        GROUP BY t.teacher_id";
    $teachers_result = mysqli_query($conn, $teachers_query);
    $teachers = mysqli_fetch_all($teachers_result, MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Year and Subject</title>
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
        <h1 class="text-center">Select Admission Year and Subject</h1>

        <form method="POST" class="mt-4">
            <div class="form-group">
                <label for="admission_year">Select Admission Year</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">-- Select Year --</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= $year['admission_year']; ?>"><?= $year['admission_year']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="subject_id">Select Subject</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">-- Select Subject --</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= $subject['subject_id']; ?>"><?= $subject['subject_name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Next</button>
        </form>

        <?php if (!empty($teachers)): ?>
            <h2 class="mt-5">Select Teacher</h2>
            <form method="POST" action="show_teacher_result.php" class="mt-4">
                <input type="hidden" name="admission_year" value="<?= $_POST['admission_year']; ?>">
                <input type="hidden" name="subject_id" value="<?= $_POST['subject_id']; ?>">
                <div class="form-group">
                    <label for="teacher_id">Select Teacher</label>
                    <select name="teacher_id" id="teacher_id" class="form-control" required>
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= $teacher['teacher_id']; ?>"><?= $teacher['teacher_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Show Results</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

