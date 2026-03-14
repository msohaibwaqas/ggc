<?php
include 'menu.php';
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

// Get the admission year and subject ID from the query parameters
$admission_year = $_GET['admission_year'];
$subject_id = $_GET['subject_id'];

// Fetch test dates for the logged-in teacher
$logged_in_user_id = $_SESSION['user_id'];
$query = "SELECT DISTINCT test_date, t_total_marks FROM test_results 
          WHERE teacher_id = (SELECT teacher_id FROM teachers WHERE user_id = ?) 
          AND subject_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $logged_in_user_id, $subject_id);
$stmt->execute();
$result = $stmt->get_result();
$test_dates = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Show Test Records</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Select Test Date</h2>
        <form method="GET" action="show_test_records.php">
            <div class="form-group">
                <label for="test_date">Test Date:</label>
                <select name="test_date" class="form-control" required>
                    <option value="">Select Test Date</option>
                    <?php foreach ($test_dates as $test): ?>
                        <option value="<?php echo htmlspecialchars($test['test_date']); ?>">
                            <?php echo htmlspecialchars($test['test_date']) . " (Total Marks: " . htmlspecialchars($test['t_total_marks']) . ")"; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <input type="hidden" name="admission_year" value="<?php echo htmlspecialchars($admission_year); ?>">
            <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_id); ?>">
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary">Show Records</button>
            </div>
        </form>
    </div>
</body>
</html>

