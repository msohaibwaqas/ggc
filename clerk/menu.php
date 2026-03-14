<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Check user role
$user_role = $_SESSION['user_role'];
if ($user_role !== 'clerk') {
    header("Location: ../index.php"); 
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clerk Dashboard Menu</title>
  <link href="../css/bootstrap.min.css" rel="stylesheet">
  <style>
    .navbar {
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .dropdown-menu a:hover {
      background-color: #f1f1f1;
    }
    .nav-link {
      font-weight: 500;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-light">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold text-primary" href="index.php">🏫 Clerk Dashboard</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">

        <!-- Students Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="studentsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Students
          </a>
          <ul class="dropdown-menu" aria-labelledby="studentsDropdown">
            <li><a class="dropdown-item" href="add_student.php">Add Student</a></li>
            <li><a class="dropdown-item" href="update_student.php">Update Student</a></li>
            <li><a class="dropdown-item" href="update_students.php">Update Students</a></li>
          </ul>
        </li>

        <!-- Clerk Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="clerkDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Clerk
          </a>
          <ul class="dropdown-menu" aria-labelledby="clerkDropdown">
            <li><a class="dropdown-item" href="submit_dues.php">Student Dues</a></li>
            <li><a class="dropdown-item" href="view_dues.php">Dues Paid</a></li>
          </ul>
        </li>

        <!-- Results Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="resultsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Results
          </a>
          <ul class="dropdown-menu" aria-labelledby="resultsDropdown">
            <li><a class="dropdown-item" href="update_results.php">Add Student Result</a></li>
            <li><a class="dropdown-item" href="add_results.php">Add Multiple Results</a></li>
          </ul>
        </li>

        <!-- Logout -->
        <li class="nav-item">
          <a class="nav-link text-danger fw-bold" href="logout.php">Logout</a>
        </li>

      </ul>
    </div>
  </div>
</nav>

<!-- Bootstrap Bundle with Popper (Bootstrap 5 Compatible) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
