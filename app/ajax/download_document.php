<?php
session_start();
require_once '../includes/db_config.php';

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.0 403 Forbidden');
    exit('Unauthorized');
}

$file_path = $_GET['file'] ?? '';

// Güvenlik kontrolü - sadece kullanıcının kendi dosyalarına erişebilsin
$stmt = $pdo->prepare("
    SELECT id FROM user_documents 
    WHERE user_id = ? AND file_path = ?
    UNION
    SELECT pd.id FROM package_documents pd
    JOIN purchased_packages pp ON pd.purchased_package_id = pp.id
    WHERE pp.user_id = ? AND pd.file_path = ?
");
$stmt->execute([$_SESSION['user_id'], $file_path, $_SESSION['user_id'], $file_path]);

if (!$stmt->fetch()) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access denied');
}

$full_path = '../' . $file_path;

if (!file_exists($full_path)) {
    header('HTTP/1.0 404 Not Found');
    exit('File not found');
}

// Dosya indirme
header('Content-Type: ' . mime_content_type($full_path));
header('Content-Disposition: attachment; filename="' . basename($full_path) . '"');
header('Content-Length: ' . filesize($full_path));
readfile($full_path);
?>