<?php
/**
 * Officer - View Results
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('officer');

$orgId = getCurrentUserOrgId();

// Get all elections for this organization
$stmt = $conn->prepare("SELECT * FROM elections WHERE organization_id = ? ORDER BY created_at DESC");
$stmt->execute([$orgId]);
$elections = $stmt->fetchAll();

// Get results for specific election
$results = [];
if (isset($_GET['election_id'])) {
    $electionId = (int)$_GET['election_id'];
    
    // Verify election belongs to officer's organization
    $stmt = $conn->prepare("SELECT * FROM elections WHERE election_id = ? AND organization_id = ?");
    $stmt->execute([$electionId, $orgId]);
    $selectedElection = $stmt->fetch();
    
    if ($selectedElection) {
        // Get positions and vote counts
        $stmt = $conn->prepare("
            SELECT p.position_id, p.position_name, p.description
            FROM positions p
            WHERE p.election_id = ?
            ORDER BY p.position_id
        ");
        $stmt->execute([$electionId]);
        $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($positions as $key => $position) {
            // Get candidates with vote counts
            $stmt = $conn->prepare("
                SELECT 
                    c.candidate_id,
                    c.candidate_name,
                    c.description,
                    COUNT(v.vote_id) as vote_count
                FROM candidates c
                LEFT JOIN votes v ON c.candidate_id = v.candidate_id
                WHERE c.position_id = ?
                GROUP BY c.candidate_id
                ORDER BY vote_count DESC
            ");
            $stmt->execute([$position['position_id']]);
            $positions[$key]['candidates'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate total votes for this position
            $positions[$key]['total_votes'] = array_sum(array_column($positions[$key]['candidates'], 'vote_count'));
        }
        
        $results = $positions;
        
        // Get voter statistics
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM eligible_voters WHERE election_id = ?");
        $stmt->execute([$electionId]);
        $totalEligible = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT voter_id) as total FROM votes WHERE election_id = ?");
        $stmt->execute([$electionId]);
        $totalVoted = $stmt->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - SKSU Voting System</title>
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
        <h1 style="margin-bottom: 2rem;">Election Results</h1>
        
        <?php displayMessage(); ?>
        
        <div class="card mb-4">
            <div class="card-header"><h3>Select Election</h3></div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-8">
                            <select name="election_id" class="form-control" required>
                                <option value="">Select an election to view results</option>
                                <?php foreach ($elections as $election): ?>
                                    <option value="<?php echo $election['election_id']; ?>"
                                            <?php echo (isset($_GET['election_id']) && $_GET['election_id'] == $election['election_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($election['election_title']); ?> 
                                        (<?php echo formatDate($election['start_datetime']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">View Results</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if (isset($selectedElection) && $selectedElection): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3><?php echo htmlspecialchars($selectedElection['election_title']); ?></h3>
                        <span class="<?php echo getStatusBadge(getElectionStatus($selectedElection['start_datetime'], $selectedElection['end_datetime'])); ?>">
                            <?php echo ucfirst(getElectionStatus($selectedElection['start_datetime'], $selectedElection['end_datetime'])); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Start:</strong> <?php echo formatDateTime($selectedElection['start_datetime']); ?></p>
                            <p><strong>End:</strong> <?php echo formatDateTime($selectedElection['end_datetime']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Eligible Voters:</strong> <?php echo $totalEligible; ?></p>
                            <p><strong>Votes Cast:</strong> <?php echo $totalVoted; ?> 
                               (<?php echo $totalEligible > 0 ? round(($totalVoted / $totalEligible) * 100, 2) : 0; ?>%)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (count($results) > 0): ?>
                <?php foreach ($results as $position): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4><?php echo htmlspecialchars($position['position_name']); ?></h4>
                            <?php if ($position['description']): ?>
                                <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; opacity: 0.9;">
                                    <?php echo htmlspecialchars($position['description']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <p style="margin-bottom: 1rem;"><strong>Total Votes:</strong> <?php echo $position['total_votes']; ?></p>
                            
                            <?php if (count($position['candidates']) > 0): ?>
                                <?php foreach ($position['candidates'] as $candidate): ?>
                                    <?php 
                                        $percentage = $position['total_votes'] > 0 
                                            ? round(($candidate['vote_count'] / $position['total_votes']) * 100, 2) 
                                            : 0;
                                    ?>
                                    <div class="result-item">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div>
                                                <strong><?php echo htmlspecialchars($candidate['candidate_name']); ?></strong>
                                                <?php if ($candidate['description']): ?>
                                                    <br><small style="color: #666;"><?php echo htmlspecialchars($candidate['description']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <div style="text-align: right;">
                                                <strong><?php echo $candidate['vote_count']; ?> votes</strong>
                                                <br><span style="color: #666; font-size: 0.9rem;"><?php echo $percentage; ?>%</span>
                                            </div>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: <?php echo $percentage; ?>%;">
                                                <?php echo $percentage; ?>%
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: #999; font-style: italic;">No candidates for this position.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    No positions or candidates have been added to this election yet.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
