# HTTP 500 Error Fix Documentation

## Problem Identified
Your application was showing HTTP 500 errors on all pages after login. The root cause was in the `left-menu.php` include file.

## Root Cause
In `/Applications/XAMPP/xamppfiles/htdocs/turanecom/app/includes/left-menu.php`, the code was trying to use the `$companies` variable which hadn't been defined yet. This caused a PHP fatal error.

**Problematic Code (Line ~112):**
```php
<?php foreach ($companies as $company): ?>
```

The `$companies` variable was being used but never fetched from the database in the left-menu.php file.

## Solution Applied
Added database queries at the beginning of `left-menu.php` to fetch the companies data:

```php
<?php
// Aktif sayfayı belirle
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Kullanıcının şirketlerini çek
$stmt = $pdo->prepare("
    SELECT c.*, cn.name as country_name, cn.flag_emoji 
    FROM companies c 
    JOIN countries cn ON c.country_code = cn.code 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
```

## Files Modified
1. `/Applications/XAMPP/xamppfiles/htdocs/turanecom/app/includes/left-menu.php` - Added database query to fetch companies

## Files Created
1. `/Applications/XAMPP/xamppfiles/htdocs/turanecom/app/ajax/select_company.php` - Handler for switching between companies
2. `/Applications/XAMPP/xamppfiles/htdocs/turanecom/app/test-errors.php` - Error testing script

## How to Test the Fix

### Step 1: Clear Browser Cache
Clear your browser cache and cookies for localhost

### Step 2: Test Error Script
Visit: `http://localhost/turanecom/app/test-errors.php`

This should show:
- PHP Version
- Database connection status
- Number of users in database

If you see any errors, those are the issues.

### Step 3: Login and Navigate
1. Login to: `http://localhost/turanecom/app/index.php`
2. After successful login, you should be redirected to dashboard
3. Try clicking on these pages:
   - Dashboard (Ana Sayfa)
   - Şirketim
   - Dokümanlar
   - Paketlerim
   - İşlemlerim

All pages should now load without HTTP 500 errors.

## Common Issues and Solutions

### If you still see errors:

1. **Check PHP Error Log**
   - Location: `/Applications/XAMPP/xamppfiles/logs/php_error_log`
   - Look for the most recent error messages

2. **Check Apache Error Log**
   - Location: `/Applications/XAMPP/xamppfiles/logs/error_log`
   
3. **Enable Error Display** (for development only)
   Add to top of dashboard.php:
   ```php
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

4. **Check Database Connection**
   - Verify database name: `turanecom`
   - Verify username: `root`
   - Verify password: (empty)
   - Make sure MySQL is running in XAMPP

5. **Check File Permissions**
   Make sure all PHP files have read permissions

## Additional Improvements Made

### Company Selector Enhancement
The left menu now properly:
- Fetches user's companies from database
- Displays company selection dropdown
- Allows switching between companies and applications
- Stores selection in session

### Session Management
Created `select_company.php` AJAX endpoint to handle company switching:
- Validates company/application ownership
- Updates session variables
- Returns JSON response

## Next Steps

1. Test all pages thoroughly
2. If errors persist, run test-errors.php and check logs
3. Ensure all database tables exist and have proper data
4. Verify session is working correctly

## Support
If you continue experiencing issues:
1. Visit test-errors.php and screenshot the output
2. Check PHP error logs
3. Verify database structure matches your queries

## Database Tables Required
The fix assumes these tables exist:
- `companies` - stores company data
- `countries` - stores country information  
- `company_applications` - stores company applications
- `states` - stores US state information
- `users` - stores user accounts

Make sure all these tables exist with proper relationships.
