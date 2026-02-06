# QUICK SETUP GUIDE
## SKSU Online Voting System

### ⚡ 5-Minute Setup

#### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Click "Start" for Apache
3. Click "Start" for MySQL

#### Step 2: Create Database
1. Open browser → `http://localhost/phpmyadmin`
2. Click "New" to create database
3. Name it: `sksu_voting_system`
4. Click "Create"

#### Step 3: Import Database
1. Click on `sksu_voting_system` database
2. Click "Import" tab
3. Choose file: `C:\xampp\htdocs\online-voting\sql\schema.sql`
4. Click "Go"
5. Wait for success message

#### Step 4: Access System
1. Open browser → `http://localhost/online-voting`
2. Click "Login to Continue"

### 🔑 Quick Login Credentials

**Admin**
```
Username: admin
Password: password
```

**Officer (SBO - Isulan Campus)**
```
Username: officer_ssc
Password: password
```

**Student**
```
Username: student1
Password: password
```

### ✅ Quick Test Workflow

1. **Login as Officer** (`officer_ssc`)
   - Create a new election
   - Add positions (President, Secretary)
   - Add candidates for each position
   - Set dates (start: now, end: tomorrow)

2. **Login as Student** (`student1`)
   - See the election on dashboard
   - Click "Vote Now"
   - Select candidates
   - Submit vote

3. **Check Results**
   - After election ends, view results
   - See vote counts and percentages

### 🆘 Common Issues

**"Can't connect to database"**
- Make sure MySQL is running in XAMPP
- Check if database name is exactly: `sksu_voting_system`

**"Page not found"**
- Make sure Apache is running
- URL should be: `http://localhost/online-voting`

**"Access denied"**
- You're trying to access a page for a different role
- Login with the correct user type

### 📞 Need Help?
- Check README.md for detailed documentation
- Review error messages carefully
- Ensure all XAMPP services are running

---
**Ready to start? Open http://localhost/online-voting**
