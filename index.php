<?php
/**
 * Landing Page
 * SKSU Online Voting System
 */
require_once 'includes/session.php';
require_once 'includes/app.php';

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKSU Online Voting System</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('/assets/css/style.css')); ?>">
</head>
<body>
    <div style="min-height: 100vh; background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%); display: flex; align-items: center; padding: 2rem 0;">
        <div class="container" style="max-width: 1400px;">
            <!-- Header Section -->
            <div style="text-align: center; margin-bottom: 3rem;">
                <img src="<?php echo htmlspecialchars(app_url('/assets/img/sksu-logo.png')); ?>" alt="SKSU Logo" style="width: 150px; height: 150px; margin-bottom: 1.5rem;">
                <h1 style="font-size: 3.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #1F2937; letter-spacing: -1px;">
                    SKSU Online Voting System
                </h1>
                <p style="font-size: 1.2rem; color: #6B7280; font-weight: 500;">Sultan Kudarat State University</p>
            </div>

            <!-- Main Content Card -->
            <div style="background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden; max-width: 1200px; margin: 0 auto;">
                <div class="row" style="margin: 0;">
                    <!-- Left Side - Welcome Text -->
                    <div class="col-md-6" style="padding: 3rem; display: flex; flex-direction: column; justify-content: center;">
                        <h2 style="color: #333; font-size: 2.2rem; margin-bottom: 1.5rem; font-weight: 600;">
                            Welcome to the Voting Platform
                        </h2>
                        <p style="color: #666; font-size: 1.1rem; line-height: 1.8; margin-bottom: 2rem;">
                            A secure and transparent system designed for student organization elections. 
                            Experience fast, reliable, and democratic voting at your fingertips.
                        </p>

                        <!-- Features Grid -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                            <div style="display: flex; align-items: start;">
                                <div style="font-size: 2rem; margin-right: 1rem;">🔒</div>
                                <div>
                                    <h4 style="color: #4F46E5; margin-bottom: 0.25rem; font-size: 1.1rem; font-weight: 600;">Secure</h4>
                                    <p style="color: #6B7280; font-size: 0.9rem; margin: 0;">Encrypted & protected</p>
                                </div>
                            </div>
                            <div style="display: flex; align-items: start;">
                                <div style="font-size: 2rem; margin-right: 1rem;">⚡</div>
                                <div>
                                    <h4 style="color: #4F46E5; margin-bottom: 0.25rem; font-size: 1.1rem; font-weight: 600;">Fast</h4>
                                    <p style="color: #6B7280; font-size: 0.9rem; margin: 0;">Quick & efficient</p>
                                </div>
                            </div>
                            <div style="display: flex; align-items: start;">
                                <div style="font-size: 2rem; margin-right: 1rem;">📊</div>
                                <div>
                                    <h4 style="color: #4F46E5; margin-bottom: 0.25rem; font-size: 1.1rem; font-weight: 600;">Transparent</h4>
                                    <p style="color: #6B7280; font-size: 0.9rem; margin: 0;">Real-time results</p>
                                </div>
                            </div>
                            <div style="display: flex; align-items: start;">
                                <div style="font-size: 2rem; margin-right: 1rem;">✅</div>
                                <div>
                                    <h4 style="color: #4F46E5; margin-bottom: 0.25rem; font-size: 1.1rem; font-weight: 600;">Reliable</h4>
                                    <p style="color: #6B7280; font-size: 0.9rem; margin: 0;">Tested & verified</p>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                            <a href="<?php echo htmlspecialchars(app_url('/login.php')); ?>" class="btn btn-primary" style="font-size: 1.1rem; padding: 0.875rem 2.5rem; display: inline-block; width: fit-content;">
                                Login
                            </a>
                            <a href="<?php echo htmlspecialchars(app_url('/register.php')); ?>" class="btn btn-secondary" style="font-size: 1.1rem; padding: 0.875rem 2.5rem; display: inline-block; width: fit-content; background: white; color: #4F46E5; border: 2px solid #4F46E5;">
                                Register as Student
                            </a>
                        </div>
                    </div>

                    <!-- Right Side - Visual/Info -->
                    <div class="col-md-6" style="background: linear-gradient(135deg, #EEF2FF 0%, #E0E7FF 100%); padding: 3rem; display: flex; flex-direction: column; justify-content: center; border-left: 1px solid #C7D2FE;">
                        <div style="text-align: center; margin-bottom: 2rem;">
                            <div style="font-size: 5rem; margin-bottom: 1rem;">🗳️</div>
                            <h3 style="font-size: 1.8rem; margin-bottom: 1rem; color: #4338CA; font-weight: 600;">Your Voice Matters</h3>
                            <p style="font-size: 1rem; color: #6366F1; line-height: 1.6;">
                                Participate in democratic elections for student organizations. 
                                Every vote counts towards building a better campus community.
                            </p>
                        </div>

                        <div style="background: white; border-radius: 12px; padding: 2rem; margin-top: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <h4 style="margin-bottom: 1rem; font-size: 1.2rem; color: #1F2937; font-weight: 600;">Getting Started</h4>
                            <ul style="list-style: none; padding: 0; margin: 0;">
                                <li style="padding: 0.75rem 0; border-bottom: 1px solid rgba(255,255,255,0.2);">
                                    <strong>1.</strong> Login with your credentials
                                </li>
                                <li style="padding: 0.75rem 0; border-bottom: 1px solid rgba(255,255,255,0.2);">
                                    <strong>2.</strong> View active elections
                                </li>
                                <li style="padding: 0.75rem 0; border-bottom: 1px solid rgba(255,255,255,0.2);">
                                    <strong>3.</strong> Cast your vote
                                </li>
                                <li style="padding: 0.75rem 0;">
                                    <strong>4.</strong> View results after closing
                                </li>
                            </ul>
                        </div>

                        <p style="font-size: 0.85rem; margin-top: 2rem; opacity: 0.8; text-align: center;">
                            Need help? Contact your organization officer or system administrator.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo htmlspecialchars(app_url('/assets/js/script.js')); ?>"></script>
</body>
</html>
