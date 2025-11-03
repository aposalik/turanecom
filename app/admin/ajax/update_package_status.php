<?php
session_start();
require_once '../../includes/db_config.php';



$purchased_package_id = $_POST['purchased_package_id'] ?? null;
$new_status = $_POST['status'] ?? null;
$note = $_POST['note'] ?? '';
$admin_id = $_SESSION['user_id'];

if (!$purchased_package_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Eksik parametreler']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Mevcut paket bilgisini al
    $stmt = $pdo->prepare("
        SELECT status, package_id, user_id 
        FROM purchased_packages 
        WHERE id = ?
    ");
    $stmt->execute([$purchased_package_id]);
    $package = $stmt->fetch();
    
    if (!$package) {
        throw new Exception('Paket bulunamadı');
    }
    
    $old_status = $package['status'];
    
    // Paket durumunu güncelle
    $stmt = $pdo->prepare("
        UPDATE purchased_packages 
        SET status = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$new_status, $purchased_package_id]);
    
    // Log kaydı oluştur
    $action_details = "Paket durumu güncellendi: " . getStatusText($old_status) . " → " . getStatusText($new_status);
    if ($note) {
        $action_details .= " (Not: " . $note . ")";
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO package_process_logs 
        (purchased_package_id, admin_id, action_type, action_details, old_status, new_status, created_at) 
        VALUES (?, ?, 'status_change', ?, ?, ?, NOW())
    ");
    $stmt->execute([$purchased_package_id, $admin_id, $action_details, $old_status, $new_status]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Paket durumu başarıyla güncellendi'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

function getStatusText($status) {
    $texts = [
        'pending_payment' => 'Ödeme Bekleniyor',
        'in_progress' => 'İşlemde',
        'waiting_documents' => 'Evrak Bekleniyor',
        'completed' => 'Tamamlandı',
        'cancelled' => 'İptal'
    ];
    return $texts[$status] ?? $status;
}
?>