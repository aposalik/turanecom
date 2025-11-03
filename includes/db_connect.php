<?php
// Veritabanı bağlantı bilgileri
$db_host = 'localhost';
$db_user = 'root';      // Veritabanı kullanıcı adınızı buraya yazın
$db_pass = '';          // Veritabanı şifrenizi buraya yazın
$db_name = 'turanecom';  // Veritabanı adınızı buraya yazın

// Veritabanına bağlanma
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Bağlantıyı kontrol etme
if ($conn->connect_error) {
    die("Veritabanı bağlantı hatası: " . $conn->connect_error);
}

// Türkçe karakter desteği için karakter seti ayarı
$conn->set_charset("utf8mb4");
?>