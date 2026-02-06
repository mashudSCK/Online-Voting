# SKSU Online Voting System

A secure, role-based online voting system with **multi-campus support** for student organizations at Sultan Kudarat State University (SKSU).

## 📋 Project Overview

This system enables transparent and efficient online elections across **7 SKSU campuses** (Isulan, Access, Tacurong, Bagumbayan, Lutayan, Palimbang, Kalamansig) with three distinct user roles:
- **Administrator**: Manages organizations, officers, and monitors all elections across all campuses
- **Organization/Club Officer**: Creates and manages elections for SBO (campus-wide) or USG (university-wide)
- **Student/Voter**: Participates in elections and views results based on their campus

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 8.x
- **Database**: MySQL 8.x
- **Server**: Apache (XAMPP)
- **Development Environment**: VS Code

## 📁 Project Structure

```
online-voting/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── auth.php             # Authentication functions
│   ├── functions.php        # Helper functions
│   └── session.php          # Session management
├── admin/
│   ├── index.php            # Admin dashboard
│   ├── organizations.php    # Manage organizations
│   ├── officers.php         # Manage officers
│   └── view_elections.php   # View all elections
├── officer/
│   ├── index.php            # Officer dashboard
│   ├── elections.php        # Manage elections/positions/candidates
│   └── results.php          # View results
├── student/
│   ├── index.php            # Student dashboard
│   ├── vote.php             # Cast votes
│   └── results.php          # View results
├── assets/
│   ├── css/
│   │   └── style.css        # Main stylesheet
│   └── js/
│       └── script.js        # JavaScript functions
├── sql/
│   └── schema.sql           # Database schema with sample data
├── index.php                # Landing page
├── login.php                # Login page
└── logout.php               # Logout handler
```

## 🗄️ Database Schema

The system uses 7 main tables with **multi-campus architecture**:

1. **users** - System users (admin, officers, students) with `campus` field
2. **organizations** - Student organizations with `scope` (campus/university) and `campus` fields
3. **elections** - Election events
4. **positions** - Positions within elections
5. **candidates** - Candidates for positions
6. **votes** - Cast votes (anonymous)
7. **eligible_voters** - Voter eligibility tracking based on campus/university scope

### Organization Scopes
- **Campus** - Campus-wide SBO (Student Body Organization) - students filtered by campus
- **University** - University-wide USG (University Student Government) - all students eligible

## 🚀 Installation Instructions

### Prerequisites
- XAMPP (Apache + MySQL + PHP) installed
- Web browser (Chrome, Firefox, Edge)
- Text editor (VS Code recommended)

### Step 1: Setup XAMPP

1. Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Start Apache and MySQL from XAMPP Control Panel

### Step 2: Setup Database

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Create a new database named `sksu_voting_system`
3. Import the database schema:
   - Click on the `sksu_voting_system` database
   - Go to "Import" tab
   - Choose file: `C:\xampp\htdocs\online-voting\sql\schema.sql`
   - Click "Go" to import

**OR** run the SQL file directly:
```sql
-- Open MySQL command line or phpMyAdmin SQL tab
-- Copy and paste the contents of sql/schema.sql
```

### Step 3: Configure Database Connection

The database configuration is already set in `config/database.php`:
```php
DB_HOST = 'localhost'
DB_USER = 'root'
DB_PASS = '' (empty for default XAMPP)
DB_NAME = 'sksu_voting_system'
```

If your MySQL has different credentials, update `config/database.php` accordingly.

### Step 4: Access the System

1. Open your web browser
2. Navigate to: `http://localhost/online-voting`
3. You'll see the landing page
4. Click "Login to Continue"

## 👤 Test Accounts

### Administrator
- **Username**: `admin`
- **Password**: `password`
- **Access**: Full system management

### Organization Officers
- **Supreme Student Council**
  - Username: `officer_ssc`
  - Password: `password`
  
- **Computer Science Society**
  - Username: `officer_css`
  - Password: `password`
  
- **Engineering Club**
  - Username: `officer_eng`
  - Password: `password`

### Students
- **Username**: `student1` to `student5`
- **Password**: `password` (for all)
- **Access**: Vote in elections

## 🎯 Core Features

### Administrator Features
✅ Create and manage organizations
✅ Create and manage officer accounts
✅ View all elections across organizations
✅ Monitor system activity
✅ Activate/deactivate users and organizations

### Officer Features
✅ Create elections for their organization
✅ Add positions to elections
✅ Add candidates to positions
✅ Set election schedules (start/end datetime)
✅ View real-time results
✅ Export election data

### Student/Voter Features
✅ Secure login
✅ View active elections
✅ Cast votes (one per election)
✅ View election results after closing
✅ Track voting history

## 🔒 Security Features

1. **Password Hashing**: All passwords are hashed using PHP's `password_hash()`
2. **SQL Injection Prevention**: Prepared statements (PDO) for all database queries
3. **Session Management**: Secure session handling with timeout (30 minutes)
4. **Role-Based Access Control**: Strict role verification on all pages
5. **One Vote Per Election**: Database constraints prevent duplicate voting
6. **Input Sanitization**: All user inputs are sanitized
7. **Vote Anonymity**: Votes are recorded without linking to specific voters in results

## 📊 Sample Data Included

The database schema includes:
- 1 Admin account
- 4 Organizations (SSC, CS Society, Engineering Club, BA Society)
- 3 Officer accounts
- 5 Student accounts
- 1 Sample election with 4 positions and 6 candidates
- All students are eligible for the sample election

## 🎓 Academic Alignment (IPO Model)

### INPUT
- User requirements (Admin, Officers, Students)
- Organization, election, position, candidate, and voter data
- Development tools (PHP, MySQL, HTML, CSS, JavaScript)
- Interactive programming concepts

### PROCESS
- Requirements analysis
- Database design and implementation
- Role-based authentication system
- Election management workflow
- Voting mechanism with validation
- Automated vote tallying
- Real-time results generation

### OUTPUT
- Fully functional online voting system
- Secure role-based access control
- Accurate automated vote counting
- Real-time election results
- User-friendly interfaces for all roles

## 🧪 Testing the System

### As Administrator:
1. Login as `admin`
2. Create a new organization
3. Create an officer for that organization
4. View all elections across organizations

### As Officer:
1. Login as `officer_ssc`
2. Create a new election
3. Add positions (President, Vice President, etc.)
4. Add candidates for each position
5. Set election schedule
6. View results after students vote

### As Student:
1. Login as `student1`
2. View active elections on dashboard
3. Click "Vote Now" on an active election
4. Select candidates for each position
5. Submit vote
6. View results after election closes

## 🔧 Troubleshooting

### Database Connection Error
- Ensure MySQL is running in XAMPP
- Verify database name is `sksu_voting_system`
- Check credentials in `config/database.php`

### Page Not Found (404)
- Ensure Apache is running in XAMPP
- Verify files are in `C:\xampp\htdocs\online-voting`
- Check URL: `http://localhost/online-voting`

### Can't Login
- Verify database is imported correctly
- Check if sample users exist in `users` table
- Clear browser cache and cookies

### Permission Denied
- Make sure you're logged in with correct role
- Admin pages require admin role
- Officer pages require officer role
- Student pages require student role

## 📝 Usage Guidelines

1. **Creating Elections**: Officers should create elections at least 1 day before start date
2. **Adding Candidates**: All candidates should be added before election starts
3. **Voting Period**: Students can only vote during active election period
4. **Results**: Results are only visible after election closes
5. **Data Integrity**: Don't manually modify database during active elections

## 🎨 Customization

### Change Colors
Edit `assets/css/style.css` and modify CSS variables:
```css
:root {
    --primary-color: #0066cc;
    --success-color: #28a745;
    --danger-color: #dc3545;
}
```

### Add Organization Logo
Upload logo to `assets/images/` and update navbar in layout files

### Modify Email Domains
Edit validation in form pages to accept different email formats

## 📄 License

This is an academic project for Sultan Kudarat State University.
For educational purposes only.

## 👨‍💻 Development Notes

- Built using Agile methodology
- Follows MVC-inspired architecture
- Clean, commented, and maintainable code
- Prepared statements prevent SQL injection
- Session-based authentication
- Responsive design for mobile devices

## 🆘 Support

For issues or questions:
1. Check the troubleshooting section
2. Verify all prerequisites are met
3. Review error messages in browser console
4. Check Apache/MySQL error logs in XAMPP

## ✅ System Requirements Met

✓ Three distinct user roles (Admin, Officer, Student)
✓ Role-based access control
✓ Secure authentication system
✓ Organization management
✓ Election creation and management
✓ Position and candidate management
✓ Online voting with validation
✓ Automated vote tallying
✓ Real-time results
✓ Prevention of multiple voting
✓ Clean and organized code structure
✓ Sample data for testing
✓ Security best practices implemented

---

**Built with ❤️ for SKSU Interactive Programming Course**
