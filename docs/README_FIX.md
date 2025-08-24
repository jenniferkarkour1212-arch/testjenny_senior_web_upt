# ParkSpace Lebanon - Registration & Login Fix

## Problem Description
The registration and login system was not working because the required database tables (`users`, `admins`, `parking_spots`, `reservations`) did not exist in the database.

## Solution Steps

### 1. Database Setup
First, you need to set up the database. Follow these steps:

1. **Start XAMPP**
   - Open XAMPP Control Panel
   - Start Apache and MySQL services
   - Make sure both services show green status

2. **Test Database Connection**
   - Open your browser and go to: `http://localhost/jenny_senior_web_upt/test_connection.php`
   - This will test if MySQL is working and can create databases
   - If successful, you'll see green checkmarks

3. **Run Database Setup**
   - Go to: `http://localhost/jenny_senior_web_upt/setup_database.php`
   - This will create all necessary tables and populate them with initial data
   - You'll see confirmation messages for each step

### 2. What Gets Created
The setup script creates:

- **Database**: `parkspace_lebanon`
- **Tables**:
  - `users` - User accounts and profiles
  - `admins` - Administrator accounts
  - `parking_spots` - 100 parking spots (10 premium, 10 disabled, 80 regular)
  - `reservations` - Parking reservations

- **Default Admin Account**:
  - Email: `admin33@gmail.com`
  - Password: `admin@123`

### 3. Test the System
After setup:

1. **Test Registration**:
   - Go to `login.html`
   - Click "Register" tab
   - Fill in the form with valid data
   - Submit and check for success message

2. **Test Login**:
   - Use the credentials you just registered
   - Or use the admin account: `admin33@gmail.com` / `admin@123`

### 4. Troubleshooting

#### If you get "Database not set up" error:
- Run `setup_database.php` first
- Make sure XAMPP MySQL is running

#### If you get connection errors:
- Check XAMPP Control Panel
- Ensure MySQL service is started
- Verify port 3306 is not blocked

#### If tables still don't exist:
- Check MySQL error logs in XAMPP
- Try running `test_connection.php` first
- Make sure you have proper MySQL permissions

### 5. File Changes Made

The following files were fixed:

- **`register.php`** - Added proper error handling and validation
- **`login.php`** - Improved database connection handling
- **`check_user.php`** - Better error messages and validation
- **`config.php`** - Already had proper database connection setup

### 6. Validation Rules

**Registration Validation**:
- Name: Minimum 2 characters
- Email: Valid email format
- Phone: Lebanese format (+961, 961, or 0 + 8 digits)
- License Plate: 1-6 digits only
- Password: Minimum 6 characters

**Login Validation**:
- Email: Valid email format
- Password: Required

### 7. Security Features

- Passwords are hashed using PHP's `password_hash()`
- SQL injection protection with prepared statements
- Input validation and sanitization
- Session management for logged-in users

## Quick Start

1. Start XAMPP (Apache + MySQL)
2. Run: `http://localhost/jenny_senior_web_upt/test_connection.php`
3. Run: `http://localhost/jenny_senior_web_upt/setup_database.php`
4. Test: `http://localhost/jenny_senior_web_upt/login.html`

## Support

If you continue to have issues:
1. Check XAMPP error logs
2. Verify MySQL is running on port 3306
3. Ensure database credentials in `config.php` match your setup
4. Check browser console for JavaScript errors

The system should now work properly for both user registration and login!
