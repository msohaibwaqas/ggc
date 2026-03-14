<?php
include 'menu.php';
include '../includes/db_connection.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_year = $_POST['admission_year'];
    $subject_id = $_POST['subject_id'];

    // Query to get test dates for the selected admission year and subject
    $query = "
        SELECT DISTINCT tr.test_date
        FROM test_results tr
        JOIN students s ON tr.student_id = s.student_id
        WHERE s.admission_year = ? AND tr.subject_id = ?
        ORDER BY tr.test_date";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $admission_year, $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch and display test dates for selection
    $test_dates = [];
    while ($row = $result->fetch_assoc()) {
        $test_dates[] = $row['test_date'];
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Test Date</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Select Test Date</h2>
        <form method="POST" action="show_test_results.php">
            <input type="hidden" name="admission_year" value="<?= htmlspecialchars($admission_year); ?>">
            <input type="hidden" name="subject_id" value="<?= htmlspecialchars($subject_id); ?>">
            <div class="form-group">
                <label for="test_date">Test Date:</label>
                <select name="test_date" class="form-control" required>
                    <option value="">Select Test Date</option>
                    <?php foreach ($test_dates as $date): ?>
                        <option value="<?= htmlspecialchars($date); ?>">
                            <?= htmlspecialchars($date); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-primary">Next</button>
            </div>
        </form>
    </div>
</body>
</html>
