<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../includes/db_config.php';

$data = json_decode(file_get_contents('php://input'), true);
$application_id = $data['application_id'] ?? 0;

if (!$application_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid application ID']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("UPDATE company_applications SET status = 'paid' WHERE id = ?");
    $stmt->execute([$application_id]);
    
    $stmt = $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE id = (SELECT transaction_id FROM company_applications WHERE id = ?)");
    $stmt->execute([$application_id]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Payment marked as complete']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
