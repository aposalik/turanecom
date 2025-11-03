<?php
session_start();
ob_start(); // Capture any accidental output
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Oturum süresi dolmuş']);
    exit;
}

require_once '../includes/db_config.php';

try {
    // purchased_packages.company_id desteği (idempotent)
    try { $pdo->exec("ALTER TABLE purchased_packages ADD COLUMN company_id INT NULL"); } catch (Exception $e) {}
    
    $paymentMethod = $_POST['payment_method'] ?? '';
    $transactionType = $_POST['transaction_type'] ?? '';
    
    // Dekont yükleme
    $receiptPath = null;
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/receipts/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileExtension = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $receiptPath = $uploadDir . $fileName;
        move_uploaded_file($_FILES['receipt']['tmp_name'], $receiptPath);
        $receiptPath = str_replace('../', '', $receiptPath); // Relative path for DB
    }
    
    $pdo->beginTransaction();
    
    if ($transactionType === 'company_application') {
        $applicationId = $_POST['application_id'];
        
        // Başvuru bilgilerini al
        $stmt = $pdo->prepare("SELECT * FROM company_applications WHERE id = ? AND user_id = ?");
        $stmt->execute([$applicationId, $_SESSION['user_id']]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$application) {
            throw new Exception('Başvuru bulunamadı');
        }
        
        // ilişkili şirketi belirle
        $purchasedCompanyId = $application['company_id'] ?? (($_SESSION['active_company_type'] ?? '') === 'company' ? ($_SESSION['active_company_id'] ?? null) : null);
        
        // Transaction oluştur
        $stmt = $pdo->prepare("
            INSERT INTO transactions (
                user_id, package_id, amount, currency, payment_method, 
                status, payment_details, created_at
            ) VALUES (
                ?, ?, ?, 'USD', ?, 'pending', ?, NOW()
            )
        ");
        
        $paymentDetails = json_encode([
            'receipt_path' => $receiptPath,
            'created_at' => date('Y-m-d H:i:s'),
            'application_id' => $applicationId
        ]);
        
        // İlk paketi kullan (veya özel bir ID)
        $selectedPackages = json_decode($application['selected_packages'], true) ?: [];
        if (empty($selectedPackages)) {
            throw new Exception('Seçili paket bulunamadı');
        }
        $firstPackageId = $selectedPackages[0]['id'];
        
        $stmt->execute([
            $_SESSION['user_id'],
            $firstPackageId,
            $application['final_amount'],
            $paymentMethod,
            $paymentDetails
        ]);
        
        $transactionId = $pdo->lastInsertId();
        
        // Başvuru durumunu güncelle - dekont yüklense bile admin onayı beklenir
        $newStatus = 'pending_payment';
        $stmt = $pdo->prepare("
            UPDATE company_applications 
            SET status = ?, transaction_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$newStatus, $transactionId, $applicationId]);
        
        // Application log ekle
        $stmt = $pdo->prepare("
            INSERT INTO application_logs (
                application_id, action_type, action_details, new_status, created_at
            ) VALUES (
                ?, 'Ödeme Dekontu', 'Dekont yüklendi. Admin onayı bekliyor.', ?, NOW()
            )
        ");
        $stmt->execute([$applicationId, $newStatus]);
        
        // Purchased packages oluştur
        foreach ($selectedPackages as $package) {
            $stmt = $pdo->prepare("
                INSERT INTO purchased_packages (
                    user_id, package_id, transaction_id, status, company_id, created_at
                ) VALUES (
                    ?, ?, ?, 'pending_payment', ?, NOW()
                )
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $package['id'],
                $transactionId,
                $purchasedCompanyId
            ]);
            
            // Log ekle
            $purchasedPackageId = $pdo->lastInsertId();
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO package_process_logs (
                        purchased_package_id, action_type, action_details, new_status, created_at
                    ) VALUES (
                        ?, 'status_change', 'Ödeme işlemi başlatıldı', 'pending_payment', NOW()
                    )
                ");
                $stmt->execute([$purchasedPackageId]);
            } catch (Exception $logError) {
                // Ignore log errors
            }
        }
        
        $pdo->commit();
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'applicationId' => $applicationId,
            'transactionId' => $transactionId
        ]);
        
    } else {
        // Tek paket satın alımı (mevcut akış)
        $packageId = $_POST['package_id'];
        
        $stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $stmt->execute([$packageId]);
        $package = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$package) {
            throw new Exception('Paket bulunamadı');
        }
        
        // Transaction oluştur
        $stmt = $pdo->prepare("
            INSERT INTO transactions (
                user_id, package_id, amount, currency, payment_method, 
                status, payment_details, created_at
            ) VALUES (
                ?, ?, ?, 'USD', ?, 'pending', ?, NOW()
            )
        ");
        
        $paymentDetails = json_encode([
            'receipt_path' => $receiptPath,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        $stmt->execute([
            $_SESSION['user_id'],
            $packageId,
            $package['price'],
            $paymentMethod,
            $paymentDetails
        ]);
        
        $transactionId = $pdo->lastInsertId();
        
        // Purchased package oluştur
        $stmt = $pdo->prepare("
            INSERT INTO purchased_packages (
                user_id, package_id, transaction_id, status, created_at
            ) VALUES (
                ?, ?, ?, 'pending_payment', NOW()
            )
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $packageId,
            $transactionId
        ]);

        
        
        $pdo->commit();
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'transactionId' => $transactionId
        ]);
    }
    
} catch (Exception $e) {
    try {
        $pdo->rollBack();
    } catch (Exception $rollbackError) {
        // Ignore rollback errors
    }
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>