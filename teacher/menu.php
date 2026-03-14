<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
      header("Location: ../index.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role === 'teacher') {
    // Code for admin
} else {
    // Handle unexpected role
    header("Location: ../index.php"); // or redirect to an error page
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Menu</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <a class="navbar-brand" href="index.php">Dashboard</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
       		<li class="nav-item">
                    <a class="nav-link" href="attendance.php">Attendance</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="summary.php">Attendance Records</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="select_year.php">Test Records</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="change_credentials.php">Change Passwod</a>
                    <li class="nav-item">
                    <a class="nav-link" href="teacher_result.php">Results</a>
                </li>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">Logout</a>
                </li>
        </nav>
        </div>

    <!-- Bootstrap JS and dependencies -->
     <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

