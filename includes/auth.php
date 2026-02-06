<?php
/**
 * Authentication Functions
 * SKSU Online Voting System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/session.php';

/**
 * Authenticate user login
 */
function authenticateUser($username, $password) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM users 
            WHERE username = :username AND status = 'active'
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Create new user
 */
function createUser($data) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO users (username, password, full_name, email, role, student_id, organization_id, status)
            VALUES (:username, :password, :full_name, :email, :role, :student_id, :organization_id, :status)
        ");
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt->execute([
            'username' => $data['username'],
            'password' => $hashedPassword,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'student_id' => $data['student_id'] ?? null,
            'organization_id' => $data['organization_id'] ?? null,
            'status' => 'active'
        ]);
        
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Check if username exists
 */
function usernameExists($username, $excludeUserId = null) {
    global $conn;
    
    try {
        $sql = "SELECT COUNT(*) FROM users WHERE username = :username";
        if ($excludeUserId) {
            $sql .= " AND user_id != :user_id";
        }
        
        $stmt = $conn->prepare($sql);
        $params = ['username' => $username];
        if ($excludeUserId) {
            $params['user_id'] = $excludeUserId;
        }
        
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Update user status
 */
function updateUserStatus($userId, $status) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("UPDATE users SET status = :status WHERE user_id = :user_id");
        $stmt->execute([
            'status' => $status,
            'user_id' => $userId
        ]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Update user
 */
function updateUser($userId, $data) {
    global $conn;
    
    try {
        $sql = "UPDATE users SET 
                full_name = :full_name,
                email = :email,
                organization_id = :organization_id";
        
        $params = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'organization_id' => $data['organization_id'] ?? null,
            'user_id' => $userId
        ];
        
        // Only update password if provided
        if (!empty($data['password'])) {
            $sql .= ", password = :password";
            $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        $sql .= " WHERE user_id = :user_id";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

