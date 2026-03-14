<?php
include 'menu.php';
include '../includes/db_connection.php';

$user_id = $_SESSION['user_id'];
$activity = "Change Password";
// Insert login activity into the log table
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();

// Check if form is submitted
if (isset($_POST['submit'])) {
    $user_id = $_SESSION['user_id']; // Retrieve the logged-in user's ID from the session
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];

    // Fetch the user's current password hash from the database
    $query = "SELECT password FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($db_password_hash);
    $stmt->fetch();

    // Verify the current password
    if (password_verify($current_password, $db_password_hash)) {
        // Update username if a new one is provided
        if (!empty($new_username)) {
            $update_username_query = "UPDATE users SET username = ? WHERE user_id = ?";
            $stmt = $conn->prepare($update_username_query);
            $stmt->bind_param("si", $new_username, $user_id);
            if ($stmt->execute()) {
                echo "Username updated successfully!<br>";
            } else {
                echo "Error updating username!<br>";
            }
        }

        // Update password if a new one is provided
        if (!empty($new_password)) {
            // Hash the new password
            $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
            $update_password_query = "UPDATE users SET password = ? WHERE user_id = ?";
            $stmt = $conn->prepare($update_password_query);
            $stmt->bind_param("si", $new_password_hash, $user_id);
            if ($stmt->execute()) {
                echo "Password updated successfully!";
            } else {
                echo "Error updating password!";
            }
        }
    } else {
        echo "Incorrect current password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Username or Password</title>
    <!-- Bootstrap CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header text-center">
                        <h3>Change Password</h3>
                    </div>
                    <div class="card-body">
                        <form action="change_credentials.php" method="POST">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Enter current password" required>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Enter new password">
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="submit" class="btn btn-primary">Update</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS and Popper.js (Optional, for Bootstrap components like modals, tooltips) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

