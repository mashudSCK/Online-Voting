<?php
/**
 * Admin - Manage Officers
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../config/database.php';

requireRole('admin');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $username = sanitize($_POST['username']);
            $fullName = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            $orgId = (int)$_POST['organization_id'];
            
            if (usernameExists($username)) {
                redirect(app_url('/admin/officers.php'), 'Username already exists!', 'error');
            }
            
            $data = [
                'username' => $username,
                'password' => $password,
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'officer',
                'organization_id' => $orgId
            ];
            
            if (createUser($data)) {
                redirect(app_url('/admin/officers.php'), 'Officer account created successfully!');
            } else {
                redirect(app_url('/admin/officers.php'), 'Failed to create officer account!', 'error');
            }
        } elseif ($_POST['action'] === 'edit') {
            $userId = (int)$_POST['user_id'];
            $fullName = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $orgId = (int)$_POST['organization_id'];
            $password = $_POST['password'] ?? '';
            
            $data = [
                'full_name' => $fullName,
                'email' => $email,
                'organization_id' => $orgId,
                'password' => $password
            ];
            
            if (updateUser($userId, $data)) {
                redirect(app_url('/admin/officers.php'), 'Officer account updated successfully!');
            } else {
                redirect(app_url('/admin/officers.php'), 'Failed to update officer account!', 'error');
            }
        } elseif ($_POST['action'] === 'toggle_status') {
            $userId = (int)$_POST['user_id'];
            $status = $_POST['status'] === 'active' ? 'inactive' : 'active';
            
            if (updateUserStatus($userId, $status)) {
                redirect(app_url('/admin/officers.php'), 'Officer status updated!');
            }
        } elseif ($_POST['action'] === 'delete') {
            $userId = (int)$_POST['user_id'];
            
            try {
                // Delete officer account (CASCADE will handle related records)
                $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role = 'officer'");
                $stmt->execute([$userId]);
                redirect(app_url('/admin/officers.php'), 'Officer account deleted successfully!');
            } catch (PDOException $e) {
                redirect(app_url('/admin/officers.php'), 'Error deleting officer. Please try again.', 'error');
            }
        }
    }
}

// Get all organizations
$stmt = $conn->query("SELECT * FROM organizations WHERE status = 'active' ORDER BY scope, campus, organization_name");
$organizations = $stmt->fetchAll();

// Get all officers
$stmt = $conn->query("
    SELECT u.*, o.organization_name 
    FROM users u
    LEFT JOIN organizations o ON u.organization_id = o.organization_id
    WHERE u.role = 'officer'
    ORDER BY u.full_name
");
$officers = $stmt->fetchAll();

// Get officer for editing
$editOfficer = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'officer'");
    $stmt->execute([$_GET['edit']]);
    $editOfficer = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Officers - SKSU Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center" style="width: 100%;">
                <a href="<?php echo htmlspecialchars(app_url('/admin/index.php')); ?>" class="navbar-brand" style="font-weight: 700; font-size: 1.3rem; display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 40px; height: 40px;">
                    SKSU Voting System
                </a>
                <div>
                    <a href="<?php echo htmlspecialchars(app_url('/admin/index.php')); ?>" class="nav-link" style="display: inline-block;">Dashboard</a>
                    <a href="<?php echo htmlspecialchars(app_url('/admin/organizations.php')); ?>" class="nav-link" style="display: inline-block;">Organizations</a>
                    <a href="<?php echo htmlspecialchars(app_url('/admin/officers.php')); ?>" class="nav-link" style="display: inline-block;">Officers</a>
                    <a href="<?php echo htmlspecialchars(app_url('/admin/view_elections.php')); ?>" class="nav-link" style="display: inline-block;">Elections</a>
                    <a href="<?php echo htmlspecialchars(app_url('/logout.php')); ?>" class="nav-link" style="display: inline-block;">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <h1 style="margin-bottom: 2rem;">Manage Organization Officers</h1>
        
        <?php displayMessage(); ?>
        
        <div class="row">
            <!-- Form -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $editOfficer ? 'Edit' : 'Add'; ?> Officer</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="<?php echo $editOfficer ? 'edit' : 'add'; ?>">
                            <?php if ($editOfficer): ?>
                                <input type="hidden" name="user_id" value="<?php echo $editOfficer['user_id']; ?>">
                            <?php endif; ?>
                            
                            <?php if (!$editOfficer): ?>
                            <div class="form-group">
                                <label class="form-label">Username *</label>
                                <input type="text" 
                                       name="username" 
                                       class="form-control" 
                                       required>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label class="form-label">Full Name *</label>
                                <input type="text" 
                                       name="full_name" 
                                       class="form-control" 
                                       required
                                       value="<?php echo $editOfficer ? htmlspecialchars($editOfficer['full_name']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <input type="email" 
                                       name="email" 
                                       class="form-control" 
                                       required
                                       value="<?php echo $editOfficer ? htmlspecialchars($editOfficer['email']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Organization *</label>
                                <select name="organization_id" class="form-control" required>
                                    <option value="">Select Organization</option>
                                    <?php foreach ($organizations as $org): ?>
                                        <option value="<?php echo $org['organization_id']; ?>"
                                                <?php echo ($editOfficer && $editOfficer['organization_id'] == $org['organization_id']) ? 'selected' : ''; ?>>
                                            <?php 
                                            $displayName = htmlspecialchars($org['organization_name']);
                                            if ($org['scope'] === 'campus' && $org['campus']) {
                                                $displayName .= ' - ' . htmlspecialchars($org['campus']) . ' Campus';
                                            } elseif ($org['scope'] === 'university') {
                                                $displayName .= ' (All Campuses)';
                                            }
                                            echo $displayName;
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Password <?php echo $editOfficer ? '(leave blank to keep current)' : '*'; ?></label>
                                <input type="password" 
                                       name="password" 
                                       class="form-control" 
                                       <?php echo $editOfficer ? '' : 'required'; ?>>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <?php echo $editOfficer ? 'Update' : 'Create'; ?> Officer
                            </button>
                            <?php if ($editOfficer): ?>
                                <a href="<?php echo htmlspecialchars(app_url('/admin/officers.php')); ?>" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- List -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3>All Officers</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($officers) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Organization</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($officers as $officer): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($officer['username']); ?></td>
                                            <td><?php echo htmlspecialchars($officer['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($officer['organization_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($officer['email']); ?></td>
                                            <td>
                                                <span class="<?php echo getStatusBadge($officer['status']); ?>">
                                                    <?php echo ucfirst($officer['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="?edit=<?php echo $officer['user_id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?php echo $officer['user_id']; ?>">
                                                    <input type="hidden" name="status" value="<?php echo $officer['status']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-warning">
                                                        <?php echo $officer['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ Delete this officer account?\\n\\nThis action CANNOT be undone.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="user_id" value="<?php echo $officer['user_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p>No officers found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
