<?php
session_start();
require_once '../includes/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$package_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$package_id]);
$package = $stmt->fetch(PDO::FETCH_ASSOC);

if ($package) {
    echo json_encode(['success' => true, 'package' => $package]);
} else {
    echo json_encode(['success' => false, 'message' => 'Paket bulunamadı']);
}
?>