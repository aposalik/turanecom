<?php
session_start();


require_once '../../includes/db_config.php';

$payment_id = $_POST['payment_id'] ?? 0;
$action = $_POST['action'] ?? '';
$note = $_POST['note'] ?? '';
$reason = $_POST['reason'] ?? '';
$admin_id = $_SESSION['user_id'];

try {
    // İşlemi başlat
    $pdo->beginTransaction();
    
    // Ödeme bilgilerini al
    $stmt = $pdo->prepare("
        SELECT t.*, ca.id as application_id, ca.status as application_status
        FROM transactions t
        LEFT JOIN company_applications ca ON t.id = ca.transaction_id
        WHERE t.id = ?
    ");
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$payment) {
        throw new Exception('Ödeme bulunamadı');
    }
    
    if ($action === 'approve') {
        // Ödemeyi onayla
        $stmt = $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE id = ?");
        $stmt->execute([$payment_id]);
        
        // İlişkili başvuruyu güncelle
        if ($payment['application_id']) {
            $stmt = $pdo->prepare("UPDATE company_applications SET status = 'paid' WHERE id = ?");
            $stmt->execute([$payment['application_id']]);
            
            // Başvuru logu ekle
            $stmt = $pdo->prepare("
                INSERT INTO application_logs (application_id, admin_id, action_type, action_details)
                VALUES (?, ?, 'payment_approved', ?)
            ");
            $stmt->execute([
                $payment['application_id'],
                $admin_id,
                "Ödeme onaylandı. " . $note
            ]);
        }
        
        // Satın alınan paketleri güncelle
        $stmt = $pdo->prepare("
            UPDATE purchased_packages 
            SET status = 'in_progress' 
            WHERE transaction_id = ?
        ");
        $stmt->execute([$payment_id]);
        
        // Paket logları ekle
        $stmt = $pdo->prepare("
            SELECT id FROM purchased_packages WHERE transaction_id = ?
        ");
        $stmt->execute([$payment_id]);
        $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($packages as $package) {
            $stmt = $pdo->prepare("
                INSERT INTO package_process_logs 
                (purchased_package_id, admin_id, action_type, action_details, old_status, new_status)
                VALUES (?, ?, 'status_change', ?, 'pending_payment', 'in_progress')
            ");
            $stmt->execute([
                $package['id'],
                $admin_id,
                "Ödeme onaylandı, paket işleme alındı. " . $note
            ]);
        }
        
        $message = 'Ödeme başarıyla onaylandı';
        
    } elseif ($action === 'reject') {
        // Ödemeyi reddet
        $stmt = $pdo->prepare("UPDATE transactions SET status = 'failed' WHERE id = ?");
        $stmt->execute([$payment_id]);
        
        // İlişkili başvuruyu güncelle
        if ($payment['application_id']) {
            // Başvuru logu ekle
            $stmt = $pdo->prepare("
                INSERT INTO application_logs (application_id, admin_id, action_type, action_details)
                VALUES (?, ?, 'payment_rejected', ?)
            ");
            $stmt->execute([
                $payment['application_id'],
                $admin_id,
                "Ödeme reddedildi. Neden: " . $reason
            ]);
        }
        
        // Paket logları ekle
        $stmt = $pdo->prepare("
            SELECT id FROM purchased_packages WHERE transaction_id = ?
        ");
        $stmt->execute([$payment_id]);
        $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($packages as $package) {
            $stmt = $pdo->prepare("
                INSERT INTO package_process_logs 
                (purchased_package_id, admin_id, action_type, action_details)
                VALUES (?, ?, 'status_change', ?)
            ");
            $stmt->execute([
                $package['id'],
                $admin_id,
                "Ödeme reddedildi. Neden: " . $reason
            ]);
        }
        
        $message = 'Ödeme reddedildi';
        
    } else {
        throw new Exception('Geçersiz işlem');
    }
    
    // İşlemi tamamla
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}