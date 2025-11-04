<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Popup tablosu kontrolü
$tableCheckQuery = "SHOW TABLES LIKE 'popups'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Popup tablosunu oluştur
    $createTableQuery = "CREATE TABLE popups (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        link VARCHAR(255),
        image_url VARCHAR(255),
        is_active BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($createTableQuery);
}

$success = '';
$error = '';

// Popup ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Resim yükleme işlemi
    $image_url = '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
        $upload_dir = '../img/popups/';
        
        // Dizin kontrolü
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
            $image_url = 'img/popups/' . $file_name;
        } else {
            $error = "Resim yüklenirken bir hata oluştu.";
        }
    }
    
    if (empty($error)) {
        // Diğer aktif popupları pasif yap
        if ($is_active) {
            $updateQuery = "UPDATE popups SET is_active = 0";
            $conn->query($updateQuery);
        }
        
        // Yeni popup'ı ekle
        $insertQuery = "INSERT INTO popups (title, description, link, image_url, is_active) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("ssssi", $title, $description, $link, $image_url, $is_active);
        
        if ($stmt->execute()) {
            $success = "Popup başarıyla eklendi.";
        } else {
            $error = "Popup eklenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Popup düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $popup_id = (int)$_POST['popup_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Diğer aktif popupları pasif yap
    if ($is_active) {
        $updateQuery = "UPDATE popups SET is_active = 0 WHERE id != ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("i", $popup_id);
        $stmt->execute();
    }
    
    $updateFields = ["title = ?", "description = ?", "link = ?", "is_active = ?"];
    $params = [$title, $description, $link, $is_active];
    $types = "sssi";
    
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
        $upload_dir = '../img/popups/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
            $image_url = 'img/popups/' . $file_name;
            
            // Eski resmi sil
            $oldImageQuery = "SELECT image_url FROM popups WHERE id = ?";
            $stmt = $conn->prepare($oldImageQuery);
            $stmt->bind_param("i", $popup_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $oldImage = $result->fetch_assoc()['image_url'] ?? '';
            
            if (!empty($oldImage) && file_exists('../' . $oldImage)) {
                unlink('../' . $oldImage);
            }
            
            $updateFields[] = "image_url = ?";
            $params[] = $image_url;
            $types .= "s";
        }
    }
    
    $updateQuery = "UPDATE popups SET " . implode(", ", $updateFields) . " WHERE id = ?";
    $params[] = $popup_id;
    $types .= "i";
    
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $success = "Popup başarıyla güncellendi.";
    } else {
        $error = "Popup güncellenirken bir hata oluştu: " . $conn->error;
    }
}

// Popup silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $popup_id = (int)$_GET['delete'];
    
    // Resmi sil
    $imageQuery = "SELECT image_url FROM popups WHERE id = ?";
    $stmt = $conn->prepare($imageQuery);
    $stmt->bind_param("i", $popup_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $image_url = $result->fetch_assoc()['image_url'];
        if (!empty($image_url) && file_exists('../' . $image_url)) {
            unlink('../' . $image_url);
        }
    }
    
    // Veritabanından sil
    $deleteQuery = "DELETE FROM popups WHERE id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $popup_id);
    
    if ($stmt->execute()) {
        $success = "Popup başarıyla silindi.";
    } else {
        $error = "Popup silinirken bir hata oluştu: " . $conn->error;
    }
}

// Tüm popupları getir
$popupsQuery = "SELECT * FROM popups ORDER BY created_at DESC";
$popupsResult = $conn->query($popupsQuery);
$popups = $popupsResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Popup Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Popup Yönetimi</h1>
            <p class="text-gray-600">Site genelinde gösterilecek popupları yönetin</p>
        </div>
        <button type="button" id="addNewPopupBtn" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
            Yeni Popup Ekle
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
    
    <!-- Popup Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($popups) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Görsel</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başlık</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Açıklama</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bağlantı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($popups as $popup): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <?php if ($popup['image_url']): ?>
                            <img src="../<?php echo htmlspecialchars($popup['image_url']); ?>" alt="Popup" class="w-24 h-16 object-cover rounded-md">
                            <?php else: ?>
                            <span class="text-gray-400">Görsel yok</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($popup['title']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo htmlspecialchars($popup['description']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php if ($popup['link']): ?>
                            <a href="<?php echo htmlspecialchars($popup['link']); ?>" target="_blank" class="text-blue-600 hover:underline truncate block max-w-xs">
                                <?php echo htmlspecialchars($popup['link']); ?>
                            </a>
                            <?php else: ?>
                            <span class="text-gray-400">Bağlantı yok</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php if ($popup['is_active']): ?>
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
                                <button type="button" class="edit-popup-btn text-blue-600 hover:text-blue-800" data-popup='<?php echo json_encode($popup); ?>'>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                
                                <a href="?delete=<?php echo $popup['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Bu popup\'ı silmek istediğinize emin misiniz?')">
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
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz popup eklenmemiş</h3>
                <p class="text-gray-600 mb-6">Sitede göstermek için popup ekleyebilirsiniz.</p>
                <button id="emptyAddBtn" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Popup Ekle</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Yeni Popup Ekleme Modalı -->
    <div id="addPopupModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Yeni Popup Ekle</h3>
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
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Başlık</label>
                        <input type="text" id="title" name="title" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                        <textarea id="description" name="description" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"></textarea>
                    </div>
                    
                    <div>
                        <label for="link" class="block text-sm font-medium text-gray-700 mb-1">Bağlantı URL'i</label>
                        <input type="text" id="link" name="link" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="örn: https://example.com">
                    </div>
                    
                    <div>
                        <label for="image_file" class="block text-sm font-medium text-gray-700 mb-1">Görsel</label>
                        <input type="file" id="image_file" name="image_file" accept="image/*" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG veya JPEG. Max 2MB.</p>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500">
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">Aktif (Sadece bir popup aktif olabilir)</label>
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
    
    <!-- Popup Düzenleme Modalı -->
    <div id="editPopupModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Popup Düzenle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data" class="p-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="popup_id" id="edit_popup_id">
                
                <div class="space-y-4">
                    <div>
                        <label for="edit_title" class="block text-sm font-medium text-gray-700 mb-1">Başlık</label>
                        <input type="text" id="edit_title" name="title" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                        <textarea id="edit_description" name="description" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"></textarea>
                    </div>
                    
                    <div>
                        <label for="edit_link" class="block text-sm font-medium text-gray-700 mb-1">Bağlantı URL'i</label>
                        <input type="text" id="edit_link" name="link" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mevcut Görsel</label>
                        <img id="current_image" src="" alt="Mevcut Görsel" class="w-64 h-auto object-cover rounded-md mb-2">
                    </div>
                    
                    <div>
                        <label for="edit_image_file" class="block text-sm font-medium text-gray-700 mb-1">Yeni Görsel (değiştirmek istemiyorsanız boş bırakın)</label>
                        <input type="file" id="edit_image_file" name="image_file" accept="image/*" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG veya JPEG. Max 2MB.</p>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="edit_is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500">
                        <label for="edit_is_active" class="ml-2 block text-sm text-gray-700">Aktif (Sadece bir popup aktif olabilir)</label>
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
    // Yeni popup ekleme modalı
    const addPopupModal = document.getElementById('addPopupModal');
    const addNewPopupBtn = document.getElementById('addNewPopupBtn');
    const emptyAddBtn = document.getElementById('emptyAddBtn');
    
    if (addNewPopupBtn) {
        addNewPopupBtn.addEventListener('click', function() {
            addPopupModal.classList.remove('hidden');
        });
    }
    
    if (emptyAddBtn) {
        emptyAddBtn.addEventListener('click', function() {
            addPopupModal.classList.remove('hidden');
        });
    }
    
    // Popup düzenleme modalı
    const editPopupModal = document.getElementById('editPopupModal');
    const editPopupBtns = document.querySelectorAll('.edit-popup-btn');
    
    editPopupBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const popupData = JSON.parse(this.dataset.popup);
            
            // Form alanlarını doldur
            document.getElementById('edit_popup_id').value = popupData.id;
            document.getElementById('edit_title').value = popupData.title || '';
            document.getElementById('edit_description').value = popupData.description || '';
            document.getElementById('edit_link').value = popupData.link || '';
            document.getElementById('edit_is_active').checked = popupData.is_active == 1;
            
            if (popupData.image_url) {
                document.getElementById('current_image').src = '../' + popupData.image_url;
                document.getElementById('current_image').style.display = 'block';
            } else {
                document.getElementById('current_image').style.display = 'none';
            }
            
            // Modalı göster
            editPopupModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Modal kapatma butonları
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            addPopupModal.classList.add('hidden');
            editPopupModal.classList.add('hidden');
            document.body.style.overflow = '';
        });
    });
    
    // Modal dışına tıklama ile kapatma
    addPopupModal.addEventListener('click', function(event) {
        if (event.target === addPopupModal) {
            addPopupModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
    
    editPopupModal.addEventListener('click', function(event) {
        if (event.target === editPopupModal) {
            editPopupModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
    
    // ESC tuşu ile kapatma
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            addPopupModal.classList.add('hidden');
            editPopupModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
});
</script>

<?php include "admin_footer.php"; ?>