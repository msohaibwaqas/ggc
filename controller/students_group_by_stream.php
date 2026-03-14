<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php';

// Fetch all distinct admission years
$yearsQuery = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$yearsResult = mysqli_query($conn, $yearsQuery);

// Handle form
$selected_year = isset($_POST['admission_year']) ? $_POST['admission_year'] : null;

// Function to classify group based on elective subjects
function classifyGroup($subjects) {
    $subs = array_map('strtolower', $subjects);
    sort($subs);

    $has = function($sub) use ($subs) {
        foreach ($subs as $s) {
            if (strpos($s, strtolower($sub)) !== false) return true;
        }
        return false;
    };

    if ($has('biology') && $has('physics') && $has('chemistry')) {
        return 'Pre-Medical';
    }
    if ($has('math') && $has('physics') && $has('chemistry')) {
        return 'Pre-Engineering';
    }
    if ($has('math') && $has('computer')) {
        return 'ICS';
    }
    if ($has('computer')) {
        return 'FA-IT';
    }
    return 'FA';
}

$groups = [];

if ($selected_year) {
    // Fetch students and their elective subjects
    $query = "
        SELECT s.student_id, s.name, s.father_name, s.bise_roll_no, s.admission_year,
               GROUP_CONCAT(sub.subject_name SEPARATOR ', ') AS electives
        FROM students s
        JOIN student_subjects ss ON s.student_id = ss.student_id
        JOIN subjects sub ON ss.subject_id = sub.subject_id
        WHERE s.admission_year = '$selected_year' AND sub.subject_type = 'elective'
        GROUP BY s.student_id
        ORDER BY s.bise_roll_no ASC
    ";

    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $subjects = explode(', ', $row['electives']);
            $group = classifyGroup($subjects);
            $groups[$group][] = [
                'roll_no' => $row['bise_roll_no'],
                'name' => $row['name'],
                'father_name' => $row['father_name'],
                'subjects' => $row['electives']
            ];
        }
    }
}

// Log user activity
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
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
    <title>Students Grouped by Stream</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            background: white;
            margin: 15px auto;
            padding: 15mm;
            box-shadow: 0 0 5px rgba(0,0,0,0.2);
        }
        h2, h4 {
            text-align: center;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #000;
            text-align: center;
            padding: 5px;
            font-size: 14px;
        }
        thead {
            background: #000;
            color: white;
        }
        .group-title {
            background: #343a40;
            color: white;
            padding: 8px;
            text-align: center;
            margin-top: 20px;
            font-size: 18px;
            border-radius: 4px;
        }
        @media print {
            .no-print { display: none; }
            body {
                background: white;
                margin: 0;
                padding: 0;
            }
            .a4-sheet {
                box-shadow: none;
                page-break-after: always;
                padding: 10mm;
            }
            table, td, th {
                border: 1px solid #000 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            thead {
                display: table-header-group;
            }
        }
    </style>
</head>
<body>
<?php include 'menu.php'; ?>

<div class="container mt-4">
    <h2>Group Students Year-wise by Stream</h2>

    <form method="POST" class="no-print">
        <div class="row mt-3">
            <div class="col-md-5">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">-- Select Year --</option>
                    <?php while ($yearRow = mysqli_fetch_assoc($yearsResult)): ?>
                        <option value="<?= htmlspecialchars($yearRow['admission_year']); ?>"
                            <?= ($selected_year == $yearRow['admission_year']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($yearRow['admission_year']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Show</button>
            </div>
        </div>
    </form>

    <?php if ($selected_year): ?>
    <div class="a4-sheet mt-4">
        <h4>Admission Year: <?= htmlspecialchars($selected_year); ?></h4>

        <?php if (!empty($groups)): ?>
            <?php foreach ($groups as $group_name => $students): ?>
                <div class="group-title"><?= htmlspecialchars($group_name); ?> (<?= count($students); ?> Students)</div>
                <table class="mt-2">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Elective Subjects</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['roll_no']); ?></td>
                                <td><?= htmlspecialchars($s['name']); ?></td>
                                <td><?= htmlspecialchars($s['father_name']); ?></td>
                                <td><?= htmlspecialchars($s['subjects']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-danger text-center mt-3">No students found for the selected year.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<div class="no-print text-center mb-4">
    <button onclick="window.print()" class="btn btn-success mt-3">🖨️ Print Page</button>
</div>

<script src="../js/bootstrap.min.js"></script>
</body>
</html>
