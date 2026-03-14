<?php
include '../includes/db_connection.php';
include 'menu.php';

// ---------- Get Admission Years ----------
$years = $conn->query("SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC");

// Selected year (default = current year)
$selected_year = isset($_POST['admission_year']) ? $_POST['admission_year'] : date("Y");

// ---------- Report Query ----------
$sql = "
SELECT 
    sub.subject_id,
    sub.subject_name,
    s.admission_year,
    COUNT(ss.student_id) AS total_enrolled
FROM subjects sub
JOIN student_subjects ss ON sub.subject_id = ss.subject_id
JOIN students s ON ss.student_id = s.student_id
WHERE s.admission_year = '$selected_year'
GROUP BY sub.subject_id, s.admission_year
ORDER BY sub.subject_name";

$result = $conn->query($sql);

// Prepare data for Chart.js
$subjectNames = [];
$enrollmentCounts = [];
$grand_total = 0;

while ($row = $result->fetch_assoc()) {
    $subjectNames[] = $row['subject_name'];
    $enrollmentCounts[] = $row['total_enrolled'];
    $grand_total += $row['total_enrolled'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Subject Enrollment Report</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<div class="container my-4">
    <h2 class="mb-4">Subject Enrollment Report (Admission Year: <?= $selected_year ?>)</h2>

    <!-- Year Selection -->
    <form method="post" class="mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-auto">
                <label for="yearSelect" class="col-form-label fw-bold">Select Admission Year:</label>
            </div>
            <div class="col-auto">
                <select id="yearSelect" name="admission_year" class="form-select" onchange="this.form.submit()">
                    <?php 
                    $years->data_seek(0); // reset pointer for reuse
                    while($y = $years->fetch_assoc()): ?>
                        <option value="<?= $y['admission_year']; ?>" <?= ($y['admission_year'] == $selected_year) ? 'selected' : '' ?>>
                            <?= $y['admission_year']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
    </form>

    <!-- Report Table -->
    <div class="table-responsive mb-5">
        <table class="table table-bordered table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Subject</th>
                    <th>Admission Year</th>
                    <th>Total Enrolled</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($subjectNames)): ?>
                    <?php foreach ($subjectNames as $i => $subName): ?>
                        <tr>
                            <td><?= $subName; ?></td>
                            <td><?= $selected_year; ?></td>
                            <td class="fw-bold text-primary"><?= $enrollmentCounts[$i]; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-center">No data available for this year.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-secondary">
                <tr>
                    <td colspan="2" class="fw-bold">Grand Total</td>
                    <td class="fw-bold"><?= $grand_total; ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Bar Chart -->
    <div class="card shadow p-3 mb-5 bg-white rounded">
        <div class="card-body">
            <h5 class="card-title">Enrollment Visualization</h5>
            <canvas id="enrollmentChart" height="100"></canvas>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('enrollmentChart').getContext('2d');
const enrollmentChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($subjectNames); ?>,
        datasets: [{
            label: 'Enrolled Students',
            data: <?= json_encode($enrollmentCounts); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1,
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { enabled: true }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: 'Number of Students' }
            },
            x: {
                title: { display: true, text: 'Subjects' }
            }
        }
    }
});
</script>

</body>
</html>
