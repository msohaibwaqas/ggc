<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'menu.php';
// Database connection
include '../includes/db_connection.php';

// Check if teacher_id and teacher_name are provided in the query string
if (!isset($_GET['teacher_id']) || !isset($_GET['teacher_name'])) {
    die("No teacher selected.");
}

$teacher_id = $_GET['teacher_id'];
$teacher_name = $_GET['teacher_name'];

// Format teacher name to create a unique username (lowercase, replace spaces with underscores, append teacher_id)
$username = strtolower(str_replace(' ', '_', $teacher_name)) . '_' . $teacher_id;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password

    // Check if the teacher already has an account
    $check_user_query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($check_user_query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Insert new user
        $insert_user_query = "INSERT INTO users (username, password, user_role, teacher_id) VALUES (?, ?, 'teacher', ?)";
        $stmt = $conn->prepare($insert_user_query);
        $stmt->bind_param("ssi", $username, $password, $teacher_id);
        
        if ($stmt->execute()) {
            // Get the user_id of the newly created user
            $user_id = $stmt->insert_id;
            
            // Update the teachers table to set the user_id for the created teacher
            $update_teacher_query = "UPDATE teachers SET user_id = ? WHERE teacher_id = ?";
            $stmt = $conn->prepare($update_teacher_query);
            $stmt->bind_param("ii", $user_id, $teacher_id);
            
            if ($stmt->execute()) {
                echo "<script>alert('Account created successfully for $teacher_name');</script>";
                echo "<script>window.location.href = 'view_teachers.php';</script>";
            } else {
                echo "<script>alert('Error updating teacher: " . $stmt->error . "');</script>";
            }
        } else {
            echo "<script>alert('Error creating account: " . $stmt->error . "');</script>";
        }
    } else {
        echo "<script>alert('Account already exists.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Teacher Account</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center">Create Account for <?php echo $teacher_name; ?></h1>
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" class="form-control" id="username" value="<?php echo $username; ?>" readonly>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Create Account</button>
            <a href="view_teachers.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

