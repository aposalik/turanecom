<?php
session_start();
require_once 'includes/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$documentId = $_POST['document_id'] ?? null;

if ($documentId) {
    $stmt = $pdo->prepare("UPDATE user_documents SET acknowledged = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$documentId, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
