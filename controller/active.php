<?php
include '../includes/db_connection.php';
include 'menu.php';

// Fetch distinct usernames for filter dropdown
$userQuery = "SELECT DISTINCT u.user_id, u.username FROM users u JOIN user_activity_log l ON u.user_id = l.user_id";
$userResult = $conn->query($userQuery);

// Check if a specific user is selected
$selectedUser = isset($_GET['user_id']) ? $_GET['user_id'] : '';

// Modify SQL query based on selected user
$sql = "SELECT l.log_id, u.username, l.activity, l.log_time
        FROM user_activity_log l
        JOIN users u ON l.user_id = u.user_id";
if ($selectedUser) {
    $sql .= " WHERE u.user_id = ?";
}
$sql .= " ORDER BY l.log_time DESC";

$stmt = $conn->prepare($sql);
if ($selectedUser) {
    $stmt->bind_param("i", $selectedUser);
}
$stmt->execute();
$result = $stmt->get_result();

// Handle bulk delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_ids'])) {
    $deleteIds = $_POST['delete_ids'];
    if (!empty($deleteIds)) {
        $placeholders = implode(',', array_fill(0, count($deleteIds), '?'));
        $deleteQuery = "DELETE FROM user_activity_log WHERE log_id IN ($placeholders)";
        $deleteStmt = $conn->prepare($deleteQuery);
        
        // Bind parameters dynamically
        $deleteStmt->bind_param(str_repeat("i", count($deleteIds)), ...$deleteIds);
        $deleteStmt->execute();
        
        header("Location: active.php"); // Redirect to refresh the list
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Activity Log</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h1>User Activity Log</h1>
        
        <!-- User filter dropdown -->
        <form method="GET" action="">
            <div class="form-group">
                <label for="user_id">Filter by User:</label>
                <select name="user_id" id="user_id" class="form-control" onchange="this.form.submit()">
                    <option value="">All Users</option>
                    <?php
                    if ($userResult->num_rows > 0) {
                        while ($user = $userResult->fetch_assoc()) {
                            echo "<option value='" . $user['user_id'] . "'";
                            if ($selectedUser == $user['user_id']) echo " selected";
                            echo ">" . $user['username'] . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>
        </form>

        <!-- Bulk delete form -->
        <form method="POST" action="">
            <table class="table table-bordered table-hover mt-3">
                <thead class="table-dark">
                    <tr>
                        <th><input type="checkbox" id="select_all" onclick="toggleCheckboxes(this)"> Select All</th>
                        <th>Username</th>
                        <th>Activity</th>
                        <th>Log Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td><input type='checkbox' name='delete_ids[]' value='" . $row['log_id'] . "'></td>";
                            echo "<td>" . $row['username'] . "</td>";
                            echo "<td>" . $row['activity'] . "</td>";
                            echo "<td>" . $row['log_time'] . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>No activity found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete the selected log entries?');">Delete Selected</button>
        </form>
    </div>

    <script>
        // JavaScript to toggle all checkboxes
        function toggleCheckboxes(source) {
            checkboxes = document.querySelectorAll('input[name="delete_ids[]"]');
            checkboxes.forEach((checkbox) => {
                checkbox.checked = source.checked;
            });
        }
    </script>
</body>
</html>
