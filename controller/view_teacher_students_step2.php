<?php
include '../includes/db_connection.php';
include 'menu.php';

// Validate input
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$admission_year || !$subject_id) {
    die("Invalid admission year or subject ID.");
}

// Fetch subject name
$subject_name_query = "SELECT subject_name FROM subjects WHERE subject_id = $subject_id";
$subject_name_result = mysqli_query($conn, $subject_name_query);
$subject_row = mysqli_fetch_assoc($subject_name_result);
$subject_name = $subject_row ? $subject_row['subject_name'] : 'Unknown';

// Fetch teachers for that subject
$teachers_query = "SELECT * FROM teachers WHERE subject_id = $subject_id AND teacher_status = 'active'";
$teachers_result = mysqli_query($conn, $teachers_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Assigned Students</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <script src="../js/jquery.min.js"></script>
</head>
<body>
<div class="container mt-5">
    <h2>View Assigned Students</h2>
    <p>
        <strong>Admission Year:</strong> <?php echo htmlspecialchars($admission_year); ?><br>
        <strong>Subject:</strong> <?php echo htmlspecialchars($subject_name); ?>
    </p>

    <div class="form-group">
        <label>Select Teacher:</label>
        <select id="teacherSelect" class="form-control">
            <option value="">Select a teacher</option>
            <?php while ($teacher = mysqli_fetch_assoc($teachers_result)): ?>
                <option value="<?php echo $teacher['teacher_id']; ?>">
                    <?php echo htmlspecialchars($teacher['teacher_name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div id="studentList" class="mt-4"></div>
</div>

<script>
$(document).ready(function() {
    $('#teacherSelect').change(function() {
        const teacherId = $(this).val();
        const admissionYear = <?php echo json_encode($admission_year); ?>;
        const subjectId = <?php echo json_encode($subject_id); ?>;

        if (teacherId === '') {
            $('#studentList').html('');
            return;
        }

        $('#studentList').html('<p class="text-info">Loading students...</p>');

        $.ajax({
            url: 'fetch_assigned_students.php',
            type: 'GET',
            data: {
                teacher_id: teacherId,
                admission_year: admissionYear,
                subject_id: subjectId
            },
            success: function(response) {
                $('#studentList').html(response);
            },
            error: function() {
                $('#studentList').html('<p class="text-danger">Error loading students.</p>');
            }
        });
    });
});
</script>
</body>
</html>
