<?php
include '../includes/db_connection.php';
include 'menu.php';
// Fetch all subjects for dropdown
$subjects_query = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name";
$subjects_result = mysqli_query($conn, $subjects_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Award List - Step 1</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container mt-4">
        <h2>Award List - Step 1</h2>
        <form method="GET" action="award-list-step2.php">
            <div class="form-group mb-3">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control" required>
                    <option value="">Select Year</option>
                    <?php
                    $years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
                    $years_result = mysqli_query($conn, $years_query);
                    while ($row = mysqli_fetch_assoc($years_result)) {
                        echo "<option value='{$row['admission_year']}'>{$row['admission_year']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group mb-3">
                <label for="subject_id">Select Subject:</label>
                <select name="subject_id" id="subject_id" class="form-control" required>
                    <option value="">Select Subject</option>
                    <?php while ($subject = mysqli_fetch_assoc($subjects_result)): ?>
                        <option value="<?php echo $subject['subject_id']; ?>"><?php echo $subject['subject_name']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Next →</button>
        </form>
    </div>
</body>
</html>

