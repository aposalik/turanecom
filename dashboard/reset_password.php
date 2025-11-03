<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // AJAX isteğinin türünü kontrol et
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // E-posta gönderme işlemi
    if ($action == 'send_reset_email') {
        $email = trim($_POST['email']);
        $response = ['success' => false, 'message' => ''];
        
        if (empty($email)) {
            $response['message'] = 'E-posta adresi boş olamaz';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Geçerli bir e-posta adresi giriniz';
        } else {
            // Kullanıcıyı veritabanında ara
            $query = "SELECT id, email, first_name FROM users WHERE email = ? LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Reset token oluştur
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600); // 1 saat geçerli
                
                // Tokeni veritabanına kaydet
                $update_query = "UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssi", $token, $expires, $user['id']);
                
                if ($update_stmt->execute()) {
                    // E-posta gönderme işlemi (gerçek projede PHPMailer kullanılabilir)
                    $reset_link = "https://yourwebsite.com/reset_password.php?token=" . $token;
                    
                    // E-posta gönderimi burada gerçekleştirilecek
                    // ...
                    
                    // Test amaçlı doğrulama kodu veya bağlantı
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['verification_code'] = '12345'; // Gerçek bir projede rastgele oluşturulur
                    
                    $response['success'] = true;
                    $response['message'] = 'Şifre sıfırlama talimatları e-posta adresinize gönderildi';
                } else {
                    $response['message'] = 'Bir hata oluştu, lütfen daha sonra tekrar deneyin';
                }
            } else {
                // Güvenlik için kullanıcı bulunamasa bile başarılı mesajı ver
                $response['success'] = true;
                $response['message'] = 'Şifre sıfırlama talimatları e-posta adresinize gönderildi (eğer kayıtlıysa)';
            }
        }
        
        // JSON yanıtı döndür
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    // Doğrulama kodu kontrolü
    else if ($action == 'verify_code') {
        $code = $_POST['verification_code'] ?? '';
        $response = ['success' => false, 'message' => ''];
        
        // Session'da kayıtlı kod ile karşılaştır
        if (!isset($_SESSION['verification_code'])) {
            $response['message'] = 'Oturum süresi dolmuş, lütfen tekrar deneyin';
        } 
        elseif (empty($code)) {
            $response['message'] = 'Doğrulama kodu boş olamaz';
        }
        // Tüm kodları birleştir
        else {
            $entered_code = '';
            for ($i = 0; $i < 5; $i++) {
                $entered_code .= $_POST['digit_' . $i] ?? '';
            }
            
            if ($entered_code != $_SESSION['verification_code']) {
                $response['message'] = 'Doğrulama kodu hatalı';
            } else {
                $response['success'] = true;
                $response['message'] = 'Doğrulama başarılı';
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    // Yeni şifre belirleme
    else if ($action == 'reset_password') {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $response = ['success' => false, 'message' => ''];
        
        if (empty($password)) {
            $response['message'] = 'Şifre boş olamaz';
        } 
        elseif (strlen($password) < 6) {
            $response['message'] = 'Şifre en az 6 karakter olmalıdır';
        }
        elseif ($password != $confirm_password) {
            $response['message'] = 'Şifreler eşleşmiyor';
        }
        elseif (!isset($_SESSION['reset_email'])) {
            $response['message'] = 'Oturum süresi dolmuş, lütfen tekrar deneyin';
        }
        else {
            $email = $_SESSION['reset_email'];
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Şifreyi güncelle
            $update_query = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE email = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ss", $password_hash, $email);
            
            if ($update_stmt->execute()) {
                // Oturum verilerini temizle
                unset($_SESSION['reset_email']);
                unset($_SESSION['verification_code']);
                
                $response['success'] = true;
                $response['message'] = 'Şifreniz başarıyla değiştirildi';
            } else {
                $response['message'] = 'Şifre değiştirme sırasında bir hata oluştu';
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}