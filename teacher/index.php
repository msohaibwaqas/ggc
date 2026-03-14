<?php
// teacher_dashboard.php
include 'menu.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';
// make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Log activity (optional)
$activity = "Visited teacher dashboard";
$logSql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$logStmt = $conn->prepare($logSql);
$logStmt->bind_param("is", $user_id, $activity);
$logStmt->execute();

// Get teacher info
$teacherQuery = "SELECT teacher_id, teacher_name FROM teachers WHERE user_id = ?";
$teacherStmt = $conn->prepare($teacherQuery);
$teacherStmt->bind_param("i", $user_id);
$teacherStmt->execute();
$teacherResult = $teacherStmt->get_result();
$teacher = $teacherResult->fetch_assoc();

if (!$teacher) {
    echo "<div class='container mt-5'><p class='text-danger'>No teacher found for the logged-in user.</p></div>";
    exit;
}

$teacher_id = (int)$teacher['teacher_id'];
$teacher_name = $teacher['teacher_name'];

// Get admission years for this teacher's assigned students
$yearsSql = "
    SELECT DISTINCT s.admission_year
    FROM students s
    JOIN student_teacher_assignments st ON s.student_id = st.student_id
    WHERE st.teacher_id = ?
    ORDER BY s.admission_year
";
$yearsStmt = $conn->prepare($yearsSql);
$yearsStmt->bind_param("i", $teacher_id);
$yearsStmt->execute();
$yearsRes = $yearsStmt->get_result();
$admissionYears = [];
while ($r = $yearsRes->fetch_assoc()) {
    $admissionYears[] = $r['admission_year'];
}

if (empty($admissionYears)) {
    echo "<div class='container mt-5'><p class='text-center'>No students assigned to you.</p></div>";
    exit;
}

// We'll prepare expensive statements once and reuse
// 1) Get students assigned to teacher for year
$studentsSql = "
    SELECT DISTINCT s.student_id, s.name, s.bise_roll_no
    FROM students s
    JOIN student_teacher_assignments st ON s.student_id = st.student_id
    WHERE s.admission_year = ? AND st.teacher_id = ?
";
$studentsStmt = $conn->prepare($studentsSql);

// 2) Get number of subjects enrolled by student
$subCountSql = "SELECT COUNT(*) AS total_subjects FROM student_subjects WHERE student_id = ?";
$subCountStmt = $conn->prepare($subCountSql);

// 3) Aggregate result counts for a student across their subjects (only subjects they are enrolled in)
$aggResultSql = "
    SELECT
        COALESCE(SUM(CASE WHEN (r.is_absent = 1 OR r.result_status = 'absent') THEN 1 ELSE 0 END),0) AS absent_cnt,
        COALESCE(SUM(CASE WHEN r.result_status = 'fail' THEN 1 ELSE 0 END),0) AS fail_cnt,
        COALESCE(COUNT(r.result_id),0) AS results_count
    FROM results r
    JOIN student_subjects ss ON ss.subject_id = r.subject_id AND ss.student_id = ?
    WHERE r.bise_roll_no = ?
";
$aggStmt = $conn->prepare($aggResultSql);

// 4) Attendance aggregation per student (optional display)
$attendanceSql = "
    SELECT COUNT(a.attendance_id) AS attendance_count
    FROM attendance a
    WHERE a.student_id = ? AND a.teacher_id = ?
";
$attendanceStmt = $conn->prepare($attendanceSql);

// Build chart data per year
$chartData = [];

foreach ($admissionYears as $year) {
    // fetch students for this year assigned to this teacher
    $studentsStmt->bind_param("ii", $year, $teacher_id);
    $studentsStmt->execute();
    $studentsResult = $studentsStmt->get_result();
    $students = $studentsResult->fetch_all(MYSQLI_ASSOC);

    $pass = $fail = $absent = 0;
    $total_counted = 0;

    // We will also capture roll numbers of absent students (optional)
    $absent_rolls = [];

    foreach ($students as $stu) {
        $sid = (int)$stu['student_id'];
        $roll = (int)$stu['bise_roll_no'];

        // get number of subjects student is enrolled in
        $subCountStmt->bind_param("i", $sid);
        $subCountStmt->execute();
        $cntRow = $subCountStmt->get_result()->fetch_assoc();
        $totalSubjects = isset($cntRow['total_subjects']) ? (int)$cntRow['total_subjects'] : 0;
        if ($totalSubjects <= 0) {
            // student not enrolled in subjects — skip
            continue;
        }

        // aggregate results for this student across the subjects they are enrolled in
        $aggStmt->bind_param("ii", $sid, $roll);
        $aggStmt->execute();
        $aggRow = $aggStmt->get_result()->fetch_assoc();

        $absent_cnt = (int)$aggRow['absent_cnt'];
        $fail_cnt   = (int)$aggRow['fail_cnt'];
        $results_cnt = (int)$aggRow['results_count'];

        // If not all subject results are present, skip this student (results incomplete)
        if ($results_cnt < $totalSubjects) {
            // IMPORTANT: if you want to count even incomplete students, remove this condition.
            continue;
        }

        // Now decide overall status: absent > fail > pass
        if ($absent_cnt > 0) {
            $absent++;
            $absent_rolls[] = $roll;
        } elseif ($fail_cnt > 0) {
            $fail++;
        } else {
            $pass++;
        }
        $total_counted++;
    }

    $chartData[$year] = [
        'pass' => $pass,
        'fail' => $fail,
        'absent' => $absent,
        'total' => $total_counted,
        'absent_rolls' => $absent_rolls
    ];
}

// free prepared statements
$studentsStmt->close();
$subCountStmt->close();
$aggStmt->close();
$attendanceStmt->close();
$yearsStmt->close();
$teacherStmt->close();
$logStmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Teacher Dashboard</title>
<link href="../css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
.card { margin-bottom: 1.5rem; }
.chart-wrapper { display:flex; flex-wrap:wrap; gap:1rem; align-items:center; justify-content:center; }
.canvas-half { flex:1 1 420px; max-width:520px; min-width:300px; }
.summary { text-align:center; margin-top:0.5rem; }
</style>
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2 class="text-center text-primary mb-3">Welcome, <?= htmlspecialchars($teacher_name) ?></h2>

    <?php foreach ($chartData as $year => $d): ?>
        <div class="card shadow">
            <div class="card-body">
                <h5 class="card-title text-center">Results Summary — Admission Year <?= htmlspecialchars($year) ?></h5>

                <div class="summary">
                    <strong>Students counted:</strong> <?= $d['total'] ?> &nbsp;&nbsp;
                    <span class="text-success">✅ Pass: <?= $d['pass'] ?></span> &nbsp;&nbsp;
                    <span class="text-danger">❌ Fail: <?= $d['fail'] ?></span> &nbsp;&nbsp;
                    <span class="text-warning">🚫 Absent: <?= $d['absent'] ?></span>
                </div>

                <div class="chart-wrapper mt-3">
                    <div class="canvas-half">
                        <canvas id="bar_<?= $year ?>"></canvas>
                    </div>
                    <div class="canvas-half">
                        <canvas id="pie_<?= $year ?>"></canvas>
                    </div>
                </div>

                <?php if (!empty($d['absent_rolls'])): ?>
                    <div class="mt-3 text-center">
                        <small class="text-muted">Absent Roll Numbers: <?= htmlspecialchars(implode(', ', $d['absent_rolls'])) ?></small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

</div>

<script>
const colors = { pass: '#28a745', fail: '#dc3545', absent: '#ffc107' };
<?php foreach ($chartData as $year => $d): ?>
    (function(){
        const barCtx = document.getElementById('bar_<?= $year ?>').getContext('2d');
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: ['Pass','Fail','Absent'],
                datasets: [{
                    label: 'Students',
                    data: [<?= (int)$d['pass'] ?>, <?= (int)$d['fail'] ?>, <?= (int)$d['absent'] ?>],
                    backgroundColor: [colors.pass, colors.fail, colors.absent]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision:0 } } }
            }
        });

        const pieCtx = document.getElementById('pie_<?= $year ?>').getContext('2d');
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: ['Pass','Fail','Absent'],
                datasets: [{
                    data: [<?= (int)$d['pass'] ?>, <?= (int)$d['fail'] ?>, <?= (int)$d['absent'] ?>],
                    backgroundColor: [colors.pass, colors.fail, colors.absent]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    })();
<?php endforeach; ?>
</script>

<footer class="footer bg-dark text-white text-center py-3 mt-4">
    <div class="container">&copy; <?= date('Y') ?> Your College</div>
</footer>
</body>
</html>
