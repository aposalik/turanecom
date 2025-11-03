<?php
// Oturum başlat
session_start();

// Veritabanı bağlantısı
require_once '../includes/db_connect.php';

// Form verilerini kontrol et
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Form verilerini al
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $sifre = isset($_POST['sifre']) ? trim($_POST['sifre']) : '';
    $remember = isset($_POST['remember']) ? true : false;
    
    // Temel doğrulama kontrollerini yap
    $hatalar = [];
    
    if (empty($email)) {
        $hatalar[] = "E-posta alanı zorunludur.";
    }
    
    if (empty($sifre)) {
        $hatalar[] = "Şifre alanı zorunludur.";
    }
    
    // Hata yoksa giriş işlemine devam et
    if (empty($hatalar)) {
        // Kullanıcıyı veritabanında ara
        $stmt = $conn->prepare("SELECT * FROM kullanicilar WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $kullanici = $result->fetch_assoc();
            
            // Şifre doğrulaması
            if (password_verify($sifre, $kullanici['sifre'])) {
                // Hesap aktif mi kontrol et
                if ($kullanici['aktif'] == 1 || $kullanici['aktif'] == 0) {
                    // Kullanıcı bilgilerini session'a kaydet
                    $_SESSION['user_id'] = $kullanici['id'];
                    $_SESSION['kullanici_email'] = $kullanici['email'];
                    $_SESSION['kullanici_ad'] = $kullanici['ad'];
                    $_SESSION['kullanici_soyad'] = $kullanici['soyad'];
                    $_SESSION['giris_yapildi'] = true;
                    
                    // Beni hatırla seçeneği işaretlendiyse cookie oluştur
                    if ($remember) {
                        // Güvenli bir hatırlama token'ı oluştur
                        $selector = bin2hex(random_bytes(8));
                        $validator = bin2hex(random_bytes(32));
                        
                        // Cookie'yi 30 gün için ayarla
                        setcookie(
                            'remember_me',
                            $selector . ':' . bin2hex($validator),
                            time() + 60 * 60 * 24 * 30,
                            '/',
                            '',
                            false, // secure flag
                            true  // httponly flag
                        );
                        
                        // Token'ı veritabanına kaydet
                        $hashed_validator = password_hash($validator, PASSWORD_DEFAULT);
                        $expiry = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
                        
                        // Eski token'ları sil
                        $delete_stmt = $conn->prepare("DELETE FROM kullanici_tokens WHERE kullanici_id = ?");
                        $delete_stmt->bind_param("i", $kullanici['id']);
                        $delete_stmt->execute();
                        
                        // Yeni token'ı ekle
                        $token_stmt = $conn->prepare("INSERT INTO kullanici_tokens (kullanici_id, selector, hashed_validator, expires) VALUES (?, ?, ?, ?)");
                        $token_stmt->bind_param("isss", $kullanici['id'], $selector, $hashed_validator, $expiry);
                        $token_stmt->execute();
                    }
                    
                    // Son giriş tarihini güncelle
                    $son_giris = date('Y-m-d H:i:s');
                    $update_stmt = $conn->prepare("UPDATE kullanicilar SET son_giris_tarihi = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $son_giris, $kullanici['id']);
                    $update_stmt->execute();
                    
                    // Kullanıcıyı ana sayfaya yönlendir
                    header("Location: index.php");
                    exit();
                } else {
                    $hatalar[] = "Hesabınız henüz aktifleştirilmemiş. Lütfen e-posta kutunuzu kontrol edin veya yönetici ile iletişime geçin.";
                }
            } else {
                $hatalar[] = "Geçersiz e-posta veya şifre.";
            }
        } else {
            $hatalar[] = "Geçersiz e-posta veya şifre.";
        }
    }
    
    // Hata varsa, hataları session'a kaydet ve giriş sayfasına geri dön
    if (!empty($hatalar)) {
        $_SESSION['hatalar'] = $hatalar;
        $_SESSION['form_data'] = [
            'email' => $email
        ];
        header("Location: giris.php");
        exit();
    }
} else {
    // POST isteği değilse giriş sayfasına yönlendir
    header("Location: giris.php");
    exit();
}
?>