<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../includes/db_connection.php');

if (isset($_POST['next'])) {
    $admission_year = $_POST['admission_year'];
    $roll_no = $_POST['bise_roll_no'];

    // Check if both year and roll number are provided
    if (!empty($admission_year) && !empty($roll_no)) {
        // Fetch student details
        $query_student = "SELECT * FROM students WHERE bise_roll_no = '$roll_no' AND admission_year = '$admission_year'";
        $result_student = mysqli_query($conn, $query_student);

        echo "<div class='container mt-5 text-center'>";
        if (mysqli_num_rows($result_student) > 0) {
            $student = mysqli_fetch_assoc($result_student);

            echo "<h3 class='mb-4'>Student Details</h3>";
            echo "<p><strong>Name:</strong> " . $student['name'] . "</p>";
            echo "<p><strong>BISE Roll No:</strong> " . $student['bise_roll_no'] . "</p>";
            echo "<p><strong>Admission Year:</strong> " . $student['admission_year'] . "</p>";

            // Fetch enrolled subjects, assigned teachers, and results
            $query_subjects = "
                SELECT sub.subject_name, teacher_name AS teacher_name, sub.total_marks, 
                       r.marks_obtained, r.result_status
                FROM student_subjects ss
                JOIN subjects sub ON ss.subject_id = sub.subject_id
                LEFT JOIN student_teacher_assignments sta ON ss.student_id = sta.student_id AND ss.subject_id = sta.subject_id
                LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
                LEFT JOIN results r ON bise_roll_no = '" . $student['bise_roll_no'] . "' AND r.subject_id = sub.subject_id
                WHERE ss.student_id = '" . $student['student_id'] . "'
                ORDER BY sub.subject_name
            ";
            $result_subjects = mysqli_query($conn, $query_subjects);

            if (mysqli_num_rows($result_subjects) > 0) {
                echo "<h3 class='mt-5'>Enrolled Subjects, Assigned Teachers, and Results</h3>";
                echo "<div class='table-responsive'>
                        <table class='table table-bordered mt-3'>
                        <thead class='thead-dark'>
                        <tr>
                            <th>Subject Name</th>
                            <th>Assigned Teacher</th>
                            <th>Total Marks</th>
                            <th>Marks Obtained</th>
                            <th>Result Status</th>
                        </tr>
                        </thead>
                        <tbody>";
                while ($subject = mysqli_fetch_assoc($result_subjects)) {
                    echo "<tr>
                            <td>" . $subject['subject_name'] . "</td>
                            <td>" . (!empty($subject['teacher_name']) ? $subject['teacher_name'] : 'N/A') . "</td>
                            <td>" . (!empty($subject['total_marks']) ? $subject['total_marks'] : 'N/A') . "</td>
                            <td>" . (!empty($subject['marks_obtained']) ? $subject['marks_obtained'] : 'N/A') . "</td>
                            <td>" . (!empty($subject['result_status']) ? $subject['result_status'] : 'N/A') . "</td>
                          </tr>";
                }
                echo "</tbody></table></div>";
            } else {
                echo "<div class='alert alert-warning'>No subjects found for this student.</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>No student found with the provided roll number and admission year.</div>";
        }
        echo "</div>"; // Closing container div
    } else {
        echo "<div class='container mt-5 text-center'><div class='alert alert-warning'>Please provide both admission year and BISE roll number.</div></div>";
    }
}

// Fetch admission years for dropdown
$query_years = "SELECT DISTINCT admission_year FROM students";
$result_years = mysqli_query($conn, $query_years);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information System</title>
    
    <!-- Include your custom styles and Bootstrap -->
    <link rel="stylesheet" href="../css/style.css">
    <link href="../css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <!-- Include base.php -->

 <h1 class="mb-4">Welcome to Govt. Graduate College Chishtian</h1>
 
    <div class="container mt-5">
        <form method="post" action="" class="p-4 border rounded shadow-sm">
            <div class="form-group">
                <label for="admission_year">Select Admission Year:</label>
                <select name="admission_year" id="admission_year" class="form-control">
                    <?php
                    while ($year = mysqli_fetch_assoc($result_years)) {
                        echo "<option value='" . $year['admission_year'] . "'>" . $year['admission_year'] . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="bise_roll_no">Enter BISE Roll No:</label>
                <input type="text" name="bise_roll_no" id="bise_roll_no" class="form-control">
            </div>

            <button type="submit" name="next" class="btn btn-primary">Next</button>
        </form>
    </div>
    <footer class="footer bg-dark text-white mt-5">
    <div class="container text-center">
        <div class="col-md-6 mx-auto">
            <a href="https://www.facebook.com/m.sohaib.waqas">
                <p>&copy; <?php echo date("Y"); ?> Sohaib Waqas. All rights reserved.</p>
            </a>
        </div>
    </div>
</footer>


    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

