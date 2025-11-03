<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



// POST verisi kontrolü
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gerekli alanların kontrolü
    if (
        !isset($_POST['registration_id']) || !is_numeric($_POST['registration_id']) ||
        empty($_POST['document_name']) ||
        empty($_POST['document_type']) ||
        !isset($_FILES['document_file']) || $_FILES['document_file']['error'] != 0
    ) {
        $_SESSION['error'] = "Lütfen tüm gerekli alanları doldurun ve geçerli bir dosya seçin.";
        header("Location: admin_order_detail.php?id=" . $_POST['registration_id']);
        exit();
    }
    
    $registrationId = (int)$_POST['registration_id'];
    $documentName = trim($_POST['document_name']);
    $documentType = $_POST['document_type'];
    $status = $_POST['status'] ?? 'pending';
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    
    // Başvurunun varlığını kontrol et
    $checkRegistrationQuery = "SELECT id FROM company_registrations WHERE id = ?";
    $checkRegistrationStmt = $conn->prepare($checkRegistrationQuery);
    $checkRegistrationStmt->bind_param("i", $registrationId);
    $checkRegistrationStmt->execute();
    $checkRegistrationResult = $checkRegistrationStmt->get_result();
    
    if ($checkRegistrationResult->num_rows === 0) {
        $_SESSION['error'] = "Geçersiz başvuru ID'si.";
        header("Location: admin_orders.php");
        exit();
    }
    
    // Dosya kontrolü
    $file = $_FILES['document_file'];
    $fileSize = $file['size'];
    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileError = $file['error'];
    
    // Dosya uzantısını al
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // İzin verilen dosya uzantıları
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
    
    // Dosya uzantısını kontrol et
    if (!in_array($fileExtension, $allowedExtensions)) {
        $_SESSION['error'] = "Yalnızca JPG, JPEG, PNG, PDF, DOC, DOCX, XLS ve XLSX dosyaları yükleyebilirsiniz.";
        header("Location: admin_order_detail.php?id=" . $registrationId);
        exit();
    }
    
    // Dosya boyutunu kontrol et (10MB)
    if ($fileSize > 10 * 1024 * 1024) {
        $_SESSION['error'] = "Dosya boyutu 10MB'den büyük olamaz.";
        header("Location: admin_order_detail.php?id=" . $registrationId);
        exit();
    }
    
    // Dosyanın yükleneceği klasörü hazırla
    $uploadDir = "../dashboard/uploads/company_documents/" . $registrationId . "/";
    
    // Klasörün varlığını kontrol et, yoksa oluştur
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Dosya adını benzersiz hale getir
    $uniqueFileName = uniqid() . "_" . $fileName;
    $uploadPath = $uploadDir . $uniqueFileName;
    
    // Dosyayı taşı
    if (move_uploaded_file($fileTmpName, $uploadPath)) {
        // Veritabanına kaydet
        $relativePath = "uploads/company_documents/" . $registrationId . "/" . $uniqueFileName;
        $fileType = $file['type'];
        
        // Eğer belge onaylandıysa, yükleyen ve onaylayan kişi aynı olacak
        $approvedBy = ($status === 'approved') ? $_SESSION['user_id'] : null;
        $userId = $_SESSION['user_id'];
        
        // "approved_by" null olabileceği için, null değilse bind_param'a eklememiz gerekiyor
        if ($status === 'approved') {
            $insertQuery = "INSERT INTO company_documents (registration_id, document_name, document_type, file_path, file_type, file_size, status, notes, uploaded_by, approved_by, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param(
                "issssissii",
                $registrationId,
                $documentName,
                $documentType,
                $relativePath,
                $fileType,
                $fileSize,
                $status,
                $notes,
                $userId,
                $approvedBy
            );
        } else {
            // Onaylanmamış belge için approved_by NULL olacak
            $insertQuery = "INSERT INTO company_documents (registration_id, document_name, document_type, file_path, file_type, file_size, status, notes, uploaded_by, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param(
                "issssissi",
                $registrationId,
                $documentName,
                $documentType,
                $relativePath,
                $fileType,
                $fileSize,
                $status,
                $notes,
                $userId
            );
        }
        
        if ($insertStmt->execute()) {
            // Şirket durumunu güncelle
            updateCompanyStatus($conn, $registrationId);
            
            $_SESSION['success'] = "Belge başarıyla yüklendi.";
        } else {
            $_SESSION['error'] = "Belge yüklenirken bir hata oluştu: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Dosya yüklenirken bir hata oluştu.";
    }
    
    // Başvuru detay sayfasına yönlendir
    header("Location: admin_order_detail.php?id=" . $registrationId);
    exit();
}

// Şirketin genel durumunu güncelleme fonksiyonu
function updateCompanyStatus($conn, $registrationId) {
    // Belge durumunu kontrol et
    $documentsQuery = "SELECT COUNT(*) as total_docs, 
                             SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_docs, 
                             SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_docs 
                      FROM company_documents 
                      WHERE registration_id = ?";
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $registrationId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    $docStatus = $documentsResult->fetch_assoc();

    // Ödeme durumunu kontrol et
    $paymentQuery = "SELECT status FROM company_payments WHERE registration_id = ? ORDER BY created_at DESC LIMIT 1";
    $paymentStmt = $conn->prepare($paymentQuery);
    $paymentStmt->bind_param("i", $registrationId);
    $paymentStmt->execute();
    $paymentResult = $paymentStmt->get_result();
    $paymentStatus = ($paymentResult->num_rows > 0) ? $paymentResult->fetch_assoc()['status'] : 'pending';

    // Mevcut durumu kontrol et
    $statusQuery = "SELECT * FROM company_status WHERE registration_id = ?";
    $statusStmt = $conn->prepare($statusQuery);
    $statusStmt->bind_param("i", $registrationId);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();

    // Yeni durum ve adım belirle
    $newStatus = 'pending';
    $currentStep = 'Başvuru alındı';

    if ($paymentStatus === 'completed') {
        if ($docStatus['total_docs'] > 0) {
            if ($docStatus['approved_docs'] == $docStatus['total_docs']) {
                // Tüm belgeler onaylandıysa
                $newStatus = 'in_progress';
                $currentStep = 'Şirket açılış işlemleri';
            } elseif ($docStatus['rejected_docs'] > 0) {
                // Reddedilen belge varsa
                $newStatus = 'documents_required';
                $currentStep = 'Belge düzeltme gerekiyor';
            } else {
                // Onay bekleyen belgeler
                $newStatus = 'documents_required';
                $currentStep = 'Belge kontrolü';
            }
        } else {
            // Belge yok ama ödeme tamam
            $newStatus = 'documents_required';
            $currentStep = 'Belge bekleniyor';
        }
    } else {
        // Ödeme tamamlanmadı
        $newStatus = 'payment_required';
        $currentStep = 'Ödeme bekleniyor';
    }

    if ($statusResult->num_rows > 0) {
        // Mevcut durumu güncelle
        $currentStatus = $statusResult->fetch_assoc();
        
        // Eğer durum "completed" ise, değiştirme (manuel olarak completed yapılmışsa otomatik değişmesin)
        if ($currentStatus['status'] === 'completed' || $currentStatus['status'] === 'rejected' || $currentStatus['status'] === 'cancelled') {
            return;
        }
        
        $updateQuery = "UPDATE company_status SET status = ?, current_step = ?, updated_at = NOW() WHERE registration_id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("ssi", $newStatus, $currentStep, $registrationId);
        $updateStmt->execute();
    } else {
        // Yeni durum kaydı oluştur
        $estimatedCompletion = date('Y-m-d', strtotime('+10 days'));
        
        $insertQuery = "INSERT INTO company_status (registration_id, status, current_step, estimated_completion, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, NOW(), NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("isss", $registrationId, $newStatus, $currentStep, $estimatedCompletion);
        $insertStmt->execute();
    }
}

// Geçersiz istek durumunda ana sayfaya yönlendir
header("Location: admin_orders.php");
exit();
?>