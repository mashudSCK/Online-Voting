<?php
/**
 * Officer Dashboard
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('officer');

$orgId = getCurrentUserOrgId();

// Get statistics for elections from officer's organization only
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM elections WHERE organization_id = ?");
$stmt->execute([$orgId]);
$totalElections = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM elections WHERE status = 'active' AND organization_id = ?");
$stmt->execute([$orgId]);
$activeElections = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$totalVoters = $stmt->fetch()['total'];

// Get campus breakdown
$stmt = $conn->query("
    SELECT campus, COUNT(*) as count 
    FROM users 
    WHERE role = 'student' AND status = 'active' AND campus IS NOT NULL
    GROUP BY campus
");
$campusStats = $stmt->fetchAll();

// Get organization info
$stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
$stmt->execute([$orgId]);
$organization = $stmt->fetch();

// Get recent elections from officer's organization only
$stmt = $conn->prepare("
    SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide, u.full_name as created_by_name
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN users u ON e.created_by = u.user_id
    WHERE e.organization_id = ?
    ORDER BY e.created_at DESC
    LIMIT 5
");
$stmt->execute([$orgId]);
$recentElections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Dashboard - SKSU Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center" style="width: 100%;">
                <a href="<?php echo htmlspecialchars(app_url('/officer/index.php')); ?>" class="navbar-brand" style="font-weight: 700; font-size: 1.3rem; display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 40px; height: 40px;">
                    SKSU Voting System
                </a>
                <div>
                    <a href="<?php echo htmlspecialchars(app_url('/officer/index.php')); ?>" class="nav-link" style="display: inline-block;">Dashboard</a>
                    <a href="<?php echo htmlspecialchars(app_url('/officer/elections.php')); ?>" class="nav-link" style="display: inline-block;">Elections</a>
                    <a href="<?php echo htmlspecialchars(app_url('/officer/results.php')); ?>" class="nav-link" style="display: inline-block;">Results</a>
                    <a href="<?php echo htmlspecialchars(app_url('/logout.php')); ?>" class="nav-link" style="display: inline-block;">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <h1 style="margin-bottom: 1rem;">Officer Dashboard</h1>
        <p style="margin-bottom: 2rem;">
            Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong><br>
            <span style="color: #666;">Organization: <?php echo htmlspecialchars($organization['organization_name']); ?></span>
        </p>
        
        <?php displayMessage(); ?>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-4">
                <div class="stat-card blue">
                    <h3><?php echo $totalElections; ?></h3>
                    <p>Total Elections</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card green">
                    <h3><?php echo $activeElections; ?></h3>
                    <p>Active Elections</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card orange">
                    <h3><?php echo $totalVoters; ?></h3>
                    <p>Total Voters</p>
                </div>
            </div>
        </div>
        
        <!-- Campus Statistics -->
        <?php if (count($campusStats) > 0): ?>
        <div class="card mt-4">
            <div class="card-header"><h3>Student Distribution by Campus</h3></div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($campusStats as $campus): ?>
                        <div class="col-md-3">
                            <div class="stat-card blue" style="text-align: center;">
                                <h3><?php echo $campus['count']; ?></h3>
                                <p>📍 <?php echo htmlspecialchars($campus['campus']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Elections -->
        <div class="card mt-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3>Recent Elections</h3>
                    <a href="<?php echo htmlspecialchars(app_url('/officer/elections.php')); ?>" class="btn btn-primary btn-sm">Manage Elections</a>
                </div>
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
                                    <td><strong><?php echo htmlspecialchars($election['election_title']); ?></strong></td>
                                    <td>
                                        <span style="display: inline-block; background: <?php echo $election['is_campus_wide'] ? '#EEF2FF' : '#FEF3C7'; ?>; color: <?php echo $election['is_campus_wide'] ? '#4338CA' : '#D97706'; ?>; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.875rem; font-weight: 600;">
                                            <?php echo htmlspecialchars($election['organization_code']); ?>
                                        </span>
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
                    <p>No elections created yet. <a href="<?php echo htmlspecialchars(app_url('/officer/elections.php')); ?>">Create your first election</a></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mt-4">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="card-body">
                <a href="<?php echo htmlspecialchars(app_url('/officer/elections.php')); ?>" class="btn btn-primary">Create Election</a>
                <a href="<?php echo htmlspecialchars(app_url('/officer/results.php')); ?>" class="btn btn-success">View Results</a>
            </div>
        </div>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
