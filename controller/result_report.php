<?php
include '../includes/db_connection.php';
include 'menu.php';

// ---------- Get Admission Years ----------
$years = $conn->query("SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC");

// Selected year (default = current year)
$selected_year = isset($_POST['admission_year']) ? $_POST['admission_year'] : date("Y");

// ---------- Teacher Result Report ----------
$sql = "
SELECT 
    t.teacher_id,
    t.teacher_name,
    sub.subject_id,
    sub.subject_name,
    s.admission_year,
    COUNT(DISTINCT sta.student_id) AS total_assigned,
    SUM(CASE WHEN r.result_status = 'pass' THEN 1 ELSE 0 END) AS total_pass,
    SUM(CASE WHEN r.result_status = 'fail' THEN 1 ELSE 0 END) AS total_fail,
    SUM(CASE WHEN r.result_status = 'absent' OR r.is_absent = 1 THEN 1 ELSE 0 END) AS total_absent
FROM teachers t
JOIN student_teacher_assignments sta ON t.teacher_id = sta.teacher_id
JOIN students s ON sta.student_id = s.student_id
JOIN subjects sub ON sta.subject_id = sub.subject_id
LEFT JOIN results r 
       ON r.bise_roll_no = s.bise_roll_no
      AND r.subject_id = sta.subject_id
WHERE s.admission_year = '$selected_year'
GROUP BY t.teacher_id, sub.subject_id, s.admission_year
ORDER BY sub.subject_name, t.teacher_name";

$result = $conn->query($sql);

// ---------- Subject Enrollment Totals (from student_subjects) ----------
$subj_sql = "
SELECT 
    sub.subject_id,
    sub.subject_name,
    COUNT(DISTINCT ss.student_id) AS total_enrolled
FROM subjects sub
JOIN student_subjects ss ON sub.subject_id = ss.subject_id
JOIN students s ON ss.student_id = s.student_id
WHERE s.admission_year = '$selected_year'
GROUP BY sub.subject_id, sub.subject_name";
$subj_result = $conn->query($subj_sql);

// Map subject -> total enrolled
$subject_totals = [];
while ($sub = $subj_result->fetch_assoc()) {
    $subject_totals[$sub['subject_id']] = [
        'subject_name' => $sub['subject_name'],
        'total_enrolled' => $sub['total_enrolled']
    ];
}

// ---------- Process Rows ----------
$grand_total_assigned = $grand_total_pass = $grand_total_fail = $grand_total_absent = 0;
$rows_by_subject = [];
while($row = $result->fetch_assoc()) {
    // pass % excluding absent students
    $effective_total = $row['total_assigned'] - $row['total_absent'];
    $row['pass_percentage'] = ($effective_total > 0) 
        ? round(($row['total_pass'] / $effective_total) * 100, 2) 
        : 0;

    // Add total enrolled for this subject
    $row['total_enrolled'] = $subject_totals[$row['subject_id']]['total_enrolled'] ?? 0;

    $rows_by_subject[$row['subject_id']][] = $row;

    $grand_total_assigned += $row['total_assigned'];
    $grand_total_pass     += $row['total_pass'];
    $grand_total_fail     += $row['total_fail'];
    $grand_total_absent   += $row['total_absent'];
}

// Grand pass % (exclude absents)
$grand_effective_total = $grand_total_assigned - $grand_total_absent;
$grand_pass_percentage = ($grand_effective_total > 0) 
    ? round(($grand_total_pass / $grand_effective_total) * 100, 2) 
    : 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Teacher Result Report</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<div class="container my-4">
    <h2 class="mb-4">Teacher Result Report (Admission Year: <?= $selected_year ?>)</h2>

    <!-- Year Selection -->
    <form method="post" class="mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-auto">
                <label for="yearSelect" class="col-form-label fw-bold">Select Admission Year:</label>
            </div>
            <div class="col-auto">
                <select id="yearSelect" name="admission_year" class="form-select" onchange="this.form.submit()">
                    <?php while($y = $years->fetch_assoc()): ?>
                        <option value="<?= $y['admission_year']; ?>" <?= ($y['admission_year'] == $selected_year) ? 'selected' : '' ?>>
                            <?= $y['admission_year']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
    </form>

    <!-- Teacher Result Report Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Teacher</th>
                    <th>Subject</th>
                    <th>Year</th>
                    <th>Total Enrolled</th>
                    <th>Total Assigned</th>
                    <th>Pass</th>
                    <th>Fail</th>
                    <th>Absent</th>
                    <th>Pass % (Excl. Absent)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows_by_subject)): ?>
                    <?php foreach($rows_by_subject as $subject_id => $subject_rows): ?>
                        <?php $rowspan = count($subject_rows); ?>
                        <?php foreach($subject_rows as $i => $row): ?>
                            <tr>
                                <td><?= $row['teacher_name']; ?></td>
                                <td><?= $row['subject_name']; ?></td>
                                <td><?= $row['admission_year']; ?></td>
                                <?php if ($i === 0): ?>
                                    <td class="fw-bold text-primary text-center" rowspan="<?= $rowspan ?>">
                                        <?= $row['total_enrolled']; ?>
                                    </td>
                                <?php endif; ?>
                                <td><?= $row['total_assigned']; ?></td>
                                <td class="text-success fw-bold"><?= $row['total_pass']; ?></td>
                                <td class="text-danger fw-bold"><?= $row['total_fail']; ?></td>
                                <td class="text-warning fw-bold"><?= $row['total_absent']; ?></td>
                                <td><?= $row['pass_percentage']; ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center">No data available for this year.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-secondary">
                <tr>
                    <td colspan="4" class="fw-bold">Grand Total</td>
                    <td><?= $grand_total_assigned; ?></td>
                    <td><?= $grand_total_pass; ?></td>
                    <td><?= $grand_total_fail; ?></td>
                    <td><?= $grand_total_absent; ?></td>
                    <td><?= $grand_pass_percentage; ?>%</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Subject Enrollment Bar Chart -->
    <div class="card p-3 shadow-sm mt-4">
        <h5 class="text-center">Subject-wise Total Enrollments (<?= $selected_year ?>)</h5>
        <canvas id="enrollmentChart" height="120"></canvas>
    </div>
</div>

<script>
const ctx = document.getElementById('enrollmentChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($subject_totals, 'subject_name')); ?>,
        datasets: [{
            label: 'Total Enrolled',
            data: <?= json_encode(array_column($subject_totals, 'total_enrolled')); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { enabled: true }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

</body>
</html>
