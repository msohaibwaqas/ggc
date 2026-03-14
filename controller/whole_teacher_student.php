<?php
include '../includes/db_connection.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fetch admission years from the database
$query = "SELECT DISTINCT admission_year FROM students";
$result = mysqli_query($conn, $query);
$admission_years = [];

while ($row = mysqli_fetch_assoc($result)) {
    $admission_years[] = $row['admission_year'];
}

if (isset($_POST['next'])) {
    $admission_year = $_POST['admission_year'];

    // Fetch assigned students (using the correct table `student_teacher_assignments`)
    $assigned_query = "
        SELECT s.bise_roll_no, s.reg_no, t.teacher_name
        FROM students s
        JOIN student_teacher_assignments sta ON s.student_id = sta.student_id
        JOIN teachers t ON sta.teacher_id = t.teacher_id
        WHERE s.admission_year = '$admission_year'
        ORDER BY t.teacher_name ASC
    ";
    $assigned_result = mysqli_query($conn, $assigned_query);
    $assigned_students = [];

    while ($row = mysqli_fetch_assoc($assigned_result)) {
        $assigned_students[] = $row;
    }

    // Fetch unassigned students
    $unassigned_query = "
        SELECT s.bise_roll_no, s.reg_no
        FROM students s
        WHERE s.admission_year = '$admission_year'
        AND s.student_id NOT IN (SELECT student_id FROM student_teacher_assignments)
    ";
    $unassigned_result = mysqli_query($conn, $unassigned_query);
    $unassigned_students = [];

    while ($row = mysqli_fetch_assoc($unassigned_result)) {
        $unassigned_students[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students by Admission Year</title>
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
        <h2>Select Admission Year</h2>
        <form method="POST" action="" class="mb-4">
            <div class="form-group">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" required class="form-control">
                    <option value="">Select Year</option>
                    <?php foreach ($admission_years as $year): ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="next" class="btn btn-primary">Next</button>
        </form>

        <?php if (isset($assigned_students) || isset($unassigned_students)): ?>
            <h3>Results for Admission Year: <?php echo $admission_year; ?></h3>

            <!-- Display assigned students -->
            <h4>Assigned Students</h4>
            <?php if (!empty($assigned_students)): ?>
                <table class="table table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th>BISE Roll No</th>
                            <th>Registration No</th>
                            <th>Assigned Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assigned_students as $student): ?>
                            <tr>
                                <td><?php echo $student['bise_roll_no']; ?></td>
                                <td><?php echo $student['reg_no']; ?></td>
                                <td><?php echo $student['teacher_name']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-danger">No assigned students found for this year.</p>
            <?php endif; ?>

            <!-- Display unassigned students -->
            <h4>Unassigned Students</h4>
            <?php if (!empty($unassigned_students)): ?>
                <table class="table table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th>BISE Roll No</th>
                            <th>Registration No</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unassigned_students as $student): ?>
                            <tr>
                                <td><?php echo $student['bise_roll_no']; ?></td>
                                <td><?php echo $student['reg_no']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-danger">No unassigned students found for this year.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>    

</body>
</html>

