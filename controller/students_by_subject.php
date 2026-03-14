<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include '../includes/db_connection.php';

// Fetch all distinct admission years
$yearsQuery = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$yearsResult = mysqli_query($conn, $yearsQuery);

$selected_year     = $_POST['admission_year'] ?? null;
$selected_subject  = $_POST['subject_id'] ?? null;
$display_mode      = $_POST['display_mode'] ?? 'all'; // 'all', 'unassigned', 'assigned'
$subjectName       = '';
$studentData       = []; // Will hold [roll, teacher_name]
$stats = ['total' => 0, 'assigned' => 0, 'unassigned' => 0];

// Fetch subject name
if ($selected_subject) {
    $subNameQuery = "SELECT subject_name FROM subjects WHERE subject_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $subNameQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_subject);
    mysqli_stmt_execute($stmt);
    $subjectNameRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $subjectName = $subjectNameRow['subject_name'] ?? '';
    mysqli_stmt_close($stmt);
}

// Fetch subjects for year
$subjectResult = false;
if ($selected_year) {
    $subjectQuery = "
        SELECT DISTINCT sub.subject_id, sub.subject_name
        FROM subjects sub
        JOIN student_subjects ss ON sub.subject_id = ss.subject_id
        JOIN students s ON ss.student_id = s.student_id
        WHERE s.admission_year = ?
        ORDER BY sub.subject_name ASC
    ";
    $stmt = mysqli_prepare($conn, $subjectQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_year);
    mysqli_stmt_execute($stmt);
    $subjectResult = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $selected_year && $selected_subject) {
    // Re-run query for export (all students with teacher info)
    $query = "
        SELECT 
            s.bise_roll_no,
            t.first_name, t.last_name
        FROM students s
        INNER JOIN student_subjects ss ON s.student_id = ss.student_id
        LEFT JOIN student_teacher_assignments sta 
            ON s.student_id = sta.student_id AND ss.subject_id = sta.subject_id
        LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
        WHERE s.admission_year = ?
          AND ss.subject_id = ?
        ORDER BY s.bise_roll_no ASC
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $selected_year, $selected_subject);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Prepare CSV
    $filename = "Students_{$selected_year}_{$subjectName}_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Roll Number', 'Teacher Assigned']);

    while ($row = mysqli_fetch_assoc($result)) {
        $teacher = $row['first_name'] && $row['last_name'] 
            ? $row['first_name'] . ' ' . $row['last_name'] 
            : 'Not Assigned';
        fputcsv($output, [$row['bise_roll_no'], $teacher]);
    }
    fclose($output);
    exit;
}

// Main query: get student + teacher data
if ($selected_year && $selected_subject) {
    $query = "
        SELECT 
            s.bise_roll_no,
            t.first_name, t.last_name,
            sta.teacher_id
        FROM students s
        INNER JOIN student_subjects ss ON s.student_id = ss.student_id
        LEFT JOIN student_teacher_assignments sta 
            ON s.student_id = sta.student_id AND ss.subject_id = sta.subject_id
        LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
        WHERE s.admission_year = ?
          AND ss.subject_id = ?
        ORDER BY s.bise_roll_no ASC
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $selected_year, $selected_subject);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $allStudents = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $teacherName = ($row['teacher_id']) 
            ? htmlspecialchars($row['first_name'] . ' ' . $row['last_name'])
            : '—';
        $allStudents[] = [
            'roll' => $row['bise_roll_no'],
            'teacher' => $teacherName,
            'is_assigned' => !is_null($row['teacher_id'])
        ];
    }
    mysqli_stmt_close($stmt);

    // Compute stats
    $stats['total'] = count($allStudents);
    $stats['assigned'] = count(array_filter($allStudents, fn($s) => $s['is_assigned']));
    $stats['unassigned'] = $stats['total'] - $stats['assigned'];

    // Filter based on display mode
    if ($display_mode === 'unassigned') {
        $studentData = array_filter($allStudents, fn($s) => !$s['is_assigned']);
    } elseif ($display_mode === 'assigned') {
        $studentData = array_filter($allStudents, fn($s) => $s['is_assigned']);
    } else {
        $studentData = $allStudents;
    }
    $studentData = array_values($studentData); // Re-index
}

// Log activity
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
    $sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $activity);
    $stmt->execute();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students by Subject</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            background: white;
            margin: auto;
            padding: 15mm;
            box-shadow: 0 0 5px rgba(0,0,0,0.2);
            box-sizing: border-box;
        }
        h2, h4, h5 { text-align: center; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; border: 2px solid #000; }
        td, th {
            border: 1px solid #000 !important;
            padding: 6px;
            font-size: 13px;
            text-align: center;
        }
        .stats-box {
            background: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
            text-align: center;
            font-weight: bold;
        }
        .no-print { text-align: center; margin: 20px auto; }
        @media print {
            .no-print { display: none !important; }
            body { background: white; margin: 0; padding: 0; }
            .a4-sheet { box-shadow: none; padding: 10mm; page-break-after: always; }
            table, td, th { border: 1px solid #000 !important; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>
<?php include 'menu.php'; ?>

<div class="container mt-4">
    <h2 class="text-center">Students by Subject</h2>

    <!-- Form -->
    <form method="POST" action="" class="no-print">
        <div class="row mt-3">
            <div class="col-md-3">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" class="form-control" required onchange="this.form.submit()">
                    <option value="">-- Select --</option>
                    <?php
                    // Re-execute years query because pointer was consumed
                    $yearsResult = mysqli_query($conn, $yearsQuery);
                    while ($yearRow = mysqli_fetch_assoc($yearsResult)): ?>
                        <option value="<?= htmlspecialchars($yearRow['admission_year']); ?>" 
                            <?= ($selected_year == $yearRow['admission_year']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($yearRow['admission_year']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <?php if ($selected_year && $subjectResult): ?>
            <div class="col-md-3">
                <label for="subject_id">Subject:</label>
                <select name="subject_id" class="form-control" required onchange="this.form.submit()">
                    <option value="">-- Select --</option>
                    <?php
                    // Re-fetch subjects (mysqli_result is forward-only)
                    $subjectResult = mysqli_query($conn, "
                        SELECT DISTINCT sub.subject_id, sub.subject_name
                        FROM subjects sub
                        JOIN student_subjects ss ON sub.subject_id = ss.subject_id
                        JOIN students s ON ss.student_id = s.student_id
                        WHERE s.admission_year = '$selected_year'
                        ORDER BY sub.subject_name ASC
                    ");
                    while ($subjectRow = mysqli_fetch_assoc($subjectResult)): ?>
                        <option value="<?= htmlspecialchars($subjectRow['subject_id']); ?>" 
                            <?= ($selected_subject == $subjectRow['subject_id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($subjectRow['subject_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label>Display Mode:</label>
                <div class="btn-group w-100" role="group">
                    <?php foreach ([
                        'all' => 'All Students',
                        'assigned' => 'With Teacher',
                        'unassigned' => 'No Teacher'
                    ] as $mode => $label): ?>
                        <input type="radio" class="btn-check" name="display_mode" id="mode_<?= $mode ?>" 
                            value="<?= $mode ?>" autocomplete="off" 
                            <?= ($display_mode === $mode) ? 'checked' : '' ?> 
                            onchange="this.form.submit()">
                        <label class="btn btn-outline-primary" for="mode_<?= $mode ?>"><?= $label ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($selected_year && $selected_subject): ?>
    <!-- Stats -->
    <div class="stats-box no-print">
        Total: <strong><?= $stats['total'] ?></strong> |
        Assigned: <strong><?= $stats['assigned'] ?></strong> |
        Unassigned: <strong><?= $stats['unassigned'] ?></strong>
    </div>

    <!-- Export Button -->
    <div class="no-print text-center mb-3">
        <a href="?admission_year=<?= urlencode($selected_year) ?>&subject_id=<?= urlencode($selected_subject) ?>&export=csv" 
           class="btn btn-success btn-sm">📥 Export to CSV</a>
    </div>

    <!-- Results Table -->
    <div class="a4-sheet">
        <h4>Admission Year: <?= htmlspecialchars($selected_year); ?></h4>
        <h4>Subject: <?= htmlspecialchars($subjectName); ?></h4>
        <h5 class="text-center">
            <?php
            $modeLabels = [
                'all' => 'All Enrolled Students',
                'assigned' => 'Students WITH Teacher Assigned',
                'unassigned' => 'Students WITHOUT Teacher Assigned'
            ];
            echo htmlspecialchars($modeLabels[$display_mode] ?? '');
            ?>
        </h5>

        <?php if (!empty($studentData)): ?>
        <table>
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Teacher</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($studentData as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['roll']) ?></td>
                    <td><?= $item['teacher'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p class="text-center text-muted mt-3">
                No students match the selected criteria.
            </p>
        <?php endif; ?>
    </div>

    <!-- Print Button -->
    <div class="no-print text-center">
        <button onclick="window.print()" class="btn btn-info mt-2">🖨️ Print</button>
    </div>
    <?php endif; ?>
</div>

<script src="../js/bootstrap.min.js"></script>
</body>
</html>
