<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'menu.php'; 
include '../includes/db_connection.php';

// Initialize filters
$subjectFilter = isset($_GET['subject']) ? $_GET['subject'] : '';
$statusFilter = isset($_GET['teacher_status']) ? $_GET['teacher_status'] : '';
$accountFilter = isset($_GET['account_status']) && $_GET['account_status'] == 'exists' ? true : false;

// Build the base query
$query = "
    SELECT t.teacher_id, t.teacher_name, t.cnic, s.subject_name, t.teacher_status 
    FROM teachers t
    JOIN subjects s ON t.subject_id = s.subject_id
    WHERE 1=1 
";

// Apply subject filter if set
if (!empty($subjectFilter)) {
    $query .= " AND s.subject_name = '$subjectFilter'";
}

// Apply teacher status filter if set
if (!empty($statusFilter)) {
    $query .= " AND t.teacher_status = '$statusFilter'";
}

$query .= " ORDER BY s.subject_name ASC";
$result = mysqli_query($conn, $query);

// Check for errors
if (!$result) {
    die("Database query failed: " . mysqli_error($conn));
}

// Log user activity
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teachers</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center">List of Teachers</h1>

        <!-- Filter Form -->
        <form method="GET" class="form-inline mb-3">
            <label for="subject" class="mr-2">Filter by Subject:</label>
            <select name="subject" class="form-control mr-3">
                <option value="">All Subjects</option>
                <?php
                // Fetch subjects for the dropdown
                $subjectQuery = "SELECT DISTINCT subject_name FROM subjects ORDER BY subject_name ASC";
                $subjectResult = mysqli_query($conn, $subjectQuery);
                while ($subject = mysqli_fetch_assoc($subjectResult)) {
                    echo "<option value='{$subject['subject_name']}'" . ($subjectFilter == $subject['subject_name'] ? ' selected' : '') . ">{$subject['subject_name']}</option>";
                }
                ?>
            </select>

            <label for="teacher_status" class="mr-2">Filter by Status:</label>
            <select name="teacher_status" class="form-control mr-3">
                <option value="">All Statuses</option>
                <option value="active" <?php if ($statusFilter == 'active') echo 'selected'; ?>>Active</option>
                <option value="transferred" <?php if ($statusFilter == 'transferred') echo 'selected'; ?>>Transferred</option>
                <option value="retired" <?php if ($statusFilter == 'retired') echo 'selected'; ?>>Retired</option>
                <option value="left" <?php if ($statusFilter == 'left') echo 'selected'; ?>>Left</option>
            </select>

            <label for="account_status" class="mr-2">Account Exists:</label>
            <input type="checkbox" name="account_status" value="exists" <?php if ($accountFilter) echo 'checked'; ?> class="mr-3">

            <button type="submit" class="btn btn-primary">Apply Filters</button>
        </form>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="table table-bordered mt-3">
                <thead class="thead-dark">
                    <tr>
                        <th>Teacher ID</th>
                        <th>Teacher Name</th>
                        <th>CNIC</th>
                        <th>Subject</th>
                        <th>Account Status</th>
                        <th>Current Status</th>
                        <th>Change Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($teacher = mysqli_fetch_assoc($result)): ?>
                        <?php
                        // Format username using both teacher name and ID to ensure uniqueness
                        $username = strtolower(str_replace(' ', '_', $teacher['teacher_name'])) . '_' . $teacher['teacher_id'];

                        // Check if the teacher already has an account
                        $check_account_query = "SELECT * FROM users WHERE username = '$username'";
                        $account_result = mysqli_query($conn, $check_account_query);
                        $account_exists = mysqli_num_rows($account_result) > 0;

                        // Skip rows if account filter is active and account doesn't exist
                        if ($accountFilter && !$account_exists) continue;
                        ?>
                        <tr>
                            <td><?php echo $teacher['teacher_id']; ?></td>
                            <td><?php echo $teacher['teacher_name']; ?></td>
                            <td><?php echo $teacher['cnic']; ?></td>
                            <td><?php echo $teacher['subject_name']; ?></td>
                            <td><?php echo $account_exists ? 'Account Exist' : 'No Account'; ?></td>
                            <td><?php echo ucfirst($teacher['teacher_status']); ?></td>
                            <td>
                                <form action="update_teacher_status.php" method="POST">
                                    <input type="hidden" name="teacher_id" value="<?php echo $teacher['teacher_id']; ?>">
                                    <select name="teacher_status" class="form-control">
                                        <option value="active" <?php if ($teacher['teacher_status'] === 'active') echo 'selected'; ?>>Active</option>
                                        <option value="transferred" <?php if ($teacher['teacher_status'] === 'transferred') echo 'selected'; ?>>Transferred</option>
                                        <option value="retired" <?php if ($teacher['teacher_status'] === 'retired') echo 'selected'; ?>>Retired</option>
                                        <option value="left" <?php if ($teacher['teacher_status'] === 'left') echo 'selected'; ?>>Left</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-secondary mt-2">Update</button>
                                </form>
                            </td>
                            <td>
                                <?php if (!$account_exists): ?>
                                    <a href="create_teacher_account.php?teacher_id=<?php echo $teacher['teacher_id']; ?>&teacher_name=<?php echo urlencode($teacher['teacher_name']); ?>" class="btn btn-primary">Create Account</a>
                                <?php else: ?>
                                    <button class="btn btn-success" disabled>Account Exists</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-danger mt-3">No teachers found.</p>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>
