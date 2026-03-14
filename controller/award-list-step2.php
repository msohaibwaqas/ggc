<?php
include '../includes/db_connection.php';
include 'menu.php';
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$admission_year || !$subject_id) {
    die("Invalid request.");
}

// Fetch subject name
$subject_query = mysqli_query($conn, "SELECT subject_name FROM subjects WHERE subject_id = $subject_id");
$subject = mysqli_fetch_assoc($subject_query)['subject_name'] ?? '';

// Fetch active teachers for subject
$teachers_query = "SELECT * FROM teachers WHERE subject_id = $subject_id AND teacher_status = 'active'";
$teachers_result = mysqli_query($conn, $teachers_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Award List - Step 2</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <script src="../js/jquery.min.js"></script>

    <style>
        /* Hide UI elements when printing */
        @media print {
            #teacherForm,
            h2 {
                display: none !important;
            }
        }
    </style>
</head>
<body class="p-4">
<div class="container mt-4">
    <h2>Award List - Step 2</h2>

    <!-- Teacher selection form (hidden in print) -->
    <form id="teacherForm" class="mb-4">
        <input type="hidden" name="admission_year" value="<?php echo $admission_year; ?>">
        <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">

        <div class="form-group mb-3">
            <label for="teacher_id">Select Teacher:</label>
            <select name="teacher_id" id="teacher_id" class="form-control" required>
                <option value="">Select a teacher</option>
                <?php while ($teacher = mysqli_fetch_assoc($teachers_result)): ?>
                    <option value="<?php echo $teacher['teacher_id']; ?>"><?php echo $teacher['teacher_name']; ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Generate Award List</button>
    </form>

    <div id="result" class="mt-5"></div>
</div>

<script>
$('#teacherForm').on('submit', function(e) {
    e.preventDefault();
    $.get('print_award_list.php', $(this).serialize(), function(data) {
        $('#result').html(data);
    });
});
</script>
</body>
</html>

