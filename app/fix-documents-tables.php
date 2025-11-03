<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Documents Tables</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // 1. Companies table
    $pdo->exec("CREATE TABLE IF NOT EXISTS companies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        company_name VARCHAR(255) NOT NULL,
        country_code VARCHAR(2) DEFAULT 'US',
        status VARCHAR(50) DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ Companies table ready</p>";
    
    // 2. Required document types table
    $pdo->exec("CREATE TABLE IF NOT EXISTS required_document_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        document_type VARCHAR(50) NOT NULL UNIQUE,
        document_name VARCHAR(255) NOT NULL,
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        is_required TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Add sample required document types
    $pdo->exec("INSERT IGNORE INTO required_document_types (document_type, document_name, description) VALUES 
        ('identity', 'Kimlik Belgesi', 'Pasaport veya nüfus cüzdanı'),
        ('residence', 'İkametgah Belgesi', 'Son 3 ay içinde alınmış ikametgah belgesi')");
    echo "<p>✓ Required document types table ready</p>";
    
    // 3. Package documents table
    $pdo->exec("CREATE TABLE IF NOT EXISTS package_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        purchased_package_id INT NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        document_type VARCHAR(50),
        file_path VARCHAR(500),
        is_uploaded TINYINT(1) DEFAULT 0,
        uploaded_at TIMESTAMP NULL,
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (purchased_package_id) REFERENCES purchased_packages(id)
    )");
    echo "<p>✓ Package documents table ready</p>";
    
    // 4. User documents table
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        document_type VARCHAR(50),
        file_path VARCHAR(500) NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ User documents table ready</p>";
    
    // 5. Add company_id to purchased_packages if missing
    try {
        $pdo->exec("ALTER TABLE purchased_packages ADD COLUMN company_id INT NULL");
        echo "<p>✓ Added company_id to purchased_packages</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>purchased_packages company_id: " . $e->getMessage() . "</p>";
        } else {
            echo "<p>✓ company_id already exists in purchased_packages</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>✓ All Tables Fixed!</h3>";
    echo "<p><a href='documents.php'>Try Documents Page Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>