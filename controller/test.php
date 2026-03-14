<?php
ob_start(); // Start output buffering
include 'menu.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'admin') {
    die("Access denied. Please log in as an admin.");
}

// Database connection
include '../includes/db_connection.php';

// Fetch distinct admission years for all students (since admin should see all data)
$query = "SELECT DISTINCT admission_year FROM students";
$result = $conn->query($query);
$admission_years = $result->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<!-- Rest of your HTML -->

<head>
    <meta charset="UTF-8">
    <title>Admin - Select Admission Year</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Select Admission Year</h2>
        <form method="POST" action="">
            <div class="form-group">
                <label for="admission_year">Admission Year:</label>
                <select name="admission_year" class="form-control" required>
                    <option value="">Select Admission Year</option>
                    <?php foreach ($admission_years as $year): ?>
                        <option value="<?php echo htmlspecialchars($year['admission_year']); ?>">
                            <?php echo htmlspecialchars($year['admission_year']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
           
            <div class="text-center">
                <button type="submit" name="next" class="btn btn-primary">Next</button>
            </div>
        </form>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admission_year = $_POST['admission_year'];
            
            if (!empty($admission_year)) {
                // Redirect to next_page.php with the selected parameters
                header("Location: next_page.php?admission_year=$admission_year");
                exit();
            } else {
                echo "<div class='alert alert-danger mt-3'>Please select an admission year.</div>";
            }
        }
        ?>
    </div>
</body>
</html>
<?php
ob_end_flush(); // Send the output buffer
?>
