<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);


include '../includes/db_connection.php';
// Get logged-in user_id from the session
$user_id = $_SESSION['user_id'];

// Fetch teacher_id based on the logged-in user
$teacherQuery = "SELECT teacher_id FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($teacherQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$teacherResult = $stmt->get_result();
$teacher = $teacherResult->fetch_assoc();

if (!$teacher) {
    die("No teacher found for the logged-in user. User ID: " . $user_id);
}

$teacher_id = $teacher['teacher_id'];

// Fetch distinct admission years for students assigned to the logged-in teacher
$admissionYearsQuery = "SELECT DISTINCT s.admission_year 
                        FROM students s
                        JOIN student_teacher_assignments st ON s.student_id = st.student_id
                        WHERE st.teacher_id = ?";
$stmt = $conn->prepare($admissionYearsQuery);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$admissionYearsResult = $stmt->get_result();

$admissionYears = [];
while ($row = $admissionYearsResult->fetch_assoc()) {
    $admissionYears[] = $row['admission_year'];
}

if (empty($admissionYears)) {
    echo "<p class='text-center'>No students are assigned to you at this time.</p>";
    $showCharts = false;
} else {
    $showCharts = true;
}

// Initialize arrays to hold attendance and result data by admission year
$attendanceData = [];
$resultData = [];

// Fetch attendance and result data for each admission year
foreach ($admissionYears as $year) {
    // Fetch attendance data for each year
    $attendanceQuery = "SELECT s.student_id, s.name, COUNT(a.attendance_id) AS attendance_count
                        FROM students s
                        JOIN student_teacher_assignments st ON s.student_id = st.student_id
                        LEFT JOIN attendance a ON a.student_id = s.student_id AND a.teacher_id = ?
                        WHERE s.admission_year = ? AND st.teacher_id = ?
                        GROUP BY s.student_id, s.name";
    $stmt = $conn->prepare($attendanceQuery);
    $stmt->bind_param("iii", $teacher_id, $year, $teacher_id);
    $stmt->execute();
    $attendanceResult = $stmt->get_result();
    $attendanceData[$year] = $attendanceResult->fetch_all(MYSQLI_ASSOC);

    // Fetch result data for each year
    $resultsQuery = "SELECT s.student_id, s.bise_roll_no, r.result_status
                     FROM students s
                     LEFT JOIN results r ON s.bise_roll_no = r.bise_roll_no
                     WHERE s.admission_year = ? AND s.student_id IN 
                     (SELECT student_id FROM student_teacher_assignments WHERE teacher_id = ?)";
    $stmt = $conn->prepare($resultsQuery);
    $stmt->bind_param("ii", $year, $teacher_id);
    $stmt->execute();
    $resultsResult = $stmt->get_result();
    $resultData[$year] = $resultsResult->fetch_all(MYSQLI_ASSOC);
}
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
   
</head>
<body>

<div class="container mt-5">
    <h1 class="text-center">Welcome to the Teacher Dashboard</h1>

    <?php if ($showCharts): ?>
        <?php foreach ($admissionYears as $year): ?>
            <div class="chart-container">
                <h3 class="text-center">Attendance for Admission Year <?= $year ?></h3>
                <canvas id="attendanceChart_<?= $year ?>"></canvas>
            </div>

            <div class="chart-container">
                <h3 class="text-center">Results for Admission Year <?= $year ?></h3>
                <canvas id="resultsChart_<?= $year ?>"></canvas>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="text-center">No data to display as there are no assigned students.</p>
    <?php endif; ?>

    <script>
        <?php if ($showCharts): ?>
            <?php foreach ($admissionYears as $year): ?>
                // Prepare data for attendance chart for the current year
                var studentNames_<?= $year ?> = [];
                var attendanceCounts_<?= $year ?> = [];
                <?php foreach ($attendanceData[$year] as $student): ?>
                    studentNames_<?= $year ?>.push("<?= $student['name'] ?>");
                    attendanceCounts_<?= $year ?>.push(<?= $student['attendance_count'] ?>);
                <?php endforeach; ?>

                // Prepare data for result chart for the current year
                var resultStatuses_<?= $year ?> = [];
                var resultCounts_<?= $year ?> = [];
                <?php foreach ($resultData[$year] as $result): ?>
                    var resultStatus = "<?= $result['result_status'] ?: 'Absent' ?>";
                    var index = resultStatuses_<?= $year ?>.indexOf(resultStatus);
                    if (index === -1) {
                        resultStatuses_<?= $year ?>.push(resultStatus);
                        resultCounts_<?= $year ?>.push(1);
                    } else {
                        resultCounts_<?= $year ?>[index]++;
                    }
                <?php endforeach; ?>

                // Attendance Chart for the current year
                var ctxAttendance_<?= $year ?> = document.getElementById('attendanceChart_<?= $year ?>').getContext('2d');
                new Chart(ctxAttendance_<?= $year ?>, {
                    type: 'bar',
                    data: {
                        labels: studentNames_<?= $year ?>,
                        datasets: [{
                            label: 'Attendance Count',
                            data: attendanceCounts_<?= $year ?>,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });

                // Results Chart for the current year
                var ctxResults_<?= $year ?> = document.getElementById('resultsChart_<?= $year ?>').getContext('2d');
                new Chart(ctxResults_<?= $year ?>, {
                    type: 'pie',
                    data: {
                        labels: resultStatuses_<?= $year ?>,
                        datasets: [{
                            label: 'Results Status',
                            data: resultCounts_<?= $year ?>,
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.2)',
                                'rgba(255, 99, 132, 0.2)',
                                'rgba(255, 206, 86, 0.2)',
                                'rgba(75, 192, 192, 0.2)'
                            ],
                            borderColor: [
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 99, 132, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(75, 192, 192, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            title: {
                                display: true,
                                text: 'Results Status for Admission Year <?= $year ?>'
                            }
                        }
                    }
                });
            <?php endforeach; ?>
        <?php endif; ?>
    </script>
</div>
<footer class="footer bg-dark text-white mt-5">
    <div class="container text-center">
        <div class="col-md-6 mx-auto">
            <a href="https://www.facebook.com/m.sohaib.waqas">
                <p>&copy; <?php echo date("Y"); ?> Sohaib Waqas. All rights reserved.</p>
            </a>
        </div>
    </div>
</footer>

</body>
</html>

