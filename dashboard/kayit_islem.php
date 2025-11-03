<?php
// Oturum başlat
session_start();

// Veritabanı bağlantısı
require_once '../includes/db_connect.php';


// Form verilerini kontrol et
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Form verilerini al
    $ad = isset($_POST['ad']) ? trim($_POST['ad']) : '';
    $soyad = isset($_POST['soyad']) ? trim($_POST['soyad']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $telefon = isset($_POST['telefon']) ? trim($_POST['telefon']) : '';
    $sifre = isset($_POST['sifre']) ? trim($_POST['sifre']) : '';
    $sifre_tekrar = isset($_POST['sifre_tekrar']) ? trim($_POST['sifre_tekrar']) : '';
    $kosul_kabul = isset($_POST['kosul_kabul']) ? 1 : 0;




    
    // Temel doğrulama kontrollerini yap
    $hatalar = [];
    if (empty($ad)) {
        $hatalar[] = "Ad alanı zorunludur.";
    }
    
    if (empty($soyad)) {
        $hatalar[] = "Soyad alanı zorunludur.";
    }
    
    if (empty($email)) {
        $hatalar[] = "E-posta alanı zorunludur.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = "Geçerli bir e-posta adresi girin.";
    }
    
    if (empty($telefon)) {
        $hatalar[] = "Telefon alanı zorunludur.";
    } elseif (!preg_match('/^[0-9]{10,11}$/', preg_replace('/\D/', '', $telefon))) {
        $hatalar[] = "Geçerli bir telefon numarası girin.";
    }
    
    if (empty($sifre)) {
        $hatalar[] = "Şifre alanı zorunludur.";
    } elseif (strlen($sifre) < 6) {
        $hatalar[] = "Şifre en az 6 karakter uzunluğunda olmalıdır.";
    }
    
    if ($sifre !== $sifre_tekrar) {
        $hatalar[] = "Şifreler eşleşmiyor.";
    }
    
    if (!$kosul_kabul) {
        $hatalar[] = "Kullanım koşullarını kabul etmelisiniz.";
    }
    
    // E-posta adresinin veritabanında mevcut olup olmadığını kontrol et
    $stmt = $conn->prepare("SELECT COUNT(*) FROM kullanicilar WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_row();
    
    if ($row[0] > 0) {
        $hatalar[] = "Bu e-posta adresi zaten kullanılmaktadır.";
    }
    
    // Hata yoksa kayıt işlemine devam et
    if (empty($hatalar)) {
        // Telefonu standart formata getir (sadece rakamları al)
        $telefon_format = preg_replace('/\D/', '', $telefon);
        
        // Şifreyi hashle
        $hashed_password = password_hash($sifre, PASSWORD_DEFAULT);
        
        // Kayıt tarihini al
        $kayit_tarihi = date('Y-m-d H:i:s');
        
        // Aktivasyon kodu oluştur
        $aktivasyon_kodu = md5(uniqid(rand(), true));
        
        // Kullanıcıyı veritabanına ekle
        $stmt = $conn->prepare("INSERT INTO kullanicilar (ad, soyad, email, telefon, sifre, kayit_tarihi, son_giris_tarihi, aktivasyon_kodu, aktif, kosul_kabul) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, 0, ?)");
        $stmt->bind_param("sssssssi", $ad, $soyad, $email, $telefon_format, $hashed_password, $kayit_tarihi, $aktivasyon_kodu, $kosul_kabul);
        
        if ($stmt->execute()) {
            // Kullanıcı başarıyla kaydedildi, oturum bilgilerini ayarla
            $_SESSION['kayit_basarili'] = true;
            $_SESSION['email'] = $email;
            
            // Aktivasyon e-postası gönder (bu kısım e-posta gönderme fonksiyonu içerecek)
            // aktivasyon_email_gonder($email, $ad, $aktivasyon_kodu);
            
            // Başarılı kayıt sayfasına yönlendir
            header("Location: login.php?islem=basarili");
            exit();
        } else {
            $hatalar[] = "Kayıt işlemi sırasında bir hata oluştu: " . $stmt->error;
        }
    }
    
    // Hata varsa, hataları session'a kaydet ve kayıt sayfasına geri dön
    if (!empty($hatalar)) {
        $_SESSION['hatalar'] = $hatalar;
        $_SESSION['form_data'] = [
            'ad' => $ad,
            'soyad' => $soyad,
            'email' => $email,
            'telefon' => $telefon
        ];
        header("Location: register.php?islem=basarisiz");
        exit();
    }
} else {
    // POST isteği değilse kayıt sayfasına yönlendir
    header("Location: kayit.php");
    exit();
}
?>