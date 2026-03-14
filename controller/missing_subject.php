<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
include '../includes/db_connection.php';

// Query to find students with fewer than 8 subjects
$query = "
    SELECT s.bise_roll_no, s.name, COUNT(ss.subject_id) AS subject_count
    FROM students s
    LEFT JOIN student_subjects ss ON s.student_id = ss.student_id
    GROUP BY s.bise_roll_no, s.name
    HAVING subject_count != 8
    ORDER BY subject_count DESC
";

// Execute the query
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students with Missing Subjects</title>
    <!-- Add Bootstrap for styling -->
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
    <div class="container">
        <h1 class="text-center mt-5">Students with Missing Subjects</h1>
        
        <div class="table-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <table class="table table-striped table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th>Bise Roll No</th>
                            <th>Student Name</th>
                            <th>Subject Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr class="table-row">
                                <td><?= htmlspecialchars($row['bise_roll_no']); ?></td>
                                <td><?= htmlspecialchars($row['name']); ?></td>
                                <td><?= htmlspecialchars($row['subject_count']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-danger">All students have the required number of subjects.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

