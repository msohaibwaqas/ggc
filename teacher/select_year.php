<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

// Database connection
include '../includes/db_connection.php';

// Fetch teacher_id using the logged-in user's user_id from users table
$logged_in_user_id = $_SESSION['user_id'];
$query = "SELECT teacher_id, subject_id FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$result = $stmt->get_result();
$teacher_data = $result->fetch_assoc();

if ($teacher_data) {
    $teacher_id = $teacher_data['teacher_id'];
    $subject_id = $teacher_data['subject_id'];
} else {
    die("No teacher found for the logged-in user.");
}

// Fetch admission years from students assigned to this teacher
$query = "SELECT DISTINCT admission_year FROM students s 
          JOIN student_teacher_assignments sa ON s.student_id = sa.student_id 
          WHERE sa.teacher_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$admission_years = $result->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Admission Year</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Select Admission Year</h2>
        <form method="POST" action="">
            <div class="form-group">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" class="form-control" required>
                    <option value="">Select Admission Year</option>
                    <?php foreach ($admission_years as $year): ?>
                        <option value="<?php echo htmlspecialchars($year['admission_year']); ?>"><?php echo htmlspecialchars($year['admission_year']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
           
            <div class="text-center">
                <button type="submit" name="enter_test_marks" class="btn btn-primary">Enter Test Marks</button>
                <button type="submit" name="show_test" class="btn btn-secondary">Show Test Records</button>
            </div>
        </form>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admission_year = $_POST['admission_year'];
            
            if (isset($_POST['enter_test_marks'])) {
                // Redirect to enter_test_marks.php with the selected parameters
                header("Location: enter_test_marks.php?admission_year=$admission_year&subject_id=$subject_id");
                exit();
            } elseif (isset($_POST['show_test'])) {
                // Redirect to show_test.php with the selected parameters
                header("Location: show_test.php?admission_year=$admission_year&subject_id=$subject_id");
                exit();
            }
        }
        ?>
    </div>
</body>
</html>

