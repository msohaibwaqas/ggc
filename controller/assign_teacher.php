<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Fetch admission years and subjects
$query_years = "SELECT DISTINCT admission_year FROM students"; // Retrieves distinct admission years
$query_subjects = "SELECT * FROM subjects ORDER BY subject_name ASC"; // Assumes 'subject_name' column exists in 'subjects' table

$result_years = mysqli_query($conn, $query_years);
$result_subjects = mysqli_query($conn, $query_subjects);


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admission_year = $_POST['admission_year'];
    $subject_id = $_POST['subject_id'];

    header("Location: assign_teacher_step2.php?admission_year=$admission_year&subject_id=$subject_id");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Teacher</title>
    
    <!-- Bootstrap CSS -->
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
        <h1>Assign Teacher to Students</h1>
        

        <form method="POST" action="assign_teacher.php">
            <!-- Admission Year Selection -->
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" class="form-control" required>
                    <option value="">Select a year</option>
                    <?php while ($year = mysqli_fetch_assoc($result_years)): ?>
                        <option value="<?php echo $year['admission_year']; ?>">
                            <?php echo $year['admission_year']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Subject Selection -->
            <div class="form-group">
                <label for="subject_id">Select Subject:</label>
                <select name="subject_id" class="form-control" required>
                    <option value="">Select a subject</option>
                    <?php while ($subject = mysqli_fetch_assoc($result_subjects)): ?>
                        <option value="<?php echo $subject['subject_id']; ?>">
                            <?php echo $subject['subject_name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Next Button -->
            <button type="submit" class="btn btn-primary">Next</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

