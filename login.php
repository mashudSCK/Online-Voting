<?php
/**
 * Login Page
 * SKSU Online Voting System
 */
require_once 'includes/session.php';
require_once 'includes/auth.php';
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

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $user = authenticateUser($username, $password);
        
        if ($user) {
            setUserSession($user);
            
            // Redirect based on role
            switch ($user['role']) {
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
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SKSU Online Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body style="margin: 0; padding: 0; overflow-x: hidden;">
    <div style="min-height: 100vh; background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem;">
        <div style="width: 100%; max-width: 500px;">
            <!-- Header -->
            <div style="text-align: center; margin-bottom: 2rem;">
                <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 120px; height: 120px; margin-bottom: 1rem;">
                <h1 style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #1F2937;">
                    SKSU Online Voting System
                </h1>
                <p style="font-size: 1.1rem; color: #6B7280; font-weight: 500;">Login to your account</p>
            </div>

            <!-- Login Card -->
            <div style="background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden;">
                <div style="padding: 3rem;">
                    <h2 style="color: #333; margin-bottom: 0.5rem; font-size: 1.8rem;">Welcome Back!</h2>
                    <p style="color: #666; margin-bottom: 2rem;">Enter your credentials to access your account</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="username" class="form-label">Username</label>
                            <input type="text"
                                   id="username"
                                   name="username"
                                   class="form-control"
                                   style="padding: 0.75rem; font-size: 1rem;"
                                   required
                                   autofocus
                                   placeholder="Enter your username"
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control"
                                   style="padding: 0.75rem; font-size: 1rem;"
                                   placeholder="Enter your password"
                                   required>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem; padding: 0.875rem; font-size: 1.1rem; font-weight: 600;">
                            Login to Dashboard →
                        </button>
                    </form>

                    <div class="demo-credentials alert-info" data-persist="true" style="margin-top: 1.5rem;">
                        <strong>Demo credentials (public visitors)</strong><br>
                        Admin: <strong>demo_admin</strong> / <strong>demo1234</strong><br>
                        Officer: <strong>demo_officer</strong> / <strong>demo1234</strong><br>
                        Student: <strong>demo_student</strong> / <strong>demo1234</strong>
                    </div>

                    <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #E5E7EB;">
                        <p style="color: #6B7280; margin-bottom: 0.5rem;">Don't have an account?</p>
                        <a href="<?php echo htmlspecialchars(app_url('/register.php')); ?>" style="color: #4F46E5; text-decoration: none; font-weight: 600;">
                            Register as Student →
                        </a>
                    </div>

                    <div style="text-align: center; margin-top: 1rem;">
                        <a href="<?php echo htmlspecialchars(app_url('/index.php')); ?>" style="color: #6B7280; text-decoration: none;">
                            ← Back to Home
                        </a>
                    </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div style="text-align: center; margin-top: 2rem; color: #6B7280;">
            <p style="font-size: 0.9rem;">Sultan Kudarat State University</p>
        </div>
    </div>

    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
