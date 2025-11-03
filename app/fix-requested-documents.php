<?php
require_once 'includes/db_config.php';

echo "<h2>Adding file_path column to requested_documents</h2>";

try {
    // Add file_path column to requested_documents
    $pdo->exec("ALTER TABLE requested_documents ADD COLUMN file_path VARCHAR(500)");
    echo "<p>✓ Added file_path column to requested_documents</p>";
    
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "<p>✓ file_path column already exists</p>";
    } else {
        echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    }
}
?>