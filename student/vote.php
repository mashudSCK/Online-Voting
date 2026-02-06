<?php
/**
 * Student - Vote in Election
 * SKSU Online Voting System
 */
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

requireRole('student');

$voterId = getCurrentUserId();
$electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Verify student is eligible and election is active (check eligible_voters table)
$stmt = $conn->prepare("
    SELECT e.*, o.organization_name, o.organization_code, o.is_campus_wide,
           ev.has_voted
    FROM elections e
    JOIN organizations o ON e.organization_id = o.organization_id
    JOIN eligible_voters ev ON e.election_id = ev.election_id
    WHERE e.election_id = ? AND ev.voter_id = ?
");
$stmt->execute([$electionId, $voterId]);
$election = $stmt->fetch();

// Validation checks
if (!$election) {
    redirect(app_url('/student/index.php'), 'Invalid election or you are not eligible to vote in this election.', 'error');
}

if ($election['has_voted']) {
    redirect(app_url('/student/index.php'), 'You have already voted in this election.', 'error');
}

$status = getElectionStatus($election['start_datetime'], $election['end_datetime']);
if ($status !== 'active') {
    redirect(app_url('/student/index.php'), 'This election is not currently active.', 'error');
}

// Get positions and candidates
$stmt = $conn->prepare("
    SELECT * FROM positions 
    WHERE election_id = ? 
    ORDER BY position_id
");
$stmt->execute([$electionId]);
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($positions as $key => $position) {
    $stmt = $conn->prepare("SELECT * FROM candidates WHERE position_id = ?");
    $stmt->execute([$position['position_id']]);
    $positions[$key]['candidates'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_vote'])) {
    $conn->beginTransaction();
    
    try {
        $hasVoted = false;
        
        foreach ($positions as $position) {
            if (isset($_POST['vote_' . $position['position_id']])) {
                $candidateId = (int)$_POST['vote_' . $position['position_id']];
                
                // Verify candidate belongs to this position
                $stmt = $conn->prepare("SELECT * FROM candidates WHERE candidate_id = ? AND position_id = ?");
                $stmt->execute([$candidateId, $position['position_id']]);
                
                if ($stmt->fetch()) {
                    // Record vote
                    $stmt = $conn->prepare("
                        INSERT INTO votes (election_id, position_id, candidate_id, voter_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$electionId, $position['position_id'], $candidateId, $voterId]);
                    $hasVoted = true;
                }
            }
        }
        
        // Mark voter as having voted
        if ($hasVoted) {
            $stmt = $conn->prepare("UPDATE eligible_voters SET has_voted = TRUE WHERE election_id = ? AND voter_id = ?");
            $stmt->execute([$electionId, $voterId]);
        }
        
        $conn->commit();
        redirect(app_url('/student/index.php'), 'Your vote has been successfully recorded!', 'success');
        
    } catch (Exception $e) {
        $conn->rollBack();
        redirect(app_url('/student/vote.php') . '?election_id=' . $electionId, 'Failed to record vote. Please try again.', 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - SKSU Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
    <style>
        .candidate-card {
            cursor: pointer;
            transition: all 0.3s;
        }
        .candidate-card:hover {
            border-color: #0066cc;
            transform: translateY(-2px);
        }
        .candidate-card.selected {
            border-color: #28a745;
            background-color: #f0f9f4;
        }
        .candidate-card input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
    </style>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1><?php echo htmlspecialchars($election['election_title']); ?></h1>
                <p style="color: #666; margin-bottom: 0;">
                    <strong>Organization:</strong> <?php echo htmlspecialchars($election['organization_name']); ?>
                </p>
            </div>
            <a href="<?php echo htmlspecialchars(app_url('/student/index.php')); ?>" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <?php displayMessage(); ?>
        
        <div class="alert alert-info">
            <strong>⚠️ Important:</strong> Please review your choices carefully before submitting. 
            You can only vote once in this election. Your vote is secret and cannot be changed after submission.
        </div>
        
        <form method="POST" action="" onsubmit="return confirmVote();">
            <?php if (count($positions) > 0): ?>
                <?php foreach ($positions as $position): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($position['position_name']); ?> *</h3>
                            <?php if ($position['description']): ?>
                                <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; opacity: 0.9;">
                                    <?php echo htmlspecialchars($position['description']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php if (count($position['candidates']) > 0): ?>
                                <?php foreach ($position['candidates'] as $candidate): ?>
                                    <div class="candidate-card" 
                                         onclick="selectCandidate(<?php echo $position['position_id']; ?>, <?php echo $candidate['candidate_id']; ?>)"
                                         data-position="<?php echo $position['position_id']; ?>"
                                         data-candidate="<?php echo $candidate['candidate_id']; ?>">
                                        <label style="display: flex; align-items: flex-start; cursor: pointer; width: 100%;">
                                            <input type="radio" 
                                                   name="vote_<?php echo $position['position_id']; ?>" 
                                                   value="<?php echo $candidate['candidate_id']; ?>" 
                                                   required
                                                   style="margin-top: 0.25rem;">
                                            <div style="flex: 1; margin-left: 1rem;">
                                                <h5 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($candidate['candidate_name']); ?></h5>
                                                <?php if ($candidate['description']): ?>
                                                    <p style="margin: 0; color: #666;">
                                                        <?php echo htmlspecialchars($candidate['description']); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: #999; font-style: italic;">No candidates available for this position.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="card">
                    <div class="card-body text-center">
                        <button type="submit" name="submit_vote" class="btn btn-success btn-lg" style="padding: 1rem 3rem;">
                            🗳️ Submit My Vote
                        </button>
                        <p style="margin-top: 1rem; color: #666;">
                            Make sure you have selected a candidate for each position before submitting.
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    This election has no positions or candidates yet. Please check back later.
                </div>
            <?php endif; ?>
        </form>
    </div>
    
    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
    <script>
        function selectCandidate(positionId, candidateId) {
            const cards = document.querySelectorAll(`[data-position="${positionId}"]`);
            cards.forEach(card => card.classList.remove('selected'));

            const selectedCard = document.querySelector(`[data-position="${positionId}"][data-candidate="${candidateId}"]`);
            if (selectedCard) {
                selectedCard.classList.add('selected');
            }

            const radio = document.querySelector(`input[name="vote_${positionId}"][value="${candidateId}"]`);
            if (radio) {
                radio.checked = true;
            }
        }
        
        function confirmVote() {
            return confirm('Are you sure you want to submit your vote? This action cannot be undone.');
        }

        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const positionId = this.name.replace('vote_', '');
                const candidateId = this.value;
                selectCandidate(positionId, candidateId);
            });
        });
    </script>
</body>
</html>
