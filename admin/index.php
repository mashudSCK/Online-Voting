<?php
/**
 * Admin Dashboard
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('admin');

// Get statistics
$stmt = $conn->query("SELECT COUNT(*) as total FROM organizations WHERE status = 'active'");
$totalOrgs = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'officer' AND status = 'active'");
$totalOfficers = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$totalStudents = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM elections");
$totalElections = $stmt->fetch()['total'];

// Get recent elections
$stmt = $conn->query("
    SELECT e.*, o.organization_name, o.scope, o.campus, u.full_name as created_by_name
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN users u ON e.created_by = u.user_id
    ORDER BY e.created_at DESC
    LIMIT 5
");
$recentElections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SKSU Voting System</title>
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
        <h1 style="margin-bottom: 2rem;">Admin Dashboard</h1>
        
        <p style="margin-bottom: 2rem;">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></p>
        
        <?php displayMessage(); ?>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card blue">
                    <h3><?php echo $totalOrgs; ?></h3>
                    <p>Organizations</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card green">
                    <h3><?php echo $totalOfficers; ?></h3>
                    <p>Officers</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card orange">
                    <h3><?php echo $totalStudents; ?></h3>
                    <p>Students</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card purple">
                    <h3><?php echo $totalElections; ?></h3>
                    <p>Elections</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Elections -->
        <div class="card mt-4">
            <div class="card-header">
                <h3>Recent Elections</h3>
            </div>
            <div class="card-body">
                <?php if (count($recentElections) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Election Title</th>
                                <th>Organization</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Created By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentElections as $election): ?>
                                <?php $status = getElectionStatus($election['start_datetime'], $election['end_datetime']); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($election['election_title']); ?></td>
                                    <td>
                                        <?php 
                                        $orgDisplay = htmlspecialchars($election['organization_name']);
                                        if ($election['scope'] === 'campus' && $election['campus']) {
                                            $orgDisplay .= '<br><small style="color: #6B7280;">(' . htmlspecialchars($election['campus']) . ' Campus)</small>';
                                        } elseif ($election['scope'] === 'university') {
                                            $orgDisplay .= '<br><small style="color: #6B7280;">(All Campuses)</small>';
                                        }
                                        echo $orgDisplay;
                                        ?>
                                    </td>
                                    <td><?php echo formatDateTime($election['start_datetime']); ?></td>
                                    <td><?php echo formatDateTime($election['end_datetime']); ?></td>
                                    <td><span class="<?php echo getStatusBadge($status); ?>"><?php echo ucfirst($status); ?></span></td>
                                    <td><?php echo htmlspecialchars($election['created_by_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No elections found.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mt-4">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="card-body">
                <a href="<?php echo htmlspecialchars(app_url('/admin/organizations.php')); ?>" class="btn btn-primary">Manage Organizations</a>
                <a href="<?php echo htmlspecialchars(app_url('/admin/officers.php')); ?>" class="btn btn-success">Manage Officers</a>
                <a href="<?php echo htmlspecialchars(app_url('/admin/view_elections.php')); ?>" class="btn btn-info">View All Elections</a>
            </div>
        </div>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
