<?php
include 'menu.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connection.php';

// Fetch unique admission years from the students table
$query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$yearsResult = $conn->query($query);

// Fetch unique subject names and IDs from test_results with a join on the subjects table
$querySubjects = "
    SELECT DISTINCT tr.subject_id, sub.subject_name 
    FROM test_results tr
    JOIN subjects sub ON tr.subject_id = sub.subject_id
    ORDER BY sub.subject_name";
$subjectsResult = $conn->query($querySubjects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Year and Subject</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Select Admission Year and Subject Test</h2>
        <form method="POST" action="process_selection.php">
            <div class="form-group">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" class="form-control" required>
                    <option value="">Select Admission Year</option>
                    <?php while ($year = $yearsResult->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($year['admission_year']); ?>">
                            <?= htmlspecialchars($year['admission_year']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="subject_id">Subject Test:</label>
                <select name="subject_id" class="form-control" required>
                    <option value="">Select Subject Test</option>
                    <?php while ($subject = $subjectsResult->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($subject['subject_id']); ?>">
                            <?= htmlspecialchars($subject['subject_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-primary">Next</button>
            </div>
        </form>
    </div>
</body>
</html>

