<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Company Applications Table</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // Add missing columns to company_applications table
    $columns = [
        'country_code' => "ALTER TABLE company_applications ADD COLUMN country_code VARCHAR(2) DEFAULT 'US'",
        'company_type' => "ALTER TABLE company_applications ADD COLUMN company_type VARCHAR(20)",
        'state_code' => "ALTER TABLE company_applications ADD COLUMN state_code VARCHAR(5)",
        'company_name_1' => "ALTER TABLE company_applications ADD COLUMN company_name_1 VARCHAR(255)",
        'company_name_2' => "ALTER TABLE company_applications ADD COLUMN company_name_2 VARCHAR(255)",
        'company_name_3' => "ALTER TABLE company_applications ADD COLUMN company_name_3 VARCHAR(255)",
        'partners_count' => "ALTER TABLE company_applications ADD COLUMN partners_count INT DEFAULT 0",
        'partners_data' => "ALTER TABLE company_applications ADD COLUMN partners_data TEXT",
        'selected_packages' => "ALTER TABLE company_applications ADD COLUMN selected_packages TEXT",
        'total_amount' => "ALTER TABLE company_applications ADD COLUMN total_amount DECIMAL(10,2)",
        'discount_code' => "ALTER TABLE company_applications ADD COLUMN discount_code VARCHAR(50)",
        'discount_amount' => "ALTER TABLE company_applications ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0",
        'final_amount' => "ALTER TABLE company_applications ADD COLUMN final_amount DECIMAL(10,2)"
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
    
    // Create missing tables if they don't exist
    
    // 1. Application logs table - Drop and recreate to fix structure
    $pdo->exec("DROP TABLE IF EXISTS application_logs");
    $pdo->exec("CREATE TABLE application_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        action_type VARCHAR(100) NOT NULL,
        action_details TEXT,
        new_status VARCHAR(50),
        admin_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES company_applications(id)
    )");
    echo "<p>✓ Application logs table recreated</p>";
    
    // 2. Transactions table - Drop and recreate with all columns
    $pdo->exec("DROP TABLE IF EXISTS transactions");
    $pdo->exec("CREATE TABLE transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_id INT,
        amount DECIMAL(10,2) NOT NULL,
        currency VARCHAR(3) DEFAULT 'USD',
        payment_method VARCHAR(50),
        status VARCHAR(50) DEFAULT 'pending',
        payment_details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ Transactions table recreated</p>";
    
    // 3. Purchased packages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchased_packages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        transaction_id INT,
        status VARCHAR(50) DEFAULT 'pending_payment',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (package_id) REFERENCES packages(id),
        FOREIGN KEY (transaction_id) REFERENCES transactions(id)
    )");
    echo "<p>✓ Purchased packages table ready</p>";
    
    // 4. Requested documents table - Drop and recreate to fix structure
    $pdo->exec("DROP TABLE IF EXISTS requested_documents");
    $pdo->exec("CREATE TABLE requested_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        document_type VARCHAR(50) NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        description TEXT,
        related_type VARCHAR(50),
        related_id INT,
        is_required TINYINT(1) DEFAULT 0,
        requested_by INT,
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        partner_index INT,
        partner_name VARCHAR(255),
        status VARCHAR(50) DEFAULT 'pending',
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ Requested documents table recreated</p>";
    
    // 5. Discount codes table
    $pdo->exec("CREATE TABLE IF NOT EXISTS discount_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) UNIQUE NOT NULL,
        discount_type ENUM('percentage', 'fixed') NOT NULL,
        discount_value DECIMAL(10,2) NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        valid_from TIMESTAMP NULL,
        valid_until TIMESTAMP NULL,
        max_uses INT NULL,
        used_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Add sample discount codes
    $pdo->exec("INSERT IGNORE INTO discount_codes (code, discount_type, discount_value) VALUES 
        ('YENI10', 'percentage', 10),
        ('WELCOME10', 'percentage', 10),
        ('SAVE50', 'fixed', 50)");
    echo "<p>✓ Discount codes table ready with sample codes</p>";
    
    // 6. Bank accounts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS bank_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        bank_name VARCHAR(255) NOT NULL,
        account_name VARCHAR(255) NOT NULL,
        account_number VARCHAR(100),
        iban VARCHAR(100),
        swift VARCHAR(50),
        currency VARCHAR(3) DEFAULT 'USD',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Clear existing bank accounts and add only one
    $pdo->exec("DELETE FROM bank_accounts");
    $pdo->exec("INSERT INTO bank_accounts (bank_name, account_name, account_number, iban, currency) VALUES 
        ('Ziraat Bankası', 'TURAN ECOM LLC', '1234567890', 'TR123456789012345678901234', 'USD')");
    echo "<p>✓ Bank accounts table ready with single account</p>";
    
    // 7. Package process logs table - Drop and recreate to fix structure
    $pdo->exec("DROP TABLE IF EXISTS package_process_logs");
    $pdo->exec("CREATE TABLE package_process_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        purchased_package_id INT NOT NULL,
        action_type VARCHAR(100) NOT NULL,
        action_details TEXT,
        new_status VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (purchased_package_id) REFERENCES purchased_packages(id)
    )");
    echo "<p>✓ Package process logs table recreated</p>";
    
    // Add transaction_id column to company_applications
    try {
        $pdo->exec("ALTER TABLE company_applications ADD COLUMN transaction_id INT");
        echo "<p>✓ Added transaction_id column to company_applications</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "<p>Transaction_id column: " . $e->getMessage() . "</p>";
        } else {
            echo "<p>✓ Transaction_id column already exists</p>";
        }
    }
    
    // Add missing columns to requested_documents
    $requestedDocColumns = [
        'is_uploaded' => "ALTER TABLE requested_documents ADD COLUMN is_uploaded TINYINT(1) DEFAULT 0",
        'deadline' => "ALTER TABLE requested_documents ADD COLUMN deadline DATE"
    ];
    
    foreach ($requestedDocColumns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p>✓ Added requested_documents column: $column</p>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                echo "<p>Requested_documents column $column: " . $e->getMessage() . "</p>";
            } else {
                echo "<p>✓ Requested_documents column $column already exists</p>";
            }
        }
    }
    
    // 8. Package documents table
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
    
    // 9. User documents table - Drop and recreate with all columns
    $pdo->exec("DROP TABLE IF EXISTS user_documents");
    $pdo->exec("CREATE TABLE user_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        document_type VARCHAR(50),
        description TEXT,
        file_path VARCHAR(500),
        file_size INT,
        mime_type VARCHAR(100),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ User documents table recreated with all columns</p>";
    
    echo "<hr>";
    echo "<h3>✓ All Tables Fixed!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>T,
        file_path VARCHAR(500),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ User documents table ready</p>";
    
    echo "<hr>";
    echo "<h3>✓ All Tables Fixed!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>ARCHAR(500),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "<p>✓ User documents table ready</p>";
    
    echo "<hr>";
    echo "<h3>✓ All Tables Fixed!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>