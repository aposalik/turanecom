<?php
require_once 'includes/db_config.php';

echo "<h2>Adding Sample Requested Documents</h2>";

try {
    // Get latest user and application
    $stmt = $pdo->prepare("SELECT id FROM users ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $userId = $user['id'];
        
        $stmt = $pdo->prepare("SELECT id FROM company_applications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($application) {
            $applicationId = $application['id'];
            
            // Clear existing documents first
            $pdo->exec("DELETE FROM requested_documents WHERE user_id = $userId");
            
            // Add sample documents
            $documents = [
                ['type' => 'identity', 'name' => 'Kimlik Belgesi', 'desc' => 'Pasaport veya nüfus cüzdanı fotokopisi'],
                ['type' => 'residence', 'name' => 'İkametgah Belgesi', 'desc' => 'Son 3 ay içinde alınmış ikametgah belgesi']
            ];
            
            foreach ($documents as $doc) {
                // Ana başvuru sahibi için
                $stmt = $pdo->prepare("INSERT INTO requested_documents 
                    (user_id, document_type, document_name, description, related_type, related_id, is_required, requested_at) 
                    VALUES (?, ?, ?, ?, 'company_application', ?, 1, NOW())");
                $stmt->execute([$userId, $doc['type'], $doc['name'], $doc['desc'], $applicationId]);
                
                // Ortaklar için
                for ($i = 1; $i <= 2; $i++) {
                    $partnerName = "Ortak $i";
                    $stmt = $pdo->prepare("INSERT INTO requested_documents 
                        (user_id, document_type, document_name, description, related_type, related_id, is_required, partner_index, partner_name, requested_at) 
                        VALUES (?, ?, ?, ?, 'company_application', ?, 1, ?, ?, NOW())");
                    $stmt->execute([$userId, $doc['type'], "$partnerName - {$doc['name']}", "Ortak için {$doc['desc']}", $applicationId, $i, $partnerName]);
                }
            }
            
            echo "<p>✓ Sample requested documents added for user $userId, application $applicationId</p>";
        } else {
            echo "<p>No company application found</p>";
        }
    } else {
        echo "<p>No user found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>