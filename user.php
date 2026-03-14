<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('includes/db_connection.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Escape inputs to prevent SQL Injection
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Query user data
    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['user_role'];

            // Check role and redirect accordingly
            if ($user['user_role'] == 'teacher') {
                // Verify teacher status
                $teacher_query = "SELECT teacher_status FROM teachers WHERE teacher_id = '" . $user['teacher_id'] . "'";
                $teacher_result = mysqli_query($conn, $teacher_query);

                if ($teacher_result && $teacher = mysqli_fetch_assoc($teacher_result)) {
                    if ($teacher['teacher_status'] === 'active') {
                        header("Location: teacher/index.php");
                    } else {
                        header("Location: other/index.php");
                    }
                } else {
                    $error_message = "Teacher status not found.";
                }
            } elseif ($user['user_role'] == 'clerk') {
                header("Location: clerk/index.php");
            } else {
                header("Location: controller/index.php");
            }
            exit();
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "Invalid username.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class=" mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card p-4 border rounded shadow-sm">
                <a href="index.php">
                <h2 class="text-center">User Login</h2>
                </a>
                <form action="user.php" method="POST">
                    <div class="form-group">
                        <label for="username" class="form-label">Username:</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password:</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary btn-block mt-3">Login</button>
                </form>

                <?php if (!empty($error_message)): ?>
                    <p class="text-danger text-center mt-3"><?php echo $error_message; ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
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

