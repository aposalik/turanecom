<?php
session_start();
require_once '../includes/db_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== 0) {
        throw new Exception('Dosya yükleme hatası');
    }

    $file = $_FILES['document_file'];
    $document_name = $_POST['document_name'] ?? '';
    $document_type = $_POST['document_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $company_id = isset($_POST['company_id']) ? intval($_POST['company_id']) : ($_SESSION['active_company_type'] === 'company' ? intval($_SESSION['active_company_id']) : null);

    // Dosya boyutu kontrolü (10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new Exception('Dosya boyutu 10MB\'dan büyük olamaz');
    }

    // Dosya tipi kontrolü
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Geçersiz dosya tipi. Sadece JPG, PNG ve PDF dosyaları yüklenebilir.');
    }

    // Yükleme dizini
    $upload_dir = '../uploads/documents/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Dosya adı oluştur
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;

    // Dosyayı yükle
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Dosya yükleme başarısız');
    }

    // Tabloya company_id kolonu yoksa eklemeye çalış (idempotent)
    try {
        $pdo->exec("ALTER TABLE user_documents ADD COLUMN company_id INT NULL");
    } catch (Exception $ignore) {}

    // Veritabanına kaydet
    $stmt = $pdo->prepare("
        INSERT INTO user_documents (user_id, company_id, document_name, document_type, file_path, file_size, mime_type, description)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $company_id,
        $document_name,
        $document_type,
        'uploads/documents/' . $file_name,
        $file['size'],
        $file['type'],
        $description
    ]);

    $document_id = $pdo->lastInsertId();

    // Eğer istenen bir belge için yükleme yapılıyorsa
    if (isset($_POST['requested_document_id'])) {
        $requested_id = $_POST['requested_document_id'];
        
        // requested_documents tablosunu güncelle
        $stmt = $pdo->prepare("UPDATE requested_documents SET is_uploaded = 1, file_path = ? WHERE id = ? AND user_id = ? AND related_type='company' AND related_id = ?");
        $stmt->execute(['uploads/documents/' . $file_name, $requested_id, $_SESSION['user_id'], $company_id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'İstenen döküman başarıyla yüklendi',
            'document_id' => $document_id,
            'requested_id' => $requested_id
        ]);
        exit;
    } else {
        // Manuel yükleme yapılıyor, eşleşen istenen belgeleri kontrol et
        // Document type ve name'e göre eşleştirme yap
        $stmt = $pdo->prepare("
            UPDATE requested_documents 
            SET is_uploaded = 1 
            WHERE user_id = ? 
            AND related_type='company' AND related_id = ?
            AND is_uploaded = 0 
            AND (
                (document_type = ? AND LOWER(document_name) LIKE LOWER(?))
                OR 
                (document_type = ? AND document_type != '')
            )
            LIMIT 1
        ");
        
        $stmt->execute([
            $_SESSION['user_id'],
            $company_id,
            $document_type,
            '%' . $document_name . '%',
            $document_type
        ]);

        // Package documents tablosunu da kontrol et
        $stmt = $pdo->prepare("
            UPDATE package_documents pd
            JOIN purchased_packages pp ON pd.purchased_package_id = pp.id
            SET pd.is_uploaded = 1,
                pd.file_path = ?,
                pd.uploaded_at = NOW()
            WHERE pp.user_id = ? 
              AND (pp.company_id = ? OR (? IS NULL AND pp.company_id IS NULL))
              AND pd.is_uploaded = 0 
              AND (LOWER(pd.document_name) LIKE LOWER(?))
            LIMIT 1
        ");
        
        $stmt->execute([
            'uploads/documents/' . $file_name,
            $_SESSION['user_id'],
            $company_id,
            $company_id,
            '%' . $document_name . '%'
        ]);

        
    }



    echo json_encode([
        'success' => true, 
        'message' => 'Döküman başarıyla yüklendi',
        'document_id' => $document_id
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>