<?php
session_start();
require_once '../includes/db_config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$package_id = $_POST['package_id'] ?? 0;
$payment_method = $_POST['payment_method'] ?? '';

// Paket bilgilerini al
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$package_id]);
$package = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$package) {
    echo json_encode(['success' => false, 'message' => 'Paket bulunamadı']);
    exit;
}

// Transaction başlat
$pdo->beginTransaction();

try {
    // Dekont dosyasını yükle
    $receipt_path = '';
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
        $upload_dir = '../uploads/receipts/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $receipt_path = $upload_dir . $file_name;
        
        move_uploaded_file($_FILES['receipt']['tmp_name'], $receipt_path);
        $receipt_path = str_replace('../', '', $receipt_path);
    }

    // Ödeme kaydını oluştur
    $activeCompanyId = $_SESSION['active_company_id'] ?? null;
    $activeCompanyType = $_SESSION['active_company_type'] ?? null;
    
    // Eğer aktif şirket yoksa, kullanıcının ilk şirketini veya başvurusunu seç
    if (!$activeCompanyId) {
        $stmtComp = $pdo->prepare("SELECT id FROM companies WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmtComp->execute([$_SESSION['user_id']]);
        $comp = $stmtComp->fetch(PDO::FETCH_ASSOC);
        if ($comp) {
            $activeCompanyId = $comp['id'];
            $activeCompanyType = 'company';
        } else {
            // Şirket yoksa başvuruyu kontrol et
            $stmtApp = $pdo->prepare("SELECT id FROM company_applications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
            $stmtApp->execute([$_SESSION['user_id']]);
            $app = $stmtApp->fetch(PDO::FETCH_ASSOC);
            if ($app) {
                $activeCompanyId = $app['id'];
                $activeCompanyType = 'application';
            }
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, company_id, company_type, package_id, amount, currency, payment_method, status, payment_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $payment_details = json_encode([
        'receipt_path' => $receipt_path,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    $stmt->execute([
        $_SESSION['user_id'],
        $activeCompanyId,
        $activeCompanyType,
        $package_id,
        $package['price'],
        $package['price_currency'],
        $payment_method,
        'pending',
        $payment_details
    ]);

    $transaction_id = $pdo->lastInsertId();

    // Satın alınan paket kaydını oluştur
    $stmt = $pdo->prepare("INSERT INTO purchased_packages (user_id, package_id, transaction_id, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        $package_id,
        $transaction_id,
        'pending_payment'
    ]);
    
    $purchased_package_id = $pdo->lastInsertId();

    // İlk log kaydını oluştur
    $stmt = $pdo->prepare("INSERT INTO package_process_logs (purchased_package_id, action_type, action_details, new_status) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $purchased_package_id,
        'status_change',
        'Paket satın alındı, ödeme bekleniyor',
        'pending_payment'
    ]);

    $pdo->commit();

    // Sipariş numarasını oluştur
    $order_number = 'TRN' . date('Y') . str_pad($transaction_id, 6, '0', STR_PAD_LEFT);

    echo json_encode([
        'success' => true, 
        'message' => 'Ödeme işlemi başarıyla kaydedildi',
        'transaction_id' => $transaction_id,
        'purchased_package_id' => $purchased_package_id,
        'order_number' => $order_number
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'İşlem sırasında hata oluştu: ' . $e->getMessage()]);
}