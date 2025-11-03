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
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center">
            <a href="admin_customer_detail.php?id=<?php echo $customerId; ?>" class="mr-4 inline-flex items-center justify-center rounded-full bg-bgray-100 p-2 hover:bg-bgray-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-bgray-900"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?> - Düzenle</h2>
                <p class="text-sm font-medium text-bgray-600">Müşteri #<?php echo $customer['id']; ?> bilgilerini düzenle</p>
            </div>
        </div>
    </div>
    
    <!-- Başarılı/Hata Mesajları -->
    <?php if (!empty($success)): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
        <p><?php echo $success; ?></p>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        <p><?php echo $error; ?></p>
    </div>
    <?php endif; ?>
    
    <!-- Düzenleme Formu -->
    <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
        <form action="" method="POST" class="space-y-6">
            <!-- Kişisel Bilgiler -->
            <div>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Kişisel Bilgiler</h3>
                
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Ad -->
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-1">Ad <span class="text-red-500">*</span></label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($customer['first_name']); ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Soyad -->
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-1">Soyad <span class="text-red-500">*</span></label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($customer['last_name']); ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- E-posta -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">E-posta <span class="text-red-500">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Telefon -->
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Telefon</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Kullanıcı Adı -->
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Kullanıcı Adı</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($customer['username'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Durum -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum <span class="text-red-500">*</span></label>
                        <select id="status" name="status" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                            <option value="active" <?php echo $customer['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $customer['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                            <option value="suspended" <?php echo $customer['status'] === 'suspended' ? 'selected' : ''; ?>>Askıya Alınmış</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Adres Bilgileri -->
            <div class="pt-4 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Adres Bilgileri</h3>
                
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Adres -->
                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Adres</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($customer['address'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Şehir -->
                    <div>
                        <label for="city" class="block text-sm font-medium text-gray-700 mb-1">Şehir</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Eyalet/Bölge -->
                    <div>
                        <label for="state" class="block text-sm font-medium text-gray-700 mb-1">Eyalet/Bölge</label>
                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($customer['state'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Posta Kodu -->
                    <div>
                        <label for="zip_code" class="block text-sm font-medium text-gray-700 mb-1">Posta Kodu</label>
                        <input type="text" id="zip_code" name="zip_code" value="<?php echo htmlspecialchars($customer['zip_code'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Ülke -->
                    <div>
                        <label for="country" class="block text-sm font-medium text-gray-700 mb-1">Ülke</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($customer['country'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                </div>
            </div>
            
            <!-- Şifre Değiştirme -->
            <div class="pt-4 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Şifre Değiştirme</h3>
                
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Yeni Şifre -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Yeni Şifre</label>
                        <input type="password" id="password" name="password" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">Şifreyi değiştirmek istemiyorsanız boş bırakın.</p>
                    </div>
                </div>
            </div>
            
            <!-- Butonlar -->
            <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                <a href="admin_customer_detail.php?id=<?php echo $customerId; ?>" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                    İptal
                </a>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-success-500 border border-transparent rounded-md hover:bg-success-600">
                    Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<?php include "admin_footer.php"; ?>