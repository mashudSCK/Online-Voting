-- Migration Script: Remove Department Support
-- Purpose: Update existing database to remove department-specific functionality
-- Focus: SBO (Campus-wide) and USG (University-wide) only
-- Date: December 17, 2025

USE sksu_voting_system;

-- Step 1: Remove department-specific organizations
DELETE FROM organizations WHERE scope = 'department';

-- Step 2: Update organizations table - modify scope ENUM to remove 'department'
ALTER TABLE organizations 
MODIFY COLUMN scope ENUM('campus', 'university') DEFAULT 'campus';

-- Step 3: Remove department column from users table
ALTER TABLE users 
DROP COLUMN department;

-- Step 4: Remove department index if it exists
-- (This will fail silently if the index doesn't exist, which is fine)
ALTER TABLE users DROP INDEX idx_department;

-- Step 5: Verify the changes
SELECT 'Organizations Table Updated' as Status;
SELECT COUNT(*) as total_organizations, scope FROM organizations GROUP BY scope;

SELECT 'Users Table Updated' as Status;
SHOW COLUMNS FROM users LIKE 'department';

-- If the query above returns no rows, the department column has been successfully removed

-- Step 6: Clean up any orphaned eligible_voters records
-- (In case there were elections from deleted organizations)
DELETE ev FROM eligible_voters ev
LEFT JOIN elections e ON ev.election_id = e.election_id
WHERE e.election_id IS NULL;

SELECT 'Migration Complete!' as Status;
SELECT 'System now supports SBO and USG elections only' as Note;
