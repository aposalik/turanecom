<?php
session_start();


require_once '../../includes/db_config.php';

$application_id = $_POST['application_id'] ?? 0;
$new_status = $_POST['status'] ?? '';
$note = $_POST['note'] ?? '';
$admin_id = $_SESSION['user_id'];

try {
    // İşlemi başlat
    $pdo->beginTransaction();
    
    // Mevcut durumu al
    $stmt = $pdo->prepare("SELECT status, user_id FROM company_applications WHERE id = ?");
    $stmt->execute([$application_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$application) {
        throw new Exception('Başvuru bulunamadı');
    }
    
    $old_status = $application['status'];
    
    // Durumu güncelle
    $stmt = $pdo->prepare("UPDATE company_applications SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $application_id]);
    
    // Log ekle
    $stmt = $pdo->prepare("
        INSERT INTO application_logs 
        (application_id, admin_id, action_type, action_details, old_status, new_status, created_at)
        VALUES (?, ?, 'status_change', ?, ?, ?, NOW())
    ");
    
    $log_message = "Durum değiştirildi: " . getStatusText($old_status) . " → " . getStatusText($new_status);
    if (!empty($note)) {
        $log_message .= " - Not: " . $note;
    }
    
    $stmt->execute([
        $application_id,
        $admin_id,
        $log_message,
        $old_status,
        $new_status
    ]);
    
    // Eğer durum "completed" olarak değiştirildiyse, company tablosuna kayıt ekle
    if ($new_status === 'completed' && $old_status !== 'completed') {
        // Başvuru bilgilerini al
        $stmt = $pdo->prepare("
            SELECT user_id, country_code, company_name_1, company_type, state_code
            FROM company_applications 
            WHERE id = ?
        ");
        $stmt->execute([$application_id]);
        $app_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Şirketi oluştur
        $stmt = $pdo->prepare("
            INSERT INTO companies 
            (user_id, country_code, company_name, company_type, status, registration_date, address, created_at)
            VALUES (?, ?, ?, ?, 'active', NOW(), ?, NOW())
        ");
        
        $address = $app_data['state_code'] . ', USA'; // Basit bir adres
        
        $stmt->execute([
            $app_data['user_id'],
            $app_data['country_code'],
            $app_data['company_name_1'],
            $app_data['company_type'],
            $address
        ]);
    }
    
    // İşlemi tamamla
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Durum başarıyla güncellendi',
        'new_status' => $new_status,
        'old_status' => $old_status
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// Durum metinlerini döndüren yardımcı fonksiyon
function getStatusText($status) {
    $status_texts = [
        'draft' => 'Taslak',
        'pending_payment' => 'Ödeme Bekliyor',
        'paid' => 'Ödendi',
        'processing' => 'İşlemde',
        'completed' => 'Tamamlandı',
        'cancelled' => 'İptal'
    ];
    
    return $status_texts[$status] ?? $status;
}
?>