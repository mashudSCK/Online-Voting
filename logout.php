<?php
/**
 * Logout Handler
 * SKSU Online Voting System
 */
require_once 'includes/session.php';

destroySession();
header('Location: ' . app_url('/login.php'));
exit();

