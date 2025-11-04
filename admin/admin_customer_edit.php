<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



$customerId = (int)$_GET['id'];

// Müşteri bilgilerini getir
$query = "SELECT * FROM users WHERE id = ? AND role = 'customer'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_customers.php");
    exit();
}

$customer = $result->fetch_assoc();

// Form gönderildi mi kontrol et
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form verilerini al
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $zip_code = trim($_POST['zip_code']);
    $country = trim($_POST['country']);
    $status = $_POST['status'];
    
    // E-posta kontrolü
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Geçerli bir e-posta adresi giriniz.";
    } else {
        // E-posta başka bir kullanıcıda var mı kontrol et
        $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $email_check_stmt = $conn->prepare($email_check_query);
        $email_check_stmt->bind_param("si", $email, $customerId);
        $email_check_stmt->execute();
        $email_check_result = $email_check_stmt->get_result();
        
        if ($email_check_result->num_rows > 0) {
            $error = "Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.";
        } else {
            // Kullanıcı adı kontrolü (boş değilse)
            if (!empty($username)) {
                $username_check_query = "SELECT id FROM users WHERE username = ? AND id != ?";
                $username_check_stmt = $conn->prepare($username_check_query);
                $username_check_stmt->bind_param("si", $username, $customerId);
                $username_check_stmt->execute();
                $username_check_result = $username_check_stmt->get_result();
                
                if ($username_check_result->num_rows > 0) {
                    $error = "Bu kullanıcı adı başka bir kullanıcı tarafından kullanılıyor.";
                }
            }
            
            if (empty($error)) {
                // Güncelleme sorgusu
                $update_query = "UPDATE users SET 
                               first_name = ?, 
                               last_name = ?, 
                               email = ?, 
                               phone = ?, 
                               username = ?, 
                               address = ?, 
                               city = ?, 
                               state = ?, 
                               zip_code = ?, 
                               country = ?, 
                               status = ?, 
                               updated_at = NOW() 
                               WHERE id = ?";
                               
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param(
                    "sssssssssssi",
                    $first_name,
                    $last_name,
                    $email,
                    $phone,
                    $username,
                    $address,
                    $city,
                    $state,
                    $zip_code,
                    $country,
                    $status,
                    $customerId
                );
                
                if ($update_stmt->execute()) {
                    // Şifre değiştirilecek mi?
                    if (!empty($_POST['password'])) {
                        $password = $_POST['password'];
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        $password_query = "UPDATE users SET password = ? WHERE id = ?";
                        $password_stmt = $conn->prepare($password_query);
                        $password_stmt->bind_param("si", $hashed_password, $customerId);
                        $password_stmt->execute();
                    }
                    
                    $success = "Müşteri bilgileri başarıyla güncellendi.";
                    
                    // Güncel müşteri bilgilerini al
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $customer = $result->fetch_assoc();
                } else {
                    $error = "Bilgiler güncellenirken bir hata oluştu.";
                }
            }
        }
    }
}

$pageTitle = "Müşteri Düzenle: " . $customer['first_name'] . " " . $customer['last_name'];
include "header.php";
?>

<div class="p-6">
    <!-- Üst Başlık ve Geri Butonu -->
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center">
            <a href="admin_customer_detail.php?id=<?php echo $customerId; ?>" class="mr-4 inline-flex items-center justify-center rounded-lg bg-gray-100 p-2.5 hover:bg-gray-200 transition-colors">
                <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h2 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h2>
                <p class="text-sm text-gray-500 mt-1">Müşteri #<?php echo $customer['id']; ?> • Bilgileri Düzenle</p>
            </div>
        </div>
    </div>
    
    <!-- Başarılı/Hata Mesajları -->
    <?php if (!empty($success)): ?>
    <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-lg shadow-sm">
        <div class="flex items-center">
            <svg class="w-5 h-5 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-green-700 font-medium"><?php echo $success; ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow-sm">
        <div class="flex items-center">
            <svg class="w-5 h-5 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-red-700 font-medium"><?php echo $error; ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Düzenleme Formu -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <form action="" method="POST" class="p-8 space-y-8">
            <!-- Kişisel Bilgiler -->
            <div>
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Kişisel Bilgiler</h3>
                </div>
                
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Ad -->
                    <div>
                        <label for="first_name" class="block text-sm font-semibold text-gray-700 mb-2">Ad <span class="text-red-500">*</span></label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($customer['first_name']); ?>" required class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Soyad -->
                    <div>
                        <label for="last_name" class="block text-sm font-semibold text-gray-700 mb-2">Soyad <span class="text-red-500">*</span></label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($customer['last_name']); ?>" required class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- E-posta -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">E-posta <span class="text-red-500">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Telefon -->
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-gray-700 mb-2">Telefon</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Kullanıcı Adı -->
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Kullanıcı Adı</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($customer['username'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Durum -->
                    <div>
                        <label for="status" class="block text-sm font-semibold text-gray-700 mb-2">Durum <span class="text-red-500">*</span></label>
                        <select id="status" name="status" required class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                            <option value="active" <?php echo $customer['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $customer['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                            <option value="suspended" <?php echo $customer['status'] === 'suspended' ? 'selected' : ''; ?>>Askıya Alınmış</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Adres Bilgileri -->
            <div class="pt-8 border-t border-gray-200">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Adres Bilgileri</h3>
                </div>
                
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Adres -->
                    <div class="md:col-span-2">
                        <label for="address" class="block text-sm font-semibold text-gray-700 mb-2">Adres</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($customer['address'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Şehir -->
                    <div>
                        <label for="city" class="block text-sm font-semibold text-gray-700 mb-2">Şehir</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Eyalet/Bölge -->
                    <div>
                        <label for="state" class="block text-sm font-semibold text-gray-700 mb-2">Eyalet/Bölge</label>
                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($customer['state'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Posta Kodu -->
                    <div>
                        <label for="zip_code" class="block text-sm font-semibold text-gray-700 mb-2">Posta Kodu</label>
                        <input type="text" id="zip_code" name="zip_code" value="<?php echo htmlspecialchars($customer['zip_code'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                    
                    <!-- Ülke -->
                    <div>
                        <label for="country" class="block text-sm font-semibold text-gray-700 mb-2">Ülke</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($customer['country'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                    </div>
                </div>
            </div>
            
            <!-- Şifre Değiştirme -->
            <div class="pt-8 border-t border-gray-200">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Şifre Değiştirme</h3>
                </div>
                
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Yeni Şifre -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Yeni Şifre</label>
                        <input type="password" id="password" name="password" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors">
                        <p class="mt-2 text-xs text-gray-500 flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Şifreyi değiştirmek istemiyorsanız boş bırakın.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Butonlar -->
            <div class="flex justify-end space-x-4 pt-8 border-t border-gray-200">
                <a href="admin_customer_detail.php?id=<?php echo $customerId; ?>" class="inline-flex items-center px-6 py-3 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    İptal
                </a>
                <button type="submit" class="inline-flex items-center px-6 py-3 text-sm font-semibold text-white bg-blue-600 border border-transparent rounded-lg hover:bg-blue-700 transition-colors shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Değişiklikleri Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<?php include "admin_footer.php"; ?>