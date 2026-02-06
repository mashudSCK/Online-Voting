<?php
/**
 * Admin - Manage Organizations
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('admin');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = sanitize($_POST['organization_name']);
            $description = sanitize($_POST['description']);
            $scope = sanitize($_POST['scope']);
            $campus = isset($_POST['campus']) ? sanitize($_POST['campus']) : null;
            
            // Auto-assign organization code based on scope
            $org_code = ($scope === 'university') ? 'USG' : 'SBO';
            
            $stmt = $conn->prepare("INSERT INTO organizations (organization_name, organization_code, scope, campus, description, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$name, $org_code, $scope, $campus, $description]);
            
            redirect(app_url('/admin/organizations.php'), 'Organization added successfully!');
        } elseif ($_POST['action'] === 'edit') {
            $id = (int)$_POST['organization_id'];
            $name = sanitize($_POST['organization_name']);
            $description = sanitize($_POST['description']);
            $scope = sanitize($_POST['scope']);
            $campus = isset($_POST['campus']) ? sanitize($_POST['campus']) : null;
            
            // Auto-assign organization code based on scope
            $org_code = ($scope === 'university') ? 'USG' : 'SBO';
            
            $stmt = $conn->prepare("UPDATE organizations SET organization_name = ?, organization_code = ?, scope = ?, campus = ?, description = ? WHERE organization_id = ?");
            $stmt->execute([$name, $org_code, $scope, $campus, $description, $id]);
            
            redirect(app_url('/admin/organizations.php'), 'Organization updated successfully!');
        } elseif ($_POST['action'] === 'toggle_status') {
            $id = (int)$_POST['organization_id'];
            $status = $_POST['status'] === 'active' ? 'inactive' : 'active';
            
            $stmt = $conn->prepare("UPDATE organizations SET status = ? WHERE organization_id = ?");
            $stmt->execute([$status, $id]);
            
            redirect(app_url('/admin/organizations.php'), 'Organization status updated!');
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['organization_id'];
            
            try {
                // Check if organization has elections
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM elections WHERE organization_id = ?");
                $stmt->execute([$id]);
                $count = $stmt->fetch()['count'];
                
                if ($count > 0) {
                    redirect(app_url('/admin/organizations.php'), 'Cannot delete organization with existing elections. Delete elections first.', 'error');
                } else {
                    // Delete organization
                    $stmt = $conn->prepare("DELETE FROM organizations WHERE organization_id = ?");
                    $stmt->execute([$id]);
                    redirect(app_url('/admin/organizations.php'), 'Organization deleted successfully!');
                }
            } catch (PDOException $e) {
                redirect(app_url('/admin/organizations.php'), 'Error deleting organization. Please try again.', 'error');
            }
        }
    }
}

// Get all organizations
$stmt = $conn->query("SELECT * FROM organizations ORDER BY organization_name");
$organizations = $stmt->fetchAll();

// Get organization for editing
$editOrg = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editOrg = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Organizations - SKSU Voting System</title>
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
        <h1 style="margin-bottom: 2rem;">Manage Organizations</h1>
        
        <?php displayMessage(); ?>
        
        <div class="row">
            <!-- Form -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $editOrg ? 'Edit' : 'Add'; ?> Organization</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="<?php echo $editOrg ? 'edit' : 'add'; ?>">
                            <?php if ($editOrg): ?>
                                <input type="hidden" name="organization_id" value="<?php echo $editOrg['organization_id']; ?>">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label class="form-label">Organization Name *</label>
                                <input type="text" 
                                       name="organization_name" 
                                       class="form-control" 
                                       required
                                       value="<?php echo $editOrg ? htmlspecialchars($editOrg['organization_name']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Scope *</label>
                                <select name="scope" 
                                        class="form-control" 
                                        id="scope-select"
                                        required
                                        onchange="toggleCampusField()">
                                    <option value="">-- Select Scope --</option>
                                    <option value="campus" <?php echo ($editOrg && $editOrg['scope'] === 'campus') ? 'selected' : ''; ?>>Campus-wide (SBO)</option>
                                    <option value="university" <?php echo ($editOrg && $editOrg['scope'] === 'university') ? 'selected' : ''; ?>>University-wide (USG)</option>
                                </select>
                                <small style="color: #666;">Campus: Assigns code "SBO" | University: Assigns code "USG"</small>
                            </div>
                            
                            <div class="form-group" id="campus-field" style="display: none;">
                                <label class="form-label">Campus</label>
                                <select name="campus" 
                                        class="form-control"
                                        id="campus-select">
                                    <option value="">-- Select Campus --</option>
                                    <option value="Access" <?php echo ($editOrg && $editOrg['campus'] === 'Access') ? 'selected' : ''; ?>>Access (Main Campus)</option>
                                    <option value="Isulan" <?php echo ($editOrg && $editOrg['campus'] === 'Isulan') ? 'selected' : ''; ?>>Isulan Campus</option>
                                    <option value="Tacurong" <?php echo ($editOrg && $editOrg['campus'] === 'Tacurong') ? 'selected' : ''; ?>>Tacurong Campus</option>
                                    <option value="Bagumbayan" <?php echo ($editOrg && $editOrg['campus'] === 'Bagumbayan') ? 'selected' : ''; ?>>Bagumbayan Campus</option>
                                    <option value="Lutayan" <?php echo ($editOrg && $editOrg['campus'] === 'Lutayan') ? 'selected' : ''; ?>>Lutayan Campus</option>
                                    <option value="Palimbang" <?php echo ($editOrg && $editOrg['campus'] === 'Palimbang') ? 'selected' : ''; ?>>Palimbang Campus</option>
                                    <option value="Kalamansig" <?php echo ($editOrg && $editOrg['campus'] === 'Kalamansig') ? 'selected' : ''; ?>>Kalamansig Campus</option>
                                </select>
                                <small style="color: #666;">Required for Campus-wide (SBO) organizations</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" 
                                          class="form-control"><?php echo $editOrg ? htmlspecialchars($editOrg['description']) : ''; ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <?php echo $editOrg ? 'Update' : 'Add'; ?> Organization
                            </button>
                            <?php if ($editOrg): ?>
                                <a href="<?php echo htmlspecialchars(app_url('/admin/organizations.php')); ?>" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- List -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3>All Organizations</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($organizations) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Organization Name</th>
                                        <th>Code</th>
                                        <th>Scope</th>
                                        <th>Campus</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($organizations as $org): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($org['organization_name']); ?></strong></td>
                                            <td>
                                                <span style="background: #EEF2FF; color: #4338CA; padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.875rem; font-weight: 600;">
                                                    <?php echo htmlspecialchars($org['organization_code'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                $scopeColors = [
                                                    'campus' => ['bg' => '#DBEAFE', 'text' => '#1E40AF'],
                                                    'university' => ['bg' => '#DCFCE7', 'text' => '#15803D']
                                                ];
                                                $scope = $org['scope'] ?? 'campus';
                                                $colors = $scopeColors[$scope];
                                                ?>
                                                <span style="background: <?php echo $colors['bg']; ?>; color: <?php echo $colors['text']; ?>; padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.875rem; font-weight: 600;">
                                                    <?php echo ucfirst($scope); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($org['campus'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars(substr($org['description'], 0, 50)) . (strlen($org['description']) > 50 ? '...' : ''); ?></td>
                                            <td>
                                                <span class="<?php echo getStatusBadge($org['status']); ?>">
                                                    <?php echo ucfirst($org['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="?edit=<?php echo $org['organization_id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="organization_id" value="<?php echo $org['organization_id']; ?>">
                                                    <input type="hidden" name="status" value="<?php echo $org['status']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-warning">
                                                        <?php echo $org['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ Delete this organization?\\n\\nThis will also delete all related elections, positions, candidates, and votes!\\n\\nThis action CANNOT be undone.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="organization_id" value="<?php echo $org['organization_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p>No organizations found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
    <script>
        function toggleCampusField() {
            const scopeSelect = document.getElementById('scope-select');
            const campusField = document.getElementById('campus-field');
            const campusSelect = document.getElementById('campus-select');
            
            if (scopeSelect.value === 'campus') {
                campusField.style.display = 'block';
                campusSelect.required = true;
            } else {
                campusField.style.display = 'none';
                campusSelect.required = false;
                campusSelect.value = '';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleCampusField();
        });
    </script>
</body>
</html>
