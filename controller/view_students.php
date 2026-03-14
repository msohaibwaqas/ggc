<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php';
session_start(); // Make sure session is started

// ====================
// POST → GET redirect
// ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admission_year'])) {
    $year = $_POST['admission_year'];
    header("Location: view_students.php?admission_year=" . urlencode($year));
    exit;
}

// ====================
// Selected year from GET
// ====================
$selected_year = $_GET['admission_year'] ?? null;

// ====================
// Fetch years for dropdown
// ====================
$yearsQuery = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$yearsResult = mysqli_query($conn, $yearsQuery);
if (!$yearsResult) die("Year Query Failed: " . mysqli_error($conn));

// ====================
// Sorting setup
// ====================
$sort_column = $_GET['sort'] ?? 'bise_roll_no';
$sort_order  = strtoupper($_GET['order'] ?? 'ASC');

$valid_columns = ['bise_roll_no','reg_no','name','admission_year','father_name','cnic'];
if (!in_array($sort_column, $valid_columns)) $sort_column = 'bise_roll_no';

$sort_order = $sort_order === 'DESC' ? 'DESC' : 'ASC';
$next_sort  = $sort_order === 'ASC' ? 'DESC' : 'ASC';

// ====================
// Fetch students
// ====================
$students = [];
if ($selected_year) {
    $query = "
        SELECT s.bise_roll_no, s.reg_no, s.name, s.admission_year, s.father_name, s.cnic,
               sub.subject_name, sub.subject_type
        FROM students s
        JOIN student_subjects ss ON s.student_id = ss.student_id
        JOIN subjects sub ON ss.subject_id = sub.subject_id
        WHERE s.admission_year = '$selected_year'
        ORDER BY s.$sort_column $sort_order, sub.subject_type, sub.subject_name
    ";
    $result = mysqli_query($conn, $query);
    if (!$result) die("Student Query Failed: " . mysqli_error($conn));

    while ($row = mysqli_fetch_assoc($result)) {
        $students[$row['bise_roll_no']]['info'] = [
            'reg_no' => $row['reg_no'],
            'name' => $row['name'],
            'father_name' => $row['father_name'],
            'cnic' => $row['cnic'],
            'admission_year' => $row['admission_year']
        ];

        if ($row['subject_type'] == 'compulsory') {
            $students[$row['bise_roll_no']]['compulsory'][] = $row['subject_name'];
        } else {
            $students[$row['bise_roll_no']]['elective'][] = $row['subject_name'];
        }
    }
}

// ====================
// Page Visit Log
// ====================
include 'menu.php';
$user_id = $_SESSION['user_id'] ?? 0;
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
$stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)");
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Students</title>
<link href="../css/bootstrap.min.css" rel="stylesheet">
<style>
.sort-icon::after { content: '↕'; }
.sort-asc::after  { content: '↑'; }
.sort-desc::after { content: '↓'; }
</style>
</head>
<body>
<div class="container mt-5">

<h1 class="text-center mb-4">Select Admission Year</h1>

<form method="POST" action="view_students.php">
    <div class="form-group mb-3">
        <label><strong>Select Admission Year:</strong></label>
        <select name="admission_year" class="form-control" required>
            <option value="">-- Select Year --</option>
            <?php while ($row = mysqli_fetch_assoc($yearsResult)): ?>
                <option value="<?= $row['admission_year'] ?>" <?= ($row['admission_year']==$selected_year)?'selected':'' ?>>
                    <?= $row['admission_year'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary mt-2">Next</button>
</form>

<?php if ($selected_year): ?>
    <h2 class="mt-5">Students of Admission Year: <?= $selected_year ?></h2>

    <!-- CSV Button Visible -->
    <a href="download_students_csv.php?admission_year=<?= urlencode($selected_year) ?>" 
       class="btn btn-success mb-3">Download CSV</a>

    <?php if (!empty($students)): ?>
        <table class="table table-bordered">
            <thead class="thead-dark">
                <tr>
                    <?php
                    function th($label,$col,$current,$order,$year,$next_sort){
                        $icon = $current==$col ? ($order=='ASC'?'sort-asc':'sort-desc'):'sort-icon';
                        return "<th><a href='?sort=$col&order=$next_sort&admission_year=$year' class='text-white text-decoration-none'>$label <span class='$icon'></span></a></th>";
                    }
                    echo th('Bise Roll No','bise_roll_no',$sort_column,$sort_order,$selected_year,$next_sort);
                    echo th('College Roll No','reg_no',$sort_column,$sort_order,$selected_year,$next_sort);
                    echo th('Student Name','name',$sort_column,$sort_order,$selected_year,$next_sort);
                    echo th('Father Name','father_name',$sort_column,$sort_order,$selected_year,$next_sort);
                    echo th('Contact No','cnic',$sort_column,$sort_order,$selected_year,$next_sort);
                    echo th('Year','admission_year',$sort_column,$sort_order,$selected_year,$next_sort);
                    ?>
                    <th colspan="5">Compulsory Subjects</th>
                    <th colspan="3">Elective Subjects</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($students as $roll=>$st): ?>
                <tr>
                    <td><?= $roll ?></td>
                    <td><?= $st['info']['reg_no'] ?></td>
                    <td><?= $st['info']['name'] ?></td>
                    <td><?= $st['info']['father_name'] ?></td>
                    <td><?= $st['info']['cnic'] ?></td>
                    <td><?= $st['info']['admission_year'] ?></td>
                    <?php
                    $comp = $st['compulsory'] ?? [];
                    for($i=0;$i<5;$i++) echo "<td>".($comp[$i]??'')."</td>";
                    $elect = $st['elective'] ?? [];
                    for($i=0;$i<3;$i++) echo "<td>".($elect[$i]??'')."</td>";
                    ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-center text-danger mt-4">No students found for this year.</p>
    <?php endif; ?>

<?php endif; ?>

</div>
</body>
</html>

