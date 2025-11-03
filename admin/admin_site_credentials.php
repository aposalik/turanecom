<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Site credentials tablosu kontrolü
$tableCheckQuery = "SHOW TABLES LIKE 'site_credentials'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Site credentials tablosunu oluştur
    $createTableQuery = "CREATE TABLE site_credentials (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        logo_url VARCHAR(255) NOT NULL,
        domain_name VARCHAR(255) NOT NULL,
        brand_name VARCHAR(255) NOT NULL,
        is_active BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($createTableQuery);
}

$success = '';
$error = '';

// Site credentials ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $brand_name = trim($_POST['brand_name']);
    $domain_name = trim($_POST['domain_name']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Logo yükleme işlemi
    $logo_url = '';
    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === 0) {
        $upload_dir = '../img/site_logos/';
        
        // Dizin kontrolü
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['logo_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $target_file)) {
            $logo_url = 'img/site_logos/' . $file_name;
        } else {
            $error = "Logo yüklenirken bir hata oluştu.";
        }
    }
    
    if (empty($error)) {
        // Diğer aktif site credentialları pasif yap
      
        
        // Yeni site credentials'ı ekle
        $insertQuery = "INSERT INTO site_credentials (logo_url, domain_name, brand_name, is_active) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("sssi", $logo_url, $domain_name, $brand_name, $is_active);
        
        if ($stmt->execute()) {
            $success = "Site credentials başarıyla eklendi.";
        } else {
            $error = "Site credentials eklenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Site credentials düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $credential_id = (int)$_POST['credential_id'];
    $brand_name = trim($_POST['brand_name']);
    $domain_name = trim($_POST['domain_name']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
   
    
    $updateFields = ["brand_name = ?", "domain_name = ?", "is_active = ?"];
    $params = [$brand_name, $domain_name, $is_active];
    $types = "ssi";
    
    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === 0) {
        $upload_dir = '../img/site_logos/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['logo_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $target_file)) {
            $logo_url = 'img/site_logos/' . $file_name;
            
            // Eski logoyu sil
            $oldLogoQuery = "SELECT logo_url FROM site_credentials WHERE id = ?";
            $stmt = $conn->prepare($oldLogoQuery);
            $stmt->bind_param("i", $credential_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $oldLogo = $result->fetch_assoc()['logo_url'] ?? '';
            
            if (!empty($oldLogo) && file_exists('../' . $oldLogo)) {
                unlink('../' . $oldLogo);
            }
            
            $updateFields[] = "logo_url = ?";
            $params[] = $logo_url;
            $types .= "s";
        }
    }
    
    $updateQuery = "UPDATE site_credentials SET " . implode(", ", $updateFields) . " WHERE id = ?";
    $params[] = $credential_id;
    $types .= "i";
    
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $success = "Site credentials başarıyla güncellendi.";
    } else {
        $error = "Site credentials güncellenirken bir hata oluştu: " . $conn->error;
    }
}

// Site credentials silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $credential_id = (int)$_GET['delete'];
    
    // Logoyu sil
    $logoQuery = "SELECT logo_url FROM site_credentials WHERE id = ?";
    $stmt = $conn->prepare($logoQuery);
    $stmt->bind_param("i", $credential_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $logo_url = $result->fetch_assoc()['logo_url'];
        if (!empty($logo_url) && file_exists('../' . $logo_url)) {
            unlink('../' . $logo_url);
        }
    }
    
    // Veritabanından sil
    $deleteQuery = "DELETE FROM site_credentials WHERE id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $credential_id);
    
    if ($stmt->execute()) {
        $success = "Site credentials başarıyla silindi.";
    } else {
        $error = "Site credentials silinirken bir hata oluştu: " . $conn->error;
    }
}

// Tüm site credentialları getir
$credentialsQuery = "SELECT * FROM site_credentials ORDER BY created_at DESC";
$credentialsResult = $conn->query($credentialsQuery);
$credentials = $credentialsResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Site Credentials Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Site Credentials Yönetimi</h1>
            <p class="text-gray-600">Site genelinde kullanılacak site bilgilerini yönetin</p>
        </div>
        <button type="button" id="addNewCredentialsBtn" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
            Yeni Site Credentials Ekle
        </button>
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
    
    <!-- Site Credentials Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($credentials) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Logo</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marka Adı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alan Adı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($credentials as $credential): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <?php if ($credential['logo_url']): ?>
                            <img src="../<?php echo htmlspecialchars($credential['logo_url']); ?>" alt="Logo" class="w-24 h-16 object-contain rounded-md">
                            <?php else: ?>
                            <span class="text-gray-400">Logo yok</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($credential['brand_name']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo htmlspecialchars($credential['domain_name']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php if ($credential['is_active']): ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                Aktif
                            </span>
                            <?php else: ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800">
                                Pasif
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <button type="button" class="edit-credentials-btn text-blue-600 hover:text-blue-800" data-credentials='<?php echo json_encode($credential); ?>'>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                
                                <a href="?delete=<?php echo $credential['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Bu site credentials\'ı silmek istediğinize emin misiniz?')">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz site credentials eklenmemiş</h3>
                <p class="text-gray-600 mb-6">Sitede kullanılacak site bilgilerini ekleyebilirsiniz.</p>
                <button id="emptyAddBtn" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Site Credentials Ekle</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Yeni Site Credentials Ekleme Modalı -->
    <div id="addCredentialsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Yeni Site Credentials Ekle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data" class="p-4">
                <input type="hidden" name="action" value="add">
                
                <div class="space-y-4">
                    <div>
                        <label for="brand_name" class="block text-sm font-medium text-gray-700 mb-1">Marka Adı</label>
                        <input type="text" id="brand_name" name="brand_name" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="domain_name" class="block text-sm font-medium text-gray-700 mb-1">Alan Adı</label>
                        <input type="text" id="domain_name" name="domain_name" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="örn: example.com">
                    </div>
                    
                    <div>
                        <label for="logo_file" class="block text-sm font-medium text-gray-700 mb-1">Logo</label>
                        <input type="file" id="logo_file" name="logo_file" accept="image/*" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG veya JPEG. Max 2MB.</p>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500">
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">Aktif (Sadece bir site credentials aktif olabilir)</label>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-success-500 border border-transparent rounded-md hover:bg-success-600">
                        Ekle
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Site Credentials Düzenleme Modalı -->
    <div id="editCredentialsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Site Credentials Düzenle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data" class="p-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="credential_id" id="edit_credential_id">
                
                <div class="space-y-4">
                    <div>
                        <label for="edit_brand_name" class="block text-sm font-medium text-gray-700 mb-1">Marka Adı</label>
                        <input type="text" id="edit_brand_name" name="brand_name" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="edit_domain_name" class="block text-sm font-medium text-gray-700 mb-1">Alan Adı</label>
                        <input type="text" id="edit_domain_name" name="domain_name" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mevcut Logo</label>
                        <img id="current_logo" src="" alt="Mevcut Logo" class="w-64 h-auto object-contain rounded-md mb-2">
                    </div>
                    
                    <div>
                        <label for="edit_logo_file" class="block text-sm font-medium text-gray-700 mb-1">Yeni Logo (değiştirmek istemiyorsanız boş bırakın)</label>
                        <input type="file" id="edit_logo_file" name="logo_file" accept="image/*" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG veya JPEG. Max 2MB.</p>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="edit_is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500">
                        <label for="edit_is_active" class="ml-2 block text-sm text-gray-700">Aktif (Sadece bir site credentials aktif olabilir)</label>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-success-500 border border-transparent rounded-md hover:bg-success-600">
                        Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Yeni site credentials ekleme modalı
    const addCredentialsModal = document.getElementById('addCredentialsModal');
    const addNewCredentialsBtn = document.getElementById('addNewCredentialsBtn');
    const emptyAddBtn = document.getElementById('emptyAddBtn');
    
    if (addNewCredentialsBtn) {
        addNewCredentialsBtn.addEventListener('click', function() {
            addCredentialsModal.classList.remove('hidden');
        });
    }
    
    if (emptyAddBtn) {
        emptyAddBtn.addEventListener('click', function() {
            addCredentialsModal.classList.remove('hidden');
        });
    }
    
    // Site credentials düzenleme modalı
    const editCredentialsModal = document.getElementById('editCredentialsModal');
    const editCredentialsBtns = document.querySelectorAll('.edit-credentials-btn');
    
    editCredentialsBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const credentialsData = JSON.parse(this.dataset.credentials);
            
            // Form alanlarını doldur
            document.getElementById('edit_credential_id').value = credentialsData.id;
            document.getElementById('edit_brand_name').value = credentialsData.brand_name;
            document.getElementById('edit_domain_name').value = credentialsData.domain_name;
            document.getElementById('edit_is_active').checked = credentialsData.is_active == 1;
            
            if (credentialsData.logo_url) {
                document.getElementById('current_logo').src = '../' + credentialsData.logo_url;
                document.getElementById('current_logo').style.display = 'block';
            } else {
                document.getElementById('current_logo').style.display = 'none';
            }
            
            // Modalı göster
            editCredentialsModal.classList.remove('hidden');
        });
    });
    
    // Modal kapatma butonları
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            addCredentialsModal.classList.add('hidden');
            editCredentialsModal.classList.add('hidden');
        });
    });
    
    // Modal dışına tıklama ile kapatma
    window.addEventListener('click', function(event) {
        if (event.target === addCredentialsModal) {
            addCredentialsModal.classList.add('hidden');
        }
        if (event.target === editCredentialsModal) {
            editCredentialsModal.classList.add('hidden');
        }
    });
});
</script>

<?php include "admin_footer.php"; ?>