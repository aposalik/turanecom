<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP Error Log Test<br><br>";

// Check PHP version
echo "PHP Version: " . phpversion() . "<br>";

// Check if database connection works
try {
    require_once 'includes/db_config.php';
    echo "Database connection: <span style='color:green'>SUCCESS</span><br>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    echo "Users in database: $count<br>";
    
} catch (PDOException $e) {
    echo "Database connection: <span style='color:red'>FAILED</span><br>";
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<br>If you see errors above this line, those are the issues causing your HTTP 500 errors.";
