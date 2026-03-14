<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Include your database connection file
include '../includes/db_connection.php';
include 'menu.php'; 
// Initialize an empty error message
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the form inputs
    $username = $_POST['username'];
    $user_role = $_POST['user_role'];
    $password = $_POST['password'];

    // Simple validation to check if fields are not empty
    if (empty($username) || empty($user_role) || empty($password)) {
        $error_msg = "All fields are required!";
    } else {
        // Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare the SQL query to insert the new user
        $query_insert_user = "INSERT INTO users (username, user_role, password) VALUES ('$username', '$user_role', '$hashed_password')";

        // Execute the query and check for success
        if (mysqli_query($conn, $query_insert_user)) {
            $success_msg = "User added successfully!";
        } else {
            $error_msg = "Error: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User</title>
    
    <!-- Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php 
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']); // Get current page name

// Log the page visit
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
    <div class="container mt-5">
        <h2>Add New User</h2>

        <!-- Display error or success messages -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php elseif (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <form method="POST" action="add_user.php">
            <!-- Name Input -->
            <div class="form-group">
                <label for="username">Name:</label>
                <input type="text" class="form-control" name="username" id="username" required>
            </div>

            <!-- Role Selection -->
            <div class="form-group">
                <label for="user_role">Role:</label>
                <select name="user_role" id="user_role" class="form-control" required>
                    <option value="">Select Role</option>
                    <option value="admin">Admin</option>
                    <option value="clerk">Clerk</option>
                    <option value="teacher">Teacher</option>
                </select>
            </div>

            <!-- Password Input -->
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" class="form-control" name="password" id="password" required>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary">Add User</button>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

