<?php
/**
 * Student Dashboard
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('student');

$voterId = getCurrentUserId();

// Get student's campus
$stmt = $conn->prepare("SELECT campus FROM users WHERE user_id = ?");
$stmt->execute([$voterId]);
$studentData = $stmt->fetch();
$studentCampus = $studentData['campus'] ?? null;

// Get active elections the student is eligible for (based on eligible_voters table)
// The eligible_voters table is populated based on campus when elections are created
$stmt = $conn->prepare("
    SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide,
           ev.has_voted
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN eligible_voters ev ON e.election_id = ev.election_id
    WHERE ev.voter_id = ?
    ORDER BY e.start_datetime DESC
");
$stmt->execute([$voterId]);
$elections = $stmt->fetchAll();

// Separate elections by status
$activeElections = [];
$upcomingElections = [];
$completedElections = [];

foreach ($elections as $election) {
    $status = getElectionStatus($election['start_datetime'], $election['end_datetime']);
    $election['status'] = $status;
    
    if ($status === 'active') {
        $activeElections[] = $election;
    } elseif ($status === 'upcoming') {
        $upcomingElections[] = $election;
    } else {
        $completedElections[] = $election;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SKSU Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center" style="width: 100%;">
                <a href="<?php echo htmlspecialchars(app_url('/student/index.php')); ?>" class="navbar-brand" style="font-weight: 700; font-size: 1.3rem; display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 40px; height: 40px;">
                    SKSU Voting System
                </a>
                <div>
                    <a href="<?php echo htmlspecialchars(app_url('/student/index.php')); ?>" class="nav-link" style="display: inline-block;">Dashboard</a>
                    <a href="<?php echo htmlspecialchars(app_url('/student/results.php')); ?>" class="nav-link" style="display: inline-block;">Results</a>
                    <a href="<?php echo htmlspecialchars(app_url('/logout.php')); ?>" class="nav-link" style="display: inline-block;">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <h1 style="margin-bottom: 1rem;">Student Voter Dashboard</h1>
        <p style="margin-bottom: 2rem;">
            Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong><br>
            <span style="color: #666;">Student ID: <?php echo htmlspecialchars($_SESSION['student_id'] ?? 'N/A'); ?></span>
            <?php if ($studentCampus): ?>
                <span style="display: inline-block; background: #DBEAFE; color: #1E40AF; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.875rem; font-weight: 600; margin-left: 0.5rem;">
                    📍 <?php echo htmlspecialchars($studentCampus); ?> Campus
                </span>
            <?php endif; ?>
        </p>
        
        <?php displayMessage(); ?>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4">
                <div class="stat-card blue">
                    <h3><?php echo count($activeElections); ?></h3>
                    <p>Active Elections</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card green">
                    <h3><?php echo count($upcomingElections); ?></h3>
                    <p>Upcoming Elections</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card purple">
                    <h3><?php echo count($completedElections); ?></h3>
                    <p>Completed Elections</p>
                </div>
            </div>
        </div>
        
        <!-- Active Elections -->
        <?php if (count($activeElections) > 0): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h3>🗳️ Active Elections - Vote Now!</h3>
                </div>
                <div class="card-body">
                    <?php foreach ($activeElections as $election): ?>
                        <div style="padding: 1.5rem; background: #f8f9fa; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid #28a745;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h4 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($election['election_title']); ?></h4>
                                    <p style="margin-bottom: 0.5rem; color: #666;">
                                        <strong>Organization:</strong> <?php echo htmlspecialchars($election['organization_name']); ?>
                                    </p>
                                    <p style="margin-bottom: 0.5rem; color: #666;">
                                        <strong>Ends:</strong> <?php echo formatDateTime($election['end_datetime']); ?>
                                    </p>
                                    <?php if ($election['description']): ?>
                                        <p style="margin-bottom: 0.5rem; color: #666;">
                                            <?php echo htmlspecialchars($election['description']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <?php if ($election['has_voted']): ?>
                                        <span class="badge bg-success" style="font-size: 1rem; padding: 0.5rem 1rem;">✓ Voted</span>
                                    <?php else: ?>
                                        <a href="<?php echo htmlspecialchars(app_url('/student/vote.php') . '?election_id=' . (int)$election['election_id']); ?>" 
                                           class="btn btn-success btn-lg">Vote Now</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Upcoming Elections -->
        <?php if (count($upcomingElections) > 0): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h3>📅 Upcoming Elections</h3>
                </div>
                <div class="card-body">
                    <?php foreach ($upcomingElections as $election): ?>
                        <div style="padding: 1rem; background: #f8f9fa; border-radius: 8px; margin-bottom: 1rem;">
                            <h5><?php echo htmlspecialchars($election['election_title']); ?></h5>
                            <p style="margin-bottom: 0; color: #666;">
                                <strong>Organization:</strong> <?php echo htmlspecialchars($election['organization_name']); ?><br>
                                <strong>Starts:</strong> <?php echo formatDateTime($election['start_datetime']); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Completed Elections -->
        <?php if (count($completedElections) > 0): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h3>✅ Completed Elections</h3>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Election Title</th>
                                <th>Organization</th>
                                <th>Date</th>
                                <th>Your Vote</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($completedElections as $election): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($election['election_title']); ?></td>
                                    <td><?php echo htmlspecialchars($election['organization_name']); ?></td>
                                    <td><?php echo formatDate($election['start_datetime']); ?></td>
                                    <td>
                                        <?php if ($election['has_voted']): ?>
                                            <span class="badge bg-success">Voted</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Did not vote</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars(app_url('/student/results.php') . '?election_id=' . (int)$election['election_id']); ?>" 
                                           class="btn btn-sm btn-info">View Results</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (count($elections) === 0): ?>
            <div class="card mt-4">
                <div class="card-body text-center py-5">
                    <h3 style="color: #999;">No elections available</h3>
                    <p style="color: #666;">There are currently no elections you are eligible to participate in.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
