<?php
include '../includes/db_connection.php';

$teacher_id = $_GET['teacher_id'] ?? null;
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$teacher_id || !$admission_year || !$subject_id) {
    echo '<p class="text-danger">Invalid request.</p>';
    exit;
}

$base = ($admission_year % 100) * 10000;

// Fetch teacher and subject names
$teacher_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT teacher_name FROM teachers WHERE teacher_id = $teacher_id"))['teacher_name'] ?? '';
$subject_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT subject_name FROM subjects WHERE subject_id = $subject_id"))['subject_name'] ?? '';

// Fetch assigned students
$query = "
    SELECT s.bise_roll_no
    FROM student_teacher_assignments sta
    JOIN students s ON sta.student_id = s.student_id
    WHERE sta.teacher_id = $teacher_id
    AND sta.subject_id = $subject_id
    AND s.admission_year = '$admission_year'
    ORDER BY s.bise_roll_no ASC
";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo '<p class="text-danger">No students assigned to this teacher for the selected year and subject.</p>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Award List Print</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            #printBtn { display: none; }
            body { margin: 1cm; }
        }
        h3, h5 { text-align: center; margin: 0; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #000;
            text-align: center;
            padding: 6px;
            width: 16.6%;
        }
    </style>
</head>
<body>
    <div class="d-flex justify-content-between align-items-center">
        <button id="printBtn" class="btn btn-secondary btn-sm" onclick="window.print()">🖨 Print</button>
    </div>

    <div class="text-center">
        <h3>Govt. Graduate College Chishtian</h3>
        <h5>Award List</h5>
        <p><strong>Teacher:</strong> <?php echo htmlspecialchars($teacher_name); ?> |
           <strong>Subject:</strong> <?php echo htmlspecialchars($subject_name); ?> |
           <strong>Year:</strong> <?php echo htmlspecialchars($admission_year); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Marks</th>
                <th>Roll No</th>
                <th>Marks</th>
                <th>Roll No</th>
                <th>Marks</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $colCount = 0;
        echo "<tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            $roll_no = (int)$row['bise_roll_no'];
            $final_roll = $roll_no - $base;

            echo "<td>$final_roll</td><td></td>";
            $colCount += 2;
            if ($colCount % 6 == 0) echo "</tr><tr>";
        }
        while ($colCount % 6 != 0) {
            echo "<td></td>";
            $colCount++;
        }
        echo "</tr>";
        ?>
        </tbody>
    </table>
</body>
</html>

