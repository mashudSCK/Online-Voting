<?php
/**
 * Student - View Results
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('student');

$voterId = getCurrentUserId();

// Get completed elections the student is eligible for (from eligible_voters table)
$stmt = $conn->prepare("
    SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN eligible_voters ev ON e.election_id = ev.election_id
    WHERE ev.voter_id = ?
    ORDER BY e.end_datetime DESC
");
$stmt->execute([$voterId]);
$elections = $stmt->fetchAll();

// Get results for specific election
$results = [];
$selectedElection = null;
if (isset($_GET['election_id'])) {
    $electionId = (int)$_GET['election_id'];
    
    // Verify student is eligible for this election (from eligible_voters table)
    $stmt = $conn->prepare("
        SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide
        FROM elections e
        JOIN organizations o ON e.organization_id = o.organization_id
        JOIN eligible_voters ev ON e.election_id = ev.election_id
        WHERE e.election_id = ? AND ev.voter_id = ?
    ");
    $stmt->execute([$electionId, $voterId]);
    $selectedElection = $stmt->fetch();
    
    if ($selectedElection) {
        $status = getElectionStatus($selectedElection['start_datetime'], $selectedElection['end_datetime']);
        
        // Only show results if election is closed
        if ($status === 'closed') {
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
                                    <?php $electionStatus = getElectionStatus($election['start_datetime'], $election['end_datetime']); ?>
                                    <option value="<?php echo $election['election_id']; ?>"
                                            <?php echo (isset($_GET['election_id']) && $_GET['election_id'] == $election['election_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($election['election_title']); ?> 
                                        - <?php echo htmlspecialchars($election['organization_name']); ?>
                                        (<?php echo ucfirst($electionStatus); ?>)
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
            <?php if ($status === 'closed'): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3><?php echo htmlspecialchars($selectedElection['election_title']); ?></h3>
                            <span class="<?php echo getStatusBadge($status); ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Organization:</strong> <?php echo htmlspecialchars($selectedElection['organization_name']); ?></p>
                                <p><strong>Election Period:</strong> 
                                    <?php echo formatDate($selectedElection['start_datetime']); ?> - 
                                    <?php echo formatDate($selectedElection['end_datetime']); ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Total Eligible Voters:</strong> <?php echo $totalEligible; ?></p>
                                <p><strong>Total Votes Cast:</strong> <?php echo $totalVoted; ?> 
                                   (<?php echo $totalEligible > 0 ? round(($totalVoted / $totalEligible) * 100, 2) : 0; ?>% turnout)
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
                                <p style="margin-bottom: 1.5rem;"><strong>Total Votes Cast:</strong> <?php echo $position['total_votes']; ?></p>
                                
                                <?php if (count($position['candidates']) > 0): ?>
                                    <?php foreach ($position['candidates'] as $index => $candidate): ?>
                                        <?php 
                                            $percentage = $position['total_votes'] > 0 
                                                ? round(($candidate['vote_count'] / $position['total_votes']) * 100, 2) 
                                                : 0;
                                            $isWinner = ($index === 0 && $candidate['vote_count'] > 0);
                                        ?>
                                        <div class="result-item" style="<?php echo $isWinner ? 'border-left: 4px solid #28a745; padding-left: 1rem;' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div>
                                                    <strong style="<?php echo $isWinner ? 'color: #28a745; font-size: 1.1rem;' : ''; ?>">
                                                        <?php echo $isWinner ? '🏆 ' : ''; ?>
                                                        <?php echo htmlspecialchars($candidate['candidate_name']); ?>
                                                    </strong>
                                                    <?php if ($candidate['description']): ?>
                                                        <br><small style="color: #666;"><?php echo htmlspecialchars($candidate['description']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="text-align: right;">
                                                    <strong style="font-size: 1.2rem;"><?php echo $candidate['vote_count']; ?></strong> votes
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
                        No results available for this election yet.
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-warning">
                    <strong>⚠️ Results Not Available Yet</strong><br>
                    Results will be available after the election ends on <?php echo formatDateTime($selectedElection['end_datetime']); ?>.
                    Current status: <strong><?php echo ucfirst($status); ?></strong>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
