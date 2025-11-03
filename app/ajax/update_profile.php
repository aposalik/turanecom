<?php
session_start();
require_once '../includes/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $company_name = $_POST['company_name'] ?? '';

    $stmt = $pdo->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, phone = ?, company_name = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $first_name,
        $last_name,
        $phone,
        $company_name,
        $_SESSION['user_id']
    ]);

    // Session'daki ismi güncelle
    $_SESSION['name'] = $first_name . ' ' . $last_name;

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Güncelleme başarısız: ' . $e->getMessage()]);
}
?>