# Student Registration & Department-Based Voting

## New Features

### 1. Student Registration System
Students can now create their own accounts with the following requirements:
- **SKSU Email Only**: Must use `@sksu.edu.ph` institutional email
- **One Account Per Email**: Each email can only register once
- **Department Selection**: Choose from COE, CCS, or CIT during registration
- **Auto-generated Username**: Username is created from email (part before @)

### 2. Department-Based Voting
Students can only vote in elections that match their eligibility:
- **Department Elections**: Students can only vote in their own department's elections
- **Campus-Wide Elections (SBO)**: ALL students can vote regardless of department
- **Department Badge**: Dashboard shows student's department

### Departments
- **COE** - College of Engineering
- **CCS** - College of Computing Studies  
- **CIT** - College of Industrial Technology
- **SBO** - Student Body Organization (Campus-wide)

## Registration Flow

### For Students:
1. Visit `/register.php`
2. Fill in:
   - Full Name
   - SKSU Email (@sksu.edu.ph)
   - Student ID Number
   - Department (COE/CCS/CIT)
   - Password (min 6 characters)
3. System validates email domain
4. System checks for duplicate emails/student IDs
5. Account created with auto-generated username
6. Can immediately login

### Access Control:
```
COE Student → Can vote in: COE elections + SBO elections
CCS Student → Can vote in: CCS elections + SBO elections
CIT Student → Can vote in: CIT elections + SBO elections
```

## Database Changes

### Updated Tables:

#### users table:
- Added `department` ENUM('SBO', 'COE', 'CCS', 'CIT')
- Added `email_verified` BOOLEAN (for future email verification)
- Added `verification_token` VARCHAR(64)
- Made `email` UNIQUE

#### organizations table:
- Added `organization_code` VARCHAR(10) - Department code
- Added `is_campus_wide` BOOLEAN - Marks SBO as accessible to all

## Files Modified

### New Files:
- `register.php` - Student registration page
- `sql/migration_department.sql` - Database migration script

### Updated Files:
- `sql/schema.sql` - Updated database schema
- `includes/session.php` - Added department to session
- `student/index.php` - Department-based election filtering
- `student/vote.php` - Department eligibility check
- `student/results.php` - Department-based results filtering
- `login.php` - Added registration link
- `index.php` - Added registration button

## Setup Instructions

### For Fresh Installation:
1. Drop existing database (if any)
2. Run `sql/schema.sql` to create tables with new structure
3. Sample data includes department-enabled users

### For Existing Database:
1. Run `sql/migration_department.sql` to update existing database
2. Existing students will need to have departments assigned manually

## Testing

### Test the Registration:
1. Go to http://localhost/online-voting/register.php
2. Register with:
   - Name: Test Student
   - Email: test.student@sksu.edu.ph
   - Student ID: 2025-00001
   - Department: CCS
   - Password: password123

### Test Department Filtering:
1. Login as CCS student
2. Dashboard should only show CCS elections + SBO elections
3. Login as COE student  
4. Dashboard should only show COE elections + SBO elections

### Sample Accounts (with departments):
```
Username: student1 | Password: password | Department: CCS
Username: student2 | Password: password | Department: COE
Username: student3 | Password: password | Department: CCS
Username: student4 | Password: password | Department: CIT
Username: student5 | Password: password | Department: COE
```

## Security Features

1. **Email Validation**: Regex check for @sksu.edu.ph domain
2. **Unique Constraints**: Email and Student ID must be unique
3. **Password Hashing**: bcrypt with PASSWORD_DEFAULT
4. **SQL Injection Prevention**: Prepared statements with PDO
5. **XSS Prevention**: htmlspecialchars() on all outputs
6. **Department Access Control**: Elections filtered by department

## Future Enhancements

- Email verification via SMTP
- Password reset functionality
- Profile editing (department changes require admin approval)
- Department change requests workflow
- Multi-department students support
- Department-specific announcements
