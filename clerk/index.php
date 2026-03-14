<?php
session_start();
include '../includes/db_connection.php';

// ✅ Log user activity: login
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $activity = "Logged in";
    $sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $activity);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clerk Dashboard</title>
  <link href="../css/bootstrap.min.css" rel="stylesheet">
  <link href="../css/style.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background: #f7f9fb;
      font-family: "Segoe UI", sans-serif;
    }
    h1, h3 {
      color: #003366;
    }
    .dashboard-container {
      max-width: 1300px;
      margin: auto;
    }
    .chart-card {
      background: #fff;
      border: 1px solid #e1e4e8;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      margin-bottom: 30px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .chart-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 18px rgba(0,0,0,0.08);
    }
    canvas {
      width: 100% !important;
      height: 300px !important;
    }
    .chart-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
      gap: 25px;
    }
    footer {
      padding: 20px 0;
    }
  </style>
</head>
<body>
<?php 
include 'menu.php';

// ✅ Log page visit
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
    $sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $activity);
    $stmt->execute();
}
?>

<div class="container dashboard-container mt-5">
  <h1 class="text-center mb-4">Govt Graduate College Chishtian</h1>
  <h4 class="text-center text-secondary mb-5">Welcome to Clerk Dashboard</h4>

  <?php
  // Students admitted per year
  $studentsYearQuery = "SELECT admission_year, COUNT(student_id) AS student_count FROM students GROUP BY admission_year";
  $studentsYearResult = mysqli_query($conn, $studentsYearQuery);

  // Teachers per subject
  $teachersSubjectQuery = "SELECT sub.subject_name, COUNT(t.teacher_id) AS teacher_count 
                           FROM subjects sub LEFT JOIN teachers t ON sub.subject_id = t.subject_id 
                           GROUP BY sub.subject_name";
  $teachersSubjectResult = mysqli_query($conn, $teachersSubjectQuery);

  // Students per subject per year
  $studentsSubjectYearQuery = "SELECT sub.subject_name, s.admission_year, COUNT(ss.student_id) AS student_count
                               FROM student_subjects ss 
                               JOIN subjects sub ON ss.subject_id = sub.subject_id 
                               JOIN students s ON ss.student_id = s.student_id 
                               GROUP BY sub.subject_name, s.admission_year";
  $studentsSubjectYearResult = mysqli_query($conn, $studentsSubjectYearQuery);

  // Result status (Pass, Fail, Absent)
  $resultStatusQuery = "SELECT 
                            CASE 
                                WHEN marks_obtained IS NULL THEN 'Absent' 
                                WHEN marks_obtained >= (total_marks * 0.33) THEN 'Pass'
                                ELSE 'Fail'
                            END AS result_status,
                            COUNT(result_id) AS count 
                        FROM results 
                        GROUP BY result_status";
  $resultStatusResult = mysqli_query($conn, $resultStatusQuery);
  ?>

  <div class="chart-grid">
    <div class="chart-card">
      <h5 class="text-center mb-3">Students Admitted Each Year</h5>
      <canvas id="studentsYearChart"></canvas>
    </div>

    <div class="chart-card">
      <h5 class="text-center mb-3">Teachers per Subject</h5>
      <canvas id="teachersSubjectChart"></canvas>
    </div>
  </div>

  <div class="mt-5">
    <h3 class="text-center mb-4">Students in Each Subject by Year</h3>
    <div class="chart-grid">
      <?php 
      $subjectYearData = [];
      while ($row = mysqli_fetch_assoc($studentsSubjectYearResult)) {
          $subjectYearData[$row['admission_year']][] = [
              'subject' => $row['subject_name'],
              'count' => $row['student_count']
          ];
      }

      foreach ($subjectYearData as $year => $subjects): ?>
        <div class="chart-card">
          <h5 class="text-center mb-3"><?= $year ?></h5>
          <canvas id="studentsBySubject_<?= $year ?>"></canvas>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="chart-grid mt-5">
    <div class="chart-card">
      <h5 class="text-center mb-3">Result Status (Pass / Fail / Absent)</h5>
      <canvas id="resultStatusChart"></canvas>
    </div>
  </div>
</div>

<script>
const colors = ['#0077b6','#00b4d8','#90e0ef','#caf0f8','#f4a261','#e76f51','#2a9d8f','#264653','#9b5de5','#f15bb5','#fee440','#00bbf9','#00f5d4','#e9c46a'];

// Students per year
var studentsYears = [], studentsCounts = [];
<?php while ($row = mysqli_fetch_assoc($studentsYearResult)): ?>
  studentsYears.push("<?= $row['admission_year'] ?>");
  studentsCounts.push(<?= $row['student_count'] ?>);
<?php endwhile; ?>

new Chart(document.getElementById('studentsYearChart'), {
  type: 'bar',
  data: {
    labels: studentsYears,
    datasets: [{ data: studentsCounts, backgroundColor: colors.slice(0, studentsYears.length) }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Teachers per subject
var teachersSubjects = [], teachersCounts = [];
<?php while ($row = mysqli_fetch_assoc($teachersSubjectResult)): ?>
  teachersSubjects.push("<?= $row['subject_name'] ?>");
  teachersCounts.push(<?= $row['teacher_count'] ?>);
<?php endwhile; ?>

new Chart(document.getElementById('teachersSubjectChart'), {
  type: 'bar',
  data: {
    labels: teachersSubjects,
    datasets: [{ data: teachersCounts, backgroundColor: colors.slice(0, teachersSubjects.length) }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Students per subject by year (individual charts)
<?php foreach ($subjectYearData as $year => $subjects): ?>
  new Chart(document.getElementById('studentsBySubject_<?= $year ?>'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($subjects, 'subject')) ?>,
      datasets: [{
        data: <?= json_encode(array_column($subjects, 'count')) ?>,
        backgroundColor: colors.slice(0, <?= count($subjects) ?>)
      }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });
<?php endforeach; ?>

// Result Status
var resultStatuses = [], resultCounts = [];
<?php while ($row = mysqli_fetch_assoc($resultStatusResult)): ?>
  resultStatuses.push("<?= $row['result_status'] ?>");
  resultCounts.push(<?= $row['count'] ?>);
<?php endwhile; ?>

new Chart(document.getElementById('resultStatusChart'), {
  type: 'bar',
  data: {
    labels: resultStatuses,
    datasets: [{ data: resultCounts, backgroundColor: colors.slice(0, resultStatuses.length) }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>

<footer class="footer bg-dark text-white mt-5">
  <div class="container text-center">
    <a href="https://www.facebook.com/m.sohaib.waqas" target="_blank" class="text-white text-decoration-none">
      <p>&copy; <?= date("Y"); ?> Sohaib Waqas. All rights reserved.</p>
    </a>
  </div>
</footer>

</body>
</html>
