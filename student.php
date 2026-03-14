<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include('includes/db_connection.php');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Info and Analytics</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="container mt-4">
    <a href="index.php">
    <h1 class="text-center mb-4">College - Student Info and Analytics</h1>
    </a>
    <!-- Form to select admission year and roll number -->
    <form method="post" action="" class="form-inline d-flex justify-content-between">
        <div class="form-group mb-2">
            <label for="admission_year" class="mr-2">Admission Year:</label>
            <select name="admission_year" id="admission_year" class="form-control">
                <?php
                // Fetch distinct admission years
                $query_years = "SELECT DISTINCT admission_year FROM students";
                $result_years = mysqli_query($conn, $query_years);
                while ($year = mysqli_fetch_assoc($result_years)) {
                    echo "<option value='" . $year['admission_year'] . "'>" . $year['admission_year'] . "</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group mb-2">
            <label for="bise_roll_no" class="mr-2">Roll No:</label>
            <input type="text" name="bise_roll_no" id="bise_roll_no" class="form-control" required>
        </div>

        <button type="submit" name="next" class="btn btn-primary mb-2">Search</button>
    </form>

    <?php
    // Handle form submission and fetch student details
    if (isset($_POST['next'])) {
        $admission_year = $_POST['admission_year'];
        $roll_no = $_POST['bise_roll_no'];

        if (!empty($admission_year) && !empty($roll_no)) {
            // Query to fetch student data based on admission year and roll number
            $query_student = "SELECT * FROM students WHERE bise_roll_no = '$roll_no' AND admission_year = '$admission_year'";
            $result_student = mysqli_query($conn, $query_student);

            if (mysqli_num_rows($result_student) > 0) {
                $student = mysqli_fetch_assoc($result_student);
                echo "<div class='card p-3 mb-4'>
                        <p><strong>BISE Roll No:</strong> {$student['bise_roll_no']}</p>
                        <p><strong>Collge Roll No:</strong> {$student['reg_no']}</p>
                        <p><strong>Student Name:</strong> {$student['name']}</p>
                        <p><strong>Father Name:</strong> {$student['father_name']}</p>
                        <p><strong>Contact No.:</strong> {$student['cnic']}</p>
                        <p><strong>Admission Year:</strong> {$student['admission_year']}</p>
                        <p><strong>Admission Status:</strong> {$student['enrollment_status']}</p> 
                    </div>";

                // Fetch subjects, marks, and attendance data
                $query_subjects = "
                    SELECT sub.subject_name, t.teacher_name, sub.total_marks, r.marks_obtained, 
                        SUM(CASE WHEN a.attendance_status = 'present' THEN 1 ELSE 0 END) AS student_attendance
                    FROM student_subjects ss
                    JOIN subjects sub ON ss.subject_id = sub.subject_id
                    LEFT JOIN student_teacher_assignments sta ON ss.student_id = sta.student_id AND ss.subject_id = sta.subject_id
                    LEFT JOIN teachers t ON sta.teacher_id = t.teacher_id
                    LEFT JOIN results r ON r.bise_roll_no = '{$student['bise_roll_no']}' AND r.subject_id = sub.subject_id
                    LEFT JOIN attendance a ON a.student_id = ss.student_id AND a.subject_id = sub.subject_id
                    WHERE ss.student_id = '{$student['student_id']}'
                    GROUP BY sub.subject_name, t.teacher_name, sub.total_marks, r.marks_obtained
                    ORDER BY sub.subject_name";

                $result_subjects = mysqli_query($conn, $query_subjects);

                if (mysqli_num_rows($result_subjects) > 0) {
                    echo "<table class='table table-bordered'>
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Total Marks</th>
                                    <th>Marks Obtained</th>
                                    <th>Student Attendance Days</th>
                                </tr>
                            </thead>
                            <tbody>";
                    $subject_names = [];
                    $total_marks = [];
                    $obtained_marks = [];
                    $student_attendance = [];
                    while ($subject = mysqli_fetch_assoc($result_subjects)) {
                        $subject_names[] = $subject['subject_name'];
                        $total_marks[] = $subject['total_marks'];
                        $obtained_marks[] = $subject['marks_obtained'];
                        $student_attendance[] = $subject['student_attendance'];

                        echo "<tr>
                                <td>{$subject['subject_name']}</td>
                                <td>{$subject['teacher_name']}</td>
                                <td>{$subject['total_marks']}</td>
                                <td>{$subject['marks_obtained']}</td>
                                <td>{$subject['student_attendance']}</td>
                              </tr>";
                    }
                    echo "</tbody></table>";
                } else {
                    echo "<div class='alert alert-warning'>No subjects found for this student.</div>";
                }

                // Display charts
                echo "<canvas id='marksChart' width='400' height='200'></canvas>
                      <canvas id='attendanceChart' width='400' height='200'></canvas>
                      <script>
                          var ctxMarks = document.getElementById('marksChart').getContext('2d');
                          var marksChart = new Chart(ctxMarks, {
                              type: 'line',
                              data: {
                                  labels: " . json_encode($subject_names) . ",
                                  datasets: [{
                                      label: 'Total Marks',
                                      data: " . json_encode($total_marks) . ",
                                      borderColor: 'rgba(75, 192, 192, 1)',
                                      fill: false
                                  }, {
                                      label: 'Marks Obtained',
                                      data: " . json_encode($obtained_marks) . ",
                                      borderColor: 'rgba(255, 99, 132, 1)',
                                      fill: false
                                  }]
                              },
                              options: {
                                  scales: {
                                      x: {
                                          title: {
                                              display: true,
                                              text: 'Subjects'
                                          }
                                      },
                                      y: {
                                          beginAtZero: true,
                                          title: {
                                              display: true,
                                              text: 'Marks'
                                          }
                                      }
                                  }
                              }
                          });

                          var ctxAttendance = document.getElementById('attendanceChart').getContext('2d');
                          var attendanceChart = new Chart(ctxAttendance, {
                              type: 'line',
                              data: {
                                  labels: " . json_encode($subject_names) . ",
                                  datasets: [{
                                      label: 'Student Attendance Days',
                                      data: " . json_encode($student_attendance) . ",
                                      borderColor: 'rgba(255, 159, 64, 1)',
                                      fill: false
                                  }]
                              },
                              options: {
                                  scales: {
                                      x: {
                                          title: {
                                              display: true,
                                              text: 'Subjects'
                                          }
                                      },
                                      y: {
                                          beginAtZero: true,
                                          title: {
                                              display: true,
                                              text: 'Attendance Days'
                                          }
                                      }
                                  }
                              }
                          });
                      </script>";
            } else {
                echo "<div class='alert alert-danger'>No student found with the provided roll number and year.</div>";
            }
        } else {
            echo "<div class='alert alert-warning'>Please fill in both the admission year and roll number.</div>";
        }
    }
    ?>

</div>
<!-- Footer Section -->
<footer class="footer bg-dark text-white mt-5">
    <div class="container text-center">
        <div class="col-md-6 mx-auto">
            <a href="https://www.facebook.com/m.sohaib.waqas">
                <p>&copy; <?php echo date("Y"); ?> Sohaib Waqas. All rights reserved.</p>
            </a>
        </div>
    </div>
</footer>
<script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>
