<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Slider resimleri ve bağlantıları için tablo kontrolü
$tableCheckQuery = "SHOW TABLES LIKE 'banner_slides'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Banner slides tablosunu oluştur
    $createTableQuery = "CREATE TABLE banner_slides (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description VARCHAR(255),
        image_url VARCHAR(255) NOT NULL,
        link_url VARCHAR(255) NOT NULL,
        order_index INT(11) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($createTableQuery);
}

// Site ayarları tablosunu kontrol et ve oluştur
$settingsTableQuery = "SHOW TABLES LIKE 'site_settings'";
$settingsTableExists = $conn->query($settingsTableQuery)->num_rows > 0;

if (!$settingsTableExists) {
    // Site ayarları tablosunu oluştur
    $createSettingsQuery = "CREATE TABLE site_settings (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT NOT NULL,
        setting_description VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY setting_key (setting_key)
    )";
    $conn->query($createSettingsQuery);
    
    // Slider geçiş süresi için varsayılan değeri ekle
    $insertSettingQuery = "INSERT INTO site_settings (setting_key, setting_value, setting_description) 
                           VALUES ('slider_transition_delay', '5000', 'Banner slider geçiş süresi (milisaniye)')";
    $conn->query($insertSettingQuery);
}

// Mevcut slider geçiş süresini al
$transitionDelayQuery = "SELECT setting_value FROM site_settings WHERE setting_key = 'slider_transition_delay'";
$transitionDelayResult = $conn->query($transitionDelayQuery);

$transitionDelay = 5000; // Varsayılan değer
if ($transitionDelayResult && $transitionDelayResult->num_rows > 0) {
    $transitionDelay = (int)$transitionDelayResult->fetch_assoc()['setting_value'];
}

// Geçiş süresini güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    $newDelay = (int)$_POST['transition_delay'];
    
    // Geçerlilik kontrolü
    if ($newDelay >= 1000 && $newDelay <= 10000) {
        $updateDelayQuery = "UPDATE site_settings SET setting_value = ? WHERE setting_key = 'slider_transition_delay'";
        $updateStmt = $conn->prepare($updateDelayQuery);
        $updateStmt->bind_param("s", $newDelay);
        
        if ($updateStmt->execute()) {
            $transitionDelay = $newDelay;
            $success = "Slider geçiş süresi başarıyla güncellendi.";
        } else {
            $error = "Slider geçiş süresi güncellenirken hata oluştu: " . $conn->error;
        }
    } else {
        $error = "Geçiş süresi 1000 ile 10000 milisaniye arasında olmalıdır.";
    }
}

// Slider ekleme/düzenleme/silme işlemleri
$success = '';
$error = '';

// Slider ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $link_url = trim($_POST['link_url']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Resim yükleme işlemi
    $image_url = '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
        $upload_dir = '../img/banner-slides/';
        
        // Dizin kontrolü
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Dosya yükleme
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
            $image_url = 'img/banner-slides/' . $file_name;
        } else {
            $error = "Resim yüklenirken bir hata oluştu.";
        }
    } else {
        $error = "Lütfen bir resim seçin.";
    }
    
    if (empty($error)) {
        // Son sırayı bul
        $lastOrderQuery = "SELECT MAX(order_index) as max_order FROM banner_slides";
        $lastOrderResult = $conn->query($lastOrderQuery);
        $lastOrder = $lastOrderResult->fetch_assoc()['max_order'] ?? 0;
        $newOrder = $lastOrder + 1;
        
        // Veritabanına kaydet
        $insertQuery = "INSERT INTO banner_slides (title, description, image_url, link_url, order_index, is_active) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("ssssis", $title, $description, $image_url, $link_url, $newOrder, $is_active);
        
        if ($insertStmt->execute()) {
            $success = "Slider başarıyla eklendi.";
        } else {
            $error = "Slider eklenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Slider düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $slide_id = (int)$_POST['slide_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $link_url = trim($_POST['link_url']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Güncellenecek alanlar
    $updateFields = ["title = ?", "description = ?", "link_url = ?", "is_active = ?"];
    $params = [$title, $description, $link_url, $is_active];
    $types = "sssi";
    
    // Eğer yeni resim yüklendiyse
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
        $upload_dir = '../img/banner-slides/';
        
        // Dizin kontrolü
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['image_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Dosya yükleme
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
            $image_url = 'img/banner-slides/' . $file_name;
            
            // Eski resmi silme
            $oldImageQuery = "SELECT image_url FROM banner_slides WHERE id = ?";
            $oldImageStmt = $conn->prepare($oldImageQuery);
            $oldImageStmt->bind_param("i", $slide_id);
            $oldImageStmt->execute();
            $oldImageResult = $oldImageStmt->get_result();
            $oldImage = $oldImageResult->fetch_assoc()['image_url'] ?? '';
            
            if (!empty($oldImage) && file_exists('../' . $oldImage)) {
                unlink('../' . $oldImage);
            }
            
            $updateFields[] = "image_url = ?";
            $params[] = $image_url;
            $types .= "s";
        } else {
            $error = "Resim yüklenirken bir hata oluştu.";
        }
    }
    
    if (empty($error)) {
        // Güncelleme sorgusu
        $updateQuery = "UPDATE banner_slides SET " . implode(", ", $updateFields) . " WHERE id = ?";
        $params[] = $slide_id;
        $types .= "i";
        
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param($types, ...$params);
        
        if ($updateStmt->execute()) {
            $success = "Slider başarıyla güncellendi.";
        } else {
            $error = "Slider güncellenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Slider silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $slide_id = (int)$_GET['delete'];
    
    // Resim dosyasını sil
    $imageQuery = "SELECT image_url FROM banner_slides WHERE id = ?";
    $imageStmt = $conn->prepare($imageQuery);
    $imageStmt->bind_param("i", $slide_id);
    $imageStmt->execute();
    $imageResult = $imageStmt->get_result();
    
    if ($imageResult->num_rows > 0) {
        $image_url = $imageResult->fetch_assoc()['image_url'];
        if (!empty($image_url) && file_exists('../' . $image_url)) {
            unlink('../' . $image_url);
        }
    }
    
    // Veritabanından sil
    $deleteQuery = "DELETE FROM banner_slides WHERE id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param("i", $slide_id);
    
    if ($deleteStmt->execute()) {
        $success = "Slider başarıyla silindi.";
    } else {
        $error = "Slider silinirken bir hata oluştu: " . $conn->error;
    }
}

// Slider sırasını değiştirme (yukarı/aşağı)
if (isset($_GET['move'])) {
    $slide_id = (int)$_GET['id'];
    $direction = $_GET['move'];
    
    // Mevcut slide bilgilerini al
    $currentSlideQuery = "SELECT id, order_index FROM banner_slides WHERE id = ?";
    $currentSlideStmt = $conn->prepare($currentSlideQuery);
    $currentSlideStmt->bind_param("i", $slide_id);
    $currentSlideStmt->execute();
    $currentSlideResult = $currentSlideStmt->get_result();
    
    if ($currentSlideResult->num_rows > 0) {
        $currentSlide = $currentSlideResult->fetch_assoc();
        $currentOrder = $currentSlide['order_index'];
        
        // Hedef slide'ı bul
        $targetOrder = ($direction === 'up') ? $currentOrder - 1 : $currentOrder + 1;
        $targetSlideQuery = "SELECT id, order_index FROM banner_slides WHERE order_index = ?";
        $targetSlideStmt = $conn->prepare($targetSlideQuery);
        $targetSlideStmt->bind_param("i", $targetOrder);
        $targetSlideStmt->execute();
        $targetSlideResult = $targetSlideStmt->get_result();
        
        if ($targetSlideResult->num_rows > 0) {
            $targetSlide = $targetSlideResult->fetch_assoc();
            
            // Sıraları değiştir
            $updateCurrentQuery = "UPDATE banner_slides SET order_index = ? WHERE id = ?";
            $updateCurrentStmt = $conn->prepare($updateCurrentQuery);
            $updateCurrentStmt->bind_param("ii", $targetOrder, $currentSlide['id']);
            $updateCurrentStmt->execute();
            
            $updateTargetQuery = "UPDATE banner_slides SET order_index = ? WHERE id = ?";
            $updateTargetStmt = $conn->prepare($updateTargetQuery);
            $updateTargetStmt->bind_param("ii", $currentOrder, $targetSlide['id']);
            $updateTargetStmt->execute();
            
            $success = "Slider sırası güncellendi.";
        }
    }
}

// Slider aktif/pasif yapma
if (isset($_GET['toggle'])) {
    $slide_id = (int)$_GET['id'];
    $new_status = ($_GET['toggle'] === 'activate') ? 1 : 0;
    
    $toggleQuery = "UPDATE banner_slides SET is_active = ? WHERE id = ?";
    $toggleStmt = $conn->prepare($toggleQuery);
    $toggleStmt->bind_param("ii", $new_status, $slide_id);
    
    if ($toggleStmt->execute()) {
        $statusText = ($new_status === 1) ? "aktifleştirildi" : "pasifleştirildi";
        $success = "Slider başarıyla " . $statusText . ".";
    } else {
        $error = "Slider durumu değiştirilirken bir hata oluştu.";
    }
}

// Tüm slider'ları getir
$slidersQuery = "SELECT * FROM banner_slides ORDER BY order_index ASC";
$slidersResult = $conn->query($slidersQuery);
$sliders = $slidersResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Banner Slider Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Banner Slider Yönetimi</h1>
            <p class="text-gray-600">Ana sayfa banner slider'ını düzenleyin ve yönetin</p>
        </div>
        <button type="button" id="addNewSlideBtn" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
            Yeni Slider Ekle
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
    
    <!-- Slider Ayarları -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden mb-6">
        <div class="p-4 bg-gray-50 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-800">Slider Ayarları</h2>
        </div>
        <div class="p-4">
            <form action="" method="POST" class="flex items-end gap-4">
                <input type="hidden" name="action" value="update_settings">
                
                <div class="w-64">
                    <label for="transition_delay" class="block text-sm font-medium text-gray-700 mb-1">Geçiş Süresi (ms)</label>
                    <input type="number" id="transition_delay" name="transition_delay" value="<?php echo $transitionDelay; ?>" min="1000" max="10000" step="500" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    <p class="mt-1 text-xs text-gray-500">1000 ms = 1 saniye (min: 1000, max: 10000)</p>
                </div>
                
                <button type="submit" class="px-4 py-2.5 text-sm font-medium text-white bg-blue-500 border border-transparent rounded-md hover:bg-blue-600">
                    Ayarları Güncelle
                </button>
            </form>
        </div>
    </div>
    
    <!-- Slider Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($sliders) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Görsel</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başlık</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Açıklama</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bağlantı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sıra</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($sliders as $index => $slider): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <img src="../<?php echo htmlspecialchars($slider['image_url']); ?>" alt="Slider" class="w-24 h-16 object-cover rounded-md">
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($slider['title']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo htmlspecialchars($slider['description']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <a href="<?php echo htmlspecialchars($slider['link_url']); ?>" target="_blank" class="text-blue-600 hover:underline truncate block max-w-xs">
                                <?php echo htmlspecialchars($slider['link_url']); ?>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php if ($slider['is_active']): ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                Aktif
                            </span>
                            <?php else: ?>
                            <span class="inline-block whitespace-nowrap rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800">
                                Pasif
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex items-center">
                                <?php if ($index > 0): ?>
                                <a href="?id=<?php echo $slider['id']; ?>&move=up" class="text-gray-600 hover:text-gray-900 mr-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($index < count($sliders) - 1): ?>
                                <a href="?id=<?php echo $slider['id']; ?>&move=down" class="text-gray-600 hover:text-gray-900">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <button type="button" class="edit-slide-btn text-blue-600 hover:text-blue-800" data-slide='<?php echo json_encode($slider); ?>'>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                
                                <?php if ($slider['is_active']): ?>
                                <a href="?id=<?php echo $slider['id']; ?>&toggle=deactivate" class="text-yellow-600 hover:text-yellow-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </a>
                                <?php else: ?>
                                <a href="?id=<?php echo $slider['id']; ?>&toggle=activate" class="text-green-600 hover:text-green-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                                
                                <a href="?delete=<?php echo $slider['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Bu slider\'ı silmek istediğinize emin misiniz?')">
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
                <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz slider eklenmemiş</h3>
                <p class="text-gray-600 mb-6">Ana sayfada göstermek için banner slider ekleyebilirsiniz.</p>
                <button id="emptyAddBtn" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">Slider Ekle</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Yeni Slider Ekleme Modalı -->
    <div id="addSlideModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Yeni Slider Ekle</h3>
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
                        <input type="text" id="description" name="description" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="link_url" class="block text-sm font-medium text-gray-700 mb-1">Bağlantı URL'i</label>
                        <input type="text" id="link_url" name="link_url" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="örn: https://turanecom.com/abd.php">
                    </div>
                    
                    <div>
                        <label for="image_file" class="block text-sm font-medium text-gray-700 mb-1">Görsel (1200x600px önerilen)</label>
                        <input type="file" id="image_file" name="image_file" required accept="image/*" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG veya JPEG. Max 2MB.</p>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" checked>
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">Aktif</label>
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
    
    <!-- Slider Düzenleme Modalı -->
    <div id="editSlideModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Slider Düzenle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data" class="p-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="slide_id" id="edit_slide_id">
                
                <div class="space-y-4">
                    <div>
                        <label for="edit_title" class="block text-sm font-medium text-gray-700 mb-1">Başlık</label>
                        <input type="text" id="edit_title" name="title" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                        <input type="text" id="edit_description" name="description" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <div>
                        <label for="edit_link_url" class="block text-sm font-medium text-gray-700 mb-1">Bağlantı URL'i</label>
                        <input type="text" id="edit_link_url" name="link_url" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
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
                        <label for="edit_is_active" class="ml-2 block text-sm text-gray-700">Aktif</label>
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
    // Yeni slider ekleme modalı
    const addSlideModal = document.getElementById('addSlideModal');
    const addNewSlideBtn = document.getElementById('addNewSlideBtn');
    const emptyAddBtn = document.getElementById('emptyAddBtn');
    
    if (addNewSlideBtn) {
        addNewSlideBtn.addEventListener('click', function() {
            addSlideModal.classList.remove('hidden');
        });
    }
    
    if (emptyAddBtn) {
        emptyAddBtn.addEventListener('click', function() {
            addSlideModal.classList.remove('hidden');
        });
    }
    
    // Slider düzenleme modalı
    const editSlideModal = document.getElementById('editSlideModal');
    const editSlideBtns = document.querySelectorAll('.edit-slide-btn');
    
    editSlideBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const slideData = JSON.parse(this.dataset.slide);
            
            // Form alanlarını doldur
            document.getElementById('edit_slide_id').value = slideData.id;
            document.getElementById('edit_title').value = slideData.title;
            document.getElementById('edit_description').value = slideData.description;
            document.getElementById('edit_link_url').value = slideData.link_url;
            document.getElementById('current_image').src = '../' + slideData.image_url;
            document.getElementById('edit_is_active').checked = slideData.is_active == 1;
            
            // Modalı göster
            editSlideModal.classList.remove('hidden');
        });
    });
    
    // Modal kapatma butonları
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            addSlideModal.classList.add('hidden');
            editSlideModal.classList.add('hidden');
        });
    });
    
    // Modal dışına tıklama ile kapatma
    window.addEventListener('click', function(event) {
        if (event.target === addSlideModal) {
            addSlideModal.classList.add('hidden');
        }
        if (event.target === editSlideModal) {
            editSlideModal.classList.add('hidden');
        }
    });
});
</script>

<?php include "admin_footer.php"; ?>