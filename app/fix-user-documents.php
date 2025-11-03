<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing User Documents Table</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // Drop and recreate user_documents table with all required columns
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
    echo "<p>✓ User documents table recreated with file_size and mime_type columns</p>";
    
    echo "<hr>";
    echo "<h3>✓ User Documents Table Fixed!</h3>";
    echo "<p><a href='documents.php'>Try Document Upload Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>