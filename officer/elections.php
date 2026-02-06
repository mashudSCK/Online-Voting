<?php
/**
 * Officer - Manage Elections, Positions, and Candidates
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('officer');

// Prevent browser caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$orgId = getCurrentUserOrgId();
$userId = getCurrentUserId();

// Get officer's organization details
$stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
$stmt->execute([$orgId]);
$officerOrganization = $stmt->fetch();

// Handle election creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_election'])) {
    $title = sanitize($_POST['election_title']);
    $description = sanitize($_POST['description']);
    $startDate = $_POST['start_datetime'];
    $endDate = $_POST['end_datetime'];
    
    // Use officer's organization ID automatically
    $stmt = $conn->prepare("INSERT INTO elections (organization_id, election_title, description, start_datetime, end_datetime, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$orgId, $title, $description, $startDate, $endDate, $userId]);
    
    $electionId = $conn->lastInsertId();
    
    // Use officer's organization details to determine eligibility
    $org = $officerOrganization;
    
    // Make students eligible based on organization scope
    if ($org['scope'] === 'university') {
        // University-wide (USG): All students from all campuses are eligible
        $stmt = $conn->prepare("INSERT INTO eligible_voters (election_id, voter_id) SELECT ?, user_id FROM users WHERE role = 'student' AND status = 'active'");
        $stmt->execute([$electionId]);
    } elseif ($org['scope'] === 'campus') {
        // Campus-wide (SBO): Only students from the same campus
        $stmt = $conn->prepare("INSERT INTO eligible_voters (election_id, voter_id) SELECT ?, user_id FROM users WHERE role = 'student' AND status = 'active' AND campus = ?");
        $stmt->execute([$electionId, $org['campus']]);
    }
    
    redirect(app_url('/officer/elections.php'), 'Election created successfully!');
}

// Handle position creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_position'])) {
    $electionId = (int)$_POST['election_id'];
    $positionName = sanitize($_POST['position_name']);
    $description = sanitize($_POST['position_description']);
    
    $stmt = $conn->prepare("INSERT INTO positions (election_id, position_name, description) VALUES (?, ?, ?)");
    $stmt->execute([$electionId, $positionName, $description]);
    
    redirect(app_url('/officer/elections.php') . '?view=' . $electionId, 'Position added successfully!');
}

// Handle candidate creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_candidate'])) {
    $positionId = (int)$_POST['position_id'];
    $candidateName = sanitize($_POST['candidate_name']);
    $description = sanitize($_POST['candidate_description']);
    
    $stmt = $conn->prepare("INSERT INTO candidates (position_id, candidate_name, description) VALUES (?, ?, ?)");
    $stmt->execute([$positionId, $candidateName, $description]);
    
    $stmt = $conn->prepare("SELECT election_id FROM positions WHERE position_id = ?");
    $stmt->execute([$positionId]);
    $electionId = $stmt->fetchColumn();
    
    redirect(app_url('/officer/elections.php') . '?view=' . $electionId, 'Candidate added successfully!');
}

// Handle position deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_position'])) {
    $positionId = (int)$_POST['position_id'];
    
    // Get election_id before deleting
    $stmt = $conn->prepare("SELECT election_id FROM positions WHERE position_id = ?");
    $stmt->execute([$positionId]);
    $electionId = $stmt->fetchColumn();
    
    try {
        // Delete position (CASCADE will handle candidates)
        $stmt = $conn->prepare("DELETE FROM positions WHERE position_id = ?");
        $stmt->execute([$positionId]);
        
        redirect(app_url('/officer/elections.php') . '?view=' . $electionId, 'Position deleted successfully!');
    } catch (PDOException $e) {
        redirect(app_url('/officer/elections.php') . '?view=' . $electionId, 'Error deleting position. Please try again.', 'error');
    }
}

// Get elections from officer's organization only
$stmt = $conn->prepare("
    SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide, o.campus, o.scope,
           (SELECT COUNT(*) FROM eligible_voters WHERE election_id = e.election_id) as eligible_count
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    WHERE e.organization_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$orgId]);
$elections = $stmt->fetchAll();

// Get specific election details if viewing (must belong to officer's organization)
$viewElection = null;
$positions = [];
if (isset($_GET['view'])) {
    $electionId = (int)$_GET['view'];
    $stmt = $conn->prepare("
        SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide, o.campus, o.scope,
               (SELECT COUNT(*) FROM eligible_voters WHERE election_id = e.election_id) as eligible_count
        FROM elections e
        JOIN organizations o ON e.organization_id = o.organization_id
        WHERE e.election_id = ? AND e.organization_id = ?
    ");
    $stmt->execute([$electionId, $orgId]);
    $viewElection = $stmt->fetch();
    
    if ($viewElection) {
        $stmt = $conn->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY position_id");
        $stmt->execute([$electionId]);
        $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get candidates for each position
        foreach ($positions as $key => $position) {
            $stmt = $conn->prepare("SELECT * FROM candidates WHERE position_id = ?");
            $stmt->execute([$position['position_id']]);
            $positions[$key]['candidates'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Elections - SKSU Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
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
        <?php if (!$viewElection): ?>
            <h1 style="margin-bottom: 2rem;">Manage Elections</h1>
            <?php displayMessage(); ?>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header"><h3>Create Election</h3></div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label class="form-label">Election Title *</label>
                                    <input type="text" name="election_title" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Organization</label>
                                    <input type="text" 
                                           class="form-control" 
                                           value="<?php 
                                           $displayName = htmlspecialchars($officerOrganization['organization_name']);
                                           if ($officerOrganization['scope'] === 'university') {
                                               $displayName .= ' (All Campuses)';
                                           } elseif ($officerOrganization['scope'] === 'campus' && $officerOrganization['campus']) {
                                               $displayName .= ' - ' . htmlspecialchars($officerOrganization['campus']) . ' Campus';
                                           }
                                           echo $displayName;
                                           ?>" 
                                           readonly 
                                           style="background-color: #F3F4F6; cursor: not-allowed;">
                                    <small style="color: #6B7280; font-size: 0.875rem;">
                                        You can only create elections for your organization
                                    </small>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Start Date & Time *</label>
                                    <input type="datetime-local" name="start_datetime" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">End Date & Time *</label>
                                    <input type="datetime-local" name="end_datetime" class="form-control" required>
                                </div>
                                <button type="submit" name="create_election" class="btn btn-primary" style="width: 100%;">Create Election</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header"><h3>Your Elections</h3></div>
                        <div class="card-body">
                            <?php if (count($elections) > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Department</th>
                                            <th>Start</th>
                                            <th>End</th>
                                            <th>Voters</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($elections as $election): ?>
                                            <?php $status = getElectionStatus($election['start_datetime'], $election['end_datetime']); ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($election['election_title']); ?></strong>
                                                </td>
                                                <td>
                                                    <span style="display: inline-block; background: <?php echo $election['is_campus_wide'] ? '#EEF2FF' : '#FEF3C7'; ?>; color: <?php echo $election['is_campus_wide'] ? '#4338CA' : '#D97706'; ?>; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.875rem; font-weight: 600;">
                                                        <?php echo htmlspecialchars($election['organization_code']); ?>
                                                    </span>
                                                    <?php if ($election['is_campus_wide']): ?>
                                                        <small style="display: block; color: #6B7280; font-size: 0.75rem;">All Students</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo formatDateTime($election['start_datetime']); ?></td>
                                                <td><?php echo formatDateTime($election['end_datetime']); ?></td>
                                                <td>
                                                    <strong><?php echo $election['eligible_count']; ?></strong>
                                                    <small style="color: #6B7280;">eligible</small>
                                                </td>
                                                <td><span class="<?php echo getStatusBadge($status); ?>"><?php echo ucfirst($status); ?></span></td>
                                                <td><a href="?view=<?php echo $election['election_id']; ?>" class="btn btn-sm btn-info">Manage</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No elections created yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h1 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($viewElection['election_title']); ?></h1>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <span style="display: inline-block; background: <?php echo $viewElection['is_campus_wide'] ? '#EEF2FF' : '#FEF3C7'; ?>; color: <?php echo $viewElection['is_campus_wide'] ? '#4338CA' : '#D97706'; ?>; padding: 0.35rem 1rem; border-radius: 12px; font-size: 0.95rem; font-weight: 600;">
                            <?php echo htmlspecialchars($viewElection['organization_name']); ?>
                        </span>
                        <span style="color: #6B7280; font-size: 0.95rem;">
                            <strong><?php echo $viewElection['eligible_count']; ?></strong> eligible voters
                            <?php if ($viewElection['is_campus_wide']): ?>
                                (All SKSU Students)
                            <?php else: ?>
                                (<?php echo htmlspecialchars($viewElection['campus']); ?> Campus)
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                <a href="<?php echo htmlspecialchars(app_url('/officer/elections.php')); ?>" class="btn btn-secondary">← Back to Elections</a>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header"><h3>Add Position</h3></div>
                        <div class="card-body">
                            <form method="POST" autocomplete="off" id="addPositionForm">
                                <input type="hidden" name="election_id" value="<?php echo $viewElection['election_id']; ?>">
                                <div class="form-group">
                                    <label class="form-label">Position Name *</label>
                                    <input type="text" name="position_name" class="form-control" required autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <textarea name="position_description" class="form-control" autocomplete="off"></textarea>
                                </div>
                                <input type="hidden" name="display_order" value="<?php echo count($positions) + 1; ?>">
                                <button type="submit" name="add_position" class="btn btn-primary">Add Position</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <?php if (count($positions) > 0): ?>
                        <div class="card mb-3">
                            <div class="card-header"><h3>Add Candidate</h3></div>
                            <div class="card-body">
                                <form method="POST" autocomplete="off" id="addCandidateForm">
                                    <div class="form-group">
                                        <label class="form-label">Position *</label>
                                        <select name="position_id" class="form-control" required>
                                            <option value="">Select Position</option>
                                            <?php foreach ($positions as $pos): ?>
                                                <option value="<?php echo $pos['position_id']; ?>"><?php echo htmlspecialchars($pos['position_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Candidate Name *</label>
                                        <input type="text" name="candidate_name" class="form-control" required autocomplete="off">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Description/Platform</label>
                                        <textarea name="candidate_description" class="form-control" autocomplete="off"></textarea>
                                    </div>
                                    <button type="submit" name="add_candidate" class="btn btn-success">Add Candidate</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (count($positions) > 0): ?>
                <div class="card">
                    <div class="card-header"><h3>Positions & Candidates</h3></div>
                    <div class="card-body">
                        <?php foreach ($positions as $position): ?>
                            <div style="margin-bottom: 2rem; padding: 1rem; border: 1px solid #dee2e6; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: start;">
                                    <div>
                                        <h4 style="margin: 0;"><?php echo htmlspecialchars($position['position_name']); ?></h4>
                                        <?php if ($position['description']): ?>
                                            <p style="color: #666; margin: 0.5rem 0 0 0;"><?php echo htmlspecialchars($position['description']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" onsubmit="return confirm('⚠️ Delete this position?\\n\\nThis will also delete all candidates under this position.\\n\\nThis action CANNOT be undone.');" style="display: inline;">
                                        <input type="hidden" name="position_id" value="<?php echo $position['position_id']; ?>">
                                        <button type="submit" name="delete_position" class="btn btn-danger btn-sm">Delete Position</button>
                                    </form>
                                </div>
                                
                                <?php if (count($position['candidates']) > 0): ?>
                                    <div class="row mt-3">
                                        <?php foreach ($position['candidates'] as $candidate): ?>
                                            <div class="col-md-6 mb-2">
                                                <div style="padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                                                    <strong><?php echo htmlspecialchars($candidate['candidate_name']); ?></strong>
                                                    <?php if ($candidate['description']): ?>
                                                        <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem;"><?php echo htmlspecialchars($candidate['description']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p style="color: #999; font-style: italic;">No candidates added yet.</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
    <script>
        // Forcefully clear form fields to prevent duplication
        document.addEventListener('DOMContentLoaded', function() {
            // Clear Add Position form
            var positionForm = document.getElementById('addPositionForm');
            if (positionForm) {
                positionForm.reset();
                // Force clear all input fields
                positionForm.querySelectorAll('input[type="text"], textarea').forEach(function(field) {
                    field.value = '';
                });
            }
            
            // Clear Add Candidate form
            var candidateForm = document.getElementById('addCandidateForm');
            if (candidateForm) {
                candidateForm.reset();
                // Force clear all input fields
                candidateForm.querySelectorAll('input[type="text"], textarea').forEach(function(field) {
                    field.value = '';
                });
            }
        });
    </script>
</body>
</html>
