<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Initialize variables
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $teacher_name = $_POST['teacher_name'];
    $cnic = $_POST['cnic']; // Updated variable name
    $subject_id = $_POST['subject_id'];

    // Insert teacher into the database
    $query_insert_teacher = "INSERT INTO teachers (teacher_name, cnic, subject_id) VALUES ('$teacher_name', '$cnic', '$subject_id')";

    if (mysqli_query($conn, $query_insert_teacher)) {
        $message = "Teacher added successfully!";
    } else {
        $message = "Error adding teacher: " . mysqli_error($conn);
    }
}

// Fetch subjects from the database
$query_subjects = "SELECT * FROM subjects";
$result_subjects = mysqli_query($conn, $query_subjects);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Teacher</title>
    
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
        <h1 class="mb-4">Add Teacher</h1>
        
        <!-- Include menu -->
        
        
        <!-- Display message if present -->
        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="add_teacher.php">
            <!-- Teacher Name Input -->
            <div class="form-group">
                <label for="teacher_name">Teacher Name:</label>
                <input type="text" class="form-control" name="teacher_name" id="teacher_name" required>
            </div>

            <!-- CNIC Input -->
            <div class="form-group">
                <label for="cnic">CNIC:</label>
                <input type="text" class="form-control" name="cnic" id="cnic" required>
            </div>

            <!-- Subject Selection -->
            <div class="form-group">
                <label for="subject_id">Select Subject:</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">Select a subject</option>
                    <?php while ($subject = mysqli_fetch_assoc($result_subjects)): ?>
                        <option value="<?php echo $subject['subject_id']; ?>">
                            <?php echo $subject['subject_name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary">Add Teacher</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

