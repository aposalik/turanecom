<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Admin kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Trademark uygulamaları tablosu kontrolü
$tableCheckQuery = "SHOW TABLES LIKE 'trademark_applications'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Tablo yoksa oluştur
    $createTableQuery = "CREATE TABLE `trademark_applications` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `company_id` int(11) DEFAULT NULL,
        `trademark_name` varchar(255) NOT NULL,
        `countries` text NOT NULL,
        `status` enum('pending','in_progress','approved','rejected') NOT NULL DEFAULT 'pending',
        `application_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `update_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `notes` text DEFAULT NULL,
        `admin_notes` text DEFAULT NULL,
        `assigned_to` int(11) DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        KEY `company_id` (`company_id`),
        CONSTRAINT `trademark_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `trademark_applications_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `company_registrations` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    
    $conn->query($createTableQuery);
}

$success = '';
$error = '';

// Başvuru durumunu güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $application_id = (int)$_POST['application_id'];
    $new_status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes']);
    
    $updateQuery = "UPDATE trademark_applications SET status = ?, admin_notes = ?, update_date = NOW() WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ssi", $new_status, $admin_notes, $application_id);
    
    if ($stmt->execute()) {
        $success = "Başvuru durumu başarıyla güncellendi.";
    } else {
        $error = "Başvuru durumu güncellenirken bir hata oluştu: " . $conn->error;
    }
}

// Başvuru silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $application_id = (int)$_GET['delete'];
    
    $deleteQuery = "DELETE FROM trademark_applications WHERE id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $application_id);
    
    if ($stmt->execute()) {
        $success = "Başvuru başarıyla silindi.";
    } else {
        $error = "Başvuru silinirken bir hata oluştu: " . $conn->error;
    }
}

// Filtreler
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Filtreleri oluştur
$whereConditions = [];
$queryParams = [];
$paramTypes = "";

if (!empty($statusFilter)) {
    $whereConditions[] = "ta.status = ?";
    $queryParams[] = $statusFilter;
    $paramTypes .= "s";
}

if (!empty($searchQuery)) {
    $whereConditions[] = "(ta.trademark_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
    $searchParam = "%$searchQuery%";
    $queryParams[] = $searchParam;
    $queryParams[] = $searchParam;
    $queryParams[] = $searchParam;
    $paramTypes .= "sss";
}

// Sorgu oluştur
$query = "SELECT ta.*, COALESCE(cd.company_name, 'Bireysel Başvuru') as company_name, 
         u.first_name, u.last_name, u.email 
         FROM trademark_applications ta
         LEFT JOIN users u ON ta.user_id = u.id
         LEFT JOIN company_registrations cr ON ta.company_id = cr.id
         LEFT JOIN company_details cd ON cr.id = cd.registration_id";

if (!empty($whereConditions)) {
    $query .= " WHERE " . implode(" AND ", $whereConditions);
}

$query .= " ORDER BY ta.application_date DESC";

// Sorguyu çalıştır
$stmt = $conn->prepare($query);
if (!empty($queryParams)) {
    $stmt->bind_param($paramTypes, ...$queryParams);
}
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);

// Admin listesi
$adminQuery = "SELECT id, first_name, last_name FROM users WHERE role = 'admin'";
$adminResult = $conn->query($adminQuery);
$admins = $adminResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Marka Tescil Başvuruları Yönetimi";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Marka Tescil Başvuruları</h1>
            <p class="text-gray-600">Kullanıcıların marka tescil başvurularını yönetin</p>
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
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
        <form action="" method="GET" class="flex flex-col sm:flex-row items-end gap-4">
            <div class="w-full sm:w-auto">
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    <option value="">Tümü</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>İnceleniyor</option>
                    <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>İşleme Alındı</option>
                    <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Onaylandı</option>
                    <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Reddedildi</option>
                </select>
            </div>
            
            <div class="w-full sm:w-auto flex-grow">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Arama</label>
                <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Marka adı, kullanıcı adı veya email ara..." class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
            </div>
            
            <div class="w-full sm:w-auto flex gap-2">
                <button type="submit" class="w-full sm:w-auto px-4 py-2.5 bg-success-500 text-white font-medium text-sm rounded-lg hover:bg-success-600 transition">
                    Filtrele
                </button>
                
                <a href="admin_marka_tescil.php" class="w-full sm:w-auto px-4 py-2.5 bg-gray-500 text-white font-medium text-sm rounded-lg hover:bg-gray-600 transition text-center">
                    Sıfırla
                </a>
            </div>
        </form>
    </div>
    
    <!-- Başvuru Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($applications) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marka Adı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuran</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ülkeler</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru Tarihi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($applications as $application): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            #<?php echo $application['id']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($application['trademark_name']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <div>
                                <?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?>
                            </div>
                            <div class="text-xs text-gray-500">
                                <?php echo htmlspecialchars($application['email']); ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo htmlspecialchars($application['company_name']); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php 
                            $countries = json_decode($application['countries'], true);
                            if (is_array($countries)) {
                                echo '<div class="flex flex-wrap gap-1">';
                                foreach ($countries as $countryCode) {
                                    echo '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">' . htmlspecialchars($countryCode) . '</span>';
                                }
                                echo '</div>';
                            } else {
                                echo '<span class="text-gray-400">Belirtilmemiş</span>';
                            }
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php echo date('d.m.Y H:i', strtotime($application['application_date'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php 
                            $statusClass = [
                                'pending' => 'bg-blue-100 text-blue-800',
                                'in_progress' => 'bg-yellow-100 text-yellow-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800'
                            ];
                            
                            $statusText = [
                                'pending' => 'İnceleniyor',
                                'in_progress' => 'İşleme Alındı',
                                'approved' => 'Onaylandı',
                                'rejected' => 'Reddedildi'
                            ];
                            
                            $class = $statusClass[$application['status']] ?? 'bg-gray-100 text-gray-800';
                            $text = $statusText[$application['status']] ?? ucfirst($application['status']);
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $class; ?>">
                                <?php echo $text; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <button type="button" class="edit-app-btn text-blue-600 hover:text-blue-800" data-application='<?php echo json_encode($application); ?>'>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                
                                <a href="?delete=<?php echo $application['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Bu başvuruyu silmek istediğinize emin misiniz?')">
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Başvuru bulunamadı</h3>
                <p class="text-gray-600 mb-6">Filtreleri değiştirerek başka bir arama yapabilirsiniz.</p>
                <a href="admin_marka_tescil.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Tüm Başvuruları Göster
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Durum Güncelleme Modalı -->
    <div id="editAppModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Başvuru Durumunu Güncelle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" class="p-4">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="application_id" id="edit_app_id">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Marka Adı</label>
                        <div id="app_trademark_name" class="text-base font-medium p-2.5 border border-gray-200 rounded-lg bg-gray-50"></div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Başvuran</label>
                        <div id="app_user_info" class="text-base p-2.5 border border-gray-200 rounded-lg bg-gray-50"></div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Başvuru Tarihi</label>
                        <div id="app_date" class="text-base p-2.5 border border-gray-200 rounded-lg bg-gray-50"></div>
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Başvuru Durumu</label>
                        <select id="app_status" name="status" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                            <option value="pending">İnceleniyor</option>
                            <option value="in_progress">İşleme Alındı</option>
                            <option value="approved">Onaylandı</option>
                            <option value="rejected">Reddedildi</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="admin_notes" class="block text-sm font-medium text-gray-700 mb-1">Admin Notları</label>
                        <textarea id="app_admin_notes" name="admin_notes" rows="4" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"></textarea>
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
    // Başvuru düzenleme modalı
    const editAppModal = document.getElementById('editAppModal');
    const editAppBtns = document.querySelectorAll('.edit-app-btn');
    
    // Ülke kodları-isimleri
    const countryNames = {
        'TR': 'Türkiye',
        'US': 'Amerika',
        'GB': 'İngiltere',
        'EE': 'Estonya',
        'DE': 'Almanya',
        'FR': 'Fransa',
        'IT': 'İtalya',
        'NL': 'Hollanda',
        'ES': 'İspanya',
        'CH': 'İsviçre',
        'CA': 'Kanada',
        'AU': 'Avustralya',
        'JP': 'Japonya',
        'CN': 'Çin',
        'RU': 'Rusya',
        'BR': 'Brezilya',
        'IN': 'Hindistan',
        'AE': 'Birleşik Arap Emirlikleri',
        'SA': 'Suudi Arabistan',
        'SG': 'Singapur',
        'EU': 'Avrupa Birliği'
    };
    
    editAppBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const appData = JSON.parse(this.dataset.application);
            
            // Form alanlarını doldur
            document.getElementById('edit_app_id').value = appData.id;
            document.getElementById('app_trademark_name').textContent = appData.trademark_name;
            document.getElementById('app_user_info').innerHTML = `${appData.first_name} ${appData.last_name} <small class="text-gray-500">(${appData.email})</small>`;
            document.getElementById('app_date').textContent = new Date(appData.application_date).toLocaleString('tr-TR');
            document.getElementById('app_status').value = appData.status;
            document.getElementById('app_admin_notes').value = appData.admin_notes || '';
            
            // Ülkeleri görüntüle
            try {
                const countries = JSON.parse(appData.countries);
                if (Array.isArray(countries) && countries.length > 0) {
                    const countryList = countries.map(code => {
                        return countryNames[code] || code;
                    }).join(', ');
                    
                    document.getElementById('app_countries').textContent = countryList;
                }
            } catch (e) {
                console.error('Ülke bilgisi ayrıştırılamadı:', e);
            }
            
            // Modalı göster
            editAppModal.classList.remove('hidden');
        });
    });
    
    // Modal kapatma butonları
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            editAppModal.classList.add('hidden');
        });
    });
    
    // Modal dışına tıklama ile kapatma
    window.addEventListener('click', function(event) {
        if (event.target === editAppModal) {
            editAppModal.classList.add('hidden');
        }
    });
});
</script>

<?php include "admin_footer.php"; ?>