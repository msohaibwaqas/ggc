<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'admin') {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Menu</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Your custom styles (optional) -->
    <link href="../css/style.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" 
                    aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav">

                    <!-- Students Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="studentsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Students
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="studentsDropdown">
                            <li><a class="dropdown-item" href="add_student.php">Add Student</a></li>
                            <li><a class="dropdown-item" href="missing_subject.php">Subject Missing</a></li>
                            <li><a class="dropdown-item" href="update_student.php">Update Student</a></li>
                            <li><a class="dropdown-item" href="update_students.php">Update Students</a></li>
                            <li><a class="dropdown-item" href="subject_enrollment_report.php">Subject Enrollment</a></li>
                            <li><a class="dropdown-item" href="upload_student.php">Upload Students</a></li>
                            <li><a class="dropdown-item" href="delete_student.php">Delete Students</a></li>
                        </ul>
                    </li>

                    <!-- Controller Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="controllerDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Controller
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="controllerDropdown">
                            <li><a class="dropdown-item" href="view_students.php">View Students</a></li>
                            <li><a class="dropdown-item" href="students_by_subject.php">Subject Students</a></li>
                            <li><a class="dropdown-item" href="students_group_by_stream.php">Group Students</a></li>
                            <li><a class="dropdown-item" href="studen_with_teacher.php">Students With Teachers</a></li>
                            <li><a class="dropdown-item" href="submit_dues.php">Student Dues</a></li>
                            <li><a class="dropdown-item" href="view_dues.php">Dues Paid</a></li>
                            <li><a class="dropdown-item" href="open.php">Free Students</a></li>
                        </ul>
                    </li>

                    <!-- Teachers Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="teachersDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Teachers
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="teachersDropdown">
                            <li><a class="dropdown-item" href="view_teachers.php">View Teachers</a></li>
                            <li><a class="dropdown-item" href="add_teacher.php">Add Teacher</a></li>
                            <li><a class="dropdown-item" href="view_teacher_students_step1.php">View Teacher Roll Numbers</a></li>
                            <li><a class="dropdown-item" href="award-list-step1.php">Award List</a></li>
                            <li><a class="dropdown-item" href="assign_teacher.php">Assign Teacher</a></li>
                            <li><a class="dropdown-item" href="whole_teacher_student.php">Teacher Students</a></li>
                            <li><a class="dropdown-item" href="unasign_students.php">Unassign Students</a></li>
                        </ul>
                    </li>

                    <!-- Results Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="resultsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Results
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="resultsDropdown">
                            <li><a class="dropdown-item" href="view_results.php">View Results</a></li>
                            <li><a class="dropdown-item" href="update_results.php">Add Student Result</a></li>
                            <li><a class="dropdown-item" href="add_results.php">Add Multiple Results</a></li>
                            <li><a class="dropdown-item" href="teacher_result.php">Teacher Results</a></li>
                            <li><a class="dropdown-item" href="result_report.php">Result Report</a></li>
                            <li><a class="dropdown-item" href="college_result.php">College Result</a></li>
                        </ul>
                    </li>

                    <!-- Users Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="usersDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Users
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="usersDropdown">
                            <li><a class="dropdown-item" href="add_user.php">Add User</a></li>
                            <li><a class="dropdown-item" href="manage_users.php">Manage Users</a></li>
                            <li><a class="dropdown-item" href="active.php">Users Activity</a></li>
                            <li><a class="dropdown-item" href="reset_passwords.php">Reset Password</a></li>
                        </ul>
                    </li>

                    <!-- Other Links -->
                    <li class="nav-item">
                        <a class="nav-link" href="next_page.php">Test Results</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>

                </ul>
            </div>
        </div>
    </nav>

    <!-- Bootstrap 5 Bundle JS (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
