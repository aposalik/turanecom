<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();


// POST verilerini kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gerekli alanları kontrol et
    if (isset($_POST['document_id']) && isset($_POST['status'])) {
        $document_id = (int)$_POST['document_id'];
        $status = $_POST['status'];
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        
        // Statü kontrolü
        $valid_statuses = ['pending', 'approved', 'rejected'];
        if (!in_array($status, $valid_statuses)) {
            $_SESSION['error'] = "Geçersiz durum değeri.";
            header("Location: admin_documents.php");
            exit();
        }
        
        // Belgenin var olup olmadığını kontrol et
        $check_query = "SELECT cd.*, cr.id as registration_id FROM company_documents cd 
                       LEFT JOIN company_registrations cr ON cd.registration_id = cr.id 
                       WHERE cd.id = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("i", $document_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            $_SESSION['error'] = "Belge bulunamadı.";
            header("Location: admin_documents.php");
            exit();
        }
        
        $document = $check_result->fetch_assoc();
        $registration_id = $document['registration_id'];
        
        // Belge durumunu güncelle
        $update_query = "UPDATE company_documents SET status = ?, notes = ?, approved_by = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssii", $status, $notes, $_SESSION['user_id'], $document_id);
        
        if ($update_stmt->execute()) {
            // Şirket durumunu güncelle (Eğer şirket statüsü ile ilgili bir logic varsa)
            updateCompanyStatus($conn, $registration_id);
            
            $_SESSION['success'] = "Belge durumu başarıyla güncellendi.";
        } else {
            $_SESSION['error'] = "Belge durumu güncellenirken bir hata oluştu.";
        }
        
        // Yönlendirme için referrer URL kontrolü
        $redirect_url = "admin_documents.php";
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            if (strpos($referer, 'admin_order_detail.php') !== false) {
                $redirect_url = "admin_order_detail.php?id=" . $registration_id;
            }
        }
        
        header("Location: $redirect_url");
        exit();
    } else {
        $_SESSION['error'] = "Eksik parametre.";
        header("Location: admin_documents.php");
        exit();
    }
} else {
    // GET isteği reddedilir
    header("Location: admin_documents.php");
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
?>