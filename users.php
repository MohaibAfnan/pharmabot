<?php
session_start();
require_once 'config.php';

// Only Admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- HANDLE ACTIONS ---

// Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); // Plain text as requested
    $role = $_POST['role'];

    // Check if username exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Username already exists!";
    } else {
        $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')";
        mysqli_query($conn, $sql);
        $msg = "New user added successfully.";
    }
}

// Edit User (Password / Role)
if (isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = (int)$_POST['id'];
    $role = $_POST['role'];
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    $sql = "UPDATE users SET password='$password', role='$role' WHERE id=$id";
    mysqli_query($conn, $sql);
    $msg = "User details updated.";
}

// Delete User
if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    $id = (int)$_POST['id'];
    // Prevent deleting self or main admin
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id=$id");
        $msg = "User removed.";
    } else {
        $error = "You cannot delete your own account.";
    }
}

// Fetch Users
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        
        .role-badge-admin { background-color: #dc3545; color: white; }
        .role-badge-doctor { background-color: #198754; color: white; }
        .role-badge-assistant { background-color: #0d6efd; color: white; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">

<?php include 'sidebar.php'; ?>

    <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>👥 User Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
                    <i class="fas fa-user-plus"></i> Add New User
                </button>
            </div>

            <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>
            <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <div class="card shadow-sm">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Current Password</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($users)): 
                                $badgeClass = 'role-badge-assistant';
                                $icon = 'fa-user';
                                if($row['role'] == 'admin') { $badgeClass = 'role-badge-admin'; $icon = 'fa-user-shield'; }
                                if($row['role'] == 'doctor') { $badgeClass = 'role-badge-doctor'; $icon = 'fa-user-md'; }
                            ?>
                            <tr>
                                <td class="fw-bold">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-secondary text-white rounded-circle d-flex justify-content-center align-items-center me-3" style="width:40px; height:40px;">
                                            <i class="fas <?php echo $icon; ?>"></i>
                                        </div>
                                        <?php echo $row['username']; ?>
                                    </div>
                                </td>
                                <td><span class="badge <?php echo $badgeClass; ?> text-uppercase"><?php echo $row['role']; ?></span></td>
                                <td class="text-muted font-monospace"><?php echo $row['password']; ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick='editUser(<?php echo json_encode($row); ?>)'>
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    
                                    <?php if($row['username'] !== 'admin' && $row['id'] !== $_SESSION['user_id']): ?>
                                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Delete user <?php echo $row['username']; ?>?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled>Locked</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="userId">
                
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="text" name="password" id="password" class="form-control" required placeholder="Enter password">
                </div>

                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" id="role" class="form-select">
                        <option value="assistant">Pharmacy Assistant</option>
                        <option value="doctor">Doctor</option>
                        <option value="admin">Admin</option>
                    </select>
                    <div class="form-text">Admins have full access. Assistants/Doctors can only Scan.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
    function resetForm() {
        document.getElementById('formAction').value = 'add';
        document.getElementById('userId').value = '';
        document.getElementById('modalTitle').innerText = 'Add New User';
        document.getElementById('username').value = '';
        document.getElementById('username').readOnly = false; // Allow editing username only on create
        document.getElementById('password').value = '';
        document.getElementById('role').value = 'assistant';
    }

    function editUser(data) {
        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        document.getElementById('formAction').value = 'edit';
        document.getElementById('userId').value = data.id;
        document.getElementById('modalTitle').innerText = 'Edit User Details';
        
        document.getElementById('username').value = data.username;
        document.getElementById('username').readOnly = true; // Don't change username, just pass/role
        document.getElementById('password').value = data.password;
        document.getElementById('role').value = data.role;
        
        modal.show();
    }
</script>
</body>
</html>