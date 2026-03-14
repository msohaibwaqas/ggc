<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php';
include 'menu.php'; 

// Fetch all distinct admission years from the database
$yearsQuery = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$yearsResult = mysqli_query($conn, $yearsQuery);

if (!$yearsResult) {
    die("Query Failed: " . mysqli_error($conn));
}

// If form is submitted, get selected admission year
$selected_year = isset($_POST['admission_year']) ? $_POST['admission_year'] : null;

$students = [];
if ($selected_year) {
    // Fetch students, subjects, and assigned teachers for the selected admission year
    $query = "
    SELECT s.bise_roll_no, s.reg_no, s.name, s.admission_year, 
           sub.subject_name, sub.subject_type, t.teacher_name
    FROM students s
    JOIN student_subjects ss ON s.student_id = ss.student_id
    JOIN subjects sub ON ss.subject_id = sub.subject_id
    LEFT JOIN student_teacher_assignments sta ON s.student_id = sta.student_id AND sub.subject_id = sta.subject_id
    LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
    WHERE s.admission_year = '$selected_year'
    ORDER BY s.bise_roll_no ASC, sub.subject_type ASC, sub.subject_name ASC
    ";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("Query Failed: " . mysqli_error($conn));
    }

    // Organize data into a student-subject array with compulsory and elective subjects
    while ($row = mysqli_fetch_assoc($result)) {
        $bise_roll_no = $row['bise_roll_no'];
        $students[$bise_roll_no]['info'] = [
            'reg_no' => $row['reg_no'],
            'name' => $row['name'],
            'admission_year' => $row['admission_year']
        ];

        // Sort subjects and teachers into compulsory/elective
        if ($row['subject_type'] == 'compulsory') {
            $students[$bise_roll_no]['compulsory'][] = [
                'subject_name' => $row['subject_name'],
                'teacher_name' => $row['teacher_name']
            ];
        } else {
            $students[$bise_roll_no]['elective'][] = [
                'subject_name' => $row['subject_name'],
                'teacher_name' => $row['teacher_name']
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students by Admission Year</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']); // Get current page name

// Log the page visit
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
    <div class="container mt-5">
        <h1 class="text-center">Select Admission Year</h1>
        <!-- Form to select admission year -->
        <form method="POST" action="" class="mt-4">
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">-- Select Year --</option>
                    <?php while ($yearRow = mysqli_fetch_assoc($yearsResult)): ?>
                        <option value="<?= $yearRow['admission_year']; ?>" <?= ($selected_year == $yearRow['admission_year']) ? 'selected' : ''; ?>>
                            <?= $yearRow['admission_year']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Next</button>
        </form>

        <?php if (isset($selected_year)): ?>
            <h2 class="mt-4">Students of Admission Year: <?= $selected_year ?></h2>

            <?php if (!empty($students)): ?>
                <table class="table table-bordered mt-3">
                    <thead class="thead-dark">
                        <tr>
                            <th>Bise Roll No</th>
                            <th>College Roll No</th>
                            <th>Student Name</th>
                            <th>Admission Year</th>
                            <th colspan="5">Compulsory Subjects (Teacher)</th>
                            <th colspan="3">Elective Subjects (Teacher)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $bise_roll_no => $student): ?>
                            <tr>
                                <td><?= $bise_roll_no; ?></td>
                                <td><?= $student['info']['reg_no']; ?></td>
                                <td><?= $student['info']['name']; ?></td>
                                <td><?= $student['info']['admission_year']; ?></td>

                                <!-- Display compulsory subjects and teachers -->
                                <?php
                                $compulsory = isset($student['compulsory']) ? $student['compulsory'] : [];
                                for ($i = 0; $i < 5; $i++): ?>
                                    <td><?= isset($compulsory[$i]) ? $compulsory[$i]['subject_name'] . " (" . $compulsory[$i]['teacher_name'] . ")" : ''; ?></td>
                                <?php endfor; ?>

                                <!-- Display elective subjects and teachers -->
                                <?php
                                $elective = isset($student['elective']) ? $student['elective'] : [];
                                for ($i = 0; $i < 3; $i++): ?>
                                    <td><?= isset($elective[$i]) ? $elective[$i]['subject_name'] . " (" . $elective[$i]['teacher_name'] . ")" : ''; ?></td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-danger mt-3">No students found for the selected admission year.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>
