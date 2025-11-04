<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'manager', 'dealer', 'accountant'])) {
    header("Location: login.php");
    exit();
}

// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 15;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$assigned_user = isset($_GET['assigned_user']) ? (int)$_GET['assigned_user'] : 0; // Yeni atama filtresi

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

// Rol tabanlı erişim kontrolü
if ($_SESSION['user_role'] != 'admin') {
    $conditions[] = "ca.user_id = ?";
    $params[] = $_SESSION['user_id'];
    $types .= 'i';
}

if (!empty($status_filter)) {
    $conditions[] = "ca.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR ca.company_name_1 LIKE ? OR ca.id LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ssss';
}

if (!empty($date_from)) {
    $conditions[] = "ca.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "ca.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(ca.id) as total 
                FROM company_applications ca
                LEFT JOIN users u ON ca.user_id = u.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Başvuruları getir
$query = "SELECT ca.id, ca.company_name_1 as company_name, ca.company_type, ca.state_code, ca.status, ca.created_at,
                 u.first_name, u.last_name, u.phone
          FROM company_applications ca
          LEFT JOIN users u ON ca.user_id = u.id
          $where_clause
          ORDER BY ca.created_at DESC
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
$applications = $result->fetch_all(MYSQLI_ASSOC);



// Durum etiketleri ve renkleri
$statusColors = [
    'draft' => 'bg-gray-100 text-gray-800',
    'pending_payment' => 'bg-yellow-100 text-yellow-800',
    'paid' => 'bg-green-100 text-green-800',
    'processing' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'cancelled' => 'bg-red-100 text-red-800'
];

$statusLabels = [
    'draft' => 'Taslak',
    'pending_payment' => 'Ödeme Bekliyor',
    'paid' => 'Ödendi',
    'processing' => 'İşlemde',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal'
];

// Rol etiketleri ve renkleri
$roleColors = [
    'admin' => 'bg-purple-100 text-purple-800',
    'manager' => 'bg-indigo-100 text-indigo-800',
    'dealer' => 'bg-blue-100 text-blue-800',
    'accountant' => 'bg-green-100 text-green-800'
];

$roleLabels = [
    'admin' => 'Yönetici (Admin)',
    'manager' => 'Yönetici',
    'dealer' => 'Bayi',
    'accountant' => 'Muhasebeci'
];

// Şirket tipleri
$companyTypes = [
    'llc' => 'LLC',
    'c-corp' => 'C Corporation',
    'other' => 'Diğer'
];

// Eyaletler
$states = [
    'delaware' => 'Delaware',
    'wyoming' => 'Wyoming',
    'nevada' => 'Nevada',
    'new_york' => 'New York',
    'california' => 'California',
    'florida' => 'Florida',
    'texas' => 'Texas'
];

$pageTitle = "Başvurular";
include "header.php";


?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Başvurular</h1>
        <p class="text-gray-600">
            <?php if ($_SESSION['user_role'] == 'admin'): ?>
                Sistem üzerindeki tüm başvuruları görüntüleyin ve yönetin
            <?php else: ?>
                Size atanan başvuruları görüntüleyin ve yönetin
            <?php endif; ?>
        </p>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 rounded-xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-lg">
        <div class="mb-4 flex items-center space-x-2">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-blue-600">
                <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Filtreler</h3>
        </div>
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="relative">
                    <label for="search" class="block text-xs font-medium text-gray-600 mb-1.5">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="İsim, şirket adı veya ID" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                </div>
                <div class="relative">
                    <label for="status" class="block text-xs font-medium text-gray-600 mb-1.5">Durum</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                        <option value="">Tümü</option>
                        <?php foreach ($statusLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $status_filter === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="relative">
                    <label for="date_from" class="block text-xs font-medium text-gray-600 mb-1.5">Başlangıç</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                </div>
                <div class="relative">
                    <label for="date_to" class="block text-xs font-medium text-gray-600 mb-1.5">Bitiş</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                </div>
            </div>
            <div class="flex justify-end items-center space-x-2 pt-2">
                <?php if (!empty($search) || !empty($status_filter) || !empty($date_from) || !empty($date_to)): ?>
                <a href="admin_orders.php" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition-all hover:bg-gray-50 hover:border-gray-400 active:scale-95" title="Filtreleri Temizle">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </a>
                <?php endif; ?>
                <button type="submit" class="rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md transition-all hover:from-blue-600 hover:to-blue-700 hover:shadow-lg active:scale-95">
                    <span class="flex items-center justify-center space-x-1.5">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <span>Ara</span>
                    </span>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Başvuru Listesi -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4">
        <?php if (count($applications) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($applications as $app): ?>
                <a href="admin_order_detail.php?id=<?php echo $app['id']; ?>" class="block group">
                    <div class="flex items-center justify-between p-4 bg-gray-50 hover:bg-blue-50 rounded-xl transition-all duration-200 border border-gray-200 hover:border-blue-300 hover:shadow-md">
                        <div class="flex items-center space-x-4 flex-1">
                            <div class="flex-shrink-0 w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white text-sm font-bold group-hover:scale-110 transition-transform">
                                #<?php echo $app['id']; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-base font-bold text-gray-900 truncate group-hover:text-blue-600 transition-colors">
                                    <?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : 'Şirket belirtilmemiş'; ?>
                                </p>
                                <div class="flex items-center space-x-4 mt-1">
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>
                                    </p>
                                    <?php if (!empty($app['phone'])): ?>
                                    <span class="text-gray-300">•</span>
                                    <p class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($app['phone']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="hidden md:flex items-center space-x-3">
                                <?php if (!empty($app['state_code'])): ?>
                                <div class="text-center">
                                    <p class="text-xs text-gray-500">Eyalet</p>
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($app['state_code']); ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($app['company_type'])): ?>
                                <div class="text-center">
                                    <p class="text-xs text-gray-500">Tür</p>
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($app['company_type']); ?></p>
                                </div>
                                <?php endif; ?>
                                <div class="text-center">
                                    <p class="text-xs text-gray-500">Tarih</p>
                                    <p class="text-sm font-medium text-gray-900"><?php echo date('d.m.Y', strtotime($app['created_at'])); ?></p>
                                </div>
                            </div>
                            <?php
                            $status = $app['status'] ?? 'draft';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Taslak';
                            ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                            <div class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-blue-500 text-white group-hover:bg-blue-600 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
        <div class="py-20 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Başvuru bulunamadı</h3>
            <p class="text-gray-600 mb-6">Arama kriterlerinize uygun başvuru bulunamadı.</p>
            <a href="admin_orders.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
        </div>
        <?php endif; ?>
    </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> başvurudan 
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



<?php include "admin_footer.php"; ?>