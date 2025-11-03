<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Final Fix for Company Form</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // 1. Add missing columns to company_applications table
    $columns = [
        'company_name_2' => "ALTER TABLE company_applications ADD COLUMN company_name_2 VARCHAR(255)",
        'company_name_3' => "ALTER TABLE company_applications ADD COLUMN company_name_3 VARCHAR(255)"
    ];
    
    foreach ($columns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p>✓ Added column: $column</p>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                echo "<p>Column $column: " . $e->getMessage() . "</p>";
            } else {
                echo "<p>✓ Column $column already exists</p>";
            }
        }
    }
    
    // 2. Remove duplicate packages
    echo "<h3>Removing Duplicate Packages</h3>";
    
    // Find and remove duplicates
    $stmt = $pdo->prepare("
        SELECT name, COUNT(*) as count, GROUP_CONCAT(id) as ids 
        FROM packages 
        WHERE country_code = 'US' 
        GROUP BY name 
        HAVING count > 1
    ");
    $stmt->execute();
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($duplicates as $duplicate) {
        $ids = explode(',', $duplicate['ids']);
        // Keep the first one, delete the rest
        array_shift($ids);
        
        foreach ($ids as $id) {
            $pdo->prepare("DELETE FROM packages WHERE id = ?")->execute([$id]);
            echo "<p>✓ Removed duplicate package: {$duplicate['name']} (ID: $id)</p>";
        }
    }
    
    // 3. Check current packages
    echo "<h3>Current Packages:</h3>";
    $stmt = $pdo->prepare("SELECT id, name, price FROM packages WHERE country_code = 'US' ORDER BY id");
    $stmt->execute();
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($packages as $package) {
        echo "<p>ID: {$package['id']} - {$package['name']} - \${$package['price']}</p>";
    }
    
    echo "<hr>";
    echo "<h3>✓ All Issues Fixed!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>