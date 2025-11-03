<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();


// POST verilerini kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gerekli alanları kontrol et
    if (empty($_POST['registration_id']) || empty($_POST['document_type']) || empty($_POST['document_name']) || empty($_FILES['document_file']['name'])) {
        $_SESSION['error'] = "Lütfen tüm zorunlu alanları doldurun ve bir dosya seçin.";
        header("Location: admin_customer_detail.php?id=" . $_POST['user_id']);
        exit();
    }
    
    // Form verilerini al
    $registrationId = (int)$_POST['registration_id'];
    $documentType = $_POST['document_type'];
    $documentName = $_POST['document_name'];
    $status = $_POST['status'] ?? 'pending';
    $notes = $_POST['notes'] ?? null;
    $userId = (int)$_POST['user_id'];
    $adminId = $_SESSION['user_id']; // Yükleyen admin ID'si
    
    // Başvurunun müşteriye ait olduğunu doğrula
    $checkQuery = "SELECT id FROM company_registrations WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $registrationId, $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $_SESSION['error'] = "Geçersiz başvuru. Lütfen tekrar deneyin.";
        header("Location: admin_customer_detail.php?id=" . $userId);
        exit();
    }
    
    // Dosya yükleme işlemi
    $targetDir = "../uploads/documents/";
    $fileExtension = strtolower(pathinfo($_FILES["document_file"]["name"], PATHINFO_EXTENSION));
    
    // İzin verilen dosya türleri
    $allowedExtensions = array("pdf", "doc", "docx", "jpg", "jpeg", "png");
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        $_SESSION['error'] = "Sadece PDF, DOC, DOCX, JPG, JPEG ve PNG dosyaları yüklenebilir.";
        header("Location: admin_customer_detail.php?id=" . $userId);
        exit();
    }
    
    // Maksimum dosya boyutu kontrolü (10MB)
    if ($_FILES["document_file"]["size"] > 10000000) {
        $_SESSION['error'] = "Dosya boyutu 10MB'dan büyük olamaz.";
        header("Location: admin_customer_detail.php?id=" . $userId);
        exit();
    }
    
    // Dosya adını benzersiz yap
    $timestamp = time();
    $fileName = "doc_" . $registrationId . "_" . $timestamp . "." . $fileExtension;
    $targetFilePath = $targetDir . $fileName;
    
    // Klasör kontrolü
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Dosyayı yükle
    if (move_uploaded_file($_FILES["document_file"]["tmp_name"], $targetFilePath)) {
        // Dosya bilgilerini veritabanına kaydet
        $fileType = $_FILES["document_file"]["type"];
        $fileSize = $_FILES["document_file"]["size"];
        
        $insertQuery = "INSERT INTO company_documents (registration_id, document_type, document_name, file_path, file_type, file_size, status, notes, uploaded_by, approved_by) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        
        // Eğer durum onaylı ise, onaylayan kişi olarak admin ID'sini kaydet
        $approvedBy = ($status === 'approved') ? $adminId : null;
        
        $insertStmt->bind_param("issssissi", $registrationId, $documentType, $documentName, $fileName, $fileType, $fileSize, $status, $notes, $adminId, $approvedBy);
        
        if ($insertStmt->execute()) {
            $_SESSION['success'] = "Dosya başarıyla yüklendi ve kaydedildi.";
            
            // Eğer başvuru durumu belge bekliyorsa ve belge onaylandıysa, durumu güncelle
            if ($status === 'approved') {
                $checkStatusQuery = "SELECT status FROM company_status WHERE registration_id = ? AND status = 'documents_required'";
                $checkStatusStmt = $conn->prepare($checkStatusQuery);
                $checkStatusStmt->bind_param("i", $registrationId);
                $checkStatusStmt->execute();
                
                if ($checkStatusStmt->get_result()->num_rows > 0) {
                    // Başka bekleyen belge var mı kontrol et
                    $pendingDocsQuery = "SELECT COUNT(*) as count FROM company_documents WHERE registration_id = ? AND status = 'pending'";
                    $pendingDocsStmt = $conn->prepare($pendingDocsQuery);
                    $pendingDocsStmt->bind_param("i", $registrationId);
                    $pendingDocsStmt->execute();
                    $pendingDocsResult = $pendingDocsStmt->get_result();
                    $pendingDocsCount = $pendingDocsResult->fetch_assoc()['count'];
                    
                    // Bekleyen belge yoksa durum güncelle
                    if ($pendingDocsCount == 0) {
                        $updateStatusQuery = "UPDATE company_status SET status = 'in_progress' WHERE registration_id = ?";
                        $updateStatusStmt = $conn->prepare($updateStatusQuery);
                        $updateStatusStmt->bind_param("i", $registrationId);
                        $updateStatusStmt->execute();
                        
                        $_SESSION['success'] .= " Başvuru durumu 'İşlemde' olarak güncellendi.";
                    }
                }
            }
        } else {
            $_SESSION['error'] = "Dosya bilgileri veritabanına kaydedilemedi: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Dosya yüklenirken bir hata oluştu.";
    }
    
    // Müşteri detay sayfasına yönlendir
    header("Location: admin_customer_detail.php?id=" . $userId);
    exit();
} else {
    // GET isteği ile erişim engellendi
    header("Location: admin_customers.php");
    exit();
}
?>