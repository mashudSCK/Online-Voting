<?php
/**
 * Admin - View All Elections
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('admin');

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $election_id = filter_input(INPUT_POST, 'election_id', FILTER_VALIDATE_INT);
    
    if ($election_id) {
        try {
            // Delete election (CASCADE will handle positions, candidates, votes, eligible_voters)
            $stmt = $conn->prepare("DELETE FROM elections WHERE election_id = ?");
            $stmt->execute([$election_id]);
            
            $_SESSION['message'] = 'Election deleted successfully.';
            $_SESSION['message_type'] = 'success';
        } catch (PDOException $e) {
            $_SESSION['message'] = 'Error deleting election. Please try again.';
            $_SESSION['message_type'] = 'error';
        }
        
        header('Location: view_elections.php');
        exit;
    }
}

// Get all elections with organization info
$stmt = $conn->query("
    SELECT e.*, o.organization_name, u.full_name as created_by_name
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN users u ON e.created_by = u.user_id
    ORDER BY e.start_datetime DESC
");
$elections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Elections - SKSU Voting System</title>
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
        <h1 style="margin-bottom: 2rem;">All Elections</h1>
        
        <?php displayMessage(); ?>
        
        <div class="card">
            <div class="card-header">
                <h3>Elections Across All Organizations</h3>
            </div>
            <div class="card-body">
                <?php if (count($elections) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Election Title</th>
                                <th>Organization</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($elections as $election): ?>
                                <?php $status = getElectionStatus($election['start_datetime'], $election['end_datetime']); ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($election['election_title']); ?></strong>
                                        <?php if ($election['description']): ?>
                                            <br><small style="color: #666;"><?php echo htmlspecialchars(substr($election['description'], 0, 60)) . (strlen($election['description']) > 60 ? '...' : ''); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($election['organization_name']); ?></td>
                                    <td><?php echo formatDateTime($election['start_datetime']); ?></td>
                                    <td><?php echo formatDateTime($election['end_datetime']); ?></td>
                                    <td><span class="<?php echo getStatusBadge($status); ?>"><?php echo ucfirst($status); ?></span></td>
                                    <td><?php echo htmlspecialchars($election['created_by_name']); ?></td>
                                    <td><?php echo formatDate($election['created_at']); ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('⚠️ Delete this election?\\n\\nThis will permanently delete:\\n• All positions\\n• All candidates\\n• All votes cast\\n• Eligible voter lists\\n\\nThis action CANNOT be undone.');" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="election_id" value="<?php echo $election['election_id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No elections found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
