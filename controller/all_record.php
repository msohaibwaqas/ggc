<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php'; // Assuming you have a connection file

// Query to fetch all data and replace IDs with names
$query = "
SELECT 
    s.student_id, s.name AS student_name, s.father_name, s.cnic, s.admission_year, s.bise_roll_no, s.enrollment_status,
    r.marks_obtained, r.total_marks, r.result_status, r.is_absent,
    sub.subject_name, sub.subject_type,
    t.teacher_name, 
    a.attendance_date, a.attendance_status,
    d.due_amount, d.due_status, d.due_date
FROM students s
LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no
LEFT JOIN student_subjects ss ON s.student_id = ss.student_id
LEFT JOIN subjects sub ON ss.subject_id = sub.subject_id
LEFT JOIN student_teacher_assignments sta ON s.student_id = sta.student_id AND sub.subject_id = sta.subject_id
LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
LEFT JOIN attendance a ON s.student_id = a.student_id
LEFT JOIN dues d ON s.student_id = d.student_id
ORDER BY s.student_id
";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>All Records</title>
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
    <h1 class="text-center mb-4">All Records</h1>
    
    <table class="table table-bordered table-hover">
        <thead class="table-dark">
            <tr>
                <th>Student Name</th>
                <th>Father's Name</th>
                <th>Contact No.</th>
                <th>Admission Year</th>
                <th>BISE Roll No</th>
                <th>Marks Obtained</th>
                <th>Total Marks</th>
                <th>Result Status</th>
                <th>Subject Name</th>
                <th>Teacher Name</th>
                
            </tr>
        </thead>
        <tbody>
        <?php
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row["student_name"] . "</td>";
        echo "<td>" . $row["father_name"] . "</td>";
        echo "<td>" . $row["cnic"] . "</td>";
        echo "<td>" . $row["admission_year"] . "</td>";
        echo "<td>" . $row["bise_roll_no"] . "</td>";
        // Use null coalescing to prevent passing null to ucfirst()
        echo "<td>" . $row["marks_obtained"] . "</td>";
        echo "<td>" . $row["total_marks"] . "</td>";
        echo "<td>" . ucfirst($row["result_status"] ?? '') . "</td>";
        echo "<td>" . $row["subject_name"] . "</td>";
        echo "<td>" . $row["teacher_name"] . "</td>";
    }
} else {
    echo "<tr><td colspan='18' class='text-center'>No data found</td></tr>";
}
?>

        </tbody>
    </table>
</div>

<!-- Bootstrap JS -->
<script src="../js/jquery.min.js"></script>
<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
</body>
</html>

<?php
$conn->close();
?>

