<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Başarı ve hata mesajları için değişkenler
$success = '';
$error = '';

// Hizmet bilgilerini güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_service'])) {
    $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    $service_name = filter_input(INPUT_POST, 'service_name', FILTER_SANITIZE_STRING);
    $icon_url = filter_input(INPUT_POST, 'icon_url', FILTER_SANITIZE_URL); // Yeni ikon URL alanı
    $new_price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $old_price = filter_input(INPUT_POST, 'old_price', FILTER_VALIDATE_FLOAT);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $features = filter_input(INPUT_POST, 'features', FILTER_SANITIZE_STRING);
    $action_url = filter_input(INPUT_POST, 'action_url', FILTER_SANITIZE_URL);
    $action_text = filter_input(INPUT_POST, 'action_text', FILTER_SANITIZE_STRING);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;
    $is_required = isset($_POST['is_required']) ? 1 : 0;
    
    if (!$service_id || $new_price === false || empty($service_name)) {
        $error = "Geçersiz değerler. Lütfen tüm zorunlu alanları doğru şekilde doldurunuz.";
    } else {
        // Güncelleme işlemini gerçekleştir
        $update_query = "UPDATE services_pricing SET 
                         service_name = ?, 
                         icon_url = ?,
                         price = ?, 
                         old_price = ?,
                         description = ?, 
                         features = ?, 
                         is_active = ?, 
                         is_recurring = ?, 
                         is_required = ?,
                         action_url = ?,
                         action_text = ?,
                         updated_at = NOW() 
                         WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("sssdssiiissi", 
            $service_name,
            $icon_url, 
            $new_price, 
            $old_price, 
            $description, 
            $features, 
            $is_active, 
            $is_recurring, 
            $is_required,
            $action_url,
            $action_text,
            $service_id
        );
        
        if ($update_stmt->execute()) {
            $success = "Hizmet bilgileri başarıyla güncellendi.";
        } else {
            $error = "Hizmet bilgileri güncellenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Servisleri sıralama ve filtreleme
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$order = isset($_GET['order']) ? $_GET['order'] : 'asc';
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';

// Geçerli sıralama alanları
$valid_sort_fields = ['id', 'service_key', 'service_name', 'price', 'is_active', 'is_recurring', 'is_required', 'updated_at'];
if (!in_array($sort, $valid_sort_fields)) {
    $sort = 'id';
}

// Geçerli sıralama yönleri
$valid_order_values = ['asc', 'desc'];
if (!in_array($order, $valid_order_values)) {
    $order = 'asc';
}

// SQL sorgusunu oluştur
$query = "SELECT * FROM services_pricing";

// Filtreleme ekle
if (!empty($filter)) {
    $filter_term = '%' . $filter . '%';
    $query .= " WHERE service_key LIKE ? OR service_name LIKE ?";
}

// Sıralama ekle
$query .= " ORDER BY " . $sort . " " . strtoupper($order);

// Sorguyu hazırla ve çalıştır
$stmt = $conn->prepare($query);

if (!empty($filter)) {
    $stmt->bind_param("ss", $filter_term, $filter_term);
}

$stmt->execute();
$result = $stmt->get_result();
$services = $result->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Fiyat ve Hizmet Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Fiyat ve Hizmet Yönetimi</h1>
        <p class="text-gray-600">Sistemdeki tüm hizmetlerin isimlerini, açıklamalarını ve fiyatlarını yönetin</p>
    </div>
    
    <!-- Başarı/Hata Mesajları -->
    <?php if (!empty($success)): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded relative" role="alert">
        <span class="block sm:inline"><?php echo $success; ?></span>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded relative" role="alert">
        <span class="block sm:inline"><?php echo $error; ?></span>
    </div>
    <?php endif; ?>
    
    <!-- Filtre Satırı -->
    <div class="mb-6 flex flex-wrap">
        <!-- Arama/Filtre Formu -->
        <div class="w-full md:w-auto">
            <form action="" method="GET" class="flex gap-2">
                <input type="text" name="filter" value="<?php echo htmlspecialchars($filter); ?>" placeholder="Hizmet ara..." class="rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                <button type="submit" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
                <?php if (!empty($filter)): ?>
                <a href="?" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 transition">
                    Filtreyi Temizle
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Hizmetler Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($services) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=id&order=<?php echo $sort === 'id' && $order === 'asc' ? 'desc' : 'asc'; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" class="flex items-center">
                                ID
                                <?php if ($sort === 'id'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ml-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo $order === 'asc' ? 'M19 9l-7 7-7-7' : 'M5 15l7-7 7 7'; ?>" />
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            İkon
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=service_key&order=<?php echo $sort === 'service_key' && $order === 'asc' ? 'desc' : 'asc'; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" class="flex items-center">
                                Hizmet Anahtarı
                                <?php if ($sort === 'service_key'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ml-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo $order === 'asc' ? 'M19 9l-7 7-7-7' : 'M5 15l7-7 7 7'; ?>" />
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=service_name&order=<?php echo $sort === 'service_name' && $order === 'asc' ? 'desc' : 'asc'; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" class="flex items-center">
                                Hizmet Adı
                                <?php if ($sort === 'service_name'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ml-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo $order === 'asc' ? 'M19 9l-7 7-7-7' : 'M5 15l7-7 7 7'; ?>" />
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a href="?sort=price&order=<?php echo $sort === 'price' && $order === 'asc' ? 'desc' : 'asc'; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" class="flex items-center">
                                Fiyat
                                <?php if ($sort === 'price'): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ml-1 h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo $order === 'asc' ? 'M19 9l-7 7-7-7' : 'M5 15l7-7 7 7'; ?>" />
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Durum
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Son Güncelleme
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($services as $service): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            #<?php echo $service['id']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php if (!empty($service['icon_url'])): ?>
                                <img src="<?php echo htmlspecialchars($service['icon_url']); ?>" alt="<?php echo htmlspecialchars($service['service_name']); ?>" class="h-8 w-8">
                            <?php else: ?>
                                <div class="h-8 w-8 bg-gray-200 rounded-md flex items-center justify-center text-gray-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo htmlspecialchars($service['service_key']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo htmlspecialchars($service['service_name']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <span class="font-medium"><?php echo number_format($service['price'], 2); ?></span>
                            <span class="text-gray-500"><?php echo htmlspecialchars($service['currency']); ?></span>
                            <?php if (!empty($service['old_price']) && $service['old_price'] > 0): ?>
                            <span class="text-xs text-gray-500 line-through ml-1">
                                <?php echo number_format($service['old_price'], 2) . ' ' . $service['currency']; ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex flex-col space-y-1">
                                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $service['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo $service['is_active'] ? 'Aktif' : 'Pasif'; ?>
                                </span>
                                <?php if (!empty($service['is_recurring'])): ?>
                                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium bg-blue-100 text-blue-800">
                                    Tekrarlanan
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($service['is_required'])): ?>
                                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium bg-yellow-100 text-yellow-800">
                                    Zorunlu
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            <?php echo date('d.m.Y H:i', strtotime($service['updated_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <!-- Düzenle Butonu -->
                            <button type="button" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($service)); ?>)" class="text-indigo-600 hover:text-indigo-900">
                                <span class="flex items-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    Düzenle
                                </span>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Hizmet bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun hizmet bulunamadı veya henüz hiç hizmet eklenmemiş.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Hizmet Düzenleme Modal -->
<div id="editServiceModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 overflow-hidden">
        <div class="bg-gray-50 px-4 py-3 border-b flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-900" id="editModalTitle">Hizmet Bilgilerini Düzenle</h3>
            <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form id="editServiceForm" method="POST" class="p-6 max-h-[80vh] overflow-y-auto">
            <input type="hidden" id="edit_service_id" name="service_id" value="">
            <input type="hidden" name="update_service" value="1">
            
            <!-- Üst Kısım: Ana Bilgiler -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <div class="mb-4">
                        <label for="edit_service_key" class="block text-sm font-medium text-gray-700 mb-1">Hizmet Anahtarı</label>
                        <input type="text" id="edit_service_key" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm bg-gray-50" readonly disabled>
                        <p class="mt-1 text-xs text-gray-500">Hizmet anahtarı değiştirilemez.</p>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_service_name" class="block text-sm font-medium text-gray-700 mb-1">Hizmet Adı <span class="text-red-500">*</span></label>
                        <input type="text" name="service_name" id="edit_service_name" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_icon_url" class="block text-sm font-medium text-gray-700 mb-1">İkon URL</label>
                        <input type="url" name="icon_url" id="edit_icon_url" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="https://example.com/icon.png">
                        <p class="mt-1 text-xs text-gray-500">İkon veya logo URL adresi (SVG veya PNG önerilir)</p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="mb-4">
                            <label for="edit_price" class="block text-sm font-medium text-gray-700 mb-1">Güncel Fiyat <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">$</span>
                                </div>
                                <input type="number" name="price" id="edit_price" step="0.01" min="0" class="w-full rounded-lg border border-gray-300 p-2.5 pl-8 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="0.00" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="edit_old_price" class="block text-sm font-medium text-gray-700 mb-1">Eski Fiyat</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">$</span>
                                </div>
                                <input type="number" name="old_price" id="edit_old_price" step="0.01" min="0" class="w-full rounded-lg border border-gray-300 p-2.5 pl-8 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="0.00">
                                <p class="mt-1 text-xs text-gray-500">İndirim göstermek için doldurun.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="mb-4">
                        <label for="edit_action_url" class="block text-sm font-medium text-gray-700 mb-1">Aksiyon URL'i</label>
                        <input type="url" name="action_url" id="edit_action_url" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="https://wa.me/908503057423">
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_action_text" class="block text-sm font-medium text-gray-700 mb-1">Aksiyon Butonu Metni</label>
                        <input type="text" name="action_text" id="edit_action_text" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="İletişime Geç">
                    </div>
                    
                    <div class="grid grid-cols-3 gap-4">
                        <div class="mb-4">
                            <div class="flex items-center h-full">
                                <input type="checkbox" name="is_active" id="edit_is_active" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                <label for="edit_is_active" class="ml-2 block text-sm text-gray-700">Aktif Hizmet</label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="flex items-center h-full">
                                <input type="checkbox" name="is_recurring" id="edit_is_recurring" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                <label for="edit_is_recurring" class="ml-2 block text-sm text-gray-700">Yıllık Tekrarlanan</label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="flex items-center h-full">
                                <input type="checkbox" name="is_required" id="edit_is_required" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                <label for="edit_is_required" class="ml-2 block text-sm text-gray-700">Zorunlu Hizmet</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Alt Kısım: Açıklama ve Özellikler -->
            <div class="border-t pt-6">
                <div class="mb-4">
                    <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-1">Hizmet Açıklaması</label>
                    <textarea name="description" id="edit_description" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Hizmetin kısa açıklamasını yazın..."></textarea>
                    <p class="mt-1 text-xs text-gray-500">Hizmetin genel açıklaması ve amacı.</p>
                </div>
                
                <div class="mb-4">
                    <label for="edit_features" class="block text-sm font-medium text-gray-700 mb-1">Hizmet Özellikleri</label>
                    <textarea name="features" id="edit_features" rows="5" class="w-fullrounded-lg border border-gray-300 p-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Her satırda bir özellik olacak şekilde yazın..."></textarea>
                    <p class="mt-1 text-xs text-gray-500">Her satıra bir özellik yazın. Bu özellikler listesi kartın altında madde madde gösterilir.</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6 border-t pt-6">
                <button type="button" onclick="closeEditModal()" class="inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none">
                    İptal
                </button>
                <button type="submit" class="inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none">
                    Güncelle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Düzenleme Modalını Açma
function openEditModal(service) {
    document.getElementById('editServiceModal').classList.remove('hidden');
    
    // Form alanlarını doldur
    document.getElementById('edit_service_id').value = service.id;
    document.getElementById('edit_service_key').value = service.service_key;
    document.getElementById('edit_service_name').value = service.service_name;
    document.getElementById('edit_icon_url').value = service.icon_url || '';
    document.getElementById('edit_price').value = service.price;
    document.getElementById('edit_old_price').value = service.old_price || '';
    document.getElementById('edit_description').value = service.description || '';
    document.getElementById('edit_features').value = service.features || '';
    document.getElementById('edit_action_url').value = service.action_url || 'https://wa.me/908503057423';
    document.getElementById('edit_action_text').value = service.action_text || 'İletişime Geç';
    document.getElementById('edit_is_active').checked = service.is_active == 1;
    document.getElementById('edit_is_recurring').checked = service.is_recurring == 1;
    document.getElementById('edit_is_required').checked = service.is_required == 1;
    
    // Modal başlığını güncelle
    document.getElementById('editModalTitle').textContent = service.service_name + ' Bilgilerini Düzenle';
}

// Düzenleme Modalını Kapatma
function closeEditModal() {
    document.getElementById('editServiceModal').classList.add('hidden');
}

// Icon URL önizleme fonksiyonu
document.getElementById('edit_icon_url').addEventListener('change', function() {
    const iconUrl = this.value;
    if (iconUrl) {
        // Burada bir önizleme gösterebiliriz
        console.log('İkon URL değişti:', iconUrl);
    }
});
</script>

<?php include "footer.php"; ?>