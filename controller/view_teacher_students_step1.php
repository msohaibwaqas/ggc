<?php
include '../includes/db_connection.php';
include 'menu.php';
// Fetch all distinct admission years
$years_query = "SELECT DISTINCT admission_year FROM students ORDER BY admission_year DESC";
$years_result = mysqli_query($conn, $years_query);

// Fetch all subjects
$subjects_query = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name ASC";
$subjects_result = mysqli_query($conn, $subjects_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Year & Subject</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Select Admission Year and Subject</h2>
    <form method="GET" action="view_teacher_students_step2.php">
        <div class="form-group">
            <label>Admission Year:</label>
            <select name="admission_year" class="form-control" required>
                <option value="">Select Year</option>
                <?php while ($year = mysqli_fetch_assoc($years_result)): ?>
                    <option value="<?php echo $year['admission_year']; ?>">
                        <?php echo htmlspecialchars($year['admission_year']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group mt-3">
            <label>Subject:</label>
            <select name="subject_id" class="form-control" required>
                <option value="">Select Subject</option>
                <?php while ($sub = mysqli_fetch_assoc($subjects_result)): ?>
                    <option value="<?php echo $sub['subject_id']; ?>">
                        <?php echo htmlspecialchars($sub['subject_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary mt-3">Next</button>
    </form>
</div>
</body>
</html>

