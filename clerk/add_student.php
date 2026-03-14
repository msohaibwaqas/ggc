<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Fetch compulsory subjects
$query_compulsory = "SELECT * FROM subjects WHERE subject_type = 'compulsory'";
$result_compulsory = mysqli_query($conn, $query_compulsory);

// Fetch elective subjects and order them alphabetically by subject_name
$query_elective = "SELECT * FROM subjects WHERE subject_type = 'elective' ORDER BY subject_name ASC";
$result_elective = mysqli_query($conn, $query_elective);

// Check if the queries were successful
if (!$result_compulsory || !$result_elective) {
    die("Query failed: " . mysqli_error($conn));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve form inputs
    $name = $_POST['name'];
    $father_name = $_POST['father_name'];
    $cnic = $_POST['cnic'];
    $bise_roll_no = $_POST['bise_roll_no'];
    $reg_no = ['reg_no'];
    $admission_year = date("Y"); // Assuming current year as admission year

    // Prepare compulsory subjects
    $compulsory_subjects = isset($_POST['compulsory_subjects']) ? $_POST['compulsory_subjects'] : [];

    // Prepare elective subjects, ensuring they are limited to a maximum of 3
    $elective_subjects = isset($_POST['elective_subjects']) ? $_POST['elective_subjects'] : [];
    if (count($elective_subjects) > 3) {
        echo "You can select only up to 3 elective subjects.";
        exit;
    }

    // Combine the selected subjects
    $selected_subjects = array_merge($compulsory_subjects, $elective_subjects);

    // Insert student record
    $query_insert_student = "INSERT INTO students (name, father_name, cnic, bise_roll_no, admission_year)
                             VALUES ('$name', '$father_name', '$cnic', '$bise_roll_no', '$admission_year')";
    if (!mysqli_query($conn, $query_insert_student)) {
        die("Error inserting student: " . mysqli_error($conn));
    }

    // Get last inserted student ID
    $student_id = mysqli_insert_id($conn);

    // Insert student subjects
    foreach ($selected_subjects as $subject_id) {
        $query_insert_subjects = "INSERT INTO student_subjects (student_id, subject_id)
                                  VALUES ('$student_id', '$subject_id')";
        if (!mysqli_query($conn, $query_insert_subjects)) {
            die("Error inserting student subjects: " . mysqli_error($conn));
        }
    }

    echo "Student added successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student</title>
    
    <!-- Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // JavaScript to handle the elective subject selection limit
        function limitElectiveSelection() {
            var electiveSubjects = document.querySelectorAll('input[name="elective_subjects[]"]');
            electiveSubjects.forEach(function (subject) {
                subject.addEventListener('change', function () {
                    var selectedCount = Array.from(electiveSubjects).filter(el => el.checked).length;
                    if (selectedCount > 3) {
                        this.checked = false;
                        alert("You can select only 3 elective subjects.");
                    }
                });
            });
        }

        window.onload = limitElectiveSelection;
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
    <h1 class="mb-4">Add New Student</h1>
    
    <!-- Include menu -->

    
    <form method="POST" action="add_student.php" class="output-form">
        <!-- Name Input -->
        <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" class="form-control" name="name" id="name" required>
        </div>

        <!-- Father Name Input -->
        <div class="form-group">
            <label for="father_name">Father Name:</label>
            <input type="text" class="form-control" name="father_name" id="father_name" required>
        </div>

        <!-- CNIC Input -->
        <div class="form-group">
            <label for="cnic">CNIC:</label>
            <input type="text" class="form-control" name="cnic" id="cnic" required>
        </div>

        <!-- College Roll Number Input -->
        <div class="form-group">
            <label for="bise_roll_no">College Roll Number:</label>
            <input type="text" class="form-control" name="bise_roll_no" id="bise_roll_no" required>
        </div>

        <!-- Compulsory Subjects -->
        <h3>Compulsory Subjects (Auto-selected):</h3>
        <div class="form-group">
            <?php while ($row = mysqli_fetch_assoc($result_compulsory)): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="compulsory_subjects[]" value="<?php echo $row['subject_id']; ?>" checked disabled>
                    <label class="form-check-label"><?php echo $row['subject_name']; ?></label>
                    <input type="hidden" name="compulsory_subjects[]" value="<?php echo $row['subject_id']; ?>">
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Elective Subjects -->
        <h3>Select up to 3 Elective Subjects:</h3>
        <div class="form-group">
            <?php while ($row = mysqli_fetch_assoc($result_elective)): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="elective_subjects[]" value="<?php echo $row['subject_id']; ?>">
                    <label class="form-check-label"><?php echo $row['subject_name']; ?></label>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary">Add Student</button>
    </form>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="../js/jquery.min.js"></script>
<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
</body>
</html>

