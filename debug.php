<?php
/**
 * Database Debug - Check Organizations and Eligible Voters
 */
require_once 'includes/session.php';
require_once 'config/database.php';

requireRole('admin');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Debug</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <div class="container py-4">
        <h1>Database Status Check</h1>
        
        <div class="card mt-4">
            <div class="card-header"><h3>Organizations</h3></div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Scope</th>
                            <th>Campus</th>
                            <th>Campus Wide</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("SELECT * FROM organizations");
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo $row['organization_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['organization_name']); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['organization_code'] ?? 'NULL'); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['scope'] ?? 'department'); ?></td>
                            <td><?php echo htmlspecialchars($row['campus'] ?? '-'); ?></td>
                            <td><?php echo $row['is_campus_wide'] ? 'YES' : 'NO'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header"><h3>Elections</h3></div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Org ID</th>
                            <th>Org Name</th>
                            <th>Org Code</th>
                            <th>Eligible Voters</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("
                            SELECT e.*, o.organization_name, o.organization_code,
                                   (SELECT COUNT(*) FROM eligible_voters WHERE election_id = e.election_id) as voter_count
                            FROM elections e
                            JOIN organizations o ON e.organization_id = o.organization_id
                            ORDER BY e.created_at DESC
                        ");
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo $row['election_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['election_title']); ?></td>
                            <td><?php echo $row['organization_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['organization_name']); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['organization_code'] ?? 'NULL'); ?></strong></td>
                            <td><?php echo $row['voter_count']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header"><h3>Students</h3></div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Campus</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("SELECT * FROM users WHERE role = 'student' ORDER BY campus");
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo $row['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['campus'] ?? 'NULL'); ?></strong></td>
                            <td><?php echo $row['status']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="alert alert-info mt-4">
            <h4>Database Verification:</h4>
            <p>This page shows the current database structure for organizations and elections.</p>
            <p><strong>Note:</strong> System now supports SBO (Campus-wide) and USG (University-wide) elections only.</p>
        </div>

        <a href="<?php echo htmlspecialchars(app_url('/admin/index.php')); ?>" class="btn btn-secondary mt-3">Back to Admin Dashboard</a>
    </div>
</body>
</html>
