<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



// POST verilerini kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gerekli alanları kontrol et
    if (empty($_POST['registration_id']) || empty($_POST['street']) || empty($_POST['city']) || empty($_POST['state']) || empty($_POST['zip_code']) || empty($_POST['country']) || empty($_POST['address_type'])) {
        $_SESSION['error'] = "Lütfen tüm zorunlu alanları doldurun.";
        header("Location: admin_customer_detail.php?id=" . $_POST['user_id']);
        exit();
    }
    
    // Form verilerini al
    $registrationId = (int)$_POST['registration_id'];
    $street = $_POST['street'];
    $street2 = $_POST['street2'] ?? null;
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zipCode = $_POST['zip_code'];
    $country = $_POST['country'];
    $addressType = $_POST['address_type'];
    $status = $_POST['status'] ?? 'active';
    $price = !empty($_POST['price']) ? (float)$_POST['price'] : 0.00;
    $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $isPrimary = isset($_POST['is_primary']) && $_POST['is_primary'] == 1 ? 1 : 0;
    $userId = (int)$_POST['user_id'];
    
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
    
    // Eğer birincil adres işaretlendiyse, diğer birincil adresleri false yap
    if ($isPrimary) {
        $updatePrimaryQuery = "UPDATE company_addresses SET is_primary = 0 WHERE registration_id = ? AND address_type = ?";
        $updatePrimaryStmt = $conn->prepare($updatePrimaryQuery);
        $updatePrimaryStmt->bind_param("is", $registrationId, $addressType);
        $updatePrimaryStmt->execute();
    }
    
    // Adres ekle
    $insertQuery = "INSERT INTO company_addresses (registration_id, street, street2, city, state, zip_code, country, status, address_type, is_primary, price, expiry_date) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param("issssssssisd", $registrationId, $street, $street2, $city, $state, $zipCode, $country, $status, $addressType, $isPrimary, $price, $expiryDate);
    
    if ($insertStmt->execute()) {
        $_SESSION['success'] = "Adres başarıyla eklendi.";
    } else {
        $_SESSION['error'] = "Adres eklenirken bir hata oluştu: " . $conn->error;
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