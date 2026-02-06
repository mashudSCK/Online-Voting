<?php
/**
 * Student Registration Page
 * SKSU Online Voting System
 */
require_once 'includes/session.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    switch ($role) {
        case 'admin':
            header('Location: ' . app_url('/admin/index.php'));
            break;
        case 'officer':
            header('Location: ' . app_url('/officer/index.php'));
            break;
        case 'student':
            header('Location: ' . app_url('/student/index.php'));
            break;
    }
    exit();
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $student_id = sanitize($_POST['student_id'] ?? '');
    $campus = sanitize($_POST['campus'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($full_name) || empty($email) || empty($student_id) || empty($campus) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (!preg_match('/@sksu\.edu\.ph$/i', $email)) {
        $error = 'Only SKSU institutional email addresses (@sksu.edu.ph) are allowed.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    }
    
    if (empty($error) && !in_array($campus, ['Access', 'Isulan', 'Tacurong', 'Bagumbayan', 'Lutayan', 'Palimbang', 'Kalamansig'])) {
        $error = 'Invalid campus selection.';
    }
    
    if (empty($error)) {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'This email address is already registered.';
            } else {
                // Check if student ID already exists
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE student_id = ?");
                $stmt->execute([$student_id]);
                if ($stmt->fetch()) {
                    $error = 'This student ID is already registered.';
                } else {
                    // Create username from email (part before @)
                    $username = strtolower(explode('@', $email)[0]);
                    
                    // Check if username exists, append number if needed
                    $original_username = $username;
                    $counter = 1;
                    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    while ($stmt->fetch()) {
                        $username = $original_username . $counter;
                        $counter++;
                        $stmt->execute([$username]);
                    }
                    
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Generate verification token
                    $verification_token = bin2hex(random_bytes(32));
                    
                    // Insert new user
                    $stmt = $conn->prepare("
                        INSERT INTO users (username, password, full_name, email, role, student_id, campus, email_verified, verification_token, status) 
                        VALUES (?, ?, ?, ?, 'student', ?, ?, FALSE, ?, 'active')
                    ");
                    
                    if ($stmt->execute([$username, $hashed_password, $full_name, $email, $student_id, $campus, $verification_token])) {
                        // Get the newly created user_id
                        $newUserId = $conn->lastInsertId();
                        
                        // Note: In production, send verification email here
                        // For now, we'll auto-verify for testing
                        $stmt = $conn->prepare("UPDATE users SET email_verified = TRUE WHERE user_id = ?");
                        $stmt->execute([$newUserId]);
                        
                        // Add student to eligible_voters for existing elections matching their campus
                        // Get all active/upcoming elections based on scope (university-wide USG or campus-wide SBO)
                        $stmt = $conn->prepare("
                            SELECT e.election_id, o.scope, o.campus, o.organization_code
                            FROM elections e
                            JOIN organizations o ON e.organization_id = o.organization_id
                            WHERE e.end_datetime > NOW()
                            AND (o.scope = 'university' OR (o.scope = 'campus' AND o.campus = ?))
                        ");
                        $stmt->execute([$campus]);
                        $eligibleElections = $stmt->fetchAll();
                        
                        // Insert into eligible_voters for each matching election
                        foreach ($eligibleElections as $election) {
                            $stmt = $conn->prepare("INSERT IGNORE INTO eligible_voters (election_id, voter_id) VALUES (?, ?)");
                            $stmt->execute([$election['election_id'], $newUserId]);
                        }
                        
                        $success = 'Registration successful! Your username is: <strong>' . htmlspecialchars($username) . '</strong>. You can now login.';
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Registration failed due to a database error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - SKSU Online Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <div style="min-height: 100vh; background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%); display: flex; align-items: center; padding: 2rem;">
        <div class="container" style="max-width: 600px; margin: 0 auto;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 2rem;">
                <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 100px; height: 100px; margin-bottom: 1rem;">
                <h1 style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #1F2937;">
                    Student Registration
                </h1>
                <p style="font-size: 1.1rem; color: #6B7280; font-weight: 500;">SKSU Online Voting System</p>
            </div>

            <!-- Registration Card -->
            <div class="card" style="box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
                <div class="card-header">
                    <h2 style="margin: 0; font-size: 1.5rem;">Create Your Account</h2>
                </div>
                <div class="card-body" style="padding: 2rem;">
                    <?php if ($error): ?>
                        <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success" style="margin-bottom: 1.5rem;">
                            <?php echo $success; ?>
                        </div>
                        <div style="text-align: center; margin-top: 1.5rem;">
                            <a href="<?php echo htmlspecialchars(app_url('/login.php')); ?>" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                                Go to Login →
                            </a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name <span style="color: #EF4444;">*</span></label>
                                <input type="text" 
                                       id="full_name" 
                                       name="full_name" 
                                       class="form-control" 
                                       placeholder="Juan Dela Cruz"
                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label for="email" class="form-label">SKSU Email Address <span style="color: #EF4444;">*</span></label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       class="form-control" 
                                       placeholder="juan.delacruz@sksu.edu.ph"
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                       pattern=".*@sksu\.edu\.ph$"
                                       title="Must be an SKSU institutional email (@sksu.edu.ph)"
                                       required>
                                <small style="color: #6B7280; font-size: 0.875rem;">Must be your SKSU institutional email</small>
                            </div>

                            <div class="form-group">
                                <label for="student_id" class="form-label">Student ID Number <span style="color: #EF4444;">*</span></label>
                                <input type="text" 
                                       id="student_id" 
                                       name="student_id" 
                                       class="form-control" 
                                       placeholder="xxxxx"
                                       value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label for="campus" class="form-label">Campus <span style="color: #EF4444;">*</span></label>
                                <select id="campus" 
                                        name="campus" 
                                        class="form-control"
                                        required>
                                    <option value="">-- Select Your Campus --</option>
                                    <option value="Access" <?php echo (($_POST['campus'] ?? '') === 'Access') ? 'selected' : ''; ?>>Access (Main Campus)</option>
                                    <option value="Isulan" <?php echo (($_POST['campus'] ?? '') === 'Isulan') ? 'selected' : ''; ?>>Isulan Campus</option>
                                    <option value="Tacurong" <?php echo (($_POST['campus'] ?? '') === 'Tacurong') ? 'selected' : ''; ?>>Tacurong Campus</option>
                                    <option value="Bagumbayan" <?php echo (($_POST['campus'] ?? '') === 'Bagumbayan') ? 'selected' : ''; ?>>Bagumbayan Campus</option>
                                    <option value="Lutayan" <?php echo (($_POST['campus'] ?? '') === 'Lutayan') ? 'selected' : ''; ?>>Lutayan Campus</option>
                                    <option value="Palimbang" <?php echo (($_POST['campus'] ?? '') === 'Palimbang') ? 'selected' : ''; ?>>Palimbang Campus</option>
                                    <option value="Kalamansig" <?php echo (($_POST['campus'] ?? '') === 'Kalamansig') ? 'selected' : ''; ?>>Kalamansig Campus</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="password" class="form-label">Password <span style="color: #EF4444;">*</span></label>
                                <input type="password" 
                                       id="password" 
                                       name="password" 
                                       class="form-control" 
                                       placeholder="Minimum 6 characters"
                                       minlength="6"
                                       required>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password" class="form-label">Confirm Password <span style="color: #EF4444;">*</span></label>
                                <input type="password" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       class="form-control" 
                                       placeholder="Re-enter your password"
                                       minlength="6"
                                       required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem; padding: 0.875rem; font-size: 1.05rem;">
                                Create Account
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #E5E7EB;">
                        <p style="color: #6B7280; margin-bottom: 0.5rem;">Already have an account?</p>
                        <a href="<?php echo htmlspecialchars(app_url('/login.php')); ?>" style="color: #4F46E5; text-decoration: none; font-weight: 600;">
                            Login Here →
                        </a>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="<?php echo htmlspecialchars(app_url('/index.php')); ?>" style="color: #6B7280; text-decoration: none;">
                    ← Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
