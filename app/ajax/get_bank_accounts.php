<?php
session_start();
require_once '../includes/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$country_code = $_GET['country'] ?? 'TR';

try {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE country_code = ? AND is_active = 1");
    $stmt->execute([$country_code]);
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'accounts' => $accounts]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>