<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();


// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 15;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "u.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ssss';
}

if (!empty($date_from)) {
    $conditions[] = "u.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "u.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Sadece müşterileri getir (admin olmayanlar)
$conditions[] = "u.role = 'customer'";

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(u.id) as total FROM users u $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Müşterileri getir
$query = "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.phone, u.status, u.created_at, 
                 (SELECT COUNT(ca.id) FROM company_applications ca WHERE ca.user_id = u.id) as total_applications
          FROM users u
          $where_clause
          ORDER BY u.created_at DESC
          LIMIT ?, ?";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $params[] = $offset;
    $params[] = $items_per_page;
    $types .= 'ii';
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param('ii', $offset, $items_per_page);
}

$stmt->execute();
$result = $stmt->get_result();
$customers = $result->fetch_all(MYSQLI_ASSOC);

// Durum etiketleri ve renkleri
$statusColors = [
    'active' => 'bg-green-100 text-green-800',
    'inactive' => 'bg-yellow-100 text-yellow-800',
    'suspended' => 'bg-red-100 text-red-800'
];

$statusLabels = [
    'active' => 'Aktif',
    'inactive' => 'Pasif',
    'suspended' => 'Askıya Alınmış'
];

$pageTitle = "Müşteriler";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Müşteriler</h1>
        <p class="text-gray-500 mt-1">Sistemdeki tüm müşterileri görüntüleyin ve yönetin</p>
    </div>
    
    <!-- İstatistik Kartları -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Toplam Müşteri</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $total_items; ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
        </div>
        <?php
        $active_count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='customer' AND status='active'")->fetch_assoc()['cnt'];
        $inactive_count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='customer' AND status='inactive'")->fetch_assoc()['cnt'];
        $suspended_count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='customer' AND status='suspended'")->fetch_assoc()['cnt'];
        ?>
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Aktif</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo $active_count; ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Pasif</p>
                    <p class="text-2xl font-bold text-yellow-600"><?php echo $inactive_count; ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Askıda</p>
                    <p class="text-2xl font-bold text-red-600"><?php echo $suspended_count; ?></p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Arama Kutusu -->
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="İsim, e-posta veya telefon" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
                
                <!-- Durum Filtresi -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($statusLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $status_filter === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Tarih Aralığı -->
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Başlangıç Tarihi</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
                
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Bitiş Tarihi</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
            </div>
            
            <div class="flex justify-between items-center pt-2">
                <a href="admin_customers.php" class="text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Müşteri Tablosu -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($customers) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Müşteri</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">İletişim</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Başvuru</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kayıt Tarihi</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Durum</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($customers as $customer): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold text-sm mr-3">
                                    <?php echo strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></p>
                                    <p class="text-xs text-gray-500">#<?php echo $customer['id']; ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['email']); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5"><?php echo !empty($customer['phone']) ? htmlspecialchars($customer['phone']) : '—'; ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <a href="admin_customer_detail.php?id=<?php echo $customer['id']; ?>" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium hover:bg-blue-100 transition-colors">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <?php echo $customer['total_applications']; ?>
                            </a>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo date('d.m.Y', strtotime($customer['created_at'])); ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $status = $customer['status'] ?? 'inactive';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Belirtilmemiş';
                            ?>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="admin_customer_detail.php?id=<?php echo $customer['id']; ?>" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Görüntüle">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <div class="relative" data-customer-id="<?php echo $customer['id']; ?>">
                                    <button type="button" class="status-toggle p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                    </button>
                                    <!-- Dropdown Menü -->
                                    <div class="status-dropdown absolute right-0 mt-2 w-48 hidden rounded-lg shadow-xl bg-white border border-gray-200 z-10">
                                        <div class="py-1">
                                            <?php if ($customer['status'] !== 'active'): ?>
                                            <a href="customer_status_update.php?id=<?php echo $customer['id']; ?>&status=active" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <span class="inline-block w-4 h-4 rounded-full bg-green-500 mr-2"></span> Aktif Yap
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($customer['status'] !== 'inactive'): ?>
                                            <a href="customer_status_update.php?id=<?php echo $customer['id']; ?>&status=inactive" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <span class="inline-block w-4 h-4 rounded-full bg-yellow-500 mr-2"></span> Pasif Yap
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($customer['status'] !== 'suspended'): ?>
                                            <a href="customer_status_update.php?id=<?php echo $customer['id']; ?>&status=suspended" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <span class="inline-block w-4 h-4 rounded-full bg-red-500 mr-2"></span> Askıya Al
                                            </a>
                                            <?php endif; ?>
                                            
                                            <hr class="my-1">
                                            
                                            <a href="admin_customer_edit.php?id=<?php echo $customer['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg> Düzenle
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Müşteri bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun müşteri bulunamadı.</p>
                <a href="admin_customers.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> müşteriden 
                        <span class="font-medium"><?php echo min($offset + 1, $total_items); ?></span> - 
                        <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                    </p>
                </div>
                <div class="flex-1 flex justify-between sm:justify-end">
                    <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Önceki
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Sonraki
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Durum dropdown menülerini yönet
    const statusToggles = document.querySelectorAll('.status-toggle');
    
    statusToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            
            // Tüm açık dropdownları kapat
            document.querySelectorAll('.status-dropdown').forEach(dropdown => {
                if (dropdown !== this.nextElementSibling) {
                    dropdown.classList.add('hidden');
                }
            });
            
            // Bu dropdown'ı aç/kapat
            const dropdown = this.closest('div').querySelector('.status-dropdown');
            dropdown.classList.toggle('hidden');
        });
    });
    
    // Dropdown dışına tıklama
    document.addEventListener('click', function() {
        document.querySelectorAll('.status-dropdown').forEach(dropdown => {
            dropdown.classList.add('hidden');
        });
    });
});
</script>

<?php include "admin_footer.php"; ?>