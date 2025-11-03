<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı zaten giriş yapmışsa, yönetici paneline yönlendir
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header("Location: index.php");
    exit;
}

// Giriş hatası mesajı
$error = '';

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Formdaki değerleri al
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // E-posta ve şifre boş değilse kontrol yap
    if (!empty($email) && !empty($password)) {
        // Kullanıcıyı veritabanında ara
        $query = "SELECT id, first_name, last_name, email, password, role, status
                  FROM users 
                  WHERE LOWER(email) = LOWER(?) 
                  AND role IN ('admin','dealer','super_admin')
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Kullanıcı aktif mi kontrol et
            if ($user['status'] !== 'active') {
                $error = 'Hesabınız aktif değil. Lütfen yönetici ile iletişime geçin.';
            } else {
                // Şifre doğrulama
                if (password_verify($password, $user['password'])) {
                    // Oturum bilgilerini ayarla
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    
                    // Beni hatırla işlemi
                    if ($remember_me) {
                        // Rastgele bir seçici ve token oluştur
                        $selector = bin2hex(random_bytes(8));
                        $token = random_bytes(32);
                        
                        // 30 günlük geçerlilik süresi
                        $expires = date('Y-m-d H:i:s', time() + 86400 * 30);
                        
                        // Veritabanına token bilgilerini kaydet
                        $hashed_token = password_hash($token, PASSWORD_DEFAULT);
                        $query = "INSERT INTO user_tokens (user_id, selector, token, expires) VALUES (?, ?, ?, ?)";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param('isss', $user['id'], $selector, $hashed_token, $expires);
                        $stmt->execute();
                        
                        // Çerezlere token bilgilerini kaydet
                        setcookie(
                            'remember',
                            $selector . ':' . bin2hex($token),
                            time() + 86400 * 30, // 30 gün
                            '/',
                            '',
                            false, // Sadece HTTPs için true yapın
                            true // HTTP only
                        );
                    }
                    
                    // Son giriş zamanını güncelle
                    $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bind_param('i', $user['id']);
                    $update_stmt->execute();
                    
                    // Yönetici paneline yönlendir
                    header("Location: index.php");
                    exit;
                } else {
                    $error = 'Geçersiz e-posta veya şifre.';
                }
            }
        } else {
            $error = 'Geçersiz e-posta veya şifre.';
        }
    } else {
        $error = 'Lütfen e-posta ve şifrenizi giriniz.';
    }
}

// "Beni hatırla" çerezi kontrol edilir
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember'])) {
    list($selector, $token) = explode(':', $_COOKIE['remember']);
    
    $query = "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.status, t.token, t.expires 
              FROM user_tokens t 
              JOIN users u ON t.user_id = u.id 
              WHERE t.selector = ?
              AND u.role IN ('admin','dealer','super_admin')
              AND t.expires > NOW()";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $selector);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        if (password_verify(hex2bin($token), $row['token']) && $row['status'] === 'active') {
            // Yeni oturum başlat
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['first_name'] = $row['first_name'];
            $_SESSION['last_name'] = $row['last_name'];
            $_SESSION['email'] = $row['email'];
            
            // Son giriş zamanını güncelle
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param('i', $row['id']);
            $update_stmt->execute();
            
            // Yönetici paneline yönlendir
            header("Location: index.php");
            exit;
        }
    }
    
    // Token geçersizse çerezi temizle
    setcookie('remember', '', time() - 3600, '/');
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici Girişi - Amerika'da Şirket</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Tailwind Eklentileri ve Özelleştirmeler -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        bgray: {
                            50: '#F9FAFB',
                            100: '#F3F4F6',
                            200: '#E5E7EB',
                            300: '#D1D5DB',
                            400: '#9CA3AF',
                            500: '#6B7280',
                            600: '#4B5563',
                            700: '#374151',
                            800: '#1F2937',
                            900: '#111827',
                        },
                        success: {
                            50: '#ECFDF5',
                            100: '#D1FAE5',
                            200: '#A7F3D0',
                            300: '#6EE7B7',
                            400: '#34D399',
                            500: '#10B981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065F46',
                            900: '#064E3B',
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Özel stiller */
        body {
            background-color: #F9FAFB;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
    </style>
</head>
<body>
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto bg-white login-card">
            <div class="text-center py-6 border-b border-gray-200">
                <h1 class="text-2xl font-bold text-gray-800">Amerika<span class="text-success-500">Şirket</span></h1>
                <p class="text-sm text-gray-600 mt-1">Yönetici Paneli Girişi</p>
            </div>
            
            <div class="p-6">
                <?php if (!empty($error)): ?>
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-800">
                    <div class="flex items-start">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <p><?php echo $error; ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <form action="login.php" method="post">
                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">E-posta Adresi</label>
                        <input type="email" id="email" name="email" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-success-500 focus:border-transparent" placeholder="ornek@site.com" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Şifre</label>
                        <input type="password" id="password" name="password" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-success-500 focus:border-transparent" placeholder="********" required>
                    </div>
                    
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <input type="checkbox" id="remember_me" name="remember_me" class="h-4 w-4 text-success-500 focus:ring-success-500 border-gray-300 rounded">
                            <label for="remember_me" class="ml-2 block text-sm text-gray-700">Beni hatırla</label>
                        </div>
                        
                        <a href="forgot_password.php" class="text-sm font-medium text-success-600 hover:text-success-500">Şifremi unuttum</a>
                    </div>
                    
                    <div>
                        <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-success-600 hover:bg-success-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 transition-colors">
                            Giriş Yap
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="bg-gray-50 px-6 py-4 text-center text-sm text-gray-600 rounded-b-lg">
                <p>© <?php echo date('Y'); ?> Amerika'da Şirket. Tüm hakları saklıdır.</p>
            </div>
        </div>
    </div>
</body>
</html>