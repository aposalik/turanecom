<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'dealer')) {
    header("Location: login.php");
    exit();
}

// ID ve durum parametrelerini kontrol et
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['status'])) {
    $_SESSION['error'] = "Geçersiz istek. Lütfen tekrar deneyin.";
    header("Location: admin_customers.php");
    exit();
}

$customerId = (int)$_GET['id'];
$newStatus = $_GET['status'];

// Geçerli durum değerlerini kontrol et
$validStatuses = ['active', 'inactive', 'suspended'];
if (!in_array($newStatus, $validStatuses)) {
    $_SESSION['error'] = "Geçersiz durum değeri.";
    header("Location: admin_customer_detail.php?id=" . $customerId);
    exit();
}

// Kullanıcının varlığını kontrol et
$checkQuery = "SELECT id, first_name, last_name, status FROM users WHERE id = ? AND role = 'customer'";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param("i", $customerId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $_SESSION['error'] = "Müşteri bulunamadı.";
    header("Location: admin_customers.php");
    exit();
}

$customer = $checkResult->fetch_assoc();

// Eğer kullanıcı zaten aynı durumdaysa değişiklik yapma
if ($customer['status'] === $newStatus) {
    $_SESSION['error'] = "Müşteri zaten " . ($newStatus === 'active' ? 'aktif' : ($newStatus === 'inactive' ? 'pasif' : 'askıya alınmış')) . " durumda.";
    header("Location: admin_customer_detail.php?id=" . $customerId);
    exit();
}

// Durumu güncelle
$updateQuery = "UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?";
$updateStmt = $conn->prepare($updateQuery);
$updateStmt->bind_param("si", $newStatus, $customerId);

if ($updateStmt->execute()) {
    // Durum değişiklik log kaydı (opsiyonel)
    $adminId = $_SESSION['user_id'];
    $logQuery = "INSERT INTO admin_logs (admin_id, action_type, target_table, target_id, action_details, created_at) 
                VALUES (?, 'status_update', 'users', ?, ?, NOW())";
    
    $action = "Müşteri durumu '" . $customer['status'] . "' -> '" . $newStatus . "' olarak değiştirildi.";
    
    if ($conn->prepare($logQuery)) {
        $logStmt = $conn->prepare($logQuery);
        $logStmt->bind_param("iis", $adminId, $customerId, $action);
        $logStmt->execute();
    }
    
    // Başarı mesajı ve yönlendirme
    $_SESSION['success'] = htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) . 
                          " adlı müşterinin durumu " . 
                          ($newStatus === 'active' ? 'aktif' : ($newStatus === 'inactive' ? 'pasif' : 'askıya alınmış')) . 
                          " olarak güncellendi.";
} else {
    $_SESSION['error'] = "Durum güncellenirken bir hata oluştu: " . $conn->error;
}

// Müşteri detay sayfasına yönlendir
header("Location: admin_customer_detail.php?id=" . $customerId);
exit();
?>