<?php
session_start();


require_once '../../includes/db_config.php';

$user_id = $_POST['user_id'] ?? 0;
$application_id = $_POST['application_id'] ?? 0;
$document_type = $_POST['document_type'] ?? '';
$document_name = $_POST['document_name'] ?? '';
$description = $_POST['description'] ?? '';
$deadline = $_POST['deadline'] ?? null;
$admin_id = $_SESSION['user_id'];

try {
    // Belge talebi oluştur
    $stmt = $pdo->prepare("
        INSERT INTO requested_documents 
        (user_id, document_type, document_name, description, related_type, related_id, requested_by, deadline)
        VALUES (?, ?, ?, ?, 'company_application', ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        $document_type,
        $document_name,
        $description,
        $application_id,
        $admin_id,
        $deadline
    ]);
    
    // Log ekle
    $stmt = $pdo->prepare("
        INSERT INTO application_logs (application_id, admin_id, action_type, action_details)
        VALUES (?, ?, 'document_requested', ?)
    ");
    $stmt->execute([
        $application_id,
        $admin_id,
        "Belge talep edildi: $document_name"
    ]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}