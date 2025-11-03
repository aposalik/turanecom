<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// JSON yanıtı için header
header('Content-Type: application/json');

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit();
}

// Şirket ID kontrolü
if (!isset($_SESSION['selected_company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Geçerli bir şirket seçilmedi.']);
    exit();
}

// POST verilerini al
$packageId = isset($_POST['package_id']) ? intval($_POST['package_id']) : 0;
$addressType = isset($_POST['address_type']) ? filter_input(INPUT_POST, 'address_type', FILTER_SANITIZE_STRING) : '';
$price = isset($_POST['price']) ? floatval($_POST['price']) : 0;

// Validasyon
if (!$packageId || !$addressType || $price <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz paket bilgisi.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$companyId = $_SESSION['selected_company_id'];

// Paket bilgilerini belirle
$packageInfo = [
    1 => ['name' => 'Sanal Ofis - Temel', 'type' => 'virtual', 'duration' => 12, 'street' => '123 Business Ave', 'city' => 'Wilmington', 'state' => 'DE', 'zip' => '19801', 'country' => 'USA'],
    2 => ['name' => 'Sanal Ofis - Premium', 'type' => 'virtual', 'duration' => 12, 'street' => '456 Corporate Blvd', 'city' => 'Cheyenne', 'state' => 'WY', 'zip' => '82001', 'country' => 'USA'],
    3 => ['name' => 'Kayıtlı Temsilci Hizmeti', 'type' => 'registered_agent', 'duration' => 12, 'street' => '789 Legal Street', 'city' => 'Carson City', 'state' => 'NV', 'zip' => '89701', 'country' => 'USA']
];

// Seçilen paket bilgisini al
if (!isset($packageInfo[$packageId])) {
    echo json_encode(['success' => false, 'message' => 'Paket bulunamadı.']);
    exit();
}

$selectedPackage = $packageInfo[$packageId];

try {
    // Transaction başlat
    $conn->begin_transaction();
    
    // Bitiş tarihini hesapla (1 yıl)
    $expiryDate = date('Y-m-d', strtotime('+' . $selectedPackage['duration'] . ' months'));
    
    // Adres kaydını oluştur
    $addressSql = "INSERT INTO company_addresses (registration_id, street, city, state, zip_code, country, status, address_type, is_primary, price, expiry_date, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, ?, ?, 'active', ?, 1, ?, ?, NOW(), NOW())";
    
    $addressStmt = $conn->prepare($addressSql);
    $addressStmt->bind_param(
        "issssssd", 
        $companyId, 
        $selectedPackage['street'], 
        $selectedPackage['city'], 
        $selectedPackage['state'], 
        $selectedPackage['zip'], 
        $selectedPackage['country'], 
        $addressType,
        $price,
        $expiryDate
    );
    $addressStmt->execute();
    
    // Ödeme kaydını oluştur
    $paymentSql = "INSERT INTO company_payments (registration_id, payment_method, amount, currency, status, notes, created_at, updated_at) 
                  VALUES (?, 'bank_transfer', ?, 'USD', 'pending', ?, NOW(), NOW())";
    
    $notes = $selectedPackage['name'] . ' adres hizmeti satın alımı';
    $totalAmount = $price * 1.18; // KDV dahil
    
    $paymentStmt = $conn->prepare($paymentSql);
    $paymentStmt->bind_param("ids", $companyId, $totalAmount, $notes);
    $paymentStmt->execute();
    
    // İşlemi onayla
    $conn->commit();
    
    // Başarılı yanıt döndür
    echo json_encode([
        'success' => true, 
        'message' => 'Adres hizmeti başarıyla satın alındı. Ödeme bilgileri e-posta adresinize gönderilmiştir.'
    ]);
    
} catch (Exception $e) {
    // Hata durumunda rollback yap
    $conn->rollback();
    
    echo json_encode([
        'success' => false, 
        'message' => 'Bir hata oluştu: ' . $e->getMessage()
    ]);
}
?>