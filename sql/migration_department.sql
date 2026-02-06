-- Migration Script: Add Department, Campus and Email Verification
-- Run this to update existing database to support multi-campus architecture

USE sksu_voting_system;

-- Add new columns to users table if they don't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS department ENUM('SBO', 'COE', 'CCS', 'CIT') DEFAULT NULL AFTER student_id,
ADD COLUMN IF NOT EXISTS campus ENUM('Isulan', 'Access', 'Tacurong', 'Bagumbayan', 'Lutayan', 'Palimbang', 'Kalamansig') DEFAULT NULL AFTER department,
ADD COLUMN IF NOT EXISTS email_verified BOOLEAN DEFAULT FALSE AFTER organization_id,
ADD COLUMN IF NOT EXISTS verification_token VARCHAR(64) DEFAULT NULL AFTER email_verified,
MODIFY COLUMN email VARCHAR(100) UNIQUE NOT NULL;

-- Add indexes if not exist
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_email (email);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_department (department);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_campus (campus);

-- Add new columns to organizations table
ALTER TABLE organizations
ADD COLUMN IF NOT EXISTS organization_code VARCHAR(10) DEFAULT NULL AFTER organization_name,
ADD COLUMN IF NOT EXISTS scope ENUM('department', 'campus', 'university') DEFAULT 'department' AFTER organization_code,
ADD COLUMN IF NOT EXISTS campus ENUM('Isulan', 'Access', 'Tacurong', 'Bagumbayan', 'Lutayan', 'Palimbang', 'Kalamansig') DEFAULT NULL AFTER scope,
ADD COLUMN IF NOT EXISTS is_campus_wide BOOLEAN DEFAULT FALSE AFTER description;

-- Add indexes if not exist
ALTER TABLE organizations ADD INDEX IF NOT EXISTS idx_campus_wide (is_campus_wide);
ALTER TABLE organizations ADD INDEX IF NOT EXISTS idx_scope (scope);
ALTER TABLE organizations ADD INDEX IF NOT EXISTS idx_campus (campus);

UPDATE organizations SET organization_code = 'SBO', scope = 'campus', campus = 'Isulan', is_campus_wide = FALSE
WHERE organization_name LIKE '%Student Body%' AND organization_name LIKE '%Isulan%';

UPDATE organizations SET organization_code = 'SBO', scope = 'campus', campus = 'Access', is_campus_wide = FALSE
WHERE organization_name LIKE '%Student Body%' AND organization_name LIKE '%Access%';

UPDATE organizations SET organization_code = 'SBO', scope = 'campus', campus = 'Tacurong', is_campus_wide = FALSE
WHERE organization_name LIKE '%Student Body%' AND organization_name LIKE '%Tacurong%';

UPDATE organizations SET organization_code = 'USG', scope = 'university', campus = NULL, is_campus_wide = TRUE
WHERE organization_name LIKE '%University%Student%' OR organization_name LIKE '%USG%';

UPDATE organizations SET organization_code = 'COE', scope = 'department', is_campus_wide = FALSE 
WHERE organization_name LIKE '%Engineering%';

UPDATE organizations SET organization_code = 'CCS', scope = 'department', is_campus_wide = FALSE 
WHERE organization_name LIKE '%Computer%Science%' OR organization_name LIKE '%Computing%';

UPDATE organizations SET organization_code = 'CIT', scope = 'department', is_campus_wide = FALSE 
WHERE organization_name LIKE '%Industrial%Technology%';

-- Update existing students with departments and campus (for testing)
UPDATE users SET department = 'CCS', campus = 'Isulan', email_verified = TRUE WHERE role = 'student' AND student_id = '2021-00001';
UPDATE users SET department = 'COE', campus = 'Isulan', email_verified = TRUE WHERE role = 'student' AND student_id = '2021-00002';
UPDATE users SET department = 'CCS', campus = 'Access', email_verified = TRUE WHERE role = 'student' AND student_id = '2021-00003';
UPDATE users SET department = 'CIT', campus = 'Tacurong', email_verified = TRUE WHERE role = 'student' AND student_id = '2021-00004';
UPDATE users SET department = 'COE', campus = 'Isulan', email_verified = TRUE WHERE role = 'student' AND student_id = '2021-00005';

-- Verify changes
SELECT 'Users Table Updated:' AS Status;
SELECT user_id, username, full_name, department, campus, email_verified
FROM users
WHERE role = 'student';

SELECT 'Organizations Table Updated:' AS Status;
SELECT organization_id, organization_name, organization_code, scope, campus, is_campus_wide
FROM organizations;
