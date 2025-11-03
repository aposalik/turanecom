<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Column Fix</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // Add missing columns to states table
    try {
        $pdo->exec("ALTER TABLE states ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) DEFAULT 0");
        echo "<p>✓ Added is_featured to states table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>States is_featured: " . $e->getMessage() . "</p>";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE states ADD COLUMN IF NOT EXISTS setup_fee DECIMAL(10,2) DEFAULT 0");
        echo "<p>✓ Added setup_fee to states table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>States setup_fee: " . $e->getMessage() . "</p>";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE states ADD COLUMN IF NOT EXISTS annual_fee DECIMAL(10,2) DEFAULT 0");
        echo "<p>✓ Added annual_fee to states table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>States annual_fee: " . $e->getMessage() . "</p>";
        }
    }
    
    // Update existing states with sample data
    $updates = [
        ['WY', 1, 100.00, 99.00],
        ['DE', 1, 150.00, 125.00],
        ['CA', 0, 200.00, 150.00],
        ['NY', 0, 250.00, 200.00],
        ['FL', 0, 175.00, 138.75]
    ];
    
    $stmt = $pdo->prepare("UPDATE states SET is_featured = ?, setup_fee = ?, annual_fee = ? WHERE state_code = ?");
    foreach ($updates as $update) {
        $stmt->execute([$update[1], $update[2], $update[3], $update[0]]);
    }
    echo "<p>✓ Updated states with sample fees</p>";
    
    // Add missing columns to packages table
    try {
        $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS display_order INT DEFAULT 0");
        echo "<p>✓ Added display_order to packages table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>Packages display_order: " . $e->getMessage() . "</p>";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS features JSON");
        echo "<p>✓ Added features to packages table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>Packages features: " . $e->getMessage() . "</p>";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS logo VARCHAR(255)");
        echo "<p>✓ Added logo to packages table</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>Packages logo: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>✓ Database Fix Complete!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>