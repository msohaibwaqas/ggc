<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'menu.php';
include '../includes/db_connection.php';

// Get logged-in user's ID from session
$logged_in_user_id = $_SESSION['user_id'];

// Fetch teacher details based on logged-in user
$teacher_query = "SELECT teacher_id, teacher_name FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($teacher_query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$teacher_result = $stmt->get_result();
$teacher_data = $teacher_result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id'];
    $teacher_name = $teacher_data['teacher_name'];
} else {
    die("No teacher found for the logged-in user.");
}

// Fetch admission years for students assigned to this teacher
$years_query = "
    SELECT DISTINCT s.admission_year 
    FROM students s
    JOIN student_teacher_assignments sta ON s.student_id = sta.student_id
    WHERE sta.teacher_id = ?
    ORDER BY s.admission_year";
$stmt = $conn->prepare($years_query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$years_result = $stmt->get_result();
$years = $years_result->fetch_all(MYSQLI_ASSOC);

// Fetch subjects taught by this teacher
$subjects_query = "
    SELECT DISTINCT sub.subject_id, sub.subject_name 
    FROM subjects sub
    JOIN student_teacher_assignments sta ON sub.subject_id = sta.subject_id
    WHERE sta.teacher_id = ?
    ORDER BY sub.subject_name";
$stmt = $conn->prepare($subjects_query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$subjects_result = $stmt->get_result();
$subjects = $subjects_result->fetch_all(MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;

    // Validate inputs
    if ($admission_year && $subject_id) {
        // Redirect to show_teacher_result.php with parameters
        header("Location: show_teacher_result.php?admission_year=$admission_year&subject_id=$subject_id&teacher_id=$teacher_id");
        exit();
    } else {
        echo "<div class='alert alert-danger'>Please select both an admission year and a subject.</div>";
    }
}

// Log the page visit
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Year and Subject</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center">Select Admission Year and Subject</h1>

        <form method="POST" class="mt-4">
            <div class="form-group">
                <label for="admission_year">Select Admission Year</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">-- Select Year --</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= htmlspecialchars($year['admission_year']); ?>"><?= htmlspecialchars($year['admission_year']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="subject_id">Select Subject</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">-- Select Subject --</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= htmlspecialchars($subject['subject_id']); ?>"><?= htmlspecialchars($subject['subject_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="teacher_name">Teacher</label>
                <input type="text" id="teacher_name" name="teacher_name" class="form-control" value="<?= htmlspecialchars($teacher_name); ?>" readonly>
            </div>

            <button type="submit" class="btn btn-primary">Show Result</button>
        </form>
    </div>

    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

