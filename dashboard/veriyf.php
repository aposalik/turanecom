<?php
// Veritabanı bağlantısı
require_once 'config/db.php';
session_start();

$message = '';
$messageType = '';

// Token kontrolü
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    // Tokeni veritabanında ara
    $query = "SELECT id, email FROM users WHERE verification_token = ? AND is_verified = 0 LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        // Kullanıcı bulundu, hesabı doğrula
        $row = $result->fetch_assoc();
        $user_id = $row['id'];
        
        // Kullanıcı hesabını aktif et
        $update_query = "UPDATE users SET is_verified = 1, status = 'active', verification_token = NULL WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("i", $user_id);
        
        if ($update_stmt->execute()) {
            $message = "Hesabınız başarıyla doğrulandı! Şimdi giriş yapabilirsiniz.";
            $messageType = "success";
        } else {
            $message = "Hesap doğrulama sırasında bir hata oluştu. Lütfen daha sonra tekrar deneyin.";
            $messageType = "error";
        }
    } else {
        $message = "Geçersiz veya kullanılmış doğrulama bağlantısı.";
        $messageType = "error";
    }
} else {
    $message = "Geçersiz doğrulama bağlantısı.";
    $messageType = "error";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Hesap Doğrulama - TuranEcom</title>
    <link rel="stylesheet" href="./assets/css/slick.css" />
    <link rel="stylesheet" href="./assets/css/aos.css" />
    <link rel="stylesheet" href="./assets/css/output.css" />
    <link rel="stylesheet" href="./assets/css/style.css" />
</head>
<body>
    <section class="bg-white dark:bg-darkblack-500 min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-white dark:bg-darkblack-600 rounded-lg shadow-lg p-8">
            <div class="text-center mb-6">
                <a href="index.html" class="inline-block mb-6">
                    <img src="assets/images/logo/logo-color.svg" class="block dark:hidden" alt="Logo" />
                    <img src="assets/images/logo/logo-white.svg" class="hidden dark:block" alt="Logo" />
                </a>
                
                <?php if ($messageType === 'success'): ?>
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6">
                    <div class="flex">
                        <svg class="w-5 h-5 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                </div>
                <?php else: ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-6">
                    <div class="flex">
                        <svg class="w-5 h-5 mr-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <a href="login.php" class="py-3.5 flex items-center justify-center text-white font-bold bg-success-300 hover:bg-success-400 transition-all rounded-lg w-full">
                    Giriş Sayfasına Git
                </a>
            </div>
        </div>
    </section>
</body>
</html>