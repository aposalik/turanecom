<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Kullanıcı silme işlemi
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $deleteId = $_GET['delete_id'];
    
    // Mevcut kullanıcının kendi hesabını silmesini engelleme
    if ($deleteId == $_SESSION['user_id']) {
        $deleteError = "Kendi hesabınızı silemezsiniz!";
    } else {
        $deleteQuery = "DELETE FROM users WHERE id = ? ";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bind_param("i", $deleteId);
        
        if ($stmt->execute()) {
            $deleteSuccess = "Yönetici başarıyla silindi.";
        } else {
            $deleteError = "Kullanıcı silme işlemi sırasında bir hata oluştu: " . $conn->error;
        }
        $stmt->close();
    }
}

// Kullanıcı ekleme işlemi
$formErrors = [];
$formSuccess = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    // Form verilerini alma
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $role = trim($_POST['role'] ?? 'admin'); // Varsayılan olarak admin
    
    // Temel doğrulama
    if (empty($username)) {
        $formErrors[] = "Kullanıcı adı gereklidir.";
    }
    
    if (empty($email)) {
        $formErrors[] = "E-posta adresi gereklidir.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formErrors[] = "Geçerli bir e-posta adresi giriniz.";
    }
    
    if (empty($password)) {
        $formErrors[] = "Şifre gereklidir.";
    } elseif (strlen($password) < 8) {
        $formErrors[] = "Şifre en az 8 karakter olmalıdır.";
    }
    
    if ($password !== $confirmPassword) {
        $formErrors[] = "Şifreler eşleşmiyor.";
    }
    
    if (empty($firstName)) {
        $formErrors[] = "Ad gereklidir.";
    }
    
    if (empty($lastName)) {
        $formErrors[] = "Soyad gereklidir.";
    }
    
    // E-posta ve kullanıcı adı benzersizlik kontrolü
    $checkQuery = "SELECT id FROM users WHERE email = ? OR username = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ss", $email, $username);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $formErrors[] = "Bu e-posta adresi veya kullanıcı adı zaten kullanılmaktadır.";
    }
    $checkStmt->close();
    
    // Eğer hata yoksa, kullanıcıyı ekle
    if (empty($formErrors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $status = 'active';
        $createdBy = $_SESSION['user_id'];
        $isVerified = 1;
        
        $insertQuery = "INSERT INTO users (username, email, password, first_name, last_name, role, created_by, is_verified, status) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("ssssssiis", $username, $email, $hashedPassword, $firstName, $lastName, $role, $createdBy, $isVerified, $status);
        
        if ($insertStmt->execute()) {
            $formSuccess = "Yönetici başarıyla eklendi.";
            
            // Formu temizle
            $username = $email = $firstName = $lastName = $password = $confirmPassword = "";
        } else {
            $formErrors[] = "Kullanıcı eklenirken bir hata oluştu: " . $conn->error;
        }
        $insertStmt->close();
    }
}

// Tüm admin kullanıcıları getir
$usersQuery = "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.role, u.status, u.created_at, u.last_login, 
                      creator.first_name as creator_first_name, creator.last_name as creator_last_name
               FROM users u 
               LEFT JOIN users creator ON u.created_by = creator.id
               WHERE u.role = 'admin' OR u.role = 'dealer' 
               ORDER BY u.created_at DESC";
$usersResult = $conn->query($usersQuery);
$users = $usersResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Yöneticiler";
include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[40px] sm:pt-[56px] xl:px-12 xl:pb-12">
    <!-- Başlık ve Buton -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h2 class="text-xl font-semibold text-bgray-900">Yönetici ve Bayilik Kullanıcıları</h2>
        
        <button type="button" class="inline-flex items-center justify-center rounded-md border border-success-500 bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 focus:outline-none focus:ring-2 focus:ring-success-500 focus:ring-offset-1 transition" 
                id="openAddUserModal">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 mr-2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Yeni Yönetici Ekle
        </button>
    </div>
    
    <!-- Başarı ve Hata Mesajları -->
    <?php if (isset($deleteSuccess)): ?>
        <div class="mb-6 rounded-md border border-green-100 bg-green-50 px-4 py-3 text-green-700">
            <p><?php echo $deleteSuccess; ?></p>
        </div>
    <?php endif; ?>
    
    <?php if (isset($deleteError)): ?>
        <div class="mb-6 rounded-md border border-red-100 bg-red-50 px-4 py-3 text-red-700">
            <p><?php echo $deleteError; ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Kullanıcı Listesi -->
    <div class="rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
        <div class="max-w-full overflow-x-auto">
            <table class="w-full table-auto">
                <thead>
                    <tr class="border-b border-bgray-300">
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">ID</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Kullanıcı Adı</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Ad Soyad</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">E-posta</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Rol</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Durum</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Oluşturan</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Oluşturma Tarihi</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">Son Giriş</th>
                        <th class="pb-3 pt-5 text-left text-xs font-medium text-bgray-500">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $user): ?>
                        <tr class="border-b border-bgray-300 last:border-b-0 hover:bg-bgray-50">
                            <td class="py-3 text-sm font-medium text-bgray-900">#<?php echo $user['id']; ?></td>
                            <td class="py-3 text-sm text-bgray-900"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td class="py-3 text-sm text-bgray-900">
                                <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                            </td>
                            <td class="py-3 text-sm text-bgray-900"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="py-3">
    <?php if ($user['role'] === 'admin'): ?>
        <span class="inline-block rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-800">
            Yönetici (Admin)
        </span>
    <?php elseif ($user['role'] === 'manager'): ?>
        <span class="inline-block rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-800">
            Yönetici
        </span>
    <?php elseif ($user['role'] === 'dealer'): ?>
        <span class="inline-block rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800">
            Bayi
        </span>
    <?php elseif ($user['role'] === 'accountant'): ?>
        <span class="inline-block rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">
            Muhasebeci
        </span>
    <?php endif; ?>
</td>
                            <td class="py-3">
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="inline-block rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">
                                        Aktif
                                    </span>
                                <?php elseif ($user['status'] === 'inactive'): ?>
                                    <span class="inline-block rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-800">
                                        Pasif
                                    </span>
                                <?php elseif ($user['status'] === 'suspended'): ?>
                                    <span class="inline-block rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">
                                        Askıya Alındı
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 text-sm text-bgray-900">
                                <?php echo !empty($user['creator_first_name']) ? 
                                    htmlspecialchars($user['creator_first_name'] . ' ' . $user['creator_last_name']) : '—'; ?>
                            </td>
                            <td class="py-3 text-sm text-bgray-900">
                                <?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?>
                            </td>
                            <td class="py-3 text-sm text-bgray-900">
                                <?php echo !empty($user['last_login']) ? 
                                    date('d.m.Y H:i', strtotime($user['last_login'])) : '—'; ?>
                            </td>
                            <td class="py-3 text-sm">
                                <div class="flex items-center space-x-2">
                                 
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <button type="button" class="text-red-500 hover:text-red-700 delete-user" 
                                            data-id="<?php echo $user['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>"
                                            title="Sil">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="py-6 text-center text-sm text-bgray-500">Henüz yönetici kullanıcısı bulunmamaktadır.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Yeni Kullanıcı Ekleme Modal -->
    <div id="addUserModal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black bg-opacity-50 hidden">
        <div class="bg-white rounded-lg shadow-lg w-full max-w-xl mx-4 overflow-hidden">
            <div class="px-6 py-4 border-b border-bgray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-bgray-900">Yeni Yönetici Ekle</h3>
                <button type="button" id="closeAddUserModal" class="text-bgray-500 hover:text-bgray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" class="px-6 py-4">
                <?php if (!empty($formErrors)): ?>
                    <div class="mb-4 rounded-md border border-red-100 bg-red-50 px-4 py-3 text-red-700">
                        <ul class="list-disc list-inside">
                            <?php foreach ($formErrors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($formSuccess)): ?>
                    <div class="mb-4 rounded-md border border-green-100 bg-green-50 px-4 py-3 text-green-700">
                        <p><?php echo $formSuccess; ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="username" class="mb-2 block text-sm font-medium text-bgray-900">Kullanıcı Adı <span class="text-red-500">*</span></label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" 
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required>
                    </div>
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-bgray-900">E-posta <span class="text-red-500">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>"
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required>
                    </div>
                </div>
                
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="first_name" class="mb-2 block text-sm font-medium text-bgray-900">Ad <span class="text-red-500">*</span></label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($firstName ?? ''); ?>"
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required>
                    </div>
                    <div>
                        <label for="last_name" class="mb-2 block text-sm font-medium text-bgray-900">Soyad <span class="text-red-500">*</span></label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($lastName ?? ''); ?>"
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="role" class="mb-2 block text-sm font-medium text-bgray-900">Rol <span class="text-red-500">*</span></label>
                    <!-- Rol seçimi dropdown menüsünü güncelle -->
<select id="role" name="role" 
        class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
        required>
    <option value="admin" <?php echo (isset($role) && $role === 'admin') ? 'selected' : ''; ?>>Yönetici</option>
    <option value="manager" <?php echo (isset($role) && $role === 'manager') ? 'selected' : ''; ?>>Yönetici (Sınırlı)</option>
    <option value="dealer" <?php echo (isset($role) && $role === 'dealer') ? 'selected' : ''; ?>>Bayi</option>
    <option value="accountant" <?php echo (isset($role) && $role === 'accountant') ? 'selected' : ''; ?>>Muhasebeci</option>
</select>
                </div>
                
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-bgray-900">Şifre <span class="text-red-500">*</span></label>
                        <input type="password" id="password" name="password"
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required minlength="8">
                        <p class="mt-1 text-xs text-bgray-500">En az 8 karakter olmalıdır.</p>
                    </div>
                    <div>
                        <label for="confirm_password" class="mb-2 block text-sm font-medium text-bgray-900">Şifre Tekrar <span class="text-red-500">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="block w-full rounded-md border border-bgray-200 bg-bgray-50 p-2 text-sm focus:border-success-500 focus:ring-success-500"
                               required minlength="8">
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end gap-4">
                    <button type="button" id="cancelAddUser" class="rounded-md border border-bgray-300 bg-white px-4 py-2 text-sm font-medium text-bgray-700 hover:bg-bgray-50">
                        İptal
                    </button>
                    <button type="submit" name="add_admin" class="rounded-md border border-success-500 bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600">
                        Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Silme Onay Modal -->
    <div id="deleteConfirmModal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black bg-opacity-50 hidden">
        <div class="bg-white rounded-lg shadow-lg w-full max-w-md mx-4 overflow-hidden">
            <div class="px-6 py-4 border-b border-bgray-200">
                <h3 class="text-lg font-semibold text-bgray-900">Kullanıcıyı Sil</h3>
            </div>
            
            <div class="px-6 py-4">
                <p class="text-bgray-700">Bu yöneticiyi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.</p>
                <p class="mt-2 font-medium text-bgray-900" id="deleteUserName"></p>
            </div>
            
            <div class="px-6 py-4 bg-bgray-50 flex justify-end gap-4">
                <button type="button" id="cancelDelete" class="rounded-md border border-bgray-300 bg-white px-4 py-2 text-sm font-medium text-bgray-700 hover:bg-bgray-100">
                    İptal
                </button>
                <a href="#" id="confirmDelete" class="rounded-md border border-red-500 bg-red-500 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">
                    Evet, Sil
                </a>
            </div>
        </div>
    </div>
</main>

<script>
    // Yeni kullanıcı ekleme modal işlemleri
    const addUserModal = document.getElementById('addUserModal');
    const openAddUserBtn = document.getElementById('openAddUserModal');
    const closeAddUserBtn = document.getElementById('closeAddUserModal');
    const cancelAddUserBtn = document.getElementById('cancelAddUser');
    
    openAddUserBtn.addEventListener('click', () => {
        addUserModal.classList.remove('hidden');
    });
    
    closeAddUserBtn.addEventListener('click', () => {
        addUserModal.classList.add('hidden');
    });
    
    cancelAddUserBtn.addEventListener('click', () => {
        addUserModal.classList.add('hidden');
    });
    
    // Eğer form hatası veya başarı mesajı varsa, modalı otomatik aç
    <?php if (!empty($formErrors) || !empty($formSuccess)): ?>
        addUserModal.classList.remove('hidden');
    <?php endif; ?>
    
    // Silme onay modal işlemleri
    const deleteConfirmModal = document.getElementById('deleteConfirmModal');
    const deleteUserName = document.getElementById('deleteUserName');
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    const cancelDeleteBtn = document.getElementById('cancelDelete');
    const deleteButtons = document.querySelectorAll('.delete-user');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', () => {
            const userId = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            
            deleteUserName.textContent = name;
            confirmDeleteBtn.href = `?delete_id=${userId}`;
            deleteConfirmModal.classList.remove('hidden');
        });
    });
    
    cancelDeleteBtn.addEventListener('click', () => {
        deleteConfirmModal.classList.add('hidden');
    });
    
    // Modalı arka plana tıklayarak kapatma
    window.addEventListener('click', (e) => {
        if (e.target === addUserModal) {
            addUserModal.classList.add('hidden');
        }
        
        if (e.target === deleteConfirmModal) {
            deleteConfirmModal.classList.add('hidden');
        }
    });
</script>

<?php include "admin_footer.php"; ?>