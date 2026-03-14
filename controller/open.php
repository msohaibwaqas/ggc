<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database connection
include '../includes/db_connection.php';
// Query to find students who are enrolled in subjects but not assigned to any teacher for those subjects
$query = "
    SELECT s.bise_roll_no, s.reg_no, s.name AS student_name, subject_name AS subject_name
    FROM students s
    JOIN student_subjects ss ON s.student_id = ss.student_id
    JOIN subjects sub ON ss.subject_id = sub.subject_id
    LEFT JOIN student_teacher_assignments sta 
        ON s.student_id = sta.student_id 
        AND ss.subject_id = sta.subject_id
    	WHERE sta.teacher_id IS NULL
    	ORDER BY s.bise_roll_no ASC, sub.subject_name ASC
";

// Execute the query
$result = mysqli_query($conn, $query);

if (!$result) {
    die('Error: ' . mysqli_error($conn));
}

// Fetch unassigned students
$unassigned_students = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unassigned Students</title>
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
        <h1 class="text-center">Students Without Assigned Teachers for Enrolled Subjects</h1>

        <?php 
       
        if (!empty($unassigned_students)): ?>
            <table class="table table-bordered table-striped mt-4">
                <thead class="thead-light">
                    <tr>
                        <th>BISE Roll No</th>
                        <th>Registration No</th>
                        <th>Student Name</th>
                        <th>Subject Name</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unassigned_students as $student): ?>
                        <tr>
                            <td><?= ($student['bise_roll_no']); ?></td>
                            <td><?= ($student['reg_no']); ?></td>
                            <td><?= ($student['student_name']); ?></td>
                            <td><?= ($student['subject_name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning mt-4" role="alert">
                No unassigned students found.
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
     <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

