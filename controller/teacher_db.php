<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check if the user is logged in and their role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

// Database connection
include '../includes/db_connection.php';

// Fetch distinct admission years from the students table
$query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$result = mysqli_query($conn, $query);
$admission_years = mysqli_fetch_all($result, MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../js/jquery.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="text-center">Teacher Dashboard</h2>
        <form id="attendanceForm">
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">Select Admission Year</option>
                    <?php foreach ($admission_years as $year): ?>
                        <option value="<?php echo $year['admission_year']; ?>"><?php echo $year['admission_year']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="select_year">Select Year:</label>
                <select name="select_year" id="select_year" class="form-control" required>
                    <option value="">Select Year</option>
                    <?php
                    $currentYear = date("Y");
                    for ($i = 0; $i < 5; $i++): ?>
                        <option value="<?php echo $currentYear - $i; ?>"><?php echo $currentYear - $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <button type="button" class="btn btn-primary btn-block" onclick="fetchAttendance()">View Attendance</button>
        </form>

        <div id="attendanceData" class="mt-4"></div>
    </div>

    <script>
        function fetchAttendance() {
            var admissionYear = document.getElementById('admission_year').value;
            var selectYear = document.getElementById('select_year').value;

            if (admissionYear && selectYear) {
                $.ajax({
                    url: 'fetch_attendance.php',
                    type: 'POST',
                    data: {
                        admission_year: admissionYear,
                        select_year: selectYear
                    },
                    success: function (response) {
                        document.getElementById('attendanceData').innerHTML = response;
                        calculateTotalPresents();
                    }
                });
            } else {
                alert("Please select both admission year and year.");
            }
        }

        function calculateTotalPresents() {
            let presentCount = 0;
            let attendanceRows = document.querySelectorAll('.attendance-status');
            attendanceRows.forEach(function (row) {
                if (row.innerHTML.trim() === 'Present') {
                    presentCount++;
                }
            });
            let totalDiv = document.createElement('div');
            totalDiv.className = 'alert alert-info';
            totalDiv.innerHTML = 'Total Presents: ' + presentCount;
            document.getElementById('attendanceData').appendChild(totalDiv);
        }
    </script>
</body>
</html>

