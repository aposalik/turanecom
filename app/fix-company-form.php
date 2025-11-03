<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Company Form Fix Script</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // Create missing tables if they don't exist
    
    // 1. Countries table
    $pdo->exec("CREATE TABLE IF NOT EXISTS countries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(2) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        flag_emoji VARCHAR(10),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert US country if not exists
    $stmt = $pdo->prepare("INSERT IGNORE INTO countries (code, name, flag_emoji) VALUES (?, ?, ?)");
    $stmt->execute(['US', 'United States', '🇺🇸']);
    echo "<p>✓ Countries table ready</p>";
    
    // 2. States table
    $pdo->exec("CREATE TABLE IF NOT EXISTS states (
        id INT AUTO_INCREMENT PRIMARY KEY,
        country_code VARCHAR(2) NOT NULL,
        state_code VARCHAR(2) NOT NULL,
        state_name VARCHAR(100) NOT NULL,
        setup_fee DECIMAL(10,2) DEFAULT 0,
        annual_fee DECIMAL(10,2) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        is_featured TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_state (country_code, state_code)
    )");
    
    // Insert sample states
    $states = [
        ['US', 'WY', 'Wyoming', 100.00, 99.00, 1, 1],
        ['US', 'DE', 'Delaware', 150.00, 125.00, 1, 1],
        ['US', 'CA', 'California', 200.00, 150.00, 1, 0],
        ['US', 'NY', 'New York', 250.00, 200.00, 1, 0],
        ['US', 'FL', 'Florida', 175.00, 138.75, 1, 0]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO states (country_code, state_code, state_name, setup_fee, annual_fee, is_active, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($states as $state) {
        $stmt->execute($state);
    }
    echo "<p>✓ States table ready with sample data</p>";
    
    // 3. Packages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS packages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        country_code VARCHAR(2) NOT NULL,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        features JSON,
        logo VARCHAR(255),
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert sample packages
    $packages = [
        ['US', 'Şirket Kuruluş Paketi', 'Temel şirket kurulum hizmetleri', 389.00, '["Şirket kurulum belgelerinin hazırlanması", "Resmi başvuru işlemleri", "Yasal danışmanlık", "1 yıl adres hizmeti"]', null, 1],
        ['US', 'Adres & Yasal Temsilci', 'Yasal adres ve temsilci hizmeti', 199.00, '["Yasal adres hizmeti", "Yasal temsilci atanması", "Posta yönlendirme", "Resmi bildirimler"]', null, 2],
        ['US', 'BOI Beyanı', 'Beneficial Ownership Information beyanı', 99.00, '["BOI beyan hazırlığı", "FinCEN\'e başvuru", "Yıllık güncelleme", "Uyumluluk takibi"]', null, 3],
        ['US', 'EIN Numarası', 'Federal vergi kimlik numarası', 149.00, '["EIN başvuru işlemleri", "IRS ile iletişim", "Hızlı onay", "Banka hesabı için gerekli"]', null, 4],
        ['US', 'ITIN Numarası', 'Bireysel vergi kimlik numarası', 299.00, '["ITIN başvuru işlemleri", "Gerekli belgelerin hazırlanması", "IRS takibi", "E-ticaret platformları için"]', null, 5],
        ['US', 'Vergi Paketi', 'Profesyonel vergi yönetimi', 499.00, '["Yıllık vergi beyannamesi", "Muhasebe danışmanlığı", "Vergi optimizasyonu", "IRS iletişimi"]', null, 6]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO packages (country_code, name, description, price, features, logo, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($packages as $package) {
        $stmt->execute($package);
    }
    echo "<p>✓ Packages table ready with sample data</p>";
    
    // 4. Company applications table
    $pdo->exec("CREATE TABLE IF NOT EXISTS company_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        country_code VARCHAR(2) NOT NULL,
        state_code VARCHAR(2),
        company_type VARCHAR(20),
        company_name_1 VARCHAR(255),
        company_name_2 VARCHAR(255),
        company_name_3 VARCHAR(255),
        partners_count INT DEFAULT 1,
        partners_data JSON,
        selected_packages JSON,
        total_amount DECIMAL(10,2),
        status VARCHAR(50) DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>✓ Company applications table ready</p>";
    
    // 5. Users table (if not exists)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(100),
        last_name VARCHAR(100),
        phone VARCHAR(20),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create a test user if no users exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    
    if ($userCount == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, first_name, last_name) VALUES (?, ?, ?, ?)");
        $stmt->execute(['test@example.com', password_hash('123456', PASSWORD_DEFAULT), 'Test', 'User']);
        echo "<p>✓ Test user created (email: test@example.com, password: 123456)</p>";
    }
    
    echo "<hr>";
    echo "<h3>Fix Complete!</h3>";
    echo "<p>Now you can:</p>";
    echo "<ol>";
    echo "<li><a href='index.php'>Login with test@example.com / 123456</a></li>";
    echo "<li><a href='company-form.php?country=US'>Access Company Form</a></li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>