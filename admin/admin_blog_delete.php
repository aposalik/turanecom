<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'dealer')) {
    header("Location: login.php");
    exit();
}

// ID parametresi kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Geçersiz istek. Lütfen tekrar deneyin.";
    header("Location: admin_blog.php");
    exit();
}

$blogId = (int)$_GET['id'];

// Silmeden önce blog yazısının varlığını kontrol et
$checkQuery = "SELECT id, title, image_url FROM blog_posts WHERE id = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param("i", $blogId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $_SESSION['error'] = "Silinecek blog yazısı bulunamadı.";
    header("Location: admin_blog.php");
    exit();
}

$blogPost = $checkResult->fetch_assoc();

// Önce blog_post_tags tablosundaki ilişkileri sil
$deleteTagsQuery = "DELETE FROM blog_post_tags WHERE post_id = ?";
$deleteTagsStmt = $conn->prepare($deleteTagsQuery);
$deleteTagsStmt->bind_param("i", $blogId);
$deleteTagsStmt->execute();

// Blog yazısını sil
$deleteQuery = "DELETE FROM blog_posts WHERE id = ?";
$deleteStmt = $conn->prepare($deleteQuery);
$deleteStmt->bind_param("i", $blogId);

if ($deleteStmt->execute()) {
    // Resim dosyasını sunucudan sil (opsiyonel)
    if (!empty($blogPost['image_url'])) {
        $imagePath = "../uploads/blog/" . $blogPost['image_url'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
        
        // Thumbnail varsa onu da sil
        $thumbnailPath = "../uploads/blog/thumbnails/" . $blogPost['image_url'];
        if (file_exists($thumbnailPath)) {
            unlink($thumbnailPath);
        }
    }
    
    // Log kaydı oluştur (opsiyonel)
    $adminId = $_SESSION['user_id'];
    $logMessage = "Blog yazısı silindi: \"" . $blogPost['title'] . "\" (ID: " . $blogPost['id'] . ")";
    
    // Log kaydetme kodunu buraya ekleyebilirsiniz
    
    $_SESSION['success'] = "\"" . htmlspecialchars($blogPost['title']) . "\" başlıklı blog yazısı başarıyla silindi.";
} else {
    $_SESSION['error'] = "Blog yazısı silinirken bir hata oluştu: " . $conn->error;
}

// Blog yönetimi sayfasına yönlendir
header("Location: admin_blog.php");
exit();
?>