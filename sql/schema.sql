-- SKSU Online Voting System Database Schema
-- Created: December 14, 2025
-- Updated: December 16, 2025 - Added multi-campus support (campus field, scope field)

-- Create database
CREATE DATABASE IF NOT EXISTS sksu_voting_system;
USE sksu_voting_system;

-- Table: users
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'officer', 'student') NOT NULL,
    student_id VARCHAR(20) DEFAULT NULL,
    campus ENUM('Isulan', 'Access', 'Tacurong', 'Bagumbayan', 'Lutayan', 'Palimbang', 'Kalamansig') DEFAULT NULL,
    organization_id INT DEFAULT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(64) DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_organization (organization_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: organizations
CREATE TABLE organizations (
    organization_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_name VARCHAR(100) NOT NULL,
    organization_code VARCHAR(10) DEFAULT NULL,
    scope ENUM('campus', 'university') DEFAULT 'campus',
    campus ENUM('Isulan', 'Access', 'Tacurong', 'Bagumbayan', 'Lutayan', 'Palimbang', 'Kalamansig') DEFAULT NULL,
    description TEXT,
    is_campus_wide BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_campus_wide (is_campus_wide)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: elections
CREATE TABLE elections (
    election_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    election_title VARCHAR(200) NOT NULL,
    description TEXT,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    status ENUM('upcoming', 'active', 'closed') DEFAULT 'upcoming',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(organization_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_organization (organization_id),
    INDEX idx_status (status),
    INDEX idx_dates (start_datetime, end_datetime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: positions
CREATE TABLE positions (
    position_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position_name VARCHAR(100) NOT NULL,
    description TEXT,
    max_votes INT DEFAULT 1,
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
    INDEX idx_election (election_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: candidates
CREATE TABLE candidates (
    candidate_id INT AUTO_INCREMENT PRIMARY KEY,
    position_id INT NOT NULL,
    candidate_name VARCHAR(100) NOT NULL,
    description TEXT,
    photo_url VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (position_id) REFERENCES positions(position_id) ON DELETE CASCADE,
    INDEX idx_position (position_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: votes
CREATE TABLE votes (
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position_id INT NOT NULL,
    candidate_id INT NOT NULL,
    voter_id INT NOT NULL,
    vote_datetime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (position_id) REFERENCES positions(position_id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE CASCADE,
    FOREIGN KEY (voter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_election (election_id),
    INDEX idx_voter (voter_id),
    INDEX idx_candidate (candidate_id),
    UNIQUE KEY unique_vote (election_id, position_id, voter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: eligible_voters
CREATE TABLE eligible_voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    voter_id INT NOT NULL,
    has_voted BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (voter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_election (election_id),
    INDEX idx_voter (voter_id),
    INDEX idx_has_voted (has_voted),
    UNIQUE KEY unique_eligibility (election_id, voter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Data for Testing

-- Insert default admin
INSERT INTO users (username, password, full_name, email, role, status) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@sksu.edu.ph', 'admin', 'active');
-- Default password: password

-- Insert sample organizations
INSERT INTO organizations (organization_name, organization_code, scope, campus, description, is_campus_wide, status) VALUES
('Student Body Organization', 'SBO', 'campus', 'Isulan', 'Campus-wide student government for Isulan campus', FALSE, 'active'),
('Student Body Organization', 'SBO', 'campus', 'Access', 'Campus-wide student government for Access campus', FALSE, 'active'),
('Student Body Organization', 'SBO', 'campus', 'Tacurong', 'Campus-wide student government for Tacurong campus', FALSE, 'active'),
('University Student Government', 'USG', 'university', NULL, 'University-wide student government for all SKSU students', TRUE, 'active');

-- Insert sample officers
INSERT INTO users (username, password, full_name, email, role, organization_id, status) VALUES
('officer_ssc', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan Dela Cruz', 'juan.delacruz@sksu.edu.ph', 'officer', 1, 'active'),
('officer_css', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria Santos', 'maria.santos@sksu.edu.ph', 'officer', 2, 'active'),
('officer_eng', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pedro Reyes', 'pedro.reyes@sksu.edu.ph', 'officer', 3, 'active');
-- Default password: password

-- Insert sample students with campus only
INSERT INTO users (username, password, full_name, email, role, student_id, campus, email_verified, status) VALUES
('student1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Anna Mae Lopez', 'anna.lopez@sksu.edu.ph', 'student', '2021-00001', 'Isulan', TRUE, 'active'),
('student2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos Mendoza', 'carlos.mendoza@sksu.edu.ph', 'student', '2021-00002', 'Isulan', TRUE, 'active'),
('student3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Isabella Garcia', 'isabella.garcia@sksu.edu.ph', 'student', '2021-00003', 'Access', TRUE, 'active'),
('student4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Miguel Torres', 'miguel.torres@sksu.edu.ph', 'student', '2021-00004', 'Tacurong', TRUE, 'active'),
('student5', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sofia Ramos', 'sofia.ramos@sksu.edu.ph', 'student', '2021-00005', 'Isulan', TRUE, 'active');
-- Default password: password

-- Demo accounts for public portfolio deployments
-- Demo password: demo1234
INSERT INTO users (username, password, full_name, email, role, organization_id, email_verified, status) VALUES
('demo_admin', '$2y$10$k.mMCJfoCwDFoEubqeaCaua826fyZh7/0mKePtI86.Lr851zXkc.G', 'Demo Administrator', 'demo.admin@sksu.edu.ph', 'admin', NULL, TRUE, 'active'),
('demo_officer', '$2y$10$k.mMCJfoCwDFoEubqeaCaua826fyZh7/0mKePtI86.Lr851zXkc.G', 'Demo Officer', 'demo.officer@sksu.edu.ph', 'officer', 4, TRUE, 'active');

INSERT INTO users (username, password, full_name, email, role, student_id, campus, email_verified, status) VALUES
('demo_student', '$2y$10$k.mMCJfoCwDFoEubqeaCaua826fyZh7/0mKePtI86.Lr851zXkc.G', 'Demo Student', 'demo.student@sksu.edu.ph', 'student', 'DEMO-00001', 'Isulan', TRUE, 'active');

-- Insert sample election
INSERT INTO elections (organization_id, election_title, description, start_datetime, end_datetime, status, created_by) VALUES
(1, 'SSC General Elections 2025', 'Annual election for Supreme Student Council officers', '2025-12-20 08:00:00', '2025-12-20 17:00:00', 'upcoming', 2);

-- Insert sample positions
INSERT INTO positions (election_id, position_name, description, max_votes) VALUES
(1, 'President', 'Student Council President', 1),
(1, 'Vice President', 'Student Council Vice President', 1),
(1, 'Secretary', 'Student Council Secretary', 1),
(1, 'Treasurer', 'Student Council Treasurer', 1);

-- Insert sample candidates
INSERT INTO candidates (position_id, candidate_name, description) VALUES
(1, 'John Michael Cruz', 'BS Computer Science, 3rd Year. Experienced leader with vision for student welfare.'),
(1, 'Sarah Jane Flores', 'BS Business Administration, 3rd Year. Dedicated to improving student services.'),
(2, 'Mark Anthony Reyes', 'BS Engineering, 2nd Year. Committed to bridging student-admin communication.'),
(2, 'Lisa Ann Domingo', 'BS Education, 3rd Year. Passionate about student development programs.'),
(3, 'Kevin James Santos', 'BS Computer Science, 2nd Year. Detail-oriented and organized.'),
(4, 'Rachel Mae Gonzales', 'BS Accountancy, 3rd Year. Strong financial management background.');

-- Make all students eligible for the sample election
INSERT INTO eligible_voters (election_id, voter_id, has_voted)
SELECT 1, user_id, FALSE FROM users WHERE role = 'student';

-- In phpMyAdmin SQL tab or MySQL command line
-- Execute: sql/remove_department_migration.sql
