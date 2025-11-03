<?php
session_start();
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Oturum bulunamadı']);
        exit;
    }

    require_once '../includes/db_config.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
        exit;
    }

    $doc_id = $_POST['doc_id'] ?? null;

    if (!$doc_id || !isset($_FILES['document'])) {
        echo json_encode(['success' => false, 'message' => 'Eksik parametreler']);
        exit;
    }

    // Verify document belongs to user
    $stmt = $pdo->prepare("SELECT * FROM requested_documents WHERE id = ? AND user_id = ?");
    $stmt->execute([$doc_id, $_SESSION['user_id']]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        echo json_encode(['success' => false, 'message' => 'Belge bulunamadı']);
        exit;
    }

    // Handle file upload
    $file = $_FILES['document'];
    $upload_dir = '../uploads/documents/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = 'doc_' . $doc_id . '_' . time() . '.' . $file_ext;
    $file_path = $upload_dir . $file_name;

    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        // Update requested_documents - note: table doesn't have uploaded_at column
        $stmt = $pdo->prepare("UPDATE requested_documents SET is_uploaded = 1, file_path = ? WHERE id = ?");
        $stmt->execute(['uploads/documents/' . $file_name, $doc_id]);
        
        echo json_encode(['success' => true, 'message' => 'Belge başarıyla yüklendi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Dosya yüklenemedi']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
}
?>
