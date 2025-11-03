<?php
require_once 'includes/db_config.php';

echo "<h2>Fixing Requested Documents</h2>";

try {
    // First, let's see what's currently in the database
    echo "<h3>Current Requested Documents:</h3>";
    $stmt = $pdo->query("SELECT * FROM requested_documents WHERE is_uploaded = 0");
    $current_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($current_docs)) {
        echo "<p>No requested documents found.</p>";
    } else {
        echo "<ul>";
        foreach ($current_docs as $doc) {
            echo "<li>User ID: {$doc['user_id']} - {$doc['document_name']} ({$doc['document_type']})</li>";
        }
        echo "</ul>";
    }
    
    // Clear all existing requested documents
    echo "<h3>Clearing existing requested documents...</h3>";
    $pdo->exec("DELETE FROM requested_documents WHERE is_uploaded = 0");
    echo "<p>✓ Cleared existing requested documents</p>";
    
    // Get all users to create standard document requests
    $stmt = $pdo->query("SELECT id FROM users WHERE is_active = 1");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($users)) {
        echo "<h3>Creating standard document requests for all users...</h3>";
        
        // Standard documents for each user
        $standard_docs = [
            [
                'document_type' => 'kimlik_pasaport',
                'document_name' => 'Kimlik / Pasaport',
                'description' => 'Kimlik belgesi veya pasaport fotokopisi'
            ],
            [
                'document_type' => 'ikametgah',
                'document_name' => 'İkametgah Belgesi',
                'description' => 'Son 3 ay içinde alınmış ikametgah belgesi'
            ],
            [
                'document_type' => 'diger',
                'document_name' => 'Diğer Belgeler',
                'description' => 'Gerekli diğer belgeler'
            ]
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO requested_documents 
            (user_id, document_type, document_name, description, related_type, is_required, requested_by)
            VALUES (?, ?, ?, ?, 'general', 1, 1)
        ");
        
        foreach ($users as $user) {
            foreach ($standard_docs as $doc) {
                $stmt->execute([
                    $user['id'],
                    $doc['document_type'],
                    $doc['document_name'],
                    $doc['description']
                ]);
            }
        }
        
        echo "<p>✓ Created standard document requests for " . count($users) . " users</p>";
        echo "<p>Each user now has 3 required documents:</p>";
        echo "<ul>";
        echo "<li>Kimlik / Pasaport</li>";
        echo "<li>İkametgah Belgesi</li>";
        echo "<li>Diğer Belgeler</li>";
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<h3>✓ Document requests fixed successfully!</h3>";
    echo "<p><a href='documents.php'>Go to Documents Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>