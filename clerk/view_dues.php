<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Fetching unpaid dues with student information
$query = "
    SELECT students.student_id, students.bise_roll_no, students.name, dues.due_date, dues.due_amount, dues.due_status
    FROM students
    JOIN dues ON students.student_id = dues.student_id
    WHERE dues.due_status = 'paid'
    ORDER BY students.bise_roll_no ASC
";

$result = mysqli_query($conn, $query);
if (!$result) {
    die('Error: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dues Report</title>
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
        <h1 class="text-center">Student Dues Report</h1>
        <table class="table table-striped mt-4">
            <thead class="thead-dark">
                <tr>
                    <th scope="col">BISE Roll No</th>
                    <th scope="col">Student Name</th>
                    <th scope="col">Amount Paid</th>
                    <th scope="col">Payment Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (mysqli_num_rows($result) > 0) {
                    // Loop through each student and display their dues information
                    while ($row = mysqli_fetch_assoc($result)) {
                        $bise_roll_no = $row['bise_roll_no'];
                        $student_name = $row['name'];
                        $due_amount = isset($row['due_amount']) ? $row['due_amount'] : 'N/A';
                        $payment_status = isset($row['due_status']) ? ucfirst($row['due_status']) : 'Unpaid';

                        echo "<tr>";
                        echo "<td>{$bise_roll_no}</td>";
                        echo "<td>{$student_name}</td>";
                        echo "<td>{$due_amount}</td>";
                        echo "<td>{$payment_status}</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='text-center'>No records found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

<?php
// Close the database connection
mysqli_close($conn);
?>

