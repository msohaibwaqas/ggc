<?php
// Define the base URL properly
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/ggc/';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome Page</title>
    
    <!-- Include Bootstrap CSS -->
   <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container text-center mt-5">
        <h1 class="mb-4">Welcome to Govt. Graduate College Chishtian</h1>

        <!-- Menu links -->
        <div class="d-flex justify-content-center">
            <a href="<?= $base_url; ?>student/index.php" class="btn btn-primary mx-2">Student</a>
            <a href="<?= $base_url; ?>teacher/index.php" class="btn btn-success mx-2">Teacher</a>
            <a href="<?= $base_url; ?>controller/login.php" class="btn btn-info mx-2">Controller</a>
        </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

