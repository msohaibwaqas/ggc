<?php
include 'menu.php';
include '../includes/db_connection.php';

// Check if the user is an admin
if ($_SESSION['user_role'] != 'admin') {
    die("Access denied");
}

// Function to reset password for a specific user
if (isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $custom_password = $_POST['custom_password'];

    // Check if the password is provided
    if (!empty($custom_password)) {
        $new_password = password_hash($custom_password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $new_password, $user_id);

        if ($stmt->execute()) {
            echo "Password reset successfully for user ID: $user_id";
        } else {
            echo "Error resetting password for user ID: $user_id";
        }
    } else {
        echo "Please provide a valid password.";
    }
}

// Function to fetch all users
$sql = "SELECT user_id, username, user_role FROM users";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset User Passwords</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h2 class="mt-4">Reset User Passwords</h2>
        <table class="table table-striped mt-4">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                                <td>{$row['user_id']}</td>
                                <td>{$row['username']}</td>
                                <td>{$row['user_role']}</td>
                                <td>
                                    <form method='POST' action='reset_passwords.php'>
                                        <input type='hidden' name='user_id' value='{$row['user_id']}'>
                                        <div class='input-group'>
                                            <input type='password' name='custom_password' class='form-control' placeholder='Enter new password' required>
                                            <button type='submit' name='reset_password' class='btn btn-warning btn-sm'>Reset Password</button>
                                        </div>
                                    </form>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No users found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

