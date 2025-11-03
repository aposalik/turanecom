<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

$pageTitle = "Kullanıcı Düzenle";

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_users_management.php");
    exit();
}

$userId = $_GET['id'];

// Kullanıcı bilgilerini getir
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Kullanıcı bulunamadı
    header("Location: admin_users_management.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Mevcut kullanıcının kendi rolünü değiştirmesini engelle
$selfEdit = ($userId == $_SESSION['user_id']);

// Form işleme
$formErrors = [];
$formSuccess = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    // Form verilerini alma
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $role = trim($_POST['role'] ?? 'admin');
    $status = trim($_POST['status'] ?? 'active');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    
    // Temel doğrulama
    if (empty($username)) {
        $formErrors[] = "Kullanıcı adı gereklidir.";
    }
    
    if (empty($email)) {
        $formErrors[] = "E-posta adresi gereklidir.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formErrors[] = "Geçerli bir e-posta adresi giriniz.";
    }
    
    if (empty($firstName)) {
        $formErrors[] = "Ad gereklidir.";
    }
    
    if (empty($lastName)) {
        $formErrors[] = "Soyad gereklidir.";
    }
    
    // E-posta ve kullanıcı adı benzersizlik kontrolü (kendi ID'si hariç)
    $checkQuery = "SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ssi", $email, $username, $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $formErrors[] = "Bu e-posta adresi veya kullanıcı adı başka bir kullanıcı tarafından kullanılmaktadır.";
    }
    $checkStmt->close();
    
    // Şifre kontrolü (sadece değiştirilecekse)
    if (!empty($password)) {
        if (strlen($password) < 8) {
            $formErrors[] = "Şifre en az 8 karakter olmalıdır.";
        }
        
        if ($password !== $confirmPassword) {
            $formErrors[] = "Şifreler eşleşmiyor.";
        }
    }
    
    // Eğer hata yoksa, kullanıcıyı güncelle
    if (empty($formErrors)) {
        // Güncelleme sorgusu oluştur
        $updateFields = [
            "username = ?",
            "email = ?",
            "first_name = ?",
            "last_name = ?",
            "role = ?",
            "status = ?",
            "updated_at = CURRENT_TIMESTAMP"
        ];
        
        $params = [$username, $email, $firstName, $lastName, $role, $status, $userId];
        $types = "ssssssi";
        
        // Şifre değiştirilecek mi?
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateFields[] = "password = ?";
            array_splice($params, -1, 0, [$hashedPassword]);
            $types = "sssssssi";
        }
        
        $updateQuery = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param($types, ...$params);
        
        if ($updateStmt->execute()) {
            $formSuccess = "Kullanıcı bilgileri başarıyla güncellendi.";
            
            // Güncel kullanıcı bilgilerini tekrar getir
            $stmt = $conn->prepare($userQuery);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            $formErrors[] = "Kullanıcı güncellenirken bir hata oluştu: " . $conn->error;
        }
        $updateStmt->close();
    }
}