<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db_connection.php';
include 'menu.php';

// ✅ Ensure user logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Get current user role
$stmt = $conn->prepare("SELECT user_role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($user_role);
$stmt->fetch();
$stmt->close();

if ($user_role !== 'admin') {
    echo "<script>alert('Access Denied! Only Admins can access this page.'); window.location.href='dashboard.php';</script>";
    exit();
}

// Messages
$error_msg = '';
$success_msg = '';

// ✅ Handle Add User
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = trim($_POST['username']);
    $user_role = trim($_POST['user_role']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($user_role) || empty($password)) {
        $error_msg = "All fields are required!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, user_role, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $user_role, $hashed_password);
        if ($stmt->execute()) {
            $success_msg = "User added successfully!";
        } else {
            $error_msg = "Error adding user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ✅ Handle Edit User
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $edit_id = intval($_POST['edit_id']);
    $edit_name = trim($_POST['edit_name']);
    $edit_role = trim($_POST['edit_role']);
    $edit_password = trim($_POST['edit_password']);

    if (empty($edit_name) || empty($edit_role)) {
        $error_msg = "Name and Role are required!";
    } else {
        if (!empty($edit_password)) {
            $hashed_password = password_hash($edit_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username=?, user_role=?, password=? WHERE user_id=?");
            $stmt->bind_param("sssi", $edit_name, $edit_role, $hashed_password, $edit_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, user_role=? WHERE user_id=?");
            $stmt->bind_param("ssi", $edit_name, $edit_role, $edit_id);
        }
        if ($stmt->execute()) {
            $success_msg = "User updated successfully!";
        } else {
            $error_msg = "Error updating user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ✅ Handle Delete User
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    if ($user_id == $delete_id) {
        $error_msg = "You cannot delete your own account.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success_msg = "User deleted successfully!";
        } else {
            $error_msg = "Error deleting user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ✅ Search and Filter Logic
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['role']) ? trim($_GET['role']) : '';

$sql = "SELECT user_id, username, user_role FROM users WHERE 1";
if ($search_query !== '') {
    $search_like = "%" . $search_query . "%";
    $sql .= " AND (username LIKE '$search_like')";
}
if ($filter_role !== '') {
    $sql .= " AND user_role = '$filter_role'";
}
$sql .= " ORDER BY user_id DESC";
$users = $conn->query($sql);

// ✅ Log Activity
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']);
$stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)");
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users</title>
  <link href="../css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    .card { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .modal-header { background-color: #0d6efd; color: white; }
    .btn-action { min-width: 90px; }
    .filter-bar input, .filter-bar select { max-width: 250px; display: inline-block; }
  </style>
</head>
<body>

<div class="container mt-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-primary">Manage Users</h2>
    <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#addUserModal">+ Add User</button>
  </div>

  <!-- Alerts -->
  <?php if ($error_msg): ?>
    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
  <?php elseif ($success_msg): ?>
    <div class="alert alert-success"><?php echo $success_msg; ?></div>
  <?php endif; ?>

  <!-- ✅ Search & Filter Bar -->
  <form class="filter-bar mb-4 d-flex justify-content-between align-items-center" method="GET" action="">
    <div>
      <input type="text" name="search" class="form-control d-inline-block" placeholder="Search by username" value="<?php echo htmlspecialchars($search_query); ?>">
      <select name="role" class="form-select d-inline-block ms-2">
        <option value="">All Roles</option>
        <option value="admin" <?php if ($filter_role == 'admin') echo 'selected'; ?>>Admin</option>
        <option value="clerk" <?php if ($filter_role == 'clerk') echo 'selected'; ?>>Clerk</option>
        <option value="teacher" <?php if ($filter_role == 'teacher') echo 'selected'; ?>>Teacher</option>
      </select>
      <button type="submit" class="btn btn-primary ms-2">Search</button>
      <a href="manage_users.php" class="btn btn-secondary ms-1">Reset</a>
    </div>
  </form>

  <!-- ✅ Users Table -->
  <div class="card">
    <div class="card-header bg-dark text-white fw-bold">All Users</div>
    <div class="card-body table-responsive">
      <table class="table table-striped text-center align-middle">
        <thead class="table-dark">
          <tr>
            <th>User ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($users->num_rows > 0): ?>
            <?php while ($row = $users->fetch_assoc()): ?>
              <tr>
                <td><?php echo $row['user_id']; ?></td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo ucfirst($row['user_role']); ?></td>
                <td>
                  <button class="btn btn-warning btn-sm btn-action" 
                    data-bs-toggle="modal"
                    data-bs-target="#editUserModal"
                    data-id="<?php echo $row['user_id']; ?>"
                    data-name="<?php echo htmlspecialchars($row['username']); ?>"
                    data-role="<?php echo $row['user_role']; ?>">Edit</button>

                  <?php if ($row['user_id'] != $user_id): ?>
                    <a href="manage_users.php?delete_id=<?php echo $row['user_id']; ?>" 
                      class="btn btn-danger btn-sm btn-action"
                      onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                  <?php else: ?>
                    <button class="btn btn-secondary btn-sm btn-action" disabled>Self</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="text-center text-muted">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ✅ Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add">
        <div class="mb-3">
          <label>Username</label>
          <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Role</label>
          <select name="user_role" class="form-control" required>
            <option value="">Select Role</option>
            <option value="admin">Admin</option>
            <option value="clerk">Clerk</option>
            <option value="teacher">Teacher</option>
          </select>
        </div>
        <div class="mb-3">
          <label>Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Add User</button>
      </div>
    </form>
  </div>
</div>

<!-- ✅ Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="edit_id" id="edit_id">
        <div class="mb-3">
          <label>Username</label>
          <input type="text" name="edit_name" id="edit_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Role</label>
          <select name="edit_role" id="edit_role" class="form-control" required>
            <option value="admin">Admin</option>
            <option value="clerk">Clerk</option>
            <option value="teacher">Teacher</option>
          </select>
        </div>
        <div class="mb-3">
          <label>New Password (optional)</label>
          <input type="password" name="edit_password" id="edit_password" class="form-control" placeholder="Leave blank to keep same password">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Update User</button>
      </div>
    </form>
  </div>
</div>

<script src="../js/bootstrap.bundle.min.js"></script>
<script>
// ✅ Pass user data into edit modal
const editUserModal = document.getElementById('editUserModal');
editUserModal.addEventListener('show.bs.modal', function (event) {
  const button = event.relatedTarget;
  const id = button.getAttribute('data-id');
  const name = button.getAttribute('data-name');
  const role = button.getAttribute('data-role');
  
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_name').value = name;
  document.getElementById('edit_role').value = role;
});
</script>

</body>
</html>
