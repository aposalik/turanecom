<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Company Form Debug</h2>";

// Start session
session_start();
echo "<p>✓ Session started</p>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red'>✗ User not logged in - redirecting to login</p>";
    echo "<p>You need to login first. <a href='index.php'>Go to login</a></p>";
    exit;
} else {
    echo "<p style='color:green'>✓ User logged in with ID: " . $_SESSION['user_id'] . "</p>";
}

// Check database connection
try {
    require_once 'includes/db_config.php';
    echo "<p style='color:green'>✓ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check country parameter
$country_code = $_GET['country'] ?? 'US';
echo "<p>Country parameter: " . $country_code . "</p>";

if ($country_code !== 'US') {
    echo "<p style='color:orange'>⚠ Only US country is supported, redirecting...</p>";
}

// Check required tables
$tables = ['states', 'packages', 'countries', 'users'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "<p style='color:green'>✓ Table '$table' exists with $count records</p>";
    } catch (Exception $e) {
        echo "<p style='color:red'>✗ Table '$table' error: " . $e->getMessage() . "</p>";
    }
}

// Check states for US
try {
    $stmt = $pdo->prepare("SELECT * FROM states WHERE country_code = ? AND is_active = 1 ORDER BY is_featured DESC, state_name ASC");
    $stmt->execute(['US']);
    $states = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p style='color:green'>✓ Found " . count($states) . " US states</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ States query error: " . $e->getMessage() . "</p>";
}

// Check packages
try {
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE country_code = ?");
    $stmt->execute(['US']);
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p style='color:green'>✓ Found " . count($packages) . " US packages</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Packages query error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p>If all checks pass, the company-form.php should work. If not, you need to:</p>";
echo "<ul>";
echo "<li>1. Make sure you're logged in</li>";
echo "<li>2. Create missing database tables</li>";
echo "<li>3. Add sample data to tables</li>";
echo "<li>4. Use the correct URL: company-form.php?country=US</li>";
echo "</ul>";

echo "<p><a href='company-form.php?country=US'>Try Company Form</a></p>";
?>