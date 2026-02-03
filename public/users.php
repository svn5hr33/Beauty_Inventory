<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

// Handle deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    if ($delete_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account";
    } else {
        // Get username before deletion for logging
        $get_user = $conn->prepare("SELECT username, display_name FROM staff_accounts WHERE staff_id = ?");
        $get_user->execute([$delete_id]);
        $user_data = $get_user->fetch(PDO::FETCH_ASSOC);
        
        if (!$user_data) {
            $_SESSION['error'] = "Staff member not found";
        } else {
            $username = $user_data['username'];
            $display_name = $user_data['display_name'];
            
            // Reassign inventory transactions to current admin (preserve history)
            $reassign_transactions = $conn->prepare("UPDATE inventory_transactions SET notes = CONCAT(IFNULL(notes, ''), ' [Originally by: $display_name]') WHERE processed_by = ?");
            $reassign_transactions->execute([$delete_id]);
            
            // Now reassign to current admin
            $update_processed_by = $conn->prepare("UPDATE inventory_transactions SET processed_by = ? WHERE processed_by = ?");
            $update_processed_by->execute([$_SESSION['user_id'], $delete_id]);
            
            // Delete audit log entries (if any)
            $delete_audit = $conn->prepare("DELETE FROM system_audit_log WHERE staff_id = ?");
            $delete_audit->execute([$delete_id]);
            
            $stmt = $conn->prepare("DELETE FROM staff_accounts WHERE staff_id = ?");

            if ($stmt->execute([$delete_id])) {
                log_activity($conn, $_SESSION['user_id'], 'Delete Staff', 'staff_accounts', $delete_id, "Deleted staff account: $username (transactions reassigned)");
                $_SESSION['success'] = "Staff member deleted successfully. Transaction history preserved.";
            } else {
                $_SESSION['error'] = "Error deleting staff member";
            }
        }
    }
    header("Location: users.php");
    exit();
}

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $display_name = clean_input($_POST['display_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $access_level = clean_input($_POST['access_level'] ?? 'associate');

    if (empty($username) || empty($email) || empty($display_name) || empty($password)) {
        $_SESSION['error'] = "All fields are required";
    } elseif (strlen($password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters";
    } else {
        // Check if username/email exists
        $check = $conn->prepare("SELECT staff_id FROM staff_accounts WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);

        if ($check->fetch()) {
            $_SESSION['error'] = "Username or email already exists";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO staff_accounts (username, email, password_hash, display_name, access_level) VALUES (?, ?, ?, ?, ?)");

            if ($stmt->execute([$username, $email, $password_hash, $display_name, $access_level])) {
                $new_staff_id = $conn->lastInsertId();
                log_activity($conn, $_SESSION['user_id'], 'Create Staff', 'staff_accounts', $new_staff_id, "Created staff account: $username");
                $_SESSION['success'] = "Staff member created successfully";
                header("Location: users.php");
                exit();
            } else {
                $_SESSION['error'] = "Error creating staff member";
            }
        }
    }
}

$page_title = "Staff Management";
require_once '../includes/header.php';

$result = $conn->query("SELECT * FROM staff_accounts ORDER BY registered_at DESC");
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-users"></i>
            Staff Management
        </h1>
        <p class="page-subtitle">Manage staff accounts and access levels</p>
    </div>
    <div class="page-actions">
        <button onclick="document.getElementById('addModal').style.display='flex'" class="btn btn-primary">
            <i class="fas fa-user-plus"></i>
            Add Staff
        </button>
    </div>
</div>

<div class="card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Display Name</th>
                    <th>Email</th>
                    <th>Access Level</th>
                    <th>Last Activity</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->rowCount() > 0): ?>
                    <?php while ($staff = $result->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><strong><?php echo clean_output($staff['username']); ?></strong></td>
                            <td><?php echo clean_output($staff['display_name']); ?></td>
                            <td><?php echo clean_output($staff['email']); ?></td>
                            <td>
                                <?php if ($staff['access_level'] === 'manager'): ?>
                                    <span class="badge badge-rose">👑 Manager</span>
                                <?php else: ?>
                                    <span class="badge badge-info">Associate</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $staff['last_activity'] ? date('M j, Y g:i A', strtotime($staff['last_activity'])) : 'Never'; ?>
                            </td>
                            <td>
                                <?php if ($staff['staff_id'] != $_SESSION['user_id']): ?>
                                    <div class="table-actions">
                                        <a href="?delete=<?php echo $staff['staff_id']; ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete this staff member?')"
                                            title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Current User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 48px;">
                            <i class="fas fa-users" style="font-size: 32px; color: #ddd; margin-bottom: 12px; display: block;"></i>
                            <span class="text-muted">No staff members found</span>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Staff Modal -->
<div id="addModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 2000;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 500px; margin: 20px;">
        <div style="padding: 20px; border-bottom: 1px solid #fce7f3; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 18px;">Add Staff Member</h3>
            <button onclick="document.getElementById('addModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #888;">&times;</button>
        </div>
        <form method="POST" action="">
            <div style="padding: 20px;">
                <div class="form-group">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" id="usernameInput" class="form-control" required>
                    <small id="usernameFeedback" style="margin-top: 4px; display: none;"></small>
                </div>
                <div class="form-group">
                    <label class="form-label">Display Name *</label>
                    <input type="text" name="display_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label">Access Level</label>
                    <select name="access_level" class="form-control">
                        <option value="associate">Associate (Limited Access)</option>
                        <option value="manager">Manager (Full Access)</option>
                    </select>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid #fce7f3; display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addModal').style.display='none'" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Staff</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>